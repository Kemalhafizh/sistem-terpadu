<?php

namespace App\Services\Islamic;

use App\Models\ActivityLog;
use App\Models\BusiDailyRecord;
use App\Models\BusiStudentException;
use App\Models\CharityCampaign;
use App\Models\CharityDonation;
use App\Models\Classroom;
use App\Models\IslamicGraduationCertification;
use App\Models\MorningCharityCollection;
use App\Models\SchoolYear;
use App\Models\Setting;
use App\Models\Student;
use App\Models\TahfidzLog;
use App\Models\User;
use App\Notifications\IslamicCertificationNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class BusiProgramService
{
    public const BUSI_RECORDER_ROLES = [
        'superadmin',
        'admin',
        'kepala_sekolah',
        'kepsek',
        'waka_kurikulum',
        'waka_kesiswaan',
        'koordinator_keislaman',
        'guru',
        'teacher',
        'wali_kelas',
        'bk',
        'staf_tu',
    ];

    public const CHARITY_VERIFIER_ROLES = [
        'superadmin',
        'admin',
        'kepala_sekolah',
        'kepsek',
        'waka_kesiswaan',
        'koordinator_keislaman',
        'bendahara',
    ];

    public const CERTIFICATION_MANAGER_ROLES = [
        'superadmin',
        'admin',
        'kepala_sekolah',
        'kepsek',
        'waka_kurikulum',
        'waka_kesiswaan',
        'koordinator_keislaman',
    ];

    public function canRecordBusi(User $user): bool
    {
        if ($user->hasPermission('keislaman.kelola')) {
            return true;
        }

        return array_intersect($user->effectiveRoles(), self::BUSI_RECORDER_ROLES) !== [];
    }

    public function canVerifyMorningCharity(User $user): bool
    {
        if ($user->hasPermission('keislaman.kelola') || $user->hasPermission('keuangan.kelola')) {
            return true;
        }

        return array_intersect($user->effectiveRoles(), self::CHARITY_VERIFIER_ROLES) !== [];
    }

    public function canManageCertifications(User $user): bool
    {
        if ($user->hasPermission('keislaman.kelola') || $user->hasPermission('kurikulum.kelola')) {
            return true;
        }

        return array_intersect($user->effectiveRoles(), self::CERTIFICATION_MANAGER_ROLES) !== [];
    }

    public function canExamineCertification(User $user): bool
    {
        return $this->canManageCertifications($user) || $this->canRecordBusi($user);
    }

    // ─────────────────────────────────────────────────────────────────────
    // F5. BUSI / BudAI Kampus (Tadarus Pagi, Sholat Jamaah + Uzur Syar'i)
    // ─────────────────────────────────────────────────────────────────────

    public function recordDailyActivity(User $actor, array $data): BusiDailyRecord
    {
        if (! $this->canRecordBusi($actor)) {
            throw new AuthorizationException(__('Anda tidak berhak mencatat aktivitas BUSI harian kelas.'));
        }

        /** @var Classroom $classroom */
        $classroom = Classroom::findOrFail((int) $data['classroom_id']);
        $recordDate = Carbon::parse((string) ($data['record_date'] ?? now()->toDateString()))->toDateString();
        $activityType = (string) $data['activity_type'];
        $exceptionsInput = $data['exceptions'] ?? [];

        $studentIdsInClass = Student::query()
            ->where('classroom_id', $classroom->id)
            ->pluck('id')
            ->all();

        $normalizedExceptions = [];
        foreach ($exceptionsInput as $row) {
            $sid = (int) $row['student_id'];
            if (! in_array($sid, $studentIdsInClass, true)) {
                throw ValidationException::withMessages([
                    'exceptions' => __('Siswa yang dicatat pengecualian harus berasal dari kelas yang dipilih.'),
                ]);
            }
            $normalizedExceptions[$sid] = [
                'student_id' => $sid,
                'status' => (string) $row['status'],
                'notes' => isset($row['notes']) && trim((string) $row['notes']) !== '' ? trim((string) $row['notes']) : null,
            ];
        }

        $exemptCount = collect($normalizedExceptions)
            ->whereIn('status', BusiStudentException::EXCUSED_STATUSES)
            ->count();
        $absentCount = collect($normalizedExceptions)
            ->where('status', BusiStudentException::STATUS_TIDAK_HADIR)
            ->count();

        $enrolledCount = count($studentIdsInClass);
        $totalStudents = $enrolledCount > 0
            ? $enrolledCount
            : max((int) ($data['total_students'] ?? 0), $exemptCount + $absentCount);
        $presentCount = max(0, $totalStudents - $exemptCount - $absentCount);

        $record = DB::transaction(function () use ($actor, $classroom, $recordDate, $activityType, $data, $totalStudents, $presentCount, $exemptCount, $absentCount, $normalizedExceptions) {
            $record = BusiDailyRecord::query()->updateOrCreate(
                [
                    'classroom_id' => $classroom->id,
                    'record_date' => $recordDate,
                    'activity_type' => $activityType,
                ],
                [
                    'school_year_id' => $classroom->school_year_id ?? SchoolYear::active()?->id,
                    'surah_name' => isset($data['surah_name']) && trim((string) $data['surah_name']) !== '' ? trim((string) $data['surah_name']) : null,
                    'ayah_range' => isset($data['ayah_range']) && trim((string) $data['ayah_range']) !== '' ? trim((string) $data['ayah_range']) : null,
                    'total_students' => $totalStudents,
                    'present_count' => $presentCount,
                    'exempt_count' => $exemptCount,
                    'absent_count' => $absentCount,
                    'recorded_by' => $actor->id,
                    'notes' => $data['notes'] ?? null,
                ]
            );

            $record->exceptions()->delete();
            foreach ($normalizedExceptions as $exc) {
                $record->exceptions()->create($exc);
            }

            return $record;
        });

        $this->audit($actor, 'busi_daily.recorded', $record, [
            'classroom_id' => $classroom->id,
            'record_date' => $recordDate,
            'activity_type' => $activityType,
            'present_count' => $presentCount,
            'exempt_count' => $exemptCount,
            'absent_count' => $absentCount,
        ]);

        return $record->load(['classroom:id,name', 'recorder:id,name', 'exceptions.student.user:id,name']);
    }

    /**
     * Daily summary across all classrooms for a given date.
     *
     * @return array<string, mixed>
     */
    public function dailySummary(string $date): array
    {
        $dateStr = Carbon::parse($date)->toDateString();

        $records = BusiDailyRecord::query()
            ->with(['classroom:id,name', 'recorder:id,name', 'exceptions.student.user:id,name'])
            ->where('record_date', $dateStr)
            ->orderBy('classroom_id')
            ->orderBy('activity_type')
            ->get();

        $uzurCount = $records->sum(fn (BusiDailyRecord $r) => $r->exceptions->where('status', BusiStudentException::STATUS_UZUR_SYARI)->count());

        return [
            'date' => $dateStr,
            'records_count' => $records->count(),
            'total_students_tracked' => (int) $records->sum('total_students'),
            'total_present' => (int) $records->sum('present_count'),
            'total_exempt' => (int) $records->sum('exempt_count'),
            'total_uzur_syari' => $uzurCount,
            'total_absent' => (int) $records->sum('absent_count'),
            'by_activity' => collect(BusiDailyRecord::ACTIVITY_TYPES)->map(function (string $type) use ($records) {
                $group = $records->where('activity_type', $type);

                return [
                    'activity_type' => $type,
                    'classrooms_reported' => $group->count(),
                    'present_count' => (int) $group->sum('present_count'),
                    'exempt_count' => (int) $group->sum('exempt_count'),
                    'absent_count' => (int) $group->sum('absent_count'),
                ];
            })->values()->all(),
        ];
    }

    // ─────────────────────────────────────────────────────────────────────
    // F6. Sedekah Pagi Kolektif Kelas ("Menjemput Impian dengan Sedekah Pagi")
    // ─────────────────────────────────────────────────────────────────────

    public function submitMorningCharity(User $actor, array $data): MorningCharityCollection
    {
        if (! $this->canRecordBusi($actor) && ! $this->canVerifyMorningCharity($actor)) {
            throw new AuthorizationException(__('Anda tidak berhak mencatat setoran Sedekah Pagi kolektif kelas.'));
        }

        /** @var Classroom $classroom */
        $classroom = Classroom::findOrFail((int) $data['classroom_id']);
        $collectionDate = Carbon::parse((string) ($data['collection_date'] ?? now()->toDateString()))->toDateString();
        $amount = round((float) $data['amount'], 2);

        if ($amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => __('Nominal Sedekah Pagi kolektif harus lebih besar dari nol.'),
            ]);
        }

        $campaignId = isset($data['charity_campaign_id']) ? (int) $data['charity_campaign_id'] : null;
        if ($campaignId !== null) {
            $campaign = CharityCampaign::find($campaignId);
            if (! $campaign || ! $campaign->is_active) {
                throw ValidationException::withMessages([
                    'charity_campaign_id' => __('Kampanye ZIS/Sedekah tujuan tidak aktif atau tidak ditemukan.'),
                ]);
            }
        }

        $collection = MorningCharityCollection::create([
            'school_year_id' => $classroom->school_year_id ?? SchoolYear::active()?->id,
            'classroom_id' => $classroom->id,
            'collection_date' => $collectionDate,
            'amount' => $amount,
            'collected_by' => $actor->id,
            'charity_campaign_id' => $campaignId,
            'status' => MorningCharityCollection::STATUS_SUBMITTED,
            'receipt_number' => $this->generateUniqueReceiptNumber($collectionDate),
            'notes' => $data['notes'] ?? null,
        ]);

        $this->audit($actor, 'morning_charity.submitted', $collection, [
            'classroom_id' => $classroom->id,
            'collection_date' => $collectionDate,
            'amount' => $amount,
            'receipt_number' => $collection->receipt_number,
        ]);

        return $collection->load(['classroom:id,name', 'collector:id,name', 'verifier:id,name', 'campaign:id,title']);
    }

    public function verifyMorningCharity(
        User $verifier,
        MorningCharityCollection $collection,
        ?int $campaignId = null,
        ?string $notes = null,
    ): MorningCharityCollection {
        if (! $this->canVerifyMorningCharity($verifier)) {
            throw new AuthorizationException(__('Anda tidak berhak memverifikasi setoran Sedekah Pagi kolektif.'));
        }

        if ((int) $collection->collected_by === (int) $verifier->id) {
            throw new AuthorizationException(__('Pencatat setoran Sedekah Pagi tidak boleh memverifikasi setorannya sendiri.'));
        }

        if ($collection->status !== MorningCharityCollection::STATUS_SUBMITTED) {
            throw ValidationException::withMessages([
                'status' => __('Hanya setoran berstatus menunggu yang dapat diverifikasi.'),
            ]);
        }

        $targetCampaignId = $campaignId ?? $collection->charity_campaign_id;
        $targetCampaign = null;
        if ($targetCampaignId !== null) {
            $targetCampaign = CharityCampaign::find($targetCampaignId);
            if (! $targetCampaign || ! $targetCampaign->is_active) {
                throw ValidationException::withMessages([
                    'charity_campaign_id' => __('Kampanye ZIS/Sedekah tujuan tidak aktif atau tidak ditemukan.'),
                ]);
            }
        }

        $collection->loadMissing('classroom');

        DB::transaction(function () use ($verifier, $collection, $targetCampaign, $notes) {
            $donationId = null;
            $status = MorningCharityCollection::STATUS_VERIFIED;

            if ($targetCampaign !== null) {
                $donation = CharityDonation::create([
                    'charity_campaign_id' => $targetCampaign->id,
                    'user_id' => $verifier->id,
                    'donor_name' => 'Sedekah Pagi Kolektif Kelas '.($collection->classroom?->name ?? '-'),
                    'amount' => $collection->amount,
                    'payment_method' => 'cash',
                    'status' => 'verified',
                    'is_anonymous' => false,
                    'receipt_number' => 'ZIS-'.$collection->receipt_number,
                ]);
                $targetCampaign->increment('collected_amount', (float) $collection->amount);
                $donationId = $donation->id;
                $status = MorningCharityCollection::STATUS_DEPOSITED;
            }

            $mergedNotes = trim(implode("\n", array_filter([$collection->notes, $notes ? trim($notes) : null])));

            $collection->update([
                'charity_campaign_id' => $targetCampaign?->id,
                'charity_donation_id' => $donationId,
                'status' => $status,
                'verified_by' => $verifier->id,
                'verified_at' => now(),
                'notes' => $mergedNotes !== '' ? $mergedNotes : $collection->notes,
            ]);
        });

        $this->audit($verifier, 'morning_charity.verified', $collection, [
            'status' => $collection->status,
            'charity_campaign_id' => $collection->charity_campaign_id,
            'charity_donation_id' => $collection->charity_donation_id,
        ]);

        return $collection->fresh(['classroom:id,name', 'collector:id,name', 'verifier:id,name', 'campaign:id,title', 'donation']);
    }

    public function rejectMorningCharity(User $verifier, MorningCharityCollection $collection, string $reason): MorningCharityCollection
    {
        if (! $this->canVerifyMorningCharity($verifier)) {
            throw new AuthorizationException(__('Anda tidak berhak menolak setoran Sedekah Pagi kolektif.'));
        }

        if ((int) $collection->collected_by === (int) $verifier->id) {
            throw new AuthorizationException(__('Pencatat setoran tidak boleh menolak setorannya sendiri.'));
        }

        if ($collection->status !== MorningCharityCollection::STATUS_SUBMITTED) {
            throw ValidationException::withMessages([
                'status' => __('Hanya setoran berstatus menunggu yang dapat ditolak.'),
            ]);
        }

        $collection->update([
            'status' => MorningCharityCollection::STATUS_REJECTED,
            'verified_by' => $verifier->id,
            'verified_at' => now(),
            'notes' => trim($reason),
        ]);

        $this->audit($verifier, 'morning_charity.rejected', $collection, ['reason' => trim($reason)]);

        return $collection->fresh(['classroom:id,name', 'collector:id,name', 'verifier:id,name', 'campaign:id,title']);
    }

    /**
     * Monthly Sedekah Pagi collective recap per classroom.
     *
     * @return array<string, mixed>
     */
    public function morningCharityRecap(int $year, int $month): array
    {
        $prefix = sprintf('%04d-%02d', $year, $month);

        $rows = MorningCharityCollection::query()
            ->with(['classroom:id,name'])
            ->where('collection_date', 'like', "{$prefix}-%")
            ->whereIn('status', [MorningCharityCollection::STATUS_VERIFIED, MorningCharityCollection::STATUS_DEPOSITED])
            ->orderBy('collection_date')
            ->get();

        $byClassroom = $rows->groupBy('classroom_id')->map(function (Collection $items, int $classroomId) {
            return [
                'classroom_id' => $classroomId,
                'classroom_name' => $items->first()->classroom?->name ?? '-',
                'collections_count' => $items->count(),
                'total_amount' => round((float) $items->sum('amount'), 2),
                'deposited_amount' => round((float) $items->where('status', MorningCharityCollection::STATUS_DEPOSITED)->sum('amount'), 2),
            ];
        })->values()->all();

        return [
            'period' => $prefix,
            'year' => $year,
            'month' => $month,
            'total_collections' => $rows->count(),
            'grand_total_amount' => round((float) $rows->sum('amount'), 2),
            'classrooms' => $byClassroom,
        ];
    }

    // ─────────────────────────────────────────────────────────────────────
    // F7. Syahadah Kelulusan Keislaman (BTAQ, Tahfidz, Praktik Ibadah)
    // ─────────────────────────────────────────────────────────────────────

    public function computeStudentTahfidzJuz(Student $student): float
    {
        $distinctJuz = TahfidzLog::query()
            ->where('student_id', $student->id)
            ->whereNotNull('juz')
            ->distinct('juz')
            ->count('juz');

        if ($distinctJuz > 0) {
            return round((float) $distinctJuz, 2);
        }

        $pages = (int) TahfidzLog::query()
            ->where('student_id', $student->id)
            ->sum('pages_count');

        return $pages > 0 ? round($pages / 20.0, 2) : 0.0;
    }

    public function upsertCertification(User $examiner, Student $student, array $data): IslamicGraduationCertification
    {
        if (! $this->canExamineCertification($examiner)) {
            throw new AuthorizationException(__('Anda tidak berhak menilai Syahadah Keislaman siswa.'));
        }

        $schoolYearId = $data['school_year_id'] ?? SchoolYear::active()?->id;
        $existing = IslamicGraduationCertification::query()
            ->where('school_year_id', $schoolYearId)
            ->where('student_id', $student->id)
            ->first();

        if ($existing && $existing->status === IslamicGraduationCertification::STATUS_PASSED) {
            throw ValidationException::withMessages([
                'status' => __('Syahadah Keislaman yang sudah disahkan tidak dapat diubah langsung.'),
            ]);
        }

        $tahfidzJuz = array_key_exists('tahfidz_juz_achieved', $data) && $data['tahfidz_juz_achieved'] !== null
            ? round(max(0.0, (float) $data['tahfidz_juz_achieved']), 2)
            : $this->computeStudentTahfidzJuz($student);

        $btaq = $data['btaq_predicate'] ?? $existing?->btaq_predicate;
        $ibadah = $data['ibadah_practice_predicate'] ?? $existing?->ibadah_practice_predicate;

        $status = ($btaq === IslamicGraduationCertification::PREDICATE_REMEDIAL
            || $ibadah === IslamicGraduationCertification::PREDICATE_REMEDIAL)
            ? IslamicGraduationCertification::STATUS_REMEDIAL
            : IslamicGraduationCertification::STATUS_IN_PROGRESS;

        $cert = IslamicGraduationCertification::query()->updateOrCreate(
            [
                'school_year_id' => $schoolYearId,
                'student_id' => $student->id,
            ],
            [
                'tahfidz_juz_achieved' => $tahfidzJuz,
                'btaq_predicate' => $btaq,
                'ibadah_practice_predicate' => $ibadah,
                'status' => $status,
                'examiner_id' => $examiner->id,
                'notes' => $data['notes'] ?? $existing?->notes,
            ]
        );

        $this->audit($examiner, 'islamic_certification.examined', $cert, [
            'student_id' => $student->id,
            'tahfidz_juz_achieved' => $tahfidzJuz,
            'btaq_predicate' => $btaq,
            'ibadah_practice_predicate' => $ibadah,
            'status' => $status,
        ]);

        return $cert->load(['student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name', 'examiner:id,name', 'verifier:id,name']);
    }

    public function verifyAndIssueCertification(
        User $verifier,
        IslamicGraduationCertification $certification,
        ?string $customNumber = null,
    ): IslamicGraduationCertification {
        if (! $this->canManageCertifications($verifier)) {
            throw new AuthorizationException(__('Anda tidak berhak mengesahkan Syahadah Kelulusan Keislaman.'));
        }

        if ($certification->examiner_id !== null && (int) $certification->examiner_id === (int) $verifier->id) {
            throw new AuthorizationException(__('Penguji Syahadah Keislaman tidak boleh mengesahkan penilaiannya sendiri.'));
        }

        if ($certification->status === IslamicGraduationCertification::STATUS_PASSED) {
            throw ValidationException::withMessages([
                'status' => __('Syahadah Keislaman ini sudah disahkan sebelumnya.'),
            ]);
        }

        if (blank($certification->btaq_predicate) || blank($certification->ibadah_practice_predicate)) {
            throw ValidationException::withMessages([
                'btaq_predicate' => __('Predikat BTAQ dan Praktik Ibadah wajib dilengkapi sebelum pengesahan Syahadah.'),
            ]);
        }

        if ($certification->btaq_predicate === IslamicGraduationCertification::PREDICATE_REMEDIAL
            || $certification->ibadah_practice_predicate === IslamicGraduationCertification::PREDICATE_REMEDIAL) {
            throw ValidationException::withMessages([
                'status' => __('Siswa yang masih berstatus remedial belum memenuhi syarat pengesahan Syahadah.'),
            ]);
        }

        DB::transaction(function () use ($verifier, $certification, $customNumber) {
            $certNumber = filled($customNumber)
                ? trim((string) $customNumber)
                : $this->generateUniqueCertificateNumber();

            $certification->update([
                'status' => IslamicGraduationCertification::STATUS_PASSED,
                'certificate_number' => $certNumber,
                'verification_token' => $this->generateUniqueVerificationToken(),
                'verified_by' => $verifier->id,
                'verified_at' => now(),
            ]);
        });

        $certification->load(['student.user', 'student.parent', 'student.classroom:id,name', 'schoolYear:id,name', 'examiner:id,name', 'verifier:id,name']);

        $notification = new IslamicCertificationNotification($certification);
        if ($certification->student?->user) {
            $certification->student->user->notify($notification);
        }
        if ($certification->student?->parent) {
            $certification->student->parent->notify($notification);
        }

        $this->audit($verifier, 'islamic_certification.issued', $certification, [
            'certificate_number' => $certification->certificate_number,
        ]);

        return $certification;
    }

    /**
     * Public non-PII QR verification for Syahadah Kelulusan Keislaman.
     *
     * @return array<string, mixed>|null
     */
    public function publicSyahadahVerification(string $token): ?array
    {
        $cert = IslamicGraduationCertification::query()
            ->with(['student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name', 'verifier:id,name'])
            ->where('verification_token', trim($token))
            ->first();

        if (! $cert) {
            return null;
        }

        $principalName = trim((string) (Setting::get('principal_name') ?? config('school.principal_name', '')));

        return [
            'valid' => $cert->status === IslamicGraduationCertification::STATUS_PASSED,
            'status' => $cert->status,
            'certificate_number' => $cert->certificate_number,
            'school_year_name' => $cert->schoolYear?->name,
            'student_masked_name' => $this->maskStudentName($cert->student?->user?->name ?? 'Siswa'),
            'classroom_name' => $cert->student?->classroom?->name,
            'tahfidz_juz_achieved' => (float) $cert->tahfidz_juz_achieved,
            'btaq_predicate' => $cert->btaq_predicate,
            'btaq_predicate_label' => IslamicGraduationCertification::predicateLabel($cert->btaq_predicate),
            'ibadah_practice_predicate' => $cert->ibadah_practice_predicate,
            'ibadah_practice_predicate_label' => IslamicGraduationCertification::predicateLabel($cert->ibadah_practice_predicate),
            'verified_by_name' => $cert->verifier?->name,
            'verified_at' => $cert->verified_at?->toIso8601String(),
            'principal_name' => $principalName !== '' ? $principalName : null,
        ];
    }

    private function generateUniqueReceiptNumber(string $date): string
    {
        $compact = str_replace('-', '', $date);
        do {
            $receipt = "SPG-{$compact}-".Str::upper(Str::random(6));
        } while (MorningCharityCollection::query()->where('receipt_number', $receipt)->exists());

        return $receipt;
    }

    private function generateUniqueCertificateNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "SYH-SULA1-{$year}-";
        $seq = IslamicGraduationCertification::query()
            ->where('certificate_number', 'like', "{$prefix}%")
            ->count() + 1;

        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $seq++;
        } while (IslamicGraduationCertification::query()->where('certificate_number', $candidate)->exists());

        return $candidate;
    }

    private function generateUniqueVerificationToken(): string
    {
        do {
            $token = 'SYH-'.Str::upper(Str::random(6)).'-'.strtoupper(bin2hex(random_bytes(8)));
        } while (IslamicGraduationCertification::query()->where('verification_token', $token)->exists());

        return $token;
    }

    private function maskStudentName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        if ($parts === []) {
            return 'Siswa';
        }

        return implode(' ', array_map(function (string $part) {
            $len = mb_strlen($part);
            if ($len <= 2) {
                return mb_substr($part, 0, 1).'*';
            }

            return mb_substr($part, 0, 2).str_repeat('*', min(4, $len - 2));
        }, $parts));
    }

    private function audit(User $actor, string $event, object $model, array $newValues = []): void
    {
        ActivityLog::create([
            'user_id' => $actor->id,
            'event' => $event,
            'auditable_type' => get_class($model),
            'auditable_id' => $model->id,
            'new_values' => $newValues,
        ]);
    }
}
