<?php

namespace App\Http\Controllers\Api\v1;

use App\Exports\SnbpPdssExport;
use App\Http\Controllers\Controller;
use App\Models\SchoolYear;
use App\Models\SnbpEligibilityBatch;
use App\Models\SnbpEligibilityRanking;
use App\Models\Student;
use App\Models\StudentUniversityPlan;
use App\Services\Academic\SnbpEligibilityService;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SnbpAndUniversityApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected SnbpEligibilityService $snbpService,
    ) {}

    // ─────────────────────────────────────────────────────────────────────
    // Staff / Kurikulum / BK / Kepsek — SNBP Eligible Batch & PDSS
    // ─────────────────────────────────────────────────────────────────────

    public function batchShow(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'eligibility_status' => ['nullable', Rule::in(SnbpEligibilityRanking::STATUSES)],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
        ]);

        $schoolYear = $this->resolveSchoolYear($validated['school_year_id'] ?? null);
        $actor = $request->user();

        $permissions = [
            'can_manage_snbp' => $this->snbpService->canManageSnbp($actor),
            'can_approve_snbp' => $this->snbpService->canApproveSnbp($actor),
            'can_record_opt_out' => $this->snbpService->canRecordOptOut($actor),
            'can_counsel_university_plan' => $this->snbpService->canCounselUniversityPlan($actor),
        ];

        if (! $schoolYear) {
            return $this->successResponse([
                'school_year' => null,
                'permissions' => $permissions,
                'batch' => null,
                'summary' => null,
                'rankings' => [],
            ], __('Tahun ajaran aktif belum tersedia.'));
        }

        $batch = SnbpEligibilityBatch::query()
            ->with(['schoolYear:id,name', 'creator:id,name', 'submitter:id,name', 'approver:id,name', 'publisher:id,name'])
            ->where('school_year_id', $schoolYear->id)
            ->first();

        if (! $batch) {
            return $this->successResponse([
                'school_year' => [
                    'id' => $schoolYear->id,
                    'name' => $schoolYear->name,
                ],
                'permissions' => $permissions,
                'batch' => null,
                'summary' => null,
                'rankings' => [],
            ], __('Batch pemeringkatan SNBP untuk tahun ajaran ini belum dibuat.'));
        }

        if ($batch->status !== SnbpEligibilityBatch::STATUS_PUBLISHED && ! $this->snbpService->canViewUnpublishedBatch($actor)) {
            return $this->successResponse([
                'school_year' => [
                    'id' => $schoolYear->id,
                    'name' => $schoolYear->name,
                ],
                'permissions' => $permissions,
                'batch' => $this->formatBatch($batch),
                'summary' => null,
                'rankings' => [],
            ], __('Pemeringkatan SNBP masih dalam proses verifikasi internal dan belum diumumkan.'));
        }

        $allowedStudentIds = $this->snbpService->accessibleStudentIdsForAdvisor($actor);
        if ($allowedStudentIds === []) {
            return $this->successResponse([
                'school_year' => [
                    'id' => $schoolYear->id,
                    'name' => $schoolYear->name,
                ],
                'permissions' => $permissions,
                'batch' => $this->formatBatch($batch),
                'summary' => null,
                'rankings' => [],
            ], __('Data pemeringkatan SNBP terbatas untuk siswa kelas perwalian atau bimbingan Anda.'));
        }

        $allRankings = SnbpEligibilityRanking::query()
            ->with(['student.user:id,name', 'classroom:id,name', 'optOutRecorder:id,name'])
            ->where('batch_id', $batch->id)
            ->when($allowedStudentIds !== null, fn ($q) => $q->whereIn('student_id', $allowedStudentIds))
            ->orderBy('rank_position')
            ->get();

        $filtered = $allRankings
            ->when(isset($validated['eligibility_status']), fn ($c) => $c->where('eligibility_status', $validated['eligibility_status']))
            ->when(isset($validated['classroom_id']), fn ($c) => $c->where('classroom_id', (int) $validated['classroom_id']))
            ->values();

        return $this->successResponse([
            'school_year' => [
                'id' => $schoolYear->id,
                'name' => $schoolYear->name,
            ],
            'permissions' => $permissions,
            'batch' => $this->formatBatch($batch),
            'summary' => [
                'total_students' => $allRankings->count(),
                'eligible_count' => $allRankings->where('eligibility_status', SnbpEligibilityRanking::STATUS_ELIGIBLE)->count(),
                'reserve_count' => $allRankings->where('eligibility_status', SnbpEligibilityRanking::STATUS_RESERVE)->count(),
                'opted_out_count' => $allRankings->where('eligibility_status', SnbpEligibilityRanking::STATUS_OPTED_OUT)->count(),
                'not_eligible_count' => $allRankings->where('eligibility_status', SnbpEligibilityRanking::STATUS_NOT_ELIGIBLE)->count(),
                'incomplete_semesters_count' => $allRankings->where('is_complete_semesters', false)->count(),
                'pdss_synced_count' => $allRankings->whereNotNull('pdss_synced_at')->count(),
            ],
            'rankings' => $filtered->map(fn (SnbpEligibilityRanking $r) => $this->formatRanking($r))->values(),
        ], __('Data pemeringkatan SNBP berhasil diambil.'));
    }

    public function batchGenerate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'accreditation_grade' => ['nullable', Rule::in(array_keys(SnbpEligibilityBatch::ACCREDITATION_QUOTAS))],
            'quota_percent' => ['nullable', 'integer', 'between:1,100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $schoolYear = $this->resolveSchoolYear($validated['school_year_id'] ?? null);
        if (! $schoolYear) {
            return $this->errorResponse(__('Tahun ajaran aktif tidak ditemukan.'), 422);
        }

        try {
            $batch = $this->snbpService->generateOrRecalculateBatch($schoolYear, $request->user(), $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse([
            'batch' => $this->formatBatch($batch),
            'rankings' => $batch->rankings->map(fn (SnbpEligibilityRanking $r) => $this->formatRanking($r))->values(),
        ], __('Pemeringkatan siswa eligible SNBP berhasil dihitung.'), 201);
    }

    public function batchSubmit(Request $request, string $batch): JsonResponse
    {
        $model = $this->resolveBatch($batch);
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $workflowRequest = $this->snbpService->submitForApproval($model, $request->user(), $validated['notes'] ?? null);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        $model->refresh()->load(['schoolYear:id,name', 'creator:id,name', 'submitter:id,name', 'approver:id,name', 'publisher:id,name']);

        return $this->successResponse([
            'batch' => $this->formatBatch($model),
            'workflow_request_id' => $workflowRequest->id,
        ], __('Daftar eligible SNBP berhasil diajukan ke Kepala Sekolah untuk pengesahan.'));
    }

    public function batchApprove(Request $request, string $batch): JsonResponse
    {
        $model = $this->resolveBatch($batch);
        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $approved = $this->snbpService->approveBatch($model, $request->user(), $validated['remarks'] ?? null);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatBatch($approved), __('Daftar eligible SNBP berhasil disahkan oleh Kepala Sekolah.'));
    }

    public function batchPublish(Request $request, string $batch): JsonResponse
    {
        $model = $this->resolveBatch($batch);

        try {
            $published = $this->snbpService->publishBatch($model, $request->user());
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatBatch($published), __('Status eligibilitas SNBP berhasil diumumkan ke siswa kelas XII dan orang tua.'));
    }

    public function rankingOptOut(Request $request, string $ranking): JsonResponse
    {
        $model = $this->resolveRanking($ranking);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $result = $this->snbpService->recordOptOut($model, $request->user(), $validated['reason']);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse([
            'opted_out' => $this->formatRanking($result['opted_out']),
            'promoted' => $result['promoted'] ? $this->formatRanking($result['promoted']) : null,
        ], __('Pengunduran diri (opt-out) SNBP berhasil dicatat.'));
    }

    public function rankingPdssSync(Request $request, string $ranking): JsonResponse
    {
        $model = $this->resolveRanking($ranking);

        try {
            $updated = $this->snbpService->markPdssSynced($model, $request->user());
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatRanking($updated), __('Status sinkronisasi PDSS berhasil dicatat.'));
    }

    public function batchExportPdss(Request $request, string $batch): BinaryFileResponse|JsonResponse
    {
        if (! $this->snbpService->canManageSnbp($request->user()) && ! $this->snbpService->canApproveSnbp($request->user())) {
            return $this->errorResponse(__('Anda tidak berwenang mengekspor daftar PDSS SNBP.'), 403);
        }

        $model = $this->resolveBatch($batch);
        $model->loadMissing('schoolYear');
        $onlyEligible = $request->boolean('only_eligible', true);
        $safeYear = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) ($model->schoolYear?->name ?? $model->id));

        return Excel::download(
            new SnbpPdssExport($model, $onlyEligible),
            "pdss-snbp-{$safeYear}.xlsx",
        );
    }

    // ─────────────────────────────────────────────────────────────────────
    // Staff / BK / Guru Wali — Pemetaan PTN / UTBK–SNBT / YBWSA–UNISSULA
    // ─────────────────────────────────────────────────────────────────────

    public function universityPlansIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'pathway' => ['nullable', Rule::in(StudentUniversityPlan::PATHWAYS)],
            'admission_status' => ['nullable', Rule::in(StudentUniversityPlan::ADMISSION_STATUSES)],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
        ]);

        $schoolYear = $this->resolveSchoolYear($validated['school_year_id'] ?? null);
        if (! $schoolYear) {
            return $this->successResponse([
                'analytics' => null,
                'plans' => [],
            ], __('Tahun ajaran aktif belum tersedia.'));
        }

        $actor = $request->user();
        $allowedStudentIds = $this->snbpService->accessibleStudentIdsForAdvisor($actor);
        if ($allowedStudentIds === []) {
            return $this->successResponse([
                'analytics' => null,
                'plans' => [],
            ], __('Data pemetaan studi lanjut terbatas untuk siswa kelas perwalian atau bimbingan Anda.'));
        }

        $plans = StudentUniversityPlan::query()
            ->with(['student.user:id,name', 'student.classroom:id,name,teacher_id', 'schoolYear:id,name', 'updater:id,name'])
            ->where('school_year_id', $schoolYear->id)
            ->when($allowedStudentIds !== null, fn ($q) => $q->whereIn('student_id', $allowedStudentIds))
            ->when(isset($validated['pathway']), fn ($q) => $q->where('pathway', $validated['pathway']))
            ->when(isset($validated['admission_status']), fn ($q) => $q->where('admission_status', $validated['admission_status']))
            ->when(isset($validated['classroom_id']), fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('classroom_id', (int) $validated['classroom_id'])))
            ->latest('updated_at')
            ->limit(250)
            ->get()
            ->map(function (StudentUniversityPlan $p) use ($actor) {
                if ($p->student && ! $this->snbpService->canCounselUniversityPlan($actor, $p->student)) {
                    $p->counselor_notes = null;
                }

                return $this->formatUniversityPlan($p);
            })
            ->values();

        return $this->successResponse([
            'analytics' => $allowedStudentIds === null ? $this->snbpService->getUniversityPlanAnalytics($schoolYear) : null,
            'plans' => $plans,
        ], __('Data pemetaan studi lanjut kelas XII berhasil diambil.'));
    }

    public function universityPlansStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'student_uuid' => ['nullable', 'string'],
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'pathway' => ['required', Rule::in(StudentUniversityPlan::PATHWAYS)],
            'first_choice_university' => ['required', 'string', 'max:180'],
            'first_choice_major' => ['required', 'string', 'max:180'],
            'second_choice_university' => ['nullable', 'string', 'max:180'],
            'second_choice_major' => ['nullable', 'string', 'max:180'],
            'latest_tryout_score' => ['nullable', 'numeric', 'between:0,1000'],
            'admission_status' => ['nullable', Rule::in(StudentUniversityPlan::ADMISSION_STATUSES)],
            'accepted_university' => ['nullable', 'string', 'max:180'],
            'accepted_major' => ['nullable', 'string', 'max:180'],
            'counselor_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = $this->resolveStudent($validated['student_id'] ?? null, $validated['student_uuid'] ?? null);
        if (! $student) {
            return $this->errorResponse(__('Siswa tidak ditemukan.'), 422);
        }

        try {
            $plan = $this->snbpService->upsertUniversityPlan($request->user(), $student, $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatUniversityPlan($plan), __('Pemetaan studi lanjut siswa berhasil disimpan.'), 201);
    }

    // ─────────────────────────────────────────────────────────────────────
    // Portal Siswa & Orang Tua (Privasi Ketat & Anti-IDOR)
    // ─────────────────────────────────────────────────────────────────────

    public function studentSnbp(Request $request): JsonResponse
    {
        $student = Student::query()
            ->with(['user:id,name', 'classroom:id,name'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $student) {
            return $this->successResponse([
                'published' => false,
                'batch' => null,
                'ranking' => null,
                'university_plan' => null,
            ], __('Data SNBP siswa belum tersedia.'));
        }

        return $this->successResponse(
            $this->buildPrivateStudentSnbpPayload($student),
            __('Status eligibilitas SNBP siswa berhasil diambil.'),
        );
    }

    public function studentUniversityPlanShow(Request $request): JsonResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->first();
        if (! $student) {
            return $this->successResponse(null, __('Data rencana studi lanjut belum tersedia.'));
        }

        $plan = StudentUniversityPlan::query()
            ->with(['student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name', 'updater:id,name'])
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        return $this->successResponse(
            $plan ? $this->formatUniversityPlan($plan) : null,
            __('Data rencana studi lanjut siswa berhasil diambil.'),
        );
    }

    public function studentUniversityPlanStore(Request $request): JsonResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->first();
        if (! $student) {
            return $this->errorResponse(__('Profil siswa tidak ditemukan.'), 404);
        }

        $validated = $request->validate([
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'pathway' => ['required', Rule::in(StudentUniversityPlan::PATHWAYS)],
            'first_choice_university' => ['required', 'string', 'max:180'],
            'first_choice_major' => ['required', 'string', 'max:180'],
            'second_choice_university' => ['nullable', 'string', 'max:180'],
            'second_choice_major' => ['nullable', 'string', 'max:180'],
            'latest_tryout_score' => ['nullable', 'numeric', 'between:0,1000'],
            'admission_status' => ['nullable', Rule::in(StudentUniversityPlan::ADMISSION_STATUSES)],
            'accepted_university' => ['nullable', 'string', 'max:180'],
            'accepted_major' => ['nullable', 'string', 'max:180'],
        ]);

        try {
            $plan = $this->snbpService->upsertUniversityPlan($request->user(), $student, $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatUniversityPlan($plan), __('Rencana studi lanjut Anda berhasil disimpan.'), 201);
    }

    public function parentSnbp(Request $request): JsonResponse
    {
        $children = Student::query()
            ->with(['user:id,name', 'classroom:id,name'])
            ->where('parent_id', $request->user()->id)
            ->get();

        $items = $children->map(function (Student $child): array {
            $payload = $this->buildPrivateStudentSnbpPayload($child);

            return [
                'student_id' => $child->id,
                'student_uuid' => $child->uuid,
                'student_name' => $child->user?->name,
                'classroom_name' => $child->classroom?->name,
                ...$payload,
            ];
        })->values();

        return $this->successResponse($items, __('Data SNBP dan rencana studi anak berhasil diambil.'));
    }

    public function parentChildSnbp(Request $request, string $student): JsonResponse
    {
        $studentModel = $this->resolveStudentRouteParam($student);
        if ((int) $studentModel->parent_id !== (int) $request->user()->id) {
            return $this->errorResponse(__('Anda tidak berhak melihat status SNBP siswa ini.'), 403);
        }

        $studentModel->loadMissing(['user:id,name', 'classroom:id,name']);

        return $this->successResponse(
            $this->buildPrivateStudentSnbpPayload($studentModel),
            __('Status SNBP dan rencana studi anak berhasil diambil.'),
        );
    }

    /**
     * Strict privacy payload for a single student or parent:
     * NEVER exposes other students' rankings or scores, and NEVER discloses draft/unpublished rankings.
     *
     * @return array<string, mixed>
     */
    private function buildPrivateStudentSnbpPayload(Student $student): array
    {
        $publishedRanking = SnbpEligibilityRanking::query()
            ->with(['batch.schoolYear:id,name', 'student.user:id,name', 'classroom:id,name', 'optOutRecorder:id,name'])
            ->where('student_id', $student->id)
            ->whereHas('batch', fn ($q) => $q->where('status', SnbpEligibilityBatch::STATUS_PUBLISHED))
            ->latest('id')
            ->first();

        $plan = StudentUniversityPlan::query()
            ->with(['student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name', 'updater:id,name'])
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        $batch = $publishedRanking?->batch;

        return [
            'published' => $publishedRanking !== null,
            'batch' => $batch ? [
                'id' => $batch->id,
                'uuid' => $batch->uuid,
                'school_year_name' => $batch->schoolYear?->name,
                'accreditation_grade' => $batch->accreditation_grade,
                'quota_percent' => (int) $batch->quota_percent,
                'total_grade12_students' => (int) $batch->total_grade12_students,
                'eligible_quota_count' => (int) $batch->eligible_quota_count,
                'published_at' => $batch->published_at?->toIso8601String(),
            ] : null,
            'ranking' => $publishedRanking ? $this->formatRanking($publishedRanking) : null,
            'university_plan' => $plan ? $this->formatUniversityPlan($plan) : null,
        ];
    }

    private function resolveSchoolYear(mixed $schoolYearId): ?SchoolYear
    {
        if ($schoolYearId !== null) {
            return SchoolYear::find((int) $schoolYearId);
        }

        return SchoolYear::active() ?? SchoolYear::query()->latest('id')->first();
    }

    private function resolveBatch(string $key): SnbpEligibilityBatch
    {
        return ctype_digit($key)
            ? SnbpEligibilityBatch::findOrFail((int) $key)
            : SnbpEligibilityBatch::query()->where('uuid', $key)->firstOrFail();
    }

    private function resolveRanking(string $key): SnbpEligibilityRanking
    {
        return ctype_digit($key)
            ? SnbpEligibilityRanking::findOrFail((int) $key)
            : SnbpEligibilityRanking::query()->where('uuid', $key)->firstOrFail();
    }

    private function resolveStudent(mixed $studentId, ?string $studentUuid): ?Student
    {
        if ($studentId !== null) {
            return Student::find((int) $studentId);
        }
        if (filled($studentUuid)) {
            return Student::query()->where('uuid', $studentUuid)->first();
        }

        return null;
    }

    private function resolveStudentRouteParam(string $key): Student
    {
        return ctype_digit($key)
            ? Student::findOrFail((int) $key)
            : Student::query()->where('uuid', $key)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function formatBatch(SnbpEligibilityBatch $batch): array
    {
        return [
            'id' => $batch->id,
            'uuid' => $batch->uuid,
            'school_year_id' => $batch->school_year_id,
            'school_year_name' => $batch->schoolYear?->name,
            'accreditation_grade' => $batch->accreditation_grade,
            'quota_percent' => (int) $batch->quota_percent,
            'total_grade12_students' => (int) $batch->total_grade12_students,
            'eligible_quota_count' => (int) $batch->eligible_quota_count,
            'status' => $batch->status,
            'workflow_request_id' => $batch->workflow_request_id,
            'created_by' => $batch->created_by,
            'created_by_name' => $batch->creator?->name,
            'submitted_by' => $batch->submitted_by,
            'submitted_by_name' => $batch->submitter?->name,
            'submitted_at' => $batch->submitted_at?->toIso8601String(),
            'approved_by' => $batch->approved_by,
            'approved_by_name' => $batch->approver?->name,
            'approved_at' => $batch->approved_at?->toIso8601String(),
            'published_by' => $batch->published_by,
            'published_by_name' => $batch->publisher?->name,
            'published_at' => $batch->published_at?->toIso8601String(),
            'notes' => $batch->notes,
        ];
    }

    /** @return array<string, mixed> */
    private function formatRanking(SnbpEligibilityRanking $ranking): array
    {
        return [
            'id' => $ranking->id,
            'uuid' => $ranking->uuid,
            'batch_id' => $ranking->batch_id,
            'student_id' => $ranking->student_id,
            'student_uuid' => $ranking->student?->uuid,
            'student_name' => $ranking->student?->user?->name,
            'nis' => $ranking->student?->nis,
            'nisn' => $ranking->student?->nisn,
            'classroom_id' => $ranking->classroom_id,
            'classroom_name' => $ranking->classroom?->name,
            'rank_position' => (int) $ranking->rank_position,
            'semesters_count' => (int) $ranking->semesters_count,
            'semester_averages' => $ranking->semester_averages ?? [],
            'overall_average' => $ranking->overall_average !== null ? (float) $ranking->overall_average : null,
            'supporting_average' => $ranking->supporting_average !== null ? (float) $ranking->supporting_average : null,
            'verified_achievement_count' => (int) $ranking->verified_achievement_count,
            'is_complete_semesters' => (bool) $ranking->is_complete_semesters,
            'eligibility_status' => $ranking->eligibility_status,
            'eligibility_status_label' => SnbpEligibilityRanking::statusLabel($ranking->eligibility_status),
            'opt_out_reason' => $ranking->opt_out_reason,
            'opt_out_recorded_by' => $ranking->opt_out_recorded_by,
            'opt_out_recorded_by_name' => $ranking->optOutRecorder?->name,
            'opt_out_at' => $ranking->opt_out_at?->toIso8601String(),
            'promoted_from_reserve_at' => $ranking->promoted_from_reserve_at?->toIso8601String(),
            'pdss_synced_at' => $ranking->pdss_synced_at?->toIso8601String(),
        ];
    }

    /** @return array<string, mixed> */
    private function formatUniversityPlan(StudentUniversityPlan $plan): array
    {
        return [
            'id' => $plan->id,
            'uuid' => $plan->uuid,
            'school_year_id' => $plan->school_year_id,
            'school_year_name' => $plan->schoolYear?->name,
            'student_id' => $plan->student_id,
            'student_uuid' => $plan->student?->uuid,
            'student_name' => $plan->student?->user?->name,
            'classroom_name' => $plan->student?->classroom?->name,
            'pathway' => $plan->pathway,
            'pathway_label' => StudentUniversityPlan::pathwayLabel($plan->pathway),
            'first_choice_university' => $plan->first_choice_university,
            'first_choice_major' => $plan->first_choice_major,
            'second_choice_university' => $plan->second_choice_university,
            'second_choice_major' => $plan->second_choice_major,
            'latest_tryout_score' => $plan->latest_tryout_score !== null ? (float) $plan->latest_tryout_score : null,
            'admission_status' => $plan->admission_status,
            'admission_status_label' => StudentUniversityPlan::admissionStatusLabel($plan->admission_status),
            'accepted_university' => $plan->accepted_university,
            'accepted_major' => $plan->accepted_major,
            'counselor_notes' => $plan->counselor_notes,
            'updated_by' => $plan->updated_by,
            'updated_by_name' => $plan->updater?->name,
            'updated_at' => $plan->updated_at?->toIso8601String(),
        ];
    }
}
