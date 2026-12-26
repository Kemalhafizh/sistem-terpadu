<?php

namespace App\Services\Academic;

use App\Http\Middleware\RoleMiddleware;
use App\Models\AcademicYear;
use App\Models\Achievement;
use App\Models\ActivityLog;
use App\Models\ClassEnrollment;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\MentorTeacherAssignment;
use App\Models\ReportCard;
use App\Models\SchoolYear;
use App\Models\Setting;
use App\Models\SnbpEligibilityBatch;
use App\Models\SnbpEligibilityRanking;
use App\Models\Student;
use App\Models\StudentUniversityPlan;
use App\Models\Subject;
use App\Models\User;
use App\Models\WorkflowDefinition;
use App\Models\WorkflowRequest;
use App\Notifications\SnbpEligibilityNotification;
use App\Services\Student\MentorTeacherService;
use App\Services\WorkflowService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SnbpEligibilityService
{
    public const WORKFLOW_CODE = 'snbp_eligibility_approval';

    public function __construct(
        private readonly WorkflowService $workflowService,
        private readonly MentorTeacherService $mentorTeacherService,
    ) {}

    public function canManageSnbp(User $user): bool
    {
        return $user->hasPermission('snbp.kelola')
            || $user->hasPermission('kurikulum.tetapkan_kenaikan')
            || $user->hasPermission('akademik.kelola_struktur')
            || RoleMiddleware::allowsUser($user, ['waka_kurikulum', 'admin', 'superadmin']);
    }

    public function canApproveSnbp(User $user): bool
    {
        return $user->hasPermission('pimpinan.mengesahkan')
            || RoleMiddleware::allowsUser($user, ['kepala_sekolah', 'kepsek', 'superadmin']);
    }

    public function canViewUnpublishedBatch(User $user): bool
    {
        return $this->canManageSnbp($user)
            || $this->canApproveSnbp($user)
            || $this->canRecordOptOut($user)
            || RoleMiddleware::allowsUser($user, ['bk', 'waka_kesiswaan']);
    }

    public function canViewSchoolWideSnbp(User $user): bool
    {
        return $this->canViewUnpublishedBatch($user)
            || RoleMiddleware::allowsUser($user, ['kepala_tu']);
    }

    public function canCounselUniversityPlan(User $user, ?Student $student = null): bool
    {
        $isSchoolWideCounselor = $this->canManageSnbp($user)
            || $this->canApproveSnbp($user)
            || $user->hasPermission('bk.catatan_rahasia')
            || RoleMiddleware::allowsUser($user, ['bk', 'waka_kesiswaan']);

        if ($isSchoolWideCounselor) {
            return true;
        }

        if ($student !== null) {
            $student->loadMissing('classroom');

            return ((int) ($student->classroom?->teacher_id ?? 0) === (int) $user->id)
                || $this->mentorTeacherService->canViewMentee($user, $student);
        }

        return RoleMiddleware::allowsUser($user, ['wali_kelas'])
            || Classroom::query()->where('teacher_id', $user->id)->exists()
            || MentorTeacherAssignment::query()
                ->where('teacher_id', $user->id)
                ->where('status', 'active')
                ->exists();
    }

    /**
     * Resolve allowed student IDs for non-school-wide teachers/homeroom/mentor staff.
     * Returns `null` when actor has full school-wide SNBP/PTN counseling visibility.
     *
     * @return list<int>|null
     */
    public function accessibleStudentIdsForAdvisor(User $user): ?array
    {
        if ($this->canViewSchoolWideSnbp($user)) {
            return null;
        }

        $homeroomClassroomIds = Classroom::query()
            ->where('teacher_id', $user->id)
            ->pluck('id')
            ->all();

        $homeroomStudentIds = $homeroomClassroomIds === []
            ? []
            : Student::query()
                ->whereIn('classroom_id', $homeroomClassroomIds)
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();

        $menteeStudentIds = MentorTeacherAssignment::query()
            ->where('teacher_id', $user->id)
            ->where('status', 'active')
            ->pluck('student_id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        return array_values(array_unique([...$homeroomStudentIds, ...$menteeStudentIds]));
    }

    public function canRecordOptOut(User $user): bool
    {
        return $this->canManageSnbp($user)
            || $user->hasPermission('bk.catatan_rahasia')
            || RoleMiddleware::allowsUser($user, ['bk']);
    }

    public function ensureWorkflowDefinition(): WorkflowDefinition
    {
        return WorkflowDefinition::firstOrCreate(
            ['code' => self::WORKFLOW_CODE],
            [
                'name' => 'Pengesahan Daftar Siswa Eligible SNBP / PDSS',
                'description' => 'Alur pengesahan daftar pemeringkatan siswa eligible SNBP (kuota sesuai akreditasi sekolah) oleh Kepala Sekolah sebelum diumumkan ke siswa/orang tua dan difinalisasi pada PDSS.',
                'steps' => [
                    ['order' => 1, 'role' => 'kepala_sekolah', 'sla_hours' => 48],
                ],
                'is_active' => true,
            ]
        );
    }

    /**
     * Generate or recalculate deterministic parallel ranking for Grade XII students
     * based on real semester 1-5 report card/grade records without fabricating missing semesters.
     *
     * @param  array<string, mixed>  $options
     */
    public function generateOrRecalculateBatch(SchoolYear $schoolYear, User $actor, array $options = []): SnbpEligibilityBatch
    {
        if (! $this->canManageSnbp($actor)) {
            throw new AuthorizationException(__('Hanya Waka Kurikulum atau Pengelola SNBP yang berwenang menyusun pemeringkatan siswa eligible SNBP.'));
        }

        return DB::transaction(function () use ($schoolYear, $actor, $options) {
            $grade = strtoupper(trim((string) ($options['accreditation_grade'] ?? Setting::get('snbp_accreditation_grade', 'A'))));
            if (! array_key_exists($grade, SnbpEligibilityBatch::ACCREDITATION_QUOTAS)) {
                $grade = 'A';
            }

            $configuredQuota = $options['quota_percent'] ?? Setting::get('snbp_quota_percent');
            $quotaPercent = is_numeric($configuredQuota) && (int) $configuredQuota >= 1 && (int) $configuredQuota <= 100
                ? (int) $configuredQuota
                : SnbpEligibilityBatch::ACCREDITATION_QUOTAS[$grade];

            $batch = SnbpEligibilityBatch::query()
                ->where('school_year_id', $schoolYear->id)
                ->lockForUpdate()
                ->first();

            if ($batch && ! $batch->canRecalculate()) {
                throw ValidationException::withMessages([
                    'status' => __('Batch SNBP yang sedang menunggu pengesahan, sudah disahkan, atau sudah diumumkan tidak dapat dihitung ulang.'),
                ]);
            }

            if (! $batch) {
                $batch = SnbpEligibilityBatch::create([
                    'school_year_id' => $schoolYear->id,
                    'accreditation_grade' => $grade,
                    'quota_percent' => $quotaPercent,
                    'status' => SnbpEligibilityBatch::STATUS_DRAFT,
                    'created_by' => $actor->id,
                    'notes' => isset($options['notes']) ? trim((string) $options['notes']) : null,
                ]);
            } else {
                $batch->update([
                    'accreditation_grade' => $grade,
                    'quota_percent' => $quotaPercent,
                    'notes' => array_key_exists('notes', $options) ? ($options['notes'] !== null ? trim((string) $options['notes']) : null) : $batch->notes,
                ]);
            }

            // Preserve existing opt-out & PDSS sync records so recalculation never erases official opt-outs
            $existingByStudent = SnbpEligibilityRanking::query()
                ->where('batch_id', $batch->id)
                ->get()
                ->keyBy('student_id');

            $candidates = $this->collectGrade12Candidates($schoolYear);
            $totalStudents = count($candidates);
            $eligibleQuotaCount = $totalStudents > 0
                ? (int) ceil(($totalStudents * $quotaPercent) / 100)
                : 0;

            $studentIds = array_map(fn (array $item) => $item['student']->id, $candidates);
            $academicYearsById = AcademicYear::query()
                ->orderBy('year')
                ->orderByRaw("CASE WHEN LOWER(semester) IN ('ganjil', '1', 'odd') THEN 1 ELSE 2 END")
                ->orderBy('id')
                ->get()
                ->keyBy('id');

            $reportCardsByStudent = $studentIds !== []
                ? ReportCard::query()
                    ->whereIn('student_id', $studentIds)
                    ->whereNotNull('average_score')
                    ->get(['student_id', 'academic_year_id', 'average_score'])
                    ->groupBy('student_id')
                : collect();

            $gradesByStudent = $studentIds !== []
                ? Grade::query()
                    ->with('subject:id,category,display_group')
                    ->whereIn('student_id', $studentIds)
                    ->get(['student_id', 'academic_year_id', 'subject_id', 'score'])
                    ->groupBy('student_id')
                : collect();

            $classroomIds = array_values(array_unique(array_filter(array_map(
                fn (array $item) => $item['classroom_id'],
                $candidates
            ))));

            $electiveSubjectIdsByClassroom = $classroomIds !== []
                ? Classroom::query()
                    ->with('electiveSubjects:id')
                    ->whereIn('id', $classroomIds)
                    ->get()
                    ->mapWithKeys(fn (Classroom $c) => [
                        $c->id => $c->electiveSubjects->pluck('id')->map(fn ($id) => (int) $id)->all(),
                    ])
                    ->all()
                : [];

            $achievementsCountByStudent = $studentIds !== []
                ? Achievement::query()
                    ->whereIn('student_id', $studentIds)
                    ->validated()
                    ->selectRaw('student_id, COUNT(*) as total')
                    ->groupBy('student_id')
                    ->pluck('total', 'student_id')
                    ->all()
                : [];

            $scoredRows = [];
            foreach ($candidates as ['student' => $student, 'classroom_id' => $classroomId]) {
                $metrics = $this->computeStudentSnbpMetrics(
                    $student,
                    $reportCardsByStudent->get($student->id, collect()),
                    $gradesByStudent->get($student->id, collect()),
                    $academicYearsById,
                    (int) ($achievementsCountByStudent[$student->id] ?? 0),
                    $classroomId !== null ? ($electiveSubjectIdsByClassroom[$classroomId] ?? []) : [],
                );

                $scoredRows[] = [
                    'student' => $student,
                    'classroom_id' => $classroomId,
                    'metrics' => $metrics,
                ];
            }

            // Deterministic ranking: overall_average DESC -> supporting_average DESC -> verified_achievement_count DESC -> nis ASC -> student_id ASC
            usort($scoredRows, function (array $a, array $b): int {
                $avgA = $a['metrics']['overall_average'];
                $avgB = $b['metrics']['overall_average'];

                if (($avgA === null) !== ($avgB === null)) {
                    return $avgA === null ? 1 : -1;
                }
                if ($avgA !== null && $avgB !== null && abs($avgA - $avgB) > 0.00001) {
                    return $avgB <=> $avgA;
                }

                $supA = $a['metrics']['supporting_average'] ?? -1.0;
                $supB = $b['metrics']['supporting_average'] ?? -1.0;
                if (abs($supA - $supB) > 0.00001) {
                    return $supB <=> $supA;
                }

                $achA = $a['metrics']['verified_achievement_count'];
                $achB = $b['metrics']['verified_achievement_count'];
                if ($achA !== $achB) {
                    return $achB <=> $achA;
                }

                $nisCmp = strcmp((string) ($a['student']->nis ?? ''), (string) ($b['student']->nis ?? ''));
                if ($nisCmp !== 0) {
                    return $nisCmp;
                }

                return $a['student']->id <=> $b['student']->id;
            });

            // Remove rankings for students no longer in active Grade XII cohort
            if ($studentIds !== []) {
                SnbpEligibilityRanking::query()
                    ->where('batch_id', $batch->id)
                    ->whereNotIn('student_id', $studentIds)
                    ->delete();
            } else {
                SnbpEligibilityRanking::query()->where('batch_id', $batch->id)->delete();
            }

            $eligibleAssigned = 0;
            foreach ($scoredRows as $index => $row) {
                $rankPosition = $index + 1;
                /** @var Student $student */
                $student = $row['student'];
                $metrics = $row['metrics'];
                /** @var SnbpEligibilityRanking|null $existing */
                $existing = $existingByStudent->get($student->id);

                if ($existing && $existing->eligibility_status === SnbpEligibilityRanking::STATUS_OPTED_OUT) {
                    $eligibilityStatus = SnbpEligibilityRanking::STATUS_OPTED_OUT;
                } elseif ($metrics['overall_average'] === null) {
                    $eligibilityStatus = SnbpEligibilityRanking::STATUS_NOT_ELIGIBLE;
                } elseif ($eligibleAssigned < $eligibleQuotaCount) {
                    $eligibilityStatus = SnbpEligibilityRanking::STATUS_ELIGIBLE;
                    $eligibleAssigned++;
                } else {
                    $eligibilityStatus = SnbpEligibilityRanking::STATUS_RESERVE;
                }

                SnbpEligibilityRanking::updateOrCreate(
                    [
                        'batch_id' => $batch->id,
                        'student_id' => $student->id,
                    ],
                    [
                        'classroom_id' => $row['classroom_id'],
                        'rank_position' => $rankPosition,
                        'semesters_count' => $metrics['semesters_count'],
                        'semester_averages' => $metrics['semester_averages'],
                        'overall_average' => $metrics['overall_average'],
                        'supporting_average' => $metrics['supporting_average'],
                        'verified_achievement_count' => $metrics['verified_achievement_count'],
                        'is_complete_semesters' => $metrics['is_complete_semesters'],
                        'eligibility_status' => $eligibilityStatus,
                    ]
                );
            }

            $batch->update([
                'total_grade12_students' => $totalStudents,
                'eligible_quota_count' => $eligibleQuotaCount,
            ]);

            $this->audit($actor, 'snbp_batch.generated', $batch, [
                'school_year_id' => $schoolYear->id,
                'accreditation_grade' => $grade,
                'quota_percent' => $quotaPercent,
                'total_grade12_students' => $totalStudents,
                'eligible_quota_count' => $eligibleQuotaCount,
            ]);

            return $batch->fresh(['schoolYear:id,name', 'creator:id,name', 'submitter:id,name', 'approver:id,name', 'publisher:id,name', 'rankings.student.user:id,name', 'rankings.classroom:id,name', 'rankings.optOutRecorder:id,name']);
        });
    }

    /**
     * Record an official SNBP opt-out and atomically promote the highest-ranked reserve student
     * when an eligible seat is freed.
     *
     * @return array{opted_out: SnbpEligibilityRanking, promoted: ?SnbpEligibilityRanking}
     */
    public function recordOptOut(SnbpEligibilityRanking $ranking, User $actor, string $reason): array
    {
        if (! $this->canRecordOptOut($actor)) {
            throw new AuthorizationException(__('Anda tidak berwenang mencatat pengunduran diri (opt-out) SNBP siswa.'));
        }

        $cleanReason = trim($reason);
        if ($cleanReason === '') {
            throw ValidationException::withMessages([
                'reason' => __('Alasan pengunduran diri (opt-out) SNBP wajib diisi.'),
            ]);
        }

        return DB::transaction(function () use ($ranking, $actor, $cleanReason) {
            SnbpEligibilityBatch::query()
                ->lockForUpdate()
                ->findOrFail($ranking->batch_id);

            /** @var SnbpEligibilityRanking $locked */
            $locked = SnbpEligibilityRanking::query()
                ->lockForUpdate()
                ->with(['batch', 'student.user', 'student.parent'])
                ->findOrFail($ranking->id);

            if ($locked->eligibility_status === SnbpEligibilityRanking::STATUS_OPTED_OUT) {
                throw ValidationException::withMessages([
                    'eligibility_status' => __('Siswa ini sudah tercatat mengundurkan diri (opt-out) dari jalur SNBP.'),
                ]);
            }

            if ($locked->pdss_synced_at !== null) {
                throw ValidationException::withMessages([
                    'pdss_synced_at' => __('Siswa yang datanya sudah difinalisasi pada PDSS tidak dapat mengajukan opt-out otomatis tanpa pencabutan sinkronisasi PDSS oleh Waka Kurikulum.'),
                ]);
            }

            $wasEligible = $locked->eligibility_status === SnbpEligibilityRanking::STATUS_ELIGIBLE;

            $locked->update([
                'eligibility_status' => SnbpEligibilityRanking::STATUS_OPTED_OUT,
                'opt_out_reason' => $cleanReason,
                'opt_out_recorded_by' => $actor->id,
                'opt_out_at' => now(),
            ]);

            $promoted = null;
            if ($wasEligible) {
                /** @var SnbpEligibilityRanking|null $nextReserve */
                $nextReserve = SnbpEligibilityRanking::query()
                    ->where('batch_id', $locked->batch_id)
                    ->where('eligibility_status', SnbpEligibilityRanking::STATUS_RESERVE)
                    ->whereNotNull('overall_average')
                    ->orderBy('rank_position')
                    ->lockForUpdate()
                    ->first();

                if ($nextReserve) {
                    $nextReserve->update([
                        'eligibility_status' => SnbpEligibilityRanking::STATUS_ELIGIBLE,
                        'promoted_from_reserve_at' => now(),
                    ]);
                    $promoted = $nextReserve->load(['student.user', 'student.parent', 'classroom', 'optOutRecorder']);

                    $this->audit($actor, 'snbp_ranking.promoted_from_reserve', $promoted, [
                        'batch_id' => $locked->batch_id,
                        'student_id' => $promoted->student_id,
                        'rank_position' => $promoted->rank_position,
                        'replaced_student_id' => $locked->student_id,
                    ]);
                }
            }

            $this->audit($actor, 'snbp_ranking.opted_out', $locked, [
                'batch_id' => $locked->batch_id,
                'student_id' => $locked->student_id,
                'was_eligible' => $wasEligible,
                'promoted_student_id' => $promoted?->student_id,
                'reason' => $cleanReason,
            ]);

            // Notify opted-out student & promoted student (plus parents) when batch is approved/published
            if (in_array($locked->batch?->status, [SnbpEligibilityBatch::STATUS_APPROVED, SnbpEligibilityBatch::STATUS_PUBLISHED], true)) {
                $this->notifyRankingFamily($locked, SnbpEligibilityNotification::EVENT_OPTED_OUT);
                if ($promoted) {
                    $this->notifyRankingFamily($promoted, SnbpEligibilityNotification::EVENT_PROMOTED);
                }
            }

            return [
                'opted_out' => $locked->fresh(['student.user:id,name', 'classroom:id,name', 'optOutRecorder:id,name']),
                'promoted' => $promoted?->fresh(['student.user:id,name', 'classroom:id,name', 'optOutRecorder:id,name']),
            ];
        });
    }

    public function markPdssSynced(SnbpEligibilityRanking $ranking, User $actor): SnbpEligibilityRanking
    {
        if (! $this->canManageSnbp($actor)) {
            throw new AuthorizationException(__('Anda tidak berwenang menandai sinkronisasi PDSS.'));
        }

        if ($ranking->eligibility_status !== SnbpEligibilityRanking::STATUS_ELIGIBLE) {
            throw ValidationException::withMessages([
                'eligibility_status' => __('Hanya siswa berstatus eligible yang dapat ditandai tersinkron ke PDSS.'),
            ]);
        }

        $ranking->update(['pdss_synced_at' => now()]);

        $this->audit($actor, 'snbp_ranking.pdss_synced', $ranking, [
            'batch_id' => $ranking->batch_id,
            'student_id' => $ranking->student_id,
        ]);

        return $ranking->fresh(['student.user:id,name', 'classroom:id,name', 'optOutRecorder:id,name']);
    }

    /**
     * Submit SNBP Eligibility Batch to Kepala Sekolah through unified `WorkflowService`.
     */
    public function submitForApproval(SnbpEligibilityBatch $batch, User $requester, ?string $notes = null): WorkflowRequest
    {
        if (! $this->canManageSnbp($requester)) {
            throw new AuthorizationException(__('Hanya Waka Kurikulum atau Pengelola SNBP yang berwenang mengajukan pengesahan daftar eligible SNBP.'));
        }

        if (! $batch->canRecalculate()) {
            throw ValidationException::withMessages([
                'status' => __('Hanya batch SNBP berstatus draf, revisi, atau ditolak yang dapat diajukan ke Kepala Sekolah.'),
            ]);
        }

        if (! $batch->rankings()->exists()) {
            throw ValidationException::withMessages([
                'rankings' => __('Batch SNBP belum memiliki data pemeringkatan siswa kelas XII.'),
            ]);
        }

        return DB::transaction(function () use ($batch, $requester, $notes) {
            $this->ensureWorkflowDefinition();

            $existingRevisionRequest = $batch->workflowRequests()
                ->where('status', 'revision')
                ->latest('id')
                ->first();

            $batch->update([
                'submitted_by' => $requester->id,
                'submitted_at' => now(),
                'notes' => $notes !== null ? trim($notes) : $batch->notes,
            ]);

            if ($existingRevisionRequest) {
                $this->workflowService->resubmit($existingRevisionRequest, $requester, $notes ?? $batch->notes);
                $workflowRequest = $existingRevisionRequest->fresh();
            } else {
                $workflowRequest = $this->workflowService->initiate(
                    self::WORKFLOW_CODE,
                    $requester,
                    $batch,
                    $notes ?? $batch->notes,
                );
            }

            $batch->update(['workflow_request_id' => $workflowRequest->id]);

            $this->audit($requester, 'snbp_batch.submitted', $batch, [
                'workflow_request_id' => $workflowRequest->id,
            ]);

            return $workflowRequest;
        });
    }

    /**
     * Kepala Sekolah approves the SNBP eligibility batch (strict maker-checker).
     */
    public function approveBatch(SnbpEligibilityBatch $batch, User $approver, ?string $remarks = null): SnbpEligibilityBatch
    {
        if (! $this->canApproveSnbp($approver)) {
            throw new AuthorizationException(__('Hanya Kepala Sekolah yang berwenang mengesahkan daftar eligible SNBP.'));
        }

        if ($batch->submitted_by !== null && (int) $batch->submitted_by === (int) $approver->id) {
            throw new AuthorizationException(__('Pengaju batch SNBP tidak dapat mengesahkan pengajuannya sendiri.'));
        }

        if ($batch->status !== SnbpEligibilityBatch::STATUS_PENDING) {
            throw ValidationException::withMessages([
                'status' => __('Batch SNBP harus berstatus menunggu pengesahan (pending) sebelum dapat disahkan.'),
            ]);
        }

        return DB::transaction(function () use ($batch, $approver, $remarks) {
            $activeWorkflow = $batch->workflowRequests()
                ->whereIn('status', ['pending', 'in_review'])
                ->latest('id')
                ->first();

            if ($activeWorkflow) {
                $this->workflowService->approve($activeWorkflow, $approver, $remarks);
            } else {
                $this->onWorkflowApproved($batch, $approver);
            }

            return $batch->fresh(['schoolYear:id,name', 'creator:id,name', 'submitter:id,name', 'approver:id,name', 'publisher:id,name']);
        });
    }

    /**
     * Callback invoked by `WorkflowService::approve()` when `snbp_eligibility_approval` completes.
     */
    public function onWorkflowApproved(SnbpEligibilityBatch $batch, User $approver): void
    {
        $batch->update([
            'status' => SnbpEligibilityBatch::STATUS_APPROVED,
            'approved_by' => $approver->id,
            'approved_at' => now(),
        ]);

        $this->audit($approver, 'snbp_batch.approved', $batch, [
            'school_year_id' => $batch->school_year_id,
        ]);
    }

    /**
     * Publish an approved batch so Grade XII students and their parents can view
     * their own eligibility status privately (without exposing other students' grades).
     */
    public function publishBatch(SnbpEligibilityBatch $batch, User $actor): SnbpEligibilityBatch
    {
        if (! $this->canManageSnbp($actor) && ! $this->canApproveSnbp($actor)) {
            throw new AuthorizationException(__('Anda tidak berwenang mengumumkan daftar eligible SNBP.'));
        }

        if ($batch->status === SnbpEligibilityBatch::STATUS_PUBLISHED) {
            return $batch;
        }

        if ($batch->status !== SnbpEligibilityBatch::STATUS_APPROVED) {
            throw ValidationException::withMessages([
                'status' => __('Daftar eligible SNBP wajib disahkan oleh Kepala Sekolah sebelum diumumkan ke siswa dan orang tua.'),
            ]);
        }

        return DB::transaction(function () use ($batch, $actor) {
            $batch->update([
                'status' => SnbpEligibilityBatch::STATUS_PUBLISHED,
                'published_by' => $actor->id,
                'published_at' => now(),
            ]);

            $rankings = $batch->rankings()
                ->with(['student.user', 'student.parent', 'batch.schoolYear'])
                ->get();

            foreach ($rankings as $ranking) {
                $this->notifyRankingFamily($ranking, SnbpEligibilityNotification::EVENT_PUBLISHED);
            }

            $this->audit($actor, 'snbp_batch.published', $batch, [
                'notified_students' => $rankings->count(),
            ]);

            return $batch->fresh(['schoolYear:id,name', 'creator:id,name', 'submitter:id,name', 'approver:id,name', 'publisher:id,name']);
        });
    }

    // ─────────────────────────────────────────────────────────────────────
    // Pemetaan PTN / UTBK–SNBT / Jalur YBWSA–UNISSULA Kelas XII
    // ─────────────────────────────────────────────────────────────────────

    /**
     * @param  array<string, mixed>  $data
     */
    public function upsertUniversityPlan(User $actor, Student $student, array $data): StudentUniversityPlan
    {
        $student->loadMissing('classroom');
        $isOwnStudent = (int) $student->user_id === (int) $actor->id;
        $isCounselor = $this->canCounselUniversityPlan($actor, $student);

        if (! $isOwnStudent && ! $isCounselor) {
            throw new AuthorizationException(__('Anda tidak berwenang memperbarui pemetaan studi lanjut untuk siswa ini.'));
        }

        $schoolYearId = isset($data['school_year_id'])
            ? (int) $data['school_year_id']
            : ($student->classroom?->school_year_id ?? SchoolYear::active()?->id);

        if (! $schoolYearId) {
            throw ValidationException::withMessages([
                'school_year_id' => __('Tahun ajaran aktif tidak ditemukan.'),
            ]);
        }

        $existing = StudentUniversityPlan::query()
            ->where('school_year_id', $schoolYearId)
            ->where('student_id', $student->id)
            ->first();

        $admissionStatus = (string) ($data['admission_status'] ?? ($existing?->admission_status ?? StudentUniversityPlan::ADMISSION_PLANNING));
        $acceptedUniversity = isset($data['accepted_university']) && trim((string) $data['accepted_university']) !== ''
            ? trim((string) $data['accepted_university'])
            : null;
        $acceptedMajor = isset($data['accepted_major']) && trim((string) $data['accepted_major']) !== ''
            ? trim((string) $data['accepted_major'])
            : null;

        if (! $isCounselor) {
            $alreadyVerifiedAccepted = $existing && $existing->admission_status === StudentUniversityPlan::ADMISSION_ACCEPTED;

            if ($alreadyVerifiedAccepted) {
                $attemptedDifferentStatus = isset($data['admission_status']) && $admissionStatus !== StudentUniversityPlan::ADMISSION_ACCEPTED;
                $attemptedDifferentUni = $acceptedUniversity !== null && $acceptedUniversity !== (string) $existing->accepted_university;
                $attemptedDifferentMajor = $acceptedMajor !== null && $acceptedMajor !== (string) ($existing->accepted_major ?? '');

                if ($attemptedDifferentStatus || $attemptedDifferentUni || $attemptedDifferentMajor) {
                    throw ValidationException::withMessages([
                        'admission_status' => __('Data kelulusan PTN yang telah diverifikasi Guru BK hanya dapat diubah oleh Guru BK atau Waka Kurikulum.'),
                    ]);
                }

                $admissionStatus = $existing->admission_status;
                $acceptedUniversity = $existing->accepted_university;
                $acceptedMajor = $existing->accepted_major;
            } elseif ($admissionStatus === StudentUniversityPlan::ADMISSION_ACCEPTED || $acceptedUniversity !== null || $acceptedMajor !== null) {
                throw ValidationException::withMessages([
                    'admission_status' => __('Status kelulusan diterima di perguruan tinggi hanya dapat ditetapkan setelah verifikasi Guru BK atau Waka Kurikulum.'),
                ]);
            }
        }

        if ($admissionStatus === StudentUniversityPlan::ADMISSION_ACCEPTED && $acceptedUniversity === null) {
            throw ValidationException::withMessages([
                'accepted_university' => __('Nama perguruan tinggi / instansi tujuan wajib diisi ketika status penerimaan adalah diterima.'),
            ]);
        }

        $payload = [
            'pathway' => (string) $data['pathway'],
            'first_choice_university' => trim((string) $data['first_choice_university']),
            'first_choice_major' => trim((string) $data['first_choice_major']),
            'second_choice_university' => isset($data['second_choice_university']) && trim((string) $data['second_choice_university']) !== ''
                ? trim((string) $data['second_choice_university'])
                : null,
            'second_choice_major' => isset($data['second_choice_major']) && trim((string) $data['second_choice_major']) !== ''
                ? trim((string) $data['second_choice_major'])
                : null,
            'latest_tryout_score' => array_key_exists('latest_tryout_score', $data) && $data['latest_tryout_score'] !== null && $data['latest_tryout_score'] !== ''
                ? round((float) $data['latest_tryout_score'], 2)
                : null,
            'admission_status' => $admissionStatus,
            'accepted_university' => $acceptedUniversity,
            'accepted_major' => $acceptedMajor,
            'updated_by' => $actor->id,
        ];

        // Counselor notes may only be modified by counselors/mentors, never overwritten by students
        if ($isCounselor && array_key_exists('counselor_notes', $data)) {
            $payload['counselor_notes'] = $data['counselor_notes'] !== null && trim((string) $data['counselor_notes']) !== ''
                ? trim((string) $data['counselor_notes'])
                : null;
        } elseif ($existing) {
            $payload['counselor_notes'] = $existing->counselor_notes;
        }

        $plan = StudentUniversityPlan::updateOrCreate(
            [
                'school_year_id' => $schoolYearId,
                'student_id' => $student->id,
            ],
            $payload
        );

        $this->audit($actor, 'university_plan.saved', $plan, [
            'student_id' => $student->id,
            'pathway' => $plan->pathway,
            'admission_status' => $plan->admission_status,
            'accepted_university' => $plan->accepted_university,
        ]);

        return $plan->fresh(['student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name', 'updater:id,name']);
    }

    /**
     * Aggregate Grade XII university plan statistics (including YBWSA-UNISSULA pathway tracking).
     *
     * @return array<string, mixed>
     */
    public function getUniversityPlanAnalytics(SchoolYear $schoolYear): array
    {
        $plans = StudentUniversityPlan::query()
            ->where('school_year_id', $schoolYear->id)
            ->get();

        $byPathway = [];
        foreach (StudentUniversityPlan::PATHWAYS as $pathway) {
            $byPathway[$pathway] = $plans->where('pathway', $pathway)->count();
        }

        $byStatus = [];
        foreach (StudentUniversityPlan::ADMISSION_STATUSES as $status) {
            $byStatus[$status] = $plans->where('admission_status', $status)->count();
        }

        $tryoutScores = $plans->pluck('latest_tryout_score')->filter(fn ($v) => $v !== null);

        $topUniversities = $plans
            ->groupBy(fn (StudentUniversityPlan $p) => mb_strtolower(trim($p->first_choice_university)))
            ->map(function (Collection $group) {
                /** @var StudentUniversityPlan $first */
                $first = $group->first();

                return [
                    'university' => $first->first_choice_university,
                    'applicants_count' => $group->count(),
                    'accepted_count' => $group->where('admission_status', StudentUniversityPlan::ADMISSION_ACCEPTED)->count(),
                ];
            })
            ->sortByDesc('applicants_count')
            ->take(10)
            ->values()
            ->all();

        $unissulaInterested = $plans->filter(function (StudentUniversityPlan $p): bool {
            if ($p->pathway === StudentUniversityPlan::PATHWAY_YBWSA_UNISSULA) {
                return true;
            }
            $haystack = mb_strtolower($p->first_choice_university.' '.($p->second_choice_university ?? '').' '.($p->accepted_university ?? ''));

            return str_contains($haystack, 'unissula') || str_contains($haystack, 'sultan agung');
        });

        return [
            'school_year_id' => $schoolYear->id,
            'school_year_name' => $schoolYear->name,
            'total_plans' => $plans->count(),
            'accepted_count' => $byStatus[StudentUniversityPlan::ADMISSION_ACCEPTED] ?? 0,
            'ybwsa_unissula_count' => $unissulaInterested->count(),
            'ybwsa_unissula_accepted_count' => $unissulaInterested->where('admission_status', StudentUniversityPlan::ADMISSION_ACCEPTED)->count(),
            'average_tryout_score' => $tryoutScores->isNotEmpty() ? round((float) $tryoutScores->avg(), 2) : null,
            'by_pathway' => $byPathway,
            'by_admission_status' => $byStatus,
            'top_universities' => $topUniversities,
        ];
    }

    /**
     * Collect Grade XII students identically to `GraduationService::collectGrade12Candidates`.
     *
     * @return list<array{student: Student, classroom_id: ?int}>
     */
    private function collectGrade12Candidates(SchoolYear $schoolYear): array
    {
        $byStudentId = [];

        $enrollments = ClassEnrollment::query()
            ->where('school_year_id', $schoolYear->id)
            ->where('status', ClassEnrollment::STATUS_ACTIVE)
            ->with(['student.user:id,name', 'classroom:id,name,grade_level,school_year_id,academic_year'])
            ->get();

        foreach ($enrollments as $enrollment) {
            $student = $enrollment->student;
            $classroom = $enrollment->classroom;
            if (! $student || ! $classroom || ! $this->isGrade12Classroom($classroom)) {
                continue;
            }
            $byStudentId[$student->id] = [
                'student' => $student,
                'classroom_id' => $classroom->id,
            ];
        }

        $grade12Classrooms = Classroom::query()
            ->where(function ($q) use ($schoolYear) {
                $q->where('school_year_id', $schoolYear->id)
                    ->orWhere('academic_year', $schoolYear->name);
            })
            ->get()
            ->filter(fn (Classroom $c) => $this->isGrade12Classroom($c));

        if ($grade12Classrooms->isNotEmpty()) {
            $fallbackStudents = Student::query()
                ->with('user:id,name')
                ->whereIn('classroom_id', $grade12Classrooms->pluck('id'))
                ->where('status', 'active')
                ->get();

            foreach ($fallbackStudents as $student) {
                if (! isset($byStudentId[$student->id])) {
                    $byStudentId[$student->id] = [
                        'student' => $student,
                        'classroom_id' => $student->classroom_id,
                    ];
                }
            }
        }

        return array_values($byStudentId);
    }

    private function isGrade12Classroom(Classroom $classroom): bool
    {
        $level = strtoupper(trim((string) $classroom->grade_level));
        if (in_array($level, ['XII', '12'], true)) {
            return true;
        }

        $name = strtoupper(trim((string) $classroom->name));

        return str_starts_with($name, 'XII') || str_starts_with($name, '12');
    }

    /**
     * Compute real semester 1-5 averages without fabricating missing semesters.
     *
     * @param  Collection<int, ReportCard>  $reportCards
     * @param  Collection<int, Grade>  $grades
     * @param  Collection<int, AcademicYear>  $academicYearsById
     * @param  list<int>  $electiveSubjectIds
     * @return array{semesters_count: int, semester_averages: list<array{academic_year_id: int, label: string, average: float}>, overall_average: ?float, supporting_average: ?float, verified_achievement_count: int, is_complete_semesters: bool}
     */
    private function computeStudentSnbpMetrics(
        Student $student,
        Collection $reportCards,
        Collection $grades,
        Collection $academicYearsById,
        int $verifiedAchievementCount,
        array $electiveSubjectIds = [],
    ): array {
        $perAcademicYear = [];

        // Prefer ReportCard.average_score when present
        foreach ($reportCards as $rc) {
            if ($rc->academic_year_id === null || $rc->average_score === null) {
                continue;
            }
            $perAcademicYear[(int) $rc->academic_year_id] = round((float) $rc->average_score, 3);
        }

        // Fill remaining semesters from real Grade rows if ReportCard is not yet generated for that semester
        foreach ($grades->groupBy('academic_year_id') as $ayId => $ayGrades) {
            $intAyId = (int) $ayId;
            if ($intAyId <= 0 || array_key_exists($intAyId, $perAcademicYear)) {
                continue;
            }
            if ($ayGrades->isNotEmpty()) {
                $perAcademicYear[$intAyId] = round((float) $ayGrades->avg('score'), 3);
            }
        }

        // Sort semesters chronologically using AcademicYear ordering and cap at 5 semesters (Smt 1-5)
        $orderedSemesters = [];
        foreach ($academicYearsById as $ayId => $ay) {
            if (! array_key_exists($ayId, $perAcademicYear)) {
                continue;
            }
            $orderedSemesters[] = [
                'academic_year_id' => $ayId,
                'label' => trim($ay->year.' '.$ay->semester),
                'average' => $perAcademicYear[$ayId],
            ];
            if (count($orderedSemesters) >= 5) {
                break;
            }
        }

        // Include any academic_year_id not found in ordered list (defensive fallback)
        if (count($orderedSemesters) < 5) {
            $includedIds = array_column($orderedSemesters, 'academic_year_id');
            ksort($perAcademicYear);
            foreach ($perAcademicYear as $ayId => $avg) {
                if (in_array($ayId, $includedIds, true)) {
                    continue;
                }
                $orderedSemesters[] = [
                    'academic_year_id' => $ayId,
                    'label' => "Semester #{$ayId}",
                    'average' => $avg,
                ];
                if (count($orderedSemesters) >= 5) {
                    break;
                }
            }
        }

        $semestersCount = count($orderedSemesters);
        $overallAverage = $semestersCount > 0
            ? round(array_sum(array_column($orderedSemesters, 'average')) / $semestersCount, 3)
            : null;

        // Supporting subjects average (aligned with ERaporService Kurikulum Merdeka elective/pilihan logic)
        $includedSemesterIds = array_column($orderedSemesters, 'academic_year_id');
        $supportingGrades = $grades->filter(function (Grade $g) use ($includedSemesterIds, $electiveSubjectIds): bool {
            $inWindow = $includedSemesterIds === [] || in_array((int) $g->academic_year_id, $includedSemesterIds, true);
            if (! $inWindow || ! $g->subject) {
                return false;
            }

            $category = strtolower(trim((string) ($g->subject->category ?? '')));
            $displayGroup = strtolower(trim((string) ($g->subject->display_group ?? '')));

            return in_array((int) $g->subject_id, $electiveSubjectIds, true)
                || $category === Subject::CATEGORY_PILIHAN
                || $category === 'kejuruan'
                || str_contains($displayGroup, 'pilihan');
        });

        $supportingAverage = $supportingGrades->isNotEmpty()
            ? round((float) $supportingGrades->avg('score'), 3)
            : null;

        return [
            'semesters_count' => $semestersCount,
            'semester_averages' => $orderedSemesters,
            'overall_average' => $overallAverage,
            'supporting_average' => $supportingAverage,
            'verified_achievement_count' => $verifiedAchievementCount,
            'is_complete_semesters' => $semestersCount >= 5,
        ];
    }

    private function notifyRankingFamily(SnbpEligibilityRanking $ranking, string $event): void
    {
        $ranking->loadMissing(['student.user', 'student.parent', 'batch.schoolYear']);
        $notification = new SnbpEligibilityNotification($ranking, $event);

        if ($ranking->student?->user) {
            $ranking->student->user->notify($notification);
        }
        if ($ranking->student?->parent) {
            $ranking->student->parent->notify($notification);
        }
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
