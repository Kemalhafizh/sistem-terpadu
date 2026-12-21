<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\DailyDutyLog;
use App\Models\DutyTeacherSchedule;
use App\Models\TeacherSubstitution;
use App\Models\User;
use App\Services\Operations\DutyTeacherService;
use App\Services\Operations\StudentGatePassService;
use App\Support\Access\StudentDataAccess;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DutyTeacherController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected DutyTeacherService $dutyService,
        protected StudentGatePassService $gatePassService,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $date = $request->filled('date')
            ? Carbon::parse((string) $request->query('date'))->toDateString()
            : now()->toDateString();

        $board = $this->dutyService->getDailyBoard($date);
        $actor = $request->user();
        $dateCarbon = Carbon::parse($date);

        $viewData = [
            'board' => $board,
            'schedules' => $this->dutyService->listSchedules(),
            'canManageDuty' => $this->dutyService->canManageDuty($actor, $dateCarbon),
            'canManageSchedules' => $this->dutyService->canManageSchedules($actor),
            'canReviewLog' => $this->dutyService->canReviewDutyLog($actor),
        ];

        if ($request->expectsJson()) {
            return $this->successResponse($viewData, __('Papan operasional piket harian berhasil diambil.'));
        }

        $teachers = User::query()
            ->whereIn('role', [
                ...StudentDataAccess::TEACHER_ROLES,
                'wali_kelas',
                'bk',
                'waka_kurikulum',
                'waka_kesiswaan',
                'koordinator_piket',
                'kepala_sekolah',
                'kepsek',
            ])
            ->where(function ($q) {
                $q->whereNull('account_status')->orWhere('account_status', '!=', 'nonaktif');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'role']);

        return view('operations.piket.index', [
            ...$viewData,
            'selectedDate' => $date,
            'canVerifyGate' => $this->gatePassService->canVerifyAtGate($actor, $dateCarbon),
            'teachers' => $teachers,
            'dayLabels' => DutyTeacherSchedule::DAY_LABELS,
        ]);
    }

    public function storeSchedule(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'day_of_week' => ['required', 'integer', 'between:1,6'],
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_type' => ['nullable', Rule::in(DutyTeacherSchedule::ROLE_TYPES)],
            'is_active' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $schedule = $this->dutyService->upsertSchedule($request->user(), $validated);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($schedule, __('Jadwal guru piket berhasil disimpan.'), 201);
        }

        return back()->with('success', __('Jadwal guru piket berhasil disimpan.'));
    }

    public function destroySchedule(Request $request, DutyTeacherSchedule $schedule): JsonResponse|RedirectResponse
    {
        try {
            $this->dutyService->deleteSchedule($request->user(), $schedule);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse(null, __('Jadwal guru piket berhasil dihapus.'));
        }

        return back()->with('success', __('Jadwal guru piket berhasil dihapus.'));
    }

    public function storeSubstitution(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'duty_date' => ['required', 'date'],
            'schedule_id' => ['required', 'integer', 'exists:schedules,id'],
            'mode' => ['required', Rule::in(TeacherSubstitution::MODES)],
            'substitute_teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'leave_request_id' => ['nullable', 'integer', 'exists:leave_requests,id'],
            'task_instruction' => ['nullable', 'string', 'max:2000'],
            'honor_eligible' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $substitution = $this->dutyService->assignSubstitution($request->user(), $validated);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($substitution, __('Guru pengganti berhasil ditetapkan.'), 201);
        }

        return back()->with('success', __('Guru pengganti berhasil ditetapkan.'));
    }

    public function cancelSubstitution(Request $request, TeacherSubstitution $substitution): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->dutyService->cancelSubstitution($request->user(), $substitution, $validated['reason'] ?? null);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Penugasan guru pengganti dibatalkan.'));
        }

        return back()->with('success', __('Penugasan guru pengganti dibatalkan.'));
    }

    public function saveDailyLog(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'duty_date' => ['required', 'date'],
            'summary_notes' => ['nullable', 'string', 'max:4000'],
            'incidents_notes' => ['nullable', 'string', 'max:4000'],
            'guest_count' => ['nullable', 'integer', 'min:0', 'max:5000'],
            'empty_class_count' => ['nullable', 'integer', 'min:0', 'max:500'],
        ]);

        try {
            $log = $this->dutyService->saveDailyLog($request->user(), $validated);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($log, __('Buku piket harian berhasil disimpan.'), 201);
        }

        return back()->with('success', __('Buku piket harian berhasil disimpan.'));
    }

    public function submitDailyLog(Request $request, DailyDutyLog $log): JsonResponse|RedirectResponse
    {
        try {
            $updated = $this->dutyService->submitDailyLog($request->user(), $log);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Buku piket harian diajukan untuk tinjauan.'));
        }

        return back()->with('success', __('Buku piket harian diajukan untuk tinjauan.'));
    }

    public function reviewDailyLog(Request $request, DailyDutyLog $log): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $updated = $this->dutyService->reviewDailyLog($request->user(), $log, $validated['review_notes'] ?? null);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Buku piket harian telah ditinjau.'));
        }

        return back()->with('success', __('Buku piket harian telah ditinjau.'));
    }

    public function recap(Request $request): JsonResponse|View
    {
        $year = max(2020, min(2100, (int) $request->query('year', (string) now()->year)));
        $month = max(1, min(12, (int) $request->query('month', (string) now()->month)));
        $recap = $this->dutyService->monthlyInvalRecap($year, $month);

        if ($request->expectsJson()) {
            return $this->successResponse($recap, __('Rekap inval bulanan berhasil diambil.'));
        }

        return view('operations.piket.recap', [
            'recap' => $recap,
            'year' => $year,
            'month' => $month,
        ]);
    }
}
