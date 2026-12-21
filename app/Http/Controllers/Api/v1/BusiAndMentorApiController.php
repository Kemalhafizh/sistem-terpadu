<?php

namespace App\Http\Controllers\Api\v1;

use App\Http\Controllers\Controller;
use App\Models\BusiDailyRecord;
use App\Models\BusiStudentException;
use App\Models\IslamicGraduationCertification;
use App\Models\MentorMentoringLog;
use App\Models\MentorTeacherAssignment;
use App\Models\MorningCharityCollection;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\Islamic\BusiProgramService;
use App\Services\Student\MentorTeacherService;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class BusiAndMentorApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected BusiProgramService $busiService,
        protected MentorTeacherService $mentorService,
    ) {}

    /**
     * Public non-PII QR verification for Syahadah Kelulusan Keislaman.
     */
    public function verifySyahadahPublic(string $token): JsonResponse
    {
        $payload = $this->busiService->publicSyahadahVerification($token);
        if ($payload === null) {
            return $this->errorResponse(__('Token QR Syahadah Keislaman tidak ditemukan.'), 404);
        }

        return $this->successResponse($payload, __('Status verifikasi Syahadah Keislaman berhasil diambil.'));
    }

    // ─────────────────────────────────────────────────────────────────────
    // F5. BUSI / BudAI Harian
    // ─────────────────────────────────────────────────────────────────────

    public function busiDailyIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
            'activity_type' => ['nullable', Rule::in(BusiDailyRecord::ACTIVITY_TYPES)],
        ]);

        $date = isset($validated['date'])
            ? Carbon::parse($validated['date'])->toDateString()
            : now()->toDateString();

        $records = BusiDailyRecord::query()
            ->with(['classroom:id,name', 'recorder:id,name', 'exceptions.student.user:id,name'])
            ->where('record_date', $date)
            ->when(isset($validated['classroom_id']), fn ($q) => $q->where('classroom_id', (int) $validated['classroom_id']))
            ->when(isset($validated['activity_type']), fn ($q) => $q->where('activity_type', $validated['activity_type']))
            ->orderBy('classroom_id')
            ->orderBy('activity_type')
            ->get()
            ->map(fn (BusiDailyRecord $record) => $this->formatBusiRecord($record))
            ->values();

        return $this->successResponse([
            'date' => $date,
            'permissions' => [
                'can_record_busi' => $this->busiService->canRecordBusi($request->user()),
                'can_verify_morning_charity' => $this->busiService->canVerifyMorningCharity($request->user()),
                'can_manage_certifications' => $this->busiService->canManageCertifications($request->user()),
            ],
            'summary' => $this->busiService->dailySummary($date),
            'records' => $records,
        ], __('Catatan harian BUSI/BudAI berhasil diambil.'));
    }

    public function busiDailySummary(Request $request): JsonResponse
    {
        $date = $request->filled('date')
            ? Carbon::parse((string) $request->query('date'))->toDateString()
            : now()->toDateString();

        return $this->successResponse(
            $this->busiService->dailySummary($date),
            __('Ringkasan harian BUSI/BudAI berhasil diambil.'),
        );
    }

    public function busiDailyStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'record_date' => ['nullable', 'date'],
            'activity_type' => ['required', Rule::in(BusiDailyRecord::ACTIVITY_TYPES)],
            'surah_name' => ['nullable', 'string', 'max:100'],
            'ayah_range' => ['nullable', 'string', 'max:60'],
            'total_students' => ['nullable', 'integer', 'min:0', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'exceptions' => ['nullable', 'array'],
            'exceptions.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'exceptions.*.status' => ['required', Rule::in(BusiStudentException::STATUSES)],
            'exceptions.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $record = $this->busiService->recordDailyActivity($request->user(), $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatBusiRecord($record), __('Catatan aktivitas BUSI harian berhasil disimpan.'), 201);
    }

    // ─────────────────────────────────────────────────────────────────────
    // F6. Sedekah Pagi Kolektif Kelas
    // ─────────────────────────────────────────────────────────────────────

    public function morningCharityIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'date' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(MorningCharityCollection::STATUSES)],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
        ]);

        $items = MorningCharityCollection::query()
            ->with(['classroom:id,name', 'collector:id,name', 'verifier:id,name', 'campaign:id,title'])
            ->when(isset($validated['date']), fn ($q) => $q->where('collection_date', Carbon::parse($validated['date'])->toDateString()))
            ->when(isset($validated['status']), fn ($q) => $q->where('status', $validated['status']))
            ->when(isset($validated['classroom_id']), fn ($q) => $q->where('classroom_id', (int) $validated['classroom_id']))
            ->latest('id')
            ->limit(100)
            ->get()
            ->map(fn (MorningCharityCollection $item) => $this->formatMorningCharity($item))
            ->values();

        return $this->successResponse($items, __('Daftar setoran Sedekah Pagi kolektif berhasil diambil.'));
    }

    public function morningCharityStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'collection_date' => ['nullable', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'charity_campaign_id' => ['nullable', 'integer', 'exists:charity_campaigns,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $collection = $this->busiService->submitMorningCharity($request->user(), $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatMorningCharity($collection), __('Setoran Sedekah Pagi kolektif berhasil dicatat.'), 201);
    }

    public function morningCharityVerify(Request $request, string $collection): JsonResponse
    {
        $model = $this->resolveMorningCharity($collection);
        $validated = $request->validate([
            'charity_campaign_id' => ['nullable', 'integer', 'exists:charity_campaigns,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->busiService->verifyMorningCharity(
                $request->user(),
                $model,
                isset($validated['charity_campaign_id']) ? (int) $validated['charity_campaign_id'] : null,
                $validated['notes'] ?? null,
            );
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatMorningCharity($updated), __('Setoran Sedekah Pagi berhasil diverifikasi.'));
    }

    public function morningCharityReject(Request $request, string $collection): JsonResponse
    {
        $model = $this->resolveMorningCharity($collection);
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->busiService->rejectMorningCharity($request->user(), $model, $validated['reason']);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatMorningCharity($updated), __('Setoran Sedekah Pagi ditolak.'));
    }

    public function morningCharityRecap(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'year' => ['nullable', 'integer', 'between:2020,2100'],
            'month' => ['nullable', 'integer', 'between:1,12'],
        ]);

        $year = (int) ($validated['year'] ?? now()->year);
        $month = (int) ($validated['month'] ?? now()->month);

        return $this->successResponse(
            $this->busiService->morningCharityRecap($year, $month),
            __('Rekap bulanan Sedekah Pagi kolektif berhasil diambil.'),
        );
    }

    // ─────────────────────────────────────────────────────────────────────
    // F7. Syahadah Kelulusan Keislaman
    // ─────────────────────────────────────────────────────────────────────

    public function certificationsIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'status' => ['nullable', Rule::in(IslamicGraduationCertification::STATUSES)],
            'classroom_id' => ['nullable', 'integer', 'exists:classrooms,id'],
        ]);

        $schoolYearId = isset($validated['school_year_id'])
            ? (int) $validated['school_year_id']
            : SchoolYear::active()?->id;

        $items = IslamicGraduationCertification::query()
            ->with(['student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name', 'examiner:id,name', 'verifier:id,name'])
            ->when($schoolYearId !== null, fn ($q) => $q->where('school_year_id', $schoolYearId))
            ->when(isset($validated['status']), fn ($q) => $q->where('status', $validated['status']))
            ->when(isset($validated['classroom_id']), fn ($q) => $q->whereHas('student', fn ($sq) => $sq->where('classroom_id', (int) $validated['classroom_id'])))
            ->latest('id')
            ->limit(150)
            ->get()
            ->map(fn (IslamicGraduationCertification $cert) => $this->formatCertification($cert))
            ->values();

        return $this->successResponse($items, __('Daftar Syahadah Kelulusan Keislaman berhasil diambil.'));
    }

    public function certificationsStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'student_uuid' => ['nullable', 'string'],
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'tahfidz_juz_achieved' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'btaq_predicate' => ['nullable', Rule::in(IslamicGraduationCertification::PREDICATES)],
            'ibadah_practice_predicate' => ['nullable', Rule::in(IslamicGraduationCertification::PREDICATES)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = $this->resolveStudent($validated['student_id'] ?? null, $validated['student_uuid'] ?? null);
        if (! $student) {
            return $this->errorResponse(__('Siswa tidak ditemukan.'), 404);
        }

        try {
            $cert = $this->busiService->upsertCertification($request->user(), $student, $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatCertification($cert), __('Penilaian Syahadah Keislaman berhasil disimpan.'), 201);
    }

    public function certificationsVerify(Request $request, string $certification): JsonResponse
    {
        $model = $this->resolveCertification($certification);
        $validated = $request->validate([
            'certificate_number' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $updated = $this->busiService->verifyAndIssueCertification(
                $request->user(),
                $model,
                $validated['certificate_number'] ?? null,
            );
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatCertification($updated), __('Syahadah Kelulusan Keislaman resmi disahkan.'));
    }

    // ─────────────────────────────────────────────────────────────────────
    // E9. Guru Wali & SIPENDIKAR 7 KASIAT
    // ─────────────────────────────────────────────────────────────────────

    public function mentorMentees(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $actor = $request->user();
        $assignments = $this->mentorService->myMentees(
            $actor,
            isset($validated['school_year_id']) ? (int) $validated['school_year_id'] : null,
            isset($validated['teacher_id']) ? (int) $validated['teacher_id'] : null,
        );

        return $this->successResponse([
            'permissions' => [
                'can_manage_assignments' => $this->mentorService->canManageAssignments($actor),
            ],
            'mentees' => $assignments->map(fn (MentorTeacherAssignment $a) => $this->formatAssignment($a))->values(),
        ], __('Daftar siswa bimbingan Guru Wali berhasil diambil.'));
    }

    public function mentorMenteeSummary(Request $request, string $student): JsonResponse
    {
        $studentModel = $this->resolveStudentRouteParam($student);

        try {
            $summary = $this->mentorService->getMenteeSummary($request->user(), $studentModel);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        $summary['recent_logs'] = $summary['recent_logs']
            ->map(fn (MentorMentoringLog $log) => $this->formatMentoringLog($log))
            ->values();

        return $this->successResponse($summary, __('Ringkasan 360 derajat siswa bimbingan berhasil diambil.'));
    }

    public function mentorAssignmentsIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'teacher_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['nullable', Rule::in(MentorTeacherAssignment::STATUSES)],
        ]);

        $actor = $request->user();
        $schoolYearId = isset($validated['school_year_id'])
            ? (int) $validated['school_year_id']
            : SchoolYear::active()?->id;

        $query = MentorTeacherAssignment::query()
            ->with(['teacher:id,name,email', 'student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name'])
            ->withCount('logs')
            ->when($schoolYearId !== null, fn ($q) => $q->where('school_year_id', $schoolYearId))
            ->when(isset($validated['status']), fn ($q) => $q->where('status', $validated['status']));

        if ($this->mentorService->canManageAssignments($actor)) {
            $query->when(isset($validated['teacher_id']), fn ($q) => $q->where('teacher_id', (int) $validated['teacher_id']));
        } else {
            $query->where('teacher_id', $actor->id);
        }

        $items = $query->orderBy('id')->limit(200)->get()
            ->map(fn (MentorTeacherAssignment $a) => $this->formatAssignment($a))
            ->values();

        return $this->successResponse($items, __('Daftar penugasan Guru Wali berhasil diambil.'));
    }

    public function mentorAssignmentsStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'teacher_id' => ['required', 'integer', 'exists:users,id'],
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $assignment = $this->mentorService->assignMentor($request->user(), $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatAssignment($assignment), __('Penugasan Guru Wali berhasil disimpan.'), 201);
    }

    public function mentorAssignmentsCarryOver(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'from_school_year_id' => ['required', 'integer', 'exists:school_years,id'],
            'to_school_year_id' => ['required', 'integer', 'exists:school_years,id'],
        ]);

        $fromYear = SchoolYear::findOrFail((int) $validated['from_school_year_id']);
        $toYear = SchoolYear::findOrFail((int) $validated['to_school_year_id']);

        try {
            $result = $this->mentorService->carryOverFromPreviousYear($request->user(), $fromYear, $toYear);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($result, __('Penugasan Guru Wali berhasil disalin ke tahun ajaran berikutnya.'));
    }

    public function mentorAssignmentsEnd(Request $request, MentorTeacherAssignment $assignment): JsonResponse
    {
        try {
            $updated = $this->mentorService->endAssignment($request->user(), $assignment);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatAssignment($updated), __('Penugasan Guru Wali telah diakhiri.'));
    }

    public function mentorLogsIndex(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['nullable', 'integer', 'exists:students,id'],
            'domain' => ['nullable', Rule::in(MentorMentoringLog::DOMAINS)],
        ]);

        $actor = $request->user();
        $query = MentorMentoringLog::query()
            ->with(['teacher:id,name', 'student.user:id,name', 'student.classroom:id,name', 'counselingSession:id,uuid,status,category'])
            ->when(isset($validated['domain']), fn ($q) => $q->where('domain', $validated['domain']));

        if (isset($validated['student_id'])) {
            $student = Student::findOrFail((int) $validated['student_id']);
            if (! $this->mentorService->canViewMentee($actor, $student)) {
                return $this->errorResponse(__('Anda tidak berhak melihat log bimbingan siswa ini.'), 403);
            }
            $query->where('student_id', $student->id);
        } elseif (! $this->mentorService->canManageAssignments($actor) && ! in_array('bk', $actor->effectiveRoles(), true)) {
            $menteeIds = MentorTeacherAssignment::query()
                ->active()
                ->where('teacher_id', $actor->id)
                ->pluck('student_id');
            $query->whereIn('student_id', $menteeIds);
        }

        $logs = $query->orderByDesc('session_date')->orderByDesc('id')->limit(100)->get()
            ->map(fn (MentorMentoringLog $log) => $this->formatMentoringLog($log))
            ->values();

        return $this->successResponse($logs, __('Daftar log bimbingan Guru Wali berhasil diambil.'));
    }

    public function mentorLogsStore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['nullable', 'integer'],
            'student_uuid' => ['nullable', 'string'],
            'session_date' => ['nullable', 'date'],
            'domain' => ['required', Rule::in(MentorMentoringLog::DOMAINS)],
            'habit_scores' => ['nullable', 'array'],
            'summary' => ['required', 'string', 'max:4000'],
            'follow_up_action' => ['nullable', 'string', 'max:2000'],
            'escalate_to_bk' => ['nullable', 'boolean'],
            'visible_to_parent' => ['nullable', 'boolean'],
        ]);

        $student = $this->resolveStudent($validated['student_id'] ?? null, $validated['student_uuid'] ?? null);
        if (! $student) {
            return $this->errorResponse(__('Siswa tidak ditemukan.'), 404);
        }

        try {
            $log = $this->mentorService->recordMentoringLog($request->user(), $student, $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($this->formatMentoringLog($log), __('Catatan bimbingan Guru Wali berhasil disimpan.'), 201);
    }

    // ─────────────────────────────────────────────────────────────────────
    // Portal Siswa & Orang Tua (Anti-IDOR & Confidential Filtering)
    // ─────────────────────────────────────────────────────────────────────

    public function studentCertification(Request $request): JsonResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->first();
        if (! $student) {
            return $this->successResponse(null, __('Data Syahadah Keislaman siswa belum tersedia.'));
        }

        $cert = IslamicGraduationCertification::query()
            ->with(['student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name', 'examiner:id,name', 'verifier:id,name'])
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        return $this->successResponse(
            $cert ? $this->formatCertification($cert) : null,
            __('Data Syahadah Keislaman siswa berhasil diambil.'),
        );
    }

    public function studentMentoring(Request $request): JsonResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->first();
        if (! $student) {
            return $this->successResponse(['assignment' => null, 'logs' => []], __('Data bimbingan Guru Wali berhasil diambil.'));
        }

        $assignment = MentorTeacherAssignment::query()
            ->with(['teacher:id,name,email', 'schoolYear:id,name', 'student.user:id,name', 'student.classroom:id,name'])
            ->active()
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        $logs = MentorMentoringLog::query()
            ->with(['teacher:id,name', 'student.user:id,name', 'student.classroom:id,name'])
            ->where('student_id', $student->id)
            ->where('visible_to_parent', true)
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (MentorMentoringLog $log) => $this->formatMentoringLog($log, includeCounseling: false))
            ->values();

        return $this->successResponse([
            'assignment' => $assignment ? $this->formatAssignment($assignment) : null,
            'logs' => $logs,
        ], __('Data bimbingan Guru Wali siswa berhasil diambil.'));
    }

    public function parentMentoring(Request $request): JsonResponse
    {
        $childIds = Student::query()->where('parent_id', $request->user()->id)->pluck('id');
        if ($childIds->isEmpty()) {
            return $this->successResponse([], __('Catatan bimbingan Guru Wali anak berhasil diambil.'));
        }

        $logs = MentorMentoringLog::query()
            ->with(['teacher:id,name', 'student.user:id,name', 'student.classroom:id,name'])
            ->whereIn('student_id', $childIds)
            ->where('visible_to_parent', true)
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (MentorMentoringLog $log) => $this->formatMentoringLog($log, includeCounseling: false))
            ->values();

        return $this->successResponse($logs, __('Catatan bimbingan Guru Wali anak berhasil diambil.'));
    }

    public function parentChildMentoring(Request $request, string $student): JsonResponse
    {
        $studentModel = $this->resolveStudentRouteParam($student);
        if ((int) $studentModel->parent_id !== (int) $request->user()->id) {
            return $this->errorResponse(__('Anda tidak berhak melihat catatan bimbingan siswa ini.'), 403);
        }

        $assignment = MentorTeacherAssignment::query()
            ->with(['teacher:id,name,email', 'schoolYear:id,name', 'student.user:id,name', 'student.classroom:id,name'])
            ->active()
            ->where('student_id', $studentModel->id)
            ->latest('id')
            ->first();

        $logs = MentorMentoringLog::query()
            ->with(['teacher:id,name', 'student.user:id,name', 'student.classroom:id,name'])
            ->where('student_id', $studentModel->id)
            ->where('visible_to_parent', true)
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (MentorMentoringLog $log) => $this->formatMentoringLog($log, includeCounseling: false))
            ->values();

        return $this->successResponse([
            'assignment' => $assignment ? $this->formatAssignment($assignment) : null,
            'logs' => $logs,
        ], __('Catatan bimbingan Guru Wali anak berhasil diambil.'));
    }

    public function parentChildCertification(Request $request, string $student): JsonResponse
    {
        $studentModel = $this->resolveStudentRouteParam($student);
        if ((int) $studentModel->parent_id !== (int) $request->user()->id) {
            return $this->errorResponse(__('Anda tidak berhak melihat Syahadah Keislaman siswa ini.'), 403);
        }

        $cert = IslamicGraduationCertification::query()
            ->with(['student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name', 'examiner:id,name', 'verifier:id,name'])
            ->where('student_id', $studentModel->id)
            ->latest('id')
            ->first();

        return $this->successResponse(
            $cert ? $this->formatCertification($cert) : null,
            __('Data Syahadah Keislaman anak berhasil diambil.'),
        );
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

    private function resolveMorningCharity(string $key): MorningCharityCollection
    {
        return ctype_digit($key)
            ? MorningCharityCollection::findOrFail((int) $key)
            : MorningCharityCollection::query()->where('uuid', $key)->firstOrFail();
    }

    private function resolveCertification(string $key): IslamicGraduationCertification
    {
        return ctype_digit($key)
            ? IslamicGraduationCertification::findOrFail((int) $key)
            : IslamicGraduationCertification::query()->where('uuid', $key)->firstOrFail();
    }

    /** @return array<string, mixed> */
    private function formatBusiRecord(BusiDailyRecord $record): array
    {
        return [
            'id' => $record->id,
            'uuid' => $record->uuid,
            'school_year_id' => $record->school_year_id,
            'classroom_id' => $record->classroom_id,
            'classroom_name' => $record->classroom?->name,
            'record_date' => $record->record_date,
            'activity_type' => $record->activity_type,
            'activity_label' => $record->activityLabel(),
            'surah_name' => $record->surah_name,
            'ayah_range' => $record->ayah_range,
            'total_students' => $record->total_students,
            'present_count' => $record->present_count,
            'exempt_count' => $record->exempt_count,
            'absent_count' => $record->absent_count,
            'recorded_by' => $record->recorded_by,
            'recorded_by_name' => $record->recorder?->name,
            'notes' => $record->notes,
            'exceptions' => $record->exceptions->map(fn (BusiStudentException $e) => [
                'id' => $e->id,
                'student_id' => $e->student_id,
                'student_name' => $e->student?->user?->name,
                'status' => $e->status,
                'notes' => $e->notes,
            ])->values()->all(),
        ];
    }

    /** @return array<string, mixed> */
    private function formatMorningCharity(MorningCharityCollection $item): array
    {
        return [
            'id' => $item->id,
            'uuid' => $item->uuid,
            'school_year_id' => $item->school_year_id,
            'classroom_id' => $item->classroom_id,
            'classroom_name' => $item->classroom?->name,
            'collection_date' => $item->collection_date,
            'amount' => (float) $item->amount,
            'collected_by' => $item->collected_by,
            'collected_by_name' => $item->collector?->name,
            'charity_campaign_id' => $item->charity_campaign_id,
            'charity_campaign_title' => $item->campaign?->title,
            'charity_donation_id' => $item->charity_donation_id,
            'status' => $item->status,
            'verified_by' => $item->verified_by,
            'verified_by_name' => $item->verifier?->name,
            'verified_at' => $item->verified_at?->toIso8601String(),
            'receipt_number' => $item->receipt_number,
            'notes' => $item->notes,
        ];
    }

    /** @return array<string, mixed> */
    private function formatCertification(IslamicGraduationCertification $cert): array
    {
        return [
            'id' => $cert->id,
            'uuid' => $cert->uuid,
            'school_year_id' => $cert->school_year_id,
            'school_year_name' => $cert->schoolYear?->name,
            'student_id' => $cert->student_id,
            'student_name' => $cert->student?->user?->name,
            'classroom_name' => $cert->student?->classroom?->name,
            'tahfidz_juz_achieved' => (float) $cert->tahfidz_juz_achieved,
            'btaq_predicate' => $cert->btaq_predicate,
            'btaq_predicate_label' => IslamicGraduationCertification::predicateLabel($cert->btaq_predicate),
            'ibadah_practice_predicate' => $cert->ibadah_practice_predicate,
            'ibadah_practice_predicate_label' => IslamicGraduationCertification::predicateLabel($cert->ibadah_practice_predicate),
            'status' => $cert->status,
            'certificate_number' => $cert->certificate_number,
            'verification_token' => $cert->verification_token,
            'verify_url' => $cert->verification_token ? route('syahadah.verify', ['token' => $cert->verification_token]) : null,
            'examiner_id' => $cert->examiner_id,
            'examiner_name' => $cert->examiner?->name,
            'verified_by' => $cert->verified_by,
            'verified_by_name' => $cert->verifier?->name,
            'verified_at' => $cert->verified_at?->toIso8601String(),
            'notes' => $cert->notes,
        ];
    }

    /** @return array<string, mixed> */
    private function formatAssignment(MentorTeacherAssignment $assignment): array
    {
        return [
            'id' => $assignment->id,
            'school_year_id' => $assignment->school_year_id,
            'school_year_name' => $assignment->schoolYear?->name,
            'teacher_id' => $assignment->teacher_id,
            'teacher_name' => $assignment->teacher?->name,
            'teacher_email' => $assignment->teacher?->email,
            'student_id' => $assignment->student_id,
            'student_uuid' => $assignment->student?->uuid,
            'student_name' => $assignment->student?->user?->name,
            'classroom_name' => $assignment->student?->classroom?->name,
            'status' => $assignment->status,
            'logs_count' => isset($assignment->logs_count) ? (int) $assignment->logs_count : null,
            'notes' => $assignment->notes,
        ];
    }

    /** @return array<string, mixed> */
    private function formatMentoringLog(MentorMentoringLog $log, bool $includeCounseling = true): array
    {
        return [
            'id' => $log->id,
            'uuid' => $log->uuid,
            'assignment_id' => $log->assignment_id,
            'student_id' => $log->student_id,
            'student_name' => $log->student?->user?->name,
            'classroom_name' => $log->student?->classroom?->name,
            'teacher_id' => $log->teacher_id,
            'teacher_name' => $log->teacher?->name,
            'session_date' => $log->session_date,
            'domain' => $log->domain,
            'habit_scores' => $log->habit_scores,
            'summary' => $log->summary,
            'follow_up_action' => $log->follow_up_action,
            'escalated_to_bk' => $includeCounseling ? (bool) $log->escalated_to_bk : false,
            'counseling_session_id' => $includeCounseling ? $log->counseling_session_id : null,
            'counseling_session_status' => $includeCounseling ? $log->counselingSession?->status : null,
            'visible_to_parent' => (bool) $log->visible_to_parent,
        ];
    }
}
