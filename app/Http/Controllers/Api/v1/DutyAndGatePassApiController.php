<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\DailyDutyLog;
use App\Models\DutyTeacherSchedule;
use App\Models\Student;
use App\Models\StudentGatePass;
use App\Models\TeacherSubstitution;
use App\Services\Operations\DutyTeacherService;
use App\Services\Operations\StudentGatePassService;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class DutyAndGatePassApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected DutyTeacherService $dutyService,
        protected StudentGatePassService $gatePassService,
    ) {}

    /**
     * Public non-PII QR verification for a student gate pass.
     */
    public function verifyPublic(string $token): JsonResponse
    {
        $payload = $this->gatePassService->publicVerificationPayload($token);
        if ($payload === null) {
            return $this->errorResponse(__('Token QR gate pass tidak ditemukan.'), 404);
        }

        return $this->successResponse($payload, __('Status verifikasi gate pass berhasil diambil.'));
    }

    /**
     * Staff/Teacher: Daily duty board (duty teachers, absent teachers, unassigned slots, substitutions, gate passes, tardies, daily log).
     */
    public function board(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
        ]);

        $date = isset($validated['date'])
            ? Carbon::parse($validated['date'])->toDateString()
            : now()->toDateString();

        $board = $this->dutyService->getDailyBoard($date);
        $actor = $request->user();
        $dateCarbon = Carbon::parse($date);

        $data = [
            'date' => $board['date'],
            'day_name' => $board['day_name'],
            'day_of_week' => $board['day_of_week'],
            'permissions' => [
                'is_on_duty' => $this->dutyService->isOnDuty($actor, $dateCarbon),
                'can_manage_duty' => $this->dutyService->canManageDuty($actor, $dateCarbon),
                'can_manage_schedules' => $this->dutyService->canManageSchedules($actor),
                'can_review_log' => $this->dutyService->canReviewDutyLog($actor),
                'can_verify_gate' => $this->gatePassService->canVerifyAtGate($actor, $dateCarbon),
            ],
            'summary' => $board['summary'],
            'duty_teachers' => $board['duty_teachers']->map(fn (DutyTeacherSchedule $item) => $this->formatDutySchedule($item))->values(),
            'teachers_on_leave' => $board['teachers_on_leave']->map(fn ($leave) => [
                'id' => $leave->id,
                'employee_id' => $leave->employee_id,
                'user_id' => $leave->employee?->user_id,
                'teacher_name' => $leave->employee?->user?->name ?? $leave->employee?->name,
                'type' => $leave->type,
                'type_label' => $leave->type_label,
                'start_date' => $leave->start_date?->toDateString(),
                'end_date' => $leave->end_date?->toDateString(),
                'reason' => $leave->reason,
            ])->values(),
            'unassigned_slots' => $board['unassigned_slots'],
            'overdue_sessions' => $board['overdue_sessions']->map(fn ($session) => [
                'id' => $session->id,
                'uuid' => $session->uuid,
                'classroom_id' => $session->classroom_id,
                'classroom_name' => $session->classroom?->name,
                'subject_id' => $session->subject_id,
                'subject_name' => $session->subject?->name,
                'teacher_id' => $session->teacher_id,
                'teacher_name' => $session->teacher?->name,
                'substitute_teacher_id' => $session->substitute_teacher_id,
                'substitute_teacher_name' => $session->substituteTeacher?->name,
                'jam_ke' => $session->jam_ke,
                'scheduled_start' => $session->scheduled_start,
                'scheduled_end' => $session->scheduled_end,
                'status' => $session->status,
            ])->values(),
            'substitutions' => $board['substitutions']->map(fn (TeacherSubstitution $sub) => $this->formatSubstitution($sub))->values(),
            'gate_passes' => $board['gate_passes']->map(fn (StudentGatePass $pass) => $this->formatGatePass($pass))->values(),
            'morning_tardies' => $board['morning_tardies']->map(fn (StudentGatePass $pass) => $this->formatGatePass($pass))->values(),
            'daily_log' => $board['daily_log'] ? $this->formatDailyLog($board['daily_log']) : null,
        ];

        return $this->successResponse($data, __('Papan operasional piket harian berhasil diambil.'));
    }

    public function schedules(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'day_of_week' => ['nullable', 'integer', 'between:1,6'],
        ]);

        $items = $this->dutyService->listSchedules(
            isset($validated['school_year_id']) ? (int) $validated['school_year_id'] : null,
            isset($validated['day_of_week']) ? (int) $validated['day_of_week'] : null,
        )->map(fn (DutyTeacherSchedule $item) => $this->formatDutySchedule($item))->values();

        return $this->successResponse($items, __('Jadwal guru piket berhasil diambil.'));
    }

    public function upsertSchedule(Request $request): JsonResponse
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
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatDutySchedule($schedule), __('Jadwal guru piket berhasil disimpan.'), 201);
    }

    public function deleteSchedule(Request $request, DutyTeacherSchedule $schedule): JsonResponse
    {
        try {
            $this->dutyService->deleteSchedule($request->user(), $schedule);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse(null, __('Jadwal guru piket berhasil dihapus.'));
    }

    public function substitutions(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(TeacherSubstitution::STATUSES)],
        ]);

        $date = isset($validated['date'])
            ? Carbon::parse($validated['date'])->toDateString()
            : now()->toDateString();

        $items = TeacherSubstitution::query()
            ->with(['schedule', 'classroom:id,name', 'subject:id,name', 'originalTeacher:id,name', 'substituteTeacher:id,name', 'classSession:id,status', 'assigner:id,name'])
            ->where('duty_date', $date)
            ->when(isset($validated['status']), fn ($q) => $q->where('status', $validated['status']))
            ->orderBy('id')
            ->get()
            ->map(fn (TeacherSubstitution $sub) => $this->formatSubstitution($sub))
            ->values();

        return $this->successResponse($items, __('Daftar penugasan guru pengganti berhasil diambil.'));
    }

    public function assignSubstitution(Request $request): JsonResponse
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
            $sub = $this->dutyService->assignSubstitution($request->user(), $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatSubstitution($sub), __('Penugasan guru pengganti berhasil ditetapkan.'), 201);
    }

    public function cancelSubstitution(Request $request, string $substitution): JsonResponse
    {
        $model = $this->resolveSubstitution($substitution);
        $validated = $request->validate([
            'reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->dutyService->cancelSubstitution($request->user(), $model, $validated['reason'] ?? null);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatSubstitution($updated), __('Penugasan guru pengganti dibatalkan.'));
    }

    public function substitutionRecap(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'between:2020,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $month = (int) ($validated['month'] ?? now()->month);

        return $this->successResponse(
            $this->dutyService->monthlyInvalRecap($year, $month),
            __('Rekap bulanan guru pengganti (inval) berhasil diambil.'),
        );
    }

    public function dailyLogs(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(DailyDutyLog::STATUSES)],
        ]);

        $items = DailyDutyLog::query()
            ->with(['coordinator:id,name', 'reviewer:id,name'])
            ->when(isset($validated['date']), fn ($q) => $q->where('duty_date', Carbon::parse($validated['date'])->toDateString()))
            ->when(isset($validated['status']), fn ($q) => $q->where('status', $validated['status']))
            ->orderByDesc('duty_date')
            ->limit(60)
            ->get()
            ->map(fn (DailyDutyLog $log) => $this->formatDailyLog($log))
            ->values();

        return $this->successResponse($items, __('Daftar buku piket harian berhasil diambil.'));
    }

    public function saveDailyLog(Request $request): JsonResponse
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
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatDailyLog($log), __('Buku piket harian berhasil disimpan.'), 201);
    }

    public function submitDailyLog(Request $request, string $log): JsonResponse
    {
        $model = $this->resolveDailyLog($log);

        try {
            $updated = $this->dutyService->submitDailyLog($request->user(), $model);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatDailyLog($updated), __('Buku piket harian berhasil diajukan untuk ditinjau.'));
    }

    public function reviewDailyLog(Request $request, string $log): JsonResponse
    {
        $model = $this->resolveDailyLog($log);
        $validated = $request->validate([
            'review_notes' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $updated = $this->dutyService->reviewDailyLog($request->user(), $model, $validated['review_notes'] ?? null);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatDailyLog($updated), __('Buku piket harian telah ditinjau pimpinan.'));
    }

    public function gatePasses(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(StudentGatePass::STATUSES)],
            'pass_type' => ['nullable', Rule::in(StudentGatePass::TYPES)],
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
        ]);

        $passes = StudentGatePass::query()
            ->with(['student.user:id,name', 'classroom:id,name', 'requester:id,name', 'approver:id,name', 'gateExitVerifier:id,name', 'gateReturnVerifier:id,name', 'disciplineLog'])
            ->when(isset($validated['date']), fn ($q) => $q->where('pass_date', Carbon::parse($validated['date'])->toDateString()))
            ->when(isset($validated['status']), fn ($q) => $q->where('status', $validated['status']))
            ->when(isset($validated['pass_type']), fn ($q) => $q->where('pass_type', $validated['pass_type']))
            ->when(isset($validated['student_id']), fn ($q) => $q->where('student_id', (int) $validated['student_id']))
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (StudentGatePass $pass) => $this->formatGatePass($pass))
            ->values();

        return $this->successResponse($passes, __('Daftar gate pass siswa berhasil diambil.'));
    }

    public function createGatePass(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'student_uuid' => ['nullable', 'string'],
            'pass_date' => ['nullable', 'date'],
            'pass_type' => ['required', Rule::in(StudentGatePass::SESSION_EXCUSE_TYPES)],
            'reason' => ['required', 'string', 'max:1000'],
            'destination' => ['nullable', 'string', 'max:255'],
            'pickup_person_name' => ['nullable', 'string', 'max:120'],
            'pickup_person_relation' => ['nullable', 'string', 'max:60'],
            'uks_visit_id' => ['nullable', 'integer', 'exists:uks_visits,id'],
            'valid_from' => ['nullable', 'date'],
            'expected_return_at' => ['nullable', 'date'],
            'auto_approve' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = $this->resolveStudent($validated['student_id'] ?? null, $validated['student_uuid'] ?? null);
        if (! $student) {
            return $this->errorResponse(__('Siswa tidak ditemukan.'), 404);
        }

        try {
            $pass = $this->gatePassService->createPass($request->user(), $student, $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse(
            $this->formatGatePass($pass),
            $pass->status === StudentGatePass::STATUS_APPROVED
                ? __('Gate pass siswa berhasil diterbitkan dan disetujui.')
                : __('Pengajuan gate pass berhasil dikirim ke guru piket.'),
            201,
        );
    }

    public function approveGatePass(Request $request, string $pass): JsonResponse
    {
        $model = $this->resolveGatePass($pass);
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->gatePassService->approve($request->user(), $model, $validated['notes'] ?? null);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatGatePass($updated), __('Gate pass siswa disetujui.'));
    }

    public function rejectGatePass(Request $request, string $pass): JsonResponse
    {
        $model = $this->resolveGatePass($pass);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->gatePassService->reject($request->user(), $model, $validated['reason']);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatGatePass($updated), __('Gate pass siswa ditolak.'));
    }

    public function verifyGateExit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qr_token' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->gatePassService->verifyGateExit($request->user(), $validated['qr_token'], $validated['notes'] ?? null);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatGatePass($updated), __('Siswa terverifikasi keluar gerbang sekolah.'));
    }

    public function verifyGateReturn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qr_token' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->gatePassService->verifyGateReturn($request->user(), $validated['qr_token'], $validated['notes'] ?? null);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatGatePass($updated), __('Siswa terverifikasi kembali ke sekolah.'));
    }

    public function recordTardy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'student_uuid' => ['nullable', 'string'],
            'pass_date' => ['nullable', 'date'],
            'arrived_at' => ['nullable', 'date'],
            'late_minutes' => ['required', 'integer', 'min:1', 'max:360'],
            'reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $student = $this->resolveStudent($validated['student_id'] ?? null, $validated['student_uuid'] ?? null);
        if (! $student) {
            return $this->errorResponse(__('Siswa tidak ditemukan.'), 404);
        }

        try {
            $result = $this->gatePassService->recordMorningTardy($request->user(), $student, $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse([
            'gate_pass' => $this->formatGatePass($result['pass']),
            'monthly_tardy_count' => $result['monthly_tardy_count'],
            'monthly_threshold' => $result['monthly_threshold'],
            'threshold_reached' => $result['threshold_reached'],
            'discipline_log_created' => $result['discipline_log_created'],
        ], __('Keterlambatan gerbang pagi berhasil dicatat.'), 201);
    }

    /**
     * Student: Own gate passes & morning tardy history (with QR token for gate scan).
     */
    public function studentGatePasses(Request $request): JsonResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->first();
        if (! $student) {
            return $this->successResponse([], __('Riwayat gate pass siswa berhasil diambil.'));
        }

        $passes = StudentGatePass::query()
            ->with(['student.user:id,name', 'classroom:id,name', 'approver:id,name', 'gateExitVerifier:id,name', 'gateReturnVerifier:id,name'])
            ->where('student_id', $student->id)
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (StudentGatePass $pass) => $this->formatGatePass($pass))
            ->values();

        return $this->successResponse($passes, __('Riwayat gate pass siswa berhasil diambil.'));
    }

    /**
     * Parent: Gate passes across all children belonging to this parent.
     */
    public function parentGatePasses(Request $request): JsonResponse
    {
        $childIds = Student::query()->where('parent_id', $request->user()->id)->pluck('id');
        if ($childIds->isEmpty()) {
            return $this->successResponse([], __('Riwayat gate pass anak berhasil diambil.'));
        }

        $passes = StudentGatePass::query()
            ->with(['student.user:id,name', 'classroom:id,name', 'approver:id,name', 'gateExitVerifier:id,name', 'gateReturnVerifier:id,name'])
            ->whereIn('student_id', $childIds)
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (StudentGatePass $pass) => $this->formatGatePass($pass))
            ->values();

        return $this->successResponse($passes, __('Riwayat gate pass anak berhasil diambil.'));
    }

    /**
     * Parent: Gate passes for a specific child (anti-IDOR enforced).
     */
    public function parentChildGatePasses(Request $request, string $student): JsonResponse
    {
        $studentModel = ctype_digit($student)
            ? Student::findOrFail((int) $student)
            : Student::query()->where('uuid', $student)->firstOrFail();

        if ((int) $studentModel->parent_id !== (int) $request->user()->id) {
            return $this->errorResponse(__('Anda tidak berhak melihat riwayat gate pass siswa ini.'), 403);
        }

        $passes = StudentGatePass::query()
            ->with(['student.user:id,name', 'classroom:id,name', 'approver:id,name', 'gateExitVerifier:id,name', 'gateReturnVerifier:id,name'])
            ->where('student_id', $studentModel->id)
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (StudentGatePass $pass) => $this->formatGatePass($pass))
            ->values();

        return $this->successResponse($passes, __('Riwayat gate pass anak berhasil diambil.'));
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

    private function resolveSubstitution(string $key): TeacherSubstitution
    {
        return ctype_digit($key)
            ? TeacherSubstitution::findOrFail((int) $key)
            : TeacherSubstitution::query()->where('uuid', $key)->firstOrFail();
    }

    private function resolveDailyLog(string $key): DailyDutyLog
    {
        return ctype_digit($key)
            ? DailyDutyLog::findOrFail((int) $key)
            : DailyDutyLog::query()->where('uuid', $key)->firstOrFail();
    }

    private function resolveGatePass(string $key): StudentGatePass
    {
        return ctype_digit($key)
            ? StudentGatePass::findOrFail((int) $key)
            : StudentGatePass::query()->where('uuid', $key)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function formatDutySchedule(DutyTeacherSchedule $item): array
    {
        return [
            'id' => $item->id,
            'school_year_id' => $item->school_year_id,
            'day_of_week' => $item->day_of_week,
            'day_name' => $item->day_name,
            'user_id' => $item->user_id,
            'teacher_name' => $item->user?->name,
            'teacher_email' => $item->user?->email,
            'role_type' => $item->role_type,
            'is_active' => (bool) $item->is_active,
            'notes' => $item->notes,
        ];
    }

    /** @return array<string, mixed> */
    private function formatSubstitution(TeacherSubstitution $sub): array
    {
        return [
            'id' => $sub->id,
            'uuid' => $sub->uuid,
            'duty_date' => $sub->duty_date,
            'schedule_id' => $sub->schedule_id,
            'class_session_id' => $sub->class_session_id,
            'class_session_status' => $sub->classSession?->status,
            'classroom_id' => $sub->classroom_id,
            'classroom_name' => $sub->classroom?->name,
            'subject_id' => $sub->subject_id,
            'subject_name' => $sub->subject?->name,
            'session_start' => $sub->schedule?->session_start,
            'session_end' => $sub->schedule?->session_end,
            'original_teacher_id' => $sub->original_teacher_id,
            'original_teacher_name' => $sub->originalTeacher?->name,
            'substitute_teacher_id' => $sub->substitute_teacher_id,
            'substitute_teacher_name' => $sub->substituteTeacher?->name,
            'leave_request_id' => $sub->leave_request_id,
            'mode' => $sub->mode,
            'task_instruction' => $sub->task_instruction,
            'status' => $sub->status,
            'honor_eligible' => (bool) $sub->honor_eligible,
            'assigned_by' => $sub->assigned_by,
            'assigned_by_name' => $sub->assigner?->name,
            'notes' => $sub->notes,
        ];
    }

    /** @return array<string, mixed> */
    private function formatDailyLog(DailyDutyLog $log): array
    {
        return [
            'id' => $log->id,
            'uuid' => $log->uuid,
            'school_year_id' => $log->school_year_id,
            'duty_date' => $log->duty_date,
            'coordinator_id' => $log->coordinator_id,
            'coordinator_name' => $log->coordinator?->name,
            'summary_notes' => $log->summary_notes,
            'incidents_notes' => $log->incidents_notes,
            'guest_count' => $log->guest_count,
            'empty_class_count' => $log->empty_class_count,
            'status' => $log->status,
            'submitted_at' => $log->submitted_at?->toIso8601String(),
            'reviewed_by' => $log->reviewed_by,
            'reviewed_by_name' => $log->reviewer?->name,
            'reviewed_at' => $log->reviewed_at?->toIso8601String(),
            'review_notes' => $log->review_notes,
        ];
    }

    /** @return array<string, mixed> */
    private function formatGatePass(StudentGatePass $pass): array
    {
        return [
            'id' => $pass->id,
            'uuid' => $pass->uuid,
            'student_id' => $pass->student_id,
            'student_name' => $pass->student?->user?->name,
            'classroom_id' => $pass->classroom_id,
            'classroom_name' => $pass->classroom?->name,
            'pass_date' => $pass->pass_date,
            'pass_type' => $pass->pass_type,
            'pass_type_label' => $pass->typeLabel(),
            'reason' => $pass->reason,
            'destination' => $pass->destination,
            'pickup_person_name' => $pass->pickup_person_name,
            'pickup_person_relation' => $pass->pickup_person_relation,
            'uks_visit_id' => $pass->uks_visit_id,
            'valid_from' => $pass->valid_from?->toIso8601String(),
            'expected_return_at' => $pass->expected_return_at?->toIso8601String(),
            'actual_out_at' => $pass->actual_out_at?->toIso8601String(),
            'actual_return_at' => $pass->actual_return_at?->toIso8601String(),
            'late_minutes' => $pass->late_minutes,
            'qr_token' => $pass->qr_token,
            'verify_url' => route('gate-pass.verify', ['token' => $pass->qr_token]),
            'status' => $pass->status,
            'requested_by' => $pass->requested_by,
            'requested_by_name' => $pass->requester?->name,
            'approved_by' => $pass->approved_by,
            'approved_by_name' => $pass->approver?->name,
            'approved_at' => $pass->approved_at?->toIso8601String(),
            'gate_verified_out_by' => $pass->gate_verified_out_by,
            'gate_verified_out_by_name' => $pass->gateExitVerifier?->name,
            'gate_verified_in_by' => $pass->gate_verified_in_by,
            'gate_verified_in_by_name' => $pass->gateReturnVerifier?->name,
            'discipline_log_id' => $pass->discipline_log_id,
            'notes' => $pass->notes,
        ];
    }
}
