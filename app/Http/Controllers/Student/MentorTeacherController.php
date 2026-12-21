<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\MentorMentoringLog;
use App\Models\MentorTeacherAssignment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use App\Services\Student\MentorTeacherService;
use App\Support\Access\Roles;
use App\Support\Access\StudentDataAccess;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MentorTeacherController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected MentorTeacherService $mentorService,
    ) {}

    public function index(Request $request): JsonResponse|View
    {
        $actor = $request->user();
        $schoolYearId = $request->filled('school_year_id') ? (int) $request->query('school_year_id') : SchoolYear::active()?->id;
        $teacherIdFilter = $request->filled('teacher_id') ? (int) $request->query('teacher_id') : null;
        $canManageAssignments = $this->mentorService->canManageAssignments($actor);
        $mentees = $this->mentorService->myMentees($actor, $schoolYearId, $teacherIdFilter);

        if ($request->expectsJson()) {
            return $this->successResponse([
                'canManageAssignments' => $canManageAssignments,
                'mentees' => $mentees,
            ], __('Dasbor Guru Wali & bimbingan siswa berhasil diambil.'));
        }

        $schoolYears = SchoolYear::query()
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'status']);

        $teachers = collect();
        $students = collect();
        $allAssignments = collect();

        if ($canManageAssignments) {
            $eligibleRoles = array_values(array_unique([
                ...StudentDataAccess::TEACHER_ROLES,
                'wali_kelas',
                'bk',
                ...Roles::LEADERSHIP,
                'admin',
            ]));

            $teachers = User::query()
                ->whereIn('role', $eligibleRoles)
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'role']);

            $students = Student::query()
                ->with(['user:id,name', 'classroom:id,name'])
                ->where(function ($q) {
                    $q->whereNull('status')->orWhereIn('status', ['active', 'aktif']);
                })
                ->orderBy('id')
                ->get(['id', 'user_id', 'classroom_id', 'nis', 'status']);

            $allAssignments = MentorTeacherAssignment::query()
                ->with(['teacher:id,name,email', 'student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name'])
                ->withCount('logs')
                ->when($schoolYearId !== null, function ($q) use ($schoolYearId) {
                    $q->where(fn ($sub) => $sub
                        ->where('school_year_id', $schoolYearId)
                        ->orWhereNull('school_year_id'));
                })
                ->when($teacherIdFilter !== null, fn ($q) => $q->where('teacher_id', $teacherIdFilter))
                ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                ->latest('id')
                ->get();
        }

        return view('student.mentor.index', [
            'canManageAssignments' => $canManageAssignments,
            'mentees' => $mentees,
            'schoolYears' => $schoolYears,
            'selectedSchoolYearId' => $schoolYearId,
            'selectedTeacherId' => $teacherIdFilter,
            'teachers' => $teachers,
            'students' => $students,
            'allAssignments' => $allAssignments,
        ]);
    }

    public function menteeSummary(Request $request, Student $student): JsonResponse|View
    {
        try {
            $summary = $this->mentorService->getMenteeSummary($request->user(), $student);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($summary, __('Ringkasan 360 derajat siswa bimbingan berhasil diambil.'));
        }

        return view('student.mentor.summary', [
            'summary' => $summary,
            'student' => $student,
            'domains' => MentorMentoringLog::DOMAINS,
            'habitKeys' => MentorMentoringLog::HABIT_KEYS,
        ]);
    }

    public function storeAssignment(Request $request): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($assignment, __('Penugasan Guru Wali berhasil disimpan.'), 201);
        }

        return redirect()
            ->route('mentor.index', ['school_year_id' => $assignment->school_year_id])
            ->with('success', __('Penugasan Guru Wali berhasil disimpan.'));
    }

    public function carryOverAssignments(Request $request): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($result, __('Penugasan Guru Wali berhasil disalin ke tahun ajaran baru.'));
        }

        return redirect()
            ->route('mentor.index', ['school_year_id' => $toYear->id])
            ->with('success', __('Penugasan Guru Wali berhasil disalin: :copied disalin, :skipped dilewati.', [
                'copied' => $result['copied_count'],
                'skipped' => $result['skipped_count'],
            ]));
    }

    public function endAssignment(Request $request, MentorTeacherAssignment $assignment): JsonResponse|RedirectResponse
    {
        try {
            $updated = $this->mentorService->endAssignment($request->user(), $assignment);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Penugasan Guru Wali diakhiri.'));
        }

        return redirect()
            ->back()
            ->with('success', __('Penugasan Guru Wali diakhiri.'));
    }

    public function storeLog(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'session_date' => ['nullable', 'date'],
            'domain' => ['required', Rule::in(MentorMentoringLog::DOMAINS)],
            'habit_scores' => ['nullable', 'array'],
            'summary' => ['required', 'string', 'max:4000'],
            'follow_up_action' => ['nullable', 'string', 'max:2000'],
            'escalate_to_bk' => ['nullable', 'boolean'],
            'visible_to_parent' => ['nullable', 'boolean'],
        ]);

        $student = Student::findOrFail((int) $validated['student_id']);

        try {
            $log = $this->mentorService->recordMentoringLog($request->user(), $student, $validated);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($log, __('Catatan bimbingan Guru Wali berhasil disimpan.'), 201);
        }

        return redirect()
            ->route('mentor.mentees.summary', $student)
            ->with('success', __('Catatan bimbingan Guru Wali berhasil disimpan.'));
    }
}
