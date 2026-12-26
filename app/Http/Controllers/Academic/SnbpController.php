<?php

namespace App\Http\Controllers\Academic;

use App\Exports\SnbpPdssExport;
use App\Http\Controllers\Controller;
use App\Models\Classroom;
use App\Models\SchoolYear;
use App\Models\SnbpEligibilityBatch;
use App\Models\SnbpEligibilityRanking;
use App\Models\Student;
use App\Models\StudentUniversityPlan;
use App\Services\Academic\SnbpEligibilityService;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Web controller for SNBP Eligible (40% Akreditasi A) / PDSS & Grade XII University Plans (A7).
 * Supports both Blade HTML views and JSON responses for API/AJAX clients.
 */
class SnbpController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected SnbpEligibilityService $snbpService,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $schoolYear = $request->filled('school_year_id')
            ? SchoolYear::find((int) $request->query('school_year_id'))
            : (SchoolYear::active() ?? SchoolYear::query()->latest('id')->first());

        $actor = $request->user();
        $permissions = [
            'can_manage_snbp' => $this->snbpService->canManageSnbp($actor),
            'can_approve_snbp' => $this->snbpService->canApproveSnbp($actor),
            'can_record_opt_out' => $this->snbpService->canRecordOptOut($actor),
            'can_counsel_university_plan' => $this->snbpService->canCounselUniversityPlan($actor),
        ];

        $batch = $schoolYear
            ? SnbpEligibilityBatch::query()
                ->with(['schoolYear:id,name', 'creator:id,name', 'submitter:id,name', 'approver:id,name', 'publisher:id,name', 'rankings.student.user:id,name', 'rankings.classroom:id,name', 'rankings.optOutRecorder:id,name'])
                ->where('school_year_id', $schoolYear->id)
                ->first()
            : null;

        $canSeeBatchRankings = $batch !== null
            && ($batch->status === SnbpEligibilityBatch::STATUS_PUBLISHED || $this->snbpService->canViewUnpublishedBatch($actor));
        $allowedStudentIds = $this->snbpService->accessibleStudentIdsForAdvisor($actor);

        if ($batch !== null && ! $canSeeBatchRankings) {
            $batch->setRelation('rankings', collect());
        } elseif ($batch !== null && $allowedStudentIds !== null) {
            $batch->setRelation(
                'rankings',
                $batch->rankings->whereIn('student_id', $allowedStudentIds)->values()
            );
        }

        $analytics = ($schoolYear && ($allowedStudentIds === null || $allowedStudentIds !== []))
            ? $this->snbpService->getUniversityPlanAnalytics($schoolYear)
            : null;

        $selectedStatus = $request->filled('eligibility_status') && in_array($request->query('eligibility_status'), SnbpEligibilityRanking::STATUSES, true)
            ? (string) $request->query('eligibility_status')
            : null;
        $selectedClassroomId = $request->filled('classroom_id') ? (int) $request->query('classroom_id') : null;
        $selectedPathway = $request->filled('pathway') && in_array($request->query('pathway'), StudentUniversityPlan::PATHWAYS, true)
            ? (string) $request->query('pathway')
            : null;
        $selectedAdmissionStatus = $request->filled('admission_status') && in_array($request->query('admission_status'), StudentUniversityPlan::ADMISSION_STATUSES, true)
            ? (string) $request->query('admission_status')
            : null;

        $plansQuery = ($schoolYear && ($allowedStudentIds === null || $allowedStudentIds !== []))
            ? StudentUniversityPlan::query()
                ->with(['student.user:id,name', 'student.classroom:id,name,teacher_id', 'schoolYear:id,name', 'updater:id,name'])
                ->where('school_year_id', $schoolYear->id)
                ->when($allowedStudentIds !== null, fn ($q) => $q->whereIn('student_id', $allowedStudentIds))
                ->when($selectedPathway !== null, fn ($q) => $q->where('pathway', $selectedPathway))
                ->when($selectedAdmissionStatus !== null, fn ($q) => $q->where('admission_status', $selectedAdmissionStatus))
                ->when($selectedClassroomId !== null, fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('classroom_id', $selectedClassroomId)))
                ->latest('updated_at')
                ->limit(200)
                ->get()
                ->each(function (StudentUniversityPlan $plan) use ($actor) {
                    if ($plan->student && ! $this->snbpService->canCounselUniversityPlan($actor, $plan->student)) {
                        $plan->counselor_notes = null;
                    }
                })
            : collect();

        if ($request->expectsJson()) {
            return $this->successResponse([
                'school_year' => $schoolYear,
                'permissions' => $permissions,
                'batch' => $batch,
                'university_analytics' => $analytics,
                'university_plans' => $plansQuery,
            ], __('Papan Pemeringkatan SNBP & Pemetaan PTN Kelas XII berhasil dimuat.'));
        }

        $allRankings = ($batch && $canSeeBatchRankings) ? $batch->rankings : collect();
        $summary = ($batch && $canSeeBatchRankings) ? [
            'total_students' => $allRankings->count(),
            'eligible_count' => $allRankings->where('eligibility_status', SnbpEligibilityRanking::STATUS_ELIGIBLE)->count(),
            'reserve_count' => $allRankings->where('eligibility_status', SnbpEligibilityRanking::STATUS_RESERVE)->count(),
            'opted_out_count' => $allRankings->where('eligibility_status', SnbpEligibilityRanking::STATUS_OPTED_OUT)->count(),
            'not_eligible_count' => $allRankings->where('eligibility_status', SnbpEligibilityRanking::STATUS_NOT_ELIGIBLE)->count(),
            'incomplete_semesters_count' => $allRankings->where('is_complete_semesters', false)->count(),
            'pdss_synced_count' => $allRankings->whereNotNull('pdss_synced_at')->count(),
        ] : null;

        $filteredRankings = $allRankings
            ->when($selectedStatus !== null, fn ($c) => $c->where('eligibility_status', $selectedStatus))
            ->when($selectedClassroomId !== null, fn ($c) => $c->where('classroom_id', $selectedClassroomId))
            ->values();

        $schoolYears = SchoolYear::query()
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'status']);

        $classrooms = $schoolYear
            ? Classroom::query()
                ->where(function ($q) use ($schoolYear) {
                    $q->where('school_year_id', $schoolYear->id)
                        ->orWhere('academic_year', $schoolYear->name);
                })
                ->orderBy('name')
                ->get(['id', 'name', 'grade_level'])
            : collect();

        $grade12Students = Student::query()
            ->with(['user:id,name', 'classroom:id,name,grade_level'])
            ->where(function ($q) {
                $q->whereNull('status')->orWhereIn('status', ['active', 'aktif']);
            })
            ->orderBy('id')
            ->get(['id', 'user_id', 'classroom_id', 'nis', 'nisn', 'status']);

        $activeTab = in_array($request->query('tab'), ['ranking', 'plans'], true)
            ? (string) $request->query('tab')
            : 'ranking';

        return view('academic.snbp.index', [
            'schoolYears' => $schoolYears,
            'schoolYear' => $schoolYear,
            'activeTab' => $activeTab,
            'permissions' => $permissions,
            'batch' => $batch,
            'summary' => $summary,
            'rankings' => $filteredRankings,
            'analytics' => $analytics,
            'plans' => $plansQuery,
            'classrooms' => $classrooms,
            'students' => $grade12Students,
            'selectedStatus' => $selectedStatus,
            'selectedClassroomId' => $selectedClassroomId,
            'selectedPathway' => $selectedPathway,
            'selectedAdmissionStatus' => $selectedAdmissionStatus,
            'accreditationQuotas' => SnbpEligibilityBatch::ACCREDITATION_QUOTAS,
            'rankingStatuses' => SnbpEligibilityRanking::STATUSES,
            'pathways' => StudentUniversityPlan::PATHWAYS,
            'admissionStatuses' => StudentUniversityPlan::ADMISSION_STATUSES,
        ]);
    }

    public function generate(Request $request): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Tahun ajaran aktif tidak ditemukan.'), 422);
            }

            return redirect()->route('snbp.index')->withErrors(['school_year_id' => __('Tahun ajaran aktif tidak ditemukan.')]);
        }

        try {
            $batch = $this->snbpService->generateOrRecalculateBatch($schoolYear, $request->user(), $validated);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($batch, __('Pemeringkatan SNBP berhasil dihitung.'), 201);
        }

        return redirect()
            ->route('snbp.index', ['school_year_id' => $schoolYear->id, 'tab' => 'ranking'])
            ->with('success', __('Pemeringkatan SNBP berhasil dihitung.'));
    }

    public function submit(Request $request, SnbpEligibilityBatch $batch): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $workflowRequest = $this->snbpService->submitForApproval($batch, $request->user(), $validated['notes'] ?? null);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse([
                'batch' => $batch->fresh(),
                'workflow_request_id' => $workflowRequest->id,
            ], __('Batch SNBP berhasil diajukan ke Kepala Sekolah.'));
        }

        return redirect()
            ->route('snbp.index', ['school_year_id' => $batch->school_year_id, 'tab' => 'ranking'])
            ->with('success', __('Batch SNBP berhasil diajukan ke Kepala Sekolah.'));
    }

    public function approve(Request $request, SnbpEligibilityBatch $batch): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $approved = $this->snbpService->approveBatch($batch, $request->user(), $validated['remarks'] ?? null);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($approved, __('Batch SNBP berhasil disahkan oleh Kepala Sekolah.'));
        }

        return redirect()
            ->route('snbp.index', ['school_year_id' => $batch->school_year_id, 'tab' => 'ranking'])
            ->with('success', __('Batch SNBP berhasil disahkan oleh Kepala Sekolah.'));
    }

    public function publish(Request $request, SnbpEligibilityBatch $batch): JsonResponse|RedirectResponse
    {
        try {
            $published = $this->snbpService->publishBatch($batch, $request->user());
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($published, __('Status eligibilitas SNBP berhasil diumumkan.'));
        }

        return redirect()
            ->route('snbp.index', ['school_year_id' => $batch->school_year_id, 'tab' => 'ranking'])
            ->with('success', __('Status eligibilitas SNBP berhasil diumumkan.'));
    }

    public function optOut(Request $request, SnbpEligibilityRanking $ranking): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $result = $this->snbpService->recordOptOut($ranking, $request->user(), $validated['reason']);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($result, __('Opt-out SNBP berhasil dicatat.'));
        }

        $promoted = $result['promoted'];
        $flashMessage = $promoted !== null
            ? __('Opt-out SNBP berhasil dicatat. Siswa cadangan :name otomatis dipromosikan menjadi Eligible.', [
                'name' => $promoted->student?->user?->name ?? '-',
            ])
            : __('Opt-out SNBP berhasil dicatat.');

        $ranking->loadMissing('batch');

        return redirect()
            ->route('snbp.index', ['school_year_id' => $ranking->batch?->school_year_id, 'tab' => 'ranking'])
            ->with('success', $flashMessage);
    }

    public function markPdssSynced(Request $request, SnbpEligibilityRanking $ranking): JsonResponse|RedirectResponse
    {
        try {
            $updated = $this->snbpService->markPdssSynced($ranking, $request->user());
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Sinkronisasi PDSS berhasil ditandai.'));
        }

        $ranking->loadMissing('batch');

        return redirect()
            ->route('snbp.index', ['school_year_id' => $ranking->batch?->school_year_id, 'tab' => 'ranking'])
            ->with('success', __('Sinkronisasi PDSS berhasil ditandai.'));
    }

    public function exportPdss(Request $request, SnbpEligibilityBatch $batch): BinaryFileResponse|JsonResponse
    {
        if (! $this->snbpService->canManageSnbp($request->user()) && ! $this->snbpService->canApproveSnbp($request->user())) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Anda tidak berwenang mengekspor data PDSS SNBP.'), 403);
            }
            abort(403, __('Anda tidak berwenang mengekspor data PDSS SNBP.'));
        }

        $batch->loadMissing('schoolYear');
        $onlyEligible = $request->boolean('only_eligible', true);
        $safeYear = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) ($batch->schoolYear?->name ?? $batch->id));

        return Excel::download(
            new SnbpPdssExport($batch, $onlyEligible),
            "pdss-snbp-{$safeYear}.xlsx",
        );
    }

    public function storeUniversityPlan(Request $request): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($plan, __('Pemetaan PTN siswa berhasil disimpan.'), 201);
        }

        return redirect()
            ->route('snbp.index', ['school_year_id' => $plan->school_year_id, 'tab' => 'plans'])
            ->with('success', __('Pemetaan PTN siswa berhasil disimpan.'));
    }

    public function storeOwnUniversityPlan(Request $request): JsonResponse|RedirectResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->first();
        if (! $student) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Profil siswa tidak ditemukan.'), 404);
            }

            return redirect()->route('dashboard')->withErrors(['student' => __('Profil siswa tidak ditemukan.')]);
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($plan, __('Rencana studi lanjut Anda berhasil disimpan.'), 201);
        }

        return redirect()
            ->route('dashboard')
            ->with('success', __('Rencana studi lanjut Anda berhasil disimpan.'));
    }
}
