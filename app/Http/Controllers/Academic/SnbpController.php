<?php

namespace App\Http\Controllers\Academic;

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

/**
 * Web controller for SNBP Eligible (40% Akreditasi A) / PDSS & Grade XII University Plans (A7).
 * Returns clean JSON via ApiResponseTrait until Frontend Engineer wires Blade views.
 */
class SnbpController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected SnbpEligibilityService $snbpService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $schoolYear = $request->filled('school_year_id')
            ? SchoolYear::find((int) $request->query('school_year_id'))
            : (SchoolYear::active() ?? SchoolYear::query()->latest('id')->first());

        $actor = $request->user();
        $batch = $schoolYear
            ? SnbpEligibilityBatch::query()
                ->with(['schoolYear:id,name', 'creator:id,name', 'submitter:id,name', 'approver:id,name', 'publisher:id,name', 'rankings.student.user:id,name', 'rankings.classroom:id,name', 'rankings.optOutRecorder:id,name'])
                ->where('school_year_id', $schoolYear->id)
                ->first()
            : null;

        $analytics = $schoolYear ? $this->snbpService->getUniversityPlanAnalytics($schoolYear) : null;
        $plans = $schoolYear
            ? StudentUniversityPlan::query()
                ->with(['student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name', 'updater:id,name'])
                ->where('school_year_id', $schoolYear->id)
                ->latest('updated_at')
                ->limit(200)
                ->get()
            : collect();

        return $this->successResponse([
            'school_year' => $schoolYear,
            'permissions' => [
                'can_manage_snbp' => $this->snbpService->canManageSnbp($actor),
                'can_approve_snbp' => $this->snbpService->canApproveSnbp($actor),
                'can_record_opt_out' => $this->snbpService->canRecordOptOut($actor),
                'can_counsel_university_plan' => $this->snbpService->canCounselUniversityPlan($actor),
            ],
            'batch' => $batch,
            'university_analytics' => $analytics,
            'university_plans' => $plans,
        ], __('Papan Pemeringkatan SNBP & Pemetaan PTN Kelas XII berhasil dimuat.'));
    }

    public function generate(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'accreditation_grade' => ['nullable', Rule::in(array_keys(SnbpEligibilityBatch::ACCREDITATION_QUOTAS))],
            'quota_percent' => ['nullable', 'integer', 'between:1,100'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $schoolYear = isset($validated['school_year_id'])
            ? SchoolYear::findOrFail((int) $validated['school_year_id'])
            : (SchoolYear::active() ?? SchoolYear::query()->latest('id')->first());

        if (! $schoolYear) {
            return $this->errorResponse(__('Tahun ajaran aktif tidak ditemukan.'), 422);
        }

        try {
            $batch = $this->snbpService->generateOrRecalculateBatch($schoolYear, $request->user(), $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($batch, __('Pemeringkatan SNBP berhasil dihitung.'), 201);
    }

    public function submit(Request $request, SnbpEligibilityBatch $batch): JsonResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $workflowRequest = $this->snbpService->submitForApproval($batch, $request->user(), $validated['notes'] ?? null);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse([
            'batch' => $batch->fresh(),
            'workflow_request_id' => $workflowRequest->id,
        ], __('Batch SNBP berhasil diajukan ke Kepala Sekolah.'));
    }

    public function approve(Request $request, SnbpEligibilityBatch $batch): JsonResponse
    {
        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $approved = $this->snbpService->approveBatch($batch, $request->user(), $validated['remarks'] ?? null);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($approved, __('Batch SNBP berhasil disahkan oleh Kepala Sekolah.'));
    }

    public function publish(Request $request, SnbpEligibilityBatch $batch): JsonResponse
    {
        try {
            $published = $this->snbpService->publishBatch($batch, $request->user());
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($published, __('Status eligibilitas SNBP berhasil diumumkan.'));
    }

    public function optOut(Request $request, SnbpEligibilityRanking $ranking): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $result = $this->snbpService->recordOptOut($ranking, $request->user(), $validated['reason']);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($result, __('Opt-out SNBP berhasil dicatat.'));
    }

    public function markPdssSynced(Request $request, SnbpEligibilityRanking $ranking): JsonResponse
    {
        try {
            $updated = $this->snbpService->markPdssSynced($ranking, $request->user());
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Sinkronisasi PDSS berhasil ditandai.'));
    }

    public function exportPdss(Request $request, SnbpEligibilityBatch $batch): BinaryFileResponse|JsonResponse
    {
        if (! $this->snbpService->canManageSnbp($request->user()) && ! $this->snbpService->canApproveSnbp($request->user())) {
            return $this->errorResponse(__('Anda tidak berwenang mengekspor data PDSS SNBP.'), 403);
        }

        $batch->loadMissing('schoolYear');
        $onlyEligible = $request->boolean('only_eligible', true);
        $safeYear = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) ($batch->schoolYear?->name ?? $batch->id));

        return Excel::download(
            new SnbpPdssExport($batch, $onlyEligible),
            "pdss-snbp-{$safeYear}.xlsx",
        );
    }

    public function storeUniversityPlan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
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

        $student = Student::findOrFail((int) $validated['student_id']);

        try {
            $plan = $this->snbpService->upsertUniversityPlan($request->user(), $student, $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($plan, __('Pemetaan PTN siswa berhasil disimpan.'), 201);
    }
}
