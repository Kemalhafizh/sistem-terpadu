<?php

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\MentorMentoringLog;
use App\Models\MentorTeacherAssignment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\Student\MentorTeacherService;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MentorTeacherController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected MentorTeacherService $mentorService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        $schoolYearId = $request->filled('school_year_id') ? (int) $request->query('school_year_id') : SchoolYear::active()?->id;
        $teacherIdFilter = $request->filled('teacher_id') ? (int) $request->query('teacher_id') : null;

        return $this->successResponse([
            'canManageAssignments' => $this->mentorService->canManageAssignments($actor),
            'mentees' => $this->mentorService->myMentees($actor, $schoolYearId, $teacherIdFilter),
        ], __('Dasbor Guru Wali & bimbingan siswa berhasil diambil.'));
    }

    public function menteeSummary(Request $request, Student $student): JsonResponse
    {
        try {
            $summary = $this->mentorService->getMenteeSummary($request->user(), $student);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($summary, __('Ringkasan 360 derajat siswa bimbingan berhasil diambil.'));
    }

    public function storeAssignment(Request $request): JsonResponse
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

        return $this->successResponse($assignment, __('Penugasan Guru Wali berhasil disimpan.'), 201);
    }

    public function carryOverAssignments(Request $request): JsonResponse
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

        return $this->successResponse($result, __('Penugasan Guru Wali berhasil disalin ke tahun ajaran baru.'));
    }

    public function endAssignment(Request $request, MentorTeacherAssignment $assignment): JsonResponse
    {
        try {
            $updated = $this->mentorService->endAssignment($request->user(), $assignment);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Penugasan Guru Wali diakhiri.'));
    }

    public function storeLog(Request $request): JsonResponse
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
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($log, __('Catatan bimbingan Guru Wali berhasil disimpan.'), 201);
    }
}
