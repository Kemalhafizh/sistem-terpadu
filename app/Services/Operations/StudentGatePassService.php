<?php

namespace App\Services\Operations;

use App\Models\ActivityLog;
use App\Models\ClassSession;
use App\Models\PointCategory;
use App\Models\SessionAttendance;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentGatePass;
use App\Models\StudentPointLog;
use App\Models\User;
use App\Notifications\StudentGatePassNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class StudentGatePassService
{
    public const REQUESTER_ROLES = [
        'superadmin',
        'admin',
        'kepala_sekolah',
        'kepsek',
        'waka_kurikulum',
        'waka_kesiswaan',
        'koordinator_piket',
        'guru',
        'teacher',
        'wali_kelas',
        'bk',
        'staf_tu',
        'petugas_uks',
    ];

    public const GATE_VERIFIER_ROLES = [
        'staf_tu',
    ];

    public function __construct(
        protected DutyTeacherService $dutyTeacherService,
    ) {}

    public function canRequestPass(User $actor): bool
    {
        if ($this->dutyTeacherService->canManageDuty($actor)) {
            return true;
        }

        return array_intersect($actor->effectiveRoles(), self::REQUESTER_ROLES) !== [];
    }

    public function canApprovePass(User $actor, ?Carbon $date = null): bool
    {
        return $this->dutyTeacherService->canManageDuty($actor, $date);
    }

    public function canVerifyAtGate(User $actor, ?Carbon $date = null): bool
    {
        if ($this->dutyTeacherService->canManageDuty($actor, $date)) {
            return true;
        }

        return array_intersect($actor->effectiveRoles($date), self::GATE_VERIFIER_ROLES) !== [];
    }

    public function createPass(User $actor, Student $student, array $data): StudentGatePass
    {
        if (! $this->canRequestPass($actor)) {
            throw new AuthorizationException(__('Anda tidak berhak menerbitkan atau mengajukan gate pass siswa.'));
        }

        $passType = (string) ($data['pass_type'] ?? StudentGatePass::TYPE_IZIN_KELUAR);
        if (! in_array($passType, StudentGatePass::SESSION_EXCUSE_TYPES, true)) {
            throw ValidationException::withMessages([
                'pass_type' => __('Jenis gate pass tidak valid untuk izin keluar/dispensasi.'),
            ]);
        }

        $passDate = Carbon::parse((string) ($data['pass_date'] ?? now()->toDateString()));
        $validFrom = isset($data['valid_from']) ? Carbon::parse((string) $data['valid_from']) : now();
        $expectedReturnAt = isset($data['expected_return_at']) && filled($data['expected_return_at'])
            ? Carbon::parse((string) $data['expected_return_at'])
            : null;

        if ($expectedReturnAt !== null && $expectedReturnAt->lt($validFrom)) {
            throw ValidationException::withMessages([
                'expected_return_at' => __('Estimasi jam kembali tidak boleh lebih awal dari jam keluar.'),
            ]);
        }

        $canAutoApprove = $this->canApprovePass($actor, $passDate) && (bool) ($data['auto_approve'] ?? true);

        $pass = DB::transaction(function () use ($actor, $student, $passType, $passDate, $validFrom, $expectedReturnAt, $canAutoApprove, $data) {
            return StudentGatePass::create([
                'student_id' => $student->id,
                'classroom_id' => $student->classroom_id,
                'pass_date' => $passDate->toDateString(),
                'pass_type' => $passType,
                'reason' => trim((string) $data['reason']),
                'destination' => isset($data['destination']) ? trim((string) $data['destination']) : null,
                'pickup_person_name' => isset($data['pickup_person_name']) ? trim((string) $data['pickup_person_name']) : null,
                'pickup_person_relation' => isset($data['pickup_person_relation']) ? trim((string) $data['pickup_person_relation']) : null,
                'uks_visit_id' => $data['uks_visit_id'] ?? null,
                'valid_from' => $validFrom,
                'expected_return_at' => $expectedReturnAt,
                'qr_token' => $this->generateUniqueQrToken(),
                'status' => $canAutoApprove ? StudentGatePass::STATUS_APPROVED : StudentGatePass::STATUS_REQUESTED,
                'requested_by' => $actor->id,
                'approved_by' => $canAutoApprove ? $actor->id : null,
                'approved_at' => $canAutoApprove ? now() : null,
                'notes' => $data['notes'] ?? null,
            ]);
        });

        if ($canAutoApprove) {
            $this->syncClassSessionAttendances($pass);
            $this->notifyFamilyAndHomeroom($pass, 'approved');
        }

        $this->audit($actor, 'student_gate_pass.created', $pass, [
            'student_id' => $student->id,
            'pass_type' => $passType,
            'status' => $pass->status,
        ]);

        return $pass->fresh(['student.user', 'classroom', 'requester:id,name', 'approver:id,name']);
    }

    public function approve(User $approver, StudentGatePass $pass, ?string $notes = null): StudentGatePass
    {
        if (! $this->canApprovePass($approver, Carbon::parse($pass->pass_date))) {
            throw new AuthorizationException(__('Anda tidak berhak menyetujui gate pass ini.'));
        }

        if ($pass->status !== StudentGatePass::STATUS_REQUESTED) {
            throw ValidationException::withMessages([
                'status' => __('Hanya pengajuan gate pass berstatus menunggu yang dapat disetujui.'),
            ]);
        }

        if ((int) $pass->requested_by === (int) $approver->id) {
            throw new AuthorizationException(__('Pengaju gate pass tidak boleh menyetujui pengajuannya sendiri.'));
        }

        $pass->update([
            'status' => StudentGatePass::STATUS_APPROVED,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : $pass->notes,
        ]);

        $this->syncClassSessionAttendances($pass);
        $this->notifyFamilyAndHomeroom($pass, 'approved');

        $this->audit($approver, 'student_gate_pass.approved', $pass, ['notes' => $notes]);

        return $pass->fresh(['student.user', 'classroom', 'requester:id,name', 'approver:id,name']);
    }

    public function reject(User $approver, StudentGatePass $pass, string $reason): StudentGatePass
    {
        if (! $this->canApprovePass($approver, Carbon::parse($pass->pass_date))) {
            throw new AuthorizationException(__('Anda tidak berhak menolak gate pass ini.'));
        }

        if (! in_array($pass->status, [StudentGatePass::STATUS_REQUESTED, StudentGatePass::STATUS_APPROVED], true)) {
            throw ValidationException::withMessages([
                'status' => __('Gate pass yang sudah keluar gerbang atau selesai tidak dapat ditolak.'),
            ]);
        }

        $pass->update([
            'status' => StudentGatePass::STATUS_REJECTED,
            'approved_by' => $approver->id,
            'approved_at' => now(),
            'notes' => trim($reason),
        ]);

        $this->notifyFamilyAndHomeroom($pass, 'rejected');

        $this->audit($approver, 'student_gate_pass.rejected', $pass, ['reason' => trim($reason)]);

        return $pass->fresh(['student.user', 'classroom', 'requester:id,name', 'approver:id,name']);
    }

    public function verifyGateExit(User $verifier, string $qrToken, ?string $notes = null): StudentGatePass
    {
        if (! $this->canVerifyAtGate($verifier)) {
            throw new AuthorizationException(__('Anda tidak berhak memverifikasi keluar gerbang siswa.'));
        }

        $pass = StudentGatePass::query()->where('qr_token', trim($qrToken))->first();
        if (! $pass) {
            throw ValidationException::withMessages([
                'qr_token' => __('Token QR gate pass tidak ditemukan.'),
            ]);
        }

        if ($pass->status !== StudentGatePass::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'qr_token' => __('Gate pass belum disetujui atau sudah digunakan keluar gerbang.'),
            ]);
        }

        if ($pass->pass_date < now()->toDateString()) {
            throw ValidationException::withMessages([
                'qr_token' => __('Masa berlaku gate pass sudah kedaluwarsa.'),
            ]);
        }

        $pass->update([
            'status' => StudentGatePass::STATUS_CHECKED_OUT,
            'actual_out_at' => now(),
            'gate_verified_out_by' => $verifier->id,
            'notes' => $notes !== null && trim($notes) !== ''
                ? trim(implode("\n", array_filter([$pass->notes, trim($notes)])))
                : $pass->notes,
        ]);

        $this->syncClassSessionAttendances($pass);
        $this->notifyFamilyAndHomeroom($pass, 'checked_out');

        $this->audit($verifier, 'student_gate_pass.checked_out', $pass, [
            'actual_out_at' => $pass->actual_out_at?->toIso8601String(),
        ]);

        return $pass->fresh(['student.user', 'classroom', 'approver:id,name', 'gateExitVerifier:id,name']);
    }

    public function verifyGateReturn(User $verifier, string $qrToken, ?string $notes = null): StudentGatePass
    {
        if (! $this->canVerifyAtGate($verifier)) {
            throw new AuthorizationException(__('Anda tidak berhak memverifikasi kepulangan siswa ke sekolah.'));
        }

        $pass = StudentGatePass::query()->where('qr_token', trim($qrToken))->first();
        if (! $pass) {
            throw ValidationException::withMessages([
                'qr_token' => __('Token QR gate pass tidak ditemukan.'),
            ]);
        }

        if ($pass->status !== StudentGatePass::STATUS_CHECKED_OUT) {
            throw ValidationException::withMessages([
                'qr_token' => __('Gate pass tidak dalam status keluar sekolah.'),
            ]);
        }

        $pass->update([
            'status' => StudentGatePass::STATUS_RETURNED,
            'actual_return_at' => now(),
            'gate_verified_in_by' => $verifier->id,
            'notes' => $notes !== null && trim($notes) !== ''
                ? trim(implode("\n", array_filter([$pass->notes, trim($notes)])))
                : $pass->notes,
        ]);

        $this->notifyFamilyAndHomeroom($pass, 'returned');

        $this->audit($verifier, 'student_gate_pass.returned', $pass, [
            'actual_return_at' => $pass->actual_return_at?->toIso8601String(),
        ]);

        return $pass->fresh(['student.user', 'classroom', 'approver:id,name', 'gateExitVerifier:id,name', 'gateReturnVerifier:id,name']);
    }

    /**
     * Record a morning tardy pass at the gate; automatically logs a penalty point when monthly threshold is reached.
     *
     * @return array{pass: StudentGatePass, monthly_tardy_count: int, monthly_threshold: int, threshold_reached: bool, discipline_log_created: bool}
     */
    public function recordMorningTardy(User $actor, Student $student, array $data): array
    {
        $passDate = Carbon::parse((string) ($data['pass_date'] ?? now()->toDateString()));
        if (! $this->canVerifyAtGate($actor, $passDate)) {
            throw new AuthorizationException(__('Anda tidak berhak mencatat keterlambatan siswa di gerbang.'));
        }

        $arrivedAt = isset($data['arrived_at']) && filled($data['arrived_at'])
            ? Carbon::parse((string) $data['arrived_at'])
            : now();
        $lateMinutes = max(1, (int) ($data['late_minutes'] ?? 10));
        $reason = trim((string) ($data['reason'] ?? 'Terlambat hadir di gerbang pagi'));
        $monthPrefix = $passDate->format('Y-m');
        $threshold = max(1, (int) Setting::get('gate_tardy_monthly_threshold', 3));

        [$pass, $monthlyCount, $pointLog] = DB::transaction(function () use ($actor, $student, $passDate, $arrivedAt, $lateMinutes, $reason, $monthPrefix, $threshold, $data) {
            $pass = StudentGatePass::create([
                'student_id' => $student->id,
                'classroom_id' => $student->classroom_id,
                'pass_date' => $passDate->toDateString(),
                'pass_type' => StudentGatePass::TYPE_KETERLAMBATAN_MASUK,
                'reason' => $reason,
                'valid_from' => $arrivedAt,
                'actual_return_at' => $arrivedAt,
                'late_minutes' => $lateMinutes,
                'qr_token' => $this->generateUniqueQrToken(),
                'status' => StudentGatePass::STATUS_CLOSED,
                'requested_by' => $actor->id,
                'approved_by' => $actor->id,
                'approved_at' => now(),
                'gate_verified_in_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $monthlyCount = StudentGatePass::query()
                ->where('student_id', $student->id)
                ->where('pass_type', StudentGatePass::TYPE_KETERLAMBATAN_MASUK)
                ->where('pass_date', 'like', "{$monthPrefix}-%")
                ->count();

            $pointLog = null;
            if ($monthlyCount >= $threshold) {
                $category = $this->resolveTardyPenaltyCategory();
                if ($category !== null) {
                    $points = max(1, abs((int) ($category->default_points ?: 5)));
                    $pointLog = StudentPointLog::create([
                        'student_id' => $student->id,
                        'point_category_id' => $category->id,
                        'created_by' => $actor->id,
                        'points' => $points,
                        'type' => 'penalty',
                        'description' => "Keterlambatan gerbang pagi ke-{$monthlyCount} pada {$monthPrefix} ({$lateMinutes} menit): {$reason}",
                    ]);
                    $pass->update(['discipline_log_id' => $pointLog->id]);
                }
            }

            return [$pass, $monthlyCount, $pointLog];
        });

        $thresholdReached = $monthlyCount >= $threshold;
        $this->notifyFamilyAndHomeroom(
            $pass,
            $thresholdReached ? 'tardy_threshold_reached' : 'tardy',
            $monthlyCount,
            $threshold,
        );

        $this->audit($actor, 'student_gate_pass.tardy_recorded', $pass, [
            'student_id' => $student->id,
            'late_minutes' => $lateMinutes,
            'monthly_tardy_count' => $monthlyCount,
            'monthly_threshold' => $threshold,
            'discipline_log_id' => $pointLog?->id,
        ]);

        return [
            'pass' => $pass->fresh(['student.user', 'classroom', 'approver:id,name', 'disciplineLog']),
            'monthly_tardy_count' => $monthlyCount,
            'monthly_threshold' => $threshold,
            'threshold_reached' => $thresholdReached,
            'discipline_log_created' => $pointLog !== null,
        ];
    }

    /**
     * Synchronize already-materialized overlapping class sessions for this student so
     * they are marked `izin` (or `sakit` for UKS sick-leave) instead of `alpha`.
     */
    public function syncClassSessionAttendances(StudentGatePass $pass): int
    {
        if (! in_array($pass->pass_type, StudentGatePass::SESSION_EXCUSE_TYPES, true)
            || ! in_array($pass->status, StudentGatePass::ACTIVE_EXCUSE_STATUSES, true)
            || ! $pass->classroom_id) {
            return 0;
        }

        $targetStatus = $pass->pass_type === StudentGatePass::TYPE_PULANG_SAKIT_UKS
            ? SessionAttendance::STATUS_SAKIT
            : SessionAttendance::STATUS_IZIN;

        $sessions = ClassSession::query()
            ->where('classroom_id', $pass->classroom_id)
            ->forDate($pass->pass_date)
            ->whereIn('status', [ClassSession::STATUS_SCHEDULED, ClassSession::STATUS_ACTIVE])
            ->get();

        $updated = 0;
        foreach ($sessions as $session) {
            if (! $pass->overlapsClassSession($session)) {
                continue;
            }

            $attendance = SessionAttendance::query()
                ->where('class_session_id', $session->id)
                ->where('student_id', $pass->student_id)
                ->first();

            if (! $attendance) {
                continue;
            }

            if (in_array($attendance->status, SessionAttendance::PRESENT_STATUSES, true)) {
                continue;
            }

            $attendance->update([
                'status' => $targetStatus,
                'notes' => "Gate Pass: {$pass->typeLabel()}",
            ]);
            $updated++;
        }

        return $updated;
    }

    /**
     * Public non-PII verification payload for QR scan at the school gate / external guardian check.
     *
     * @return array<string, mixed>|null
     */
    public function publicVerificationPayload(string $qrToken): ?array
    {
        $pass = StudentGatePass::query()
            ->with(['student.user:id,name', 'classroom:id,name', 'approver:id,name'])
            ->where('qr_token', trim($qrToken))
            ->first();

        if (! $pass) {
            return null;
        }

        $isValid = in_array($pass->status, [StudentGatePass::STATUS_APPROVED, StudentGatePass::STATUS_CHECKED_OUT], true)
            && $pass->pass_date >= now()->toDateString();

        return [
            'valid' => $isValid,
            'status' => $pass->status,
            'pass_type' => $pass->pass_type,
            'pass_type_label' => $pass->typeLabel(),
            'pass_date' => $pass->pass_date,
            'student_masked_name' => $this->maskStudentName($pass->student?->user?->name ?? 'Siswa'),
            'classroom_name' => $pass->classroom?->name,
            'valid_from' => $pass->valid_from?->toIso8601String(),
            'expected_return_at' => $pass->expected_return_at?->toIso8601String(),
            'actual_out_at' => $pass->actual_out_at?->toIso8601String(),
            'actual_return_at' => $pass->actual_return_at?->toIso8601String(),
            'approved_by_name' => $pass->approver?->name,
        ];
    }

    private function resolveTardyPenaltyCategory(): ?PointCategory
    {
        $configuredId = Setting::get('gate_tardy_point_category_id');
        if ($configuredId) {
            $configured = PointCategory::query()->active()->find((int) $configuredId);
            if ($configured) {
                return $configured;
            }
        }

        $matching = PointCategory::query()
            ->active()
            ->where('type', 'penalty')
            ->whereRaw('LOWER(name) LIKE ?', ['%terlambat%'])
            ->first();

        if ($matching) {
            return $matching;
        }

        return PointCategory::query()
            ->active()
            ->where('type', 'penalty')
            ->orderBy('id')
            ->first();
    }

    private function notifyFamilyAndHomeroom(
        StudentGatePass $pass,
        string $event,
        ?int $monthlyTardyCount = null,
        ?int $monthlyThreshold = null,
    ): void {
        $pass->loadMissing(['student.parent', 'student.user', 'classroom.teacher']);

        $notification = new StudentGatePassNotification($pass, $event, $monthlyTardyCount, $monthlyThreshold);

        if ($pass->student?->parent) {
            $pass->student->parent->notify($notification);
        }

        if ($pass->classroom?->teacher
            && in_array($event, ['checked_out', 'tardy', 'tardy_threshold_reached'], true)) {
            $pass->classroom->teacher->notify($notification);
        }
    }

    private function generateUniqueQrToken(): string
    {
        do {
            $token = 'GP-'.Str::upper(Str::random(6)).'-'.strtoupper(bin2hex(random_bytes(6)));
        } while (StudentGatePass::query()->where('qr_token', $token)->exists());

        return $token;
    }

    private function maskStudentName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        if ($parts === []) {
            return 'Siswa';
        }

        $masked = array_map(function (string $part) {
            $len = mb_strlen($part);
            if ($len <= 2) {
                return mb_substr($part, 0, 1).'*';
            }

            return mb_substr($part, 0, 2).str_repeat('*', min(4, $len - 2));
        }, $parts);

        return implode(' ', $masked);
    }

    private function audit(User $actor, string $event, StudentGatePass $pass, array $newValues = []): void
    {
        ActivityLog::create([
            'user_id' => $actor->id,
            'event' => $event,
            'auditable_type' => get_class($pass),
            'auditable_id' => $pass->id,
            'new_values' => $newValues,
        ]);
    }
}
