<?php

namespace App\Services\Operations;

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\ClassSession;
use App\Models\DailyDutyLog;
use App\Models\DutyTeacherSchedule;
use App\Models\LeaveRequest;
use App\Models\Schedule;
use App\Models\SchoolYear;
use App\Models\StudentGatePass;
use App\Models\TeacherSubstitution;
use App\Models\User;
use App\Notifications\TeacherSubstitutionNotification;
use App\Services\Academic\ClassSessionService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DutyTeacherService
{
    public const DUTY_ADMIN_ROLES = [
        'superadmin',
        'admin',
        'kepala_sekolah',
        'kepsek',
        'waka_kurikulum',
        'waka_kesiswaan',
        'koordinator_piket',
    ];

    public const LOG_REVIEWER_ROLES = [
        'superadmin',
        'admin',
        'kepala_sekolah',
        'kepsek',
        'waka_kurikulum',
        'waka_kesiswaan',
    ];

    public function __construct(
        protected ClassSessionService $classSessionService,
    ) {}

    /**
     * Layer-3 auto-authorization: checks whether the teacher is scheduled on duty on the given date.
     */
    public function isOnDuty(User $user, ?Carbon $date = null): bool
    {
        $date ??= now();
        $dayOfWeek = $date->dayOfWeekIso;
        if ($dayOfWeek < 1 || $dayOfWeek > 6) {
            return false;
        }

        $activeSchoolYearId = SchoolYear::active()?->id;

        return DutyTeacherSchedule::query()
            ->active()
            ->where('user_id', $user->id)
            ->where('day_of_week', $dayOfWeek)
            ->when($activeSchoolYearId !== null, function ($q) use ($activeSchoolYearId) {
                $q->where(fn ($sub) => $sub
                    ->where('school_year_id', $activeSchoolYearId)
                    ->orWhereNull('school_year_id'));
            })
            ->exists();
    }

    public function canManageSchedules(User $user): bool
    {
        if ($user->hasPermission('piket.kelola')
            || $user->hasPermission('kurikulum.kelola')
            || $user->hasPermission('kesiswaan.kelola')) {
            return true;
        }

        return array_intersect($user->effectiveRoles(), self::DUTY_ADMIN_ROLES) !== [];
    }

    public function canManageDuty(User $user, ?Carbon $date = null): bool
    {
        $date ??= now();

        if ($this->canManageSchedules($user)) {
            return true;
        }

        return $this->isOnDuty($user, $date);
    }

    public function canReviewDutyLog(User $user): bool
    {
        if ($user->hasPermission('pimpinan.mengesahkan')) {
            return true;
        }

        return array_intersect($user->effectiveRoles(), self::LOG_REVIEWER_ROLES) !== [];
    }

    /**
     * @return Collection<int, DutyTeacherSchedule>
     */
    public function listSchedules(?int $schoolYearId = null, ?int $dayOfWeek = null): Collection
    {
        $schoolYearId ??= SchoolYear::active()?->id;

        return DutyTeacherSchedule::query()
            ->with(['user:id,name,email,role', 'schoolYear:id,name'])
            ->when($schoolYearId !== null, function ($q) use ($schoolYearId) {
                $q->where(fn ($sub) => $sub
                    ->where('school_year_id', $schoolYearId)
                    ->orWhereNull('school_year_id'));
            })
            ->when($dayOfWeek !== null, fn ($q) => $q->where('day_of_week', $dayOfWeek))
            ->orderBy('day_of_week')
            ->orderByRaw("CASE WHEN role_type = 'koordinator' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();
    }

    public function upsertSchedule(User $actor, array $data): DutyTeacherSchedule
    {
        if (! $this->canManageSchedules($actor)) {
            throw new AuthorizationException(__('Anda tidak berhak mengatur jadwal guru piket.'));
        }

        $schoolYearId = $data['school_year_id'] ?? SchoolYear::active()?->id;
        $dayOfWeek = (int) $data['day_of_week'];
        $userId = (int) $data['user_id'];

        $schedule = DutyTeacherSchedule::query()->updateOrCreate(
            [
                'school_year_id' => $schoolYearId,
                'day_of_week' => $dayOfWeek,
                'user_id' => $userId,
            ],
            [
                'role_type' => $data['role_type'] ?? DutyTeacherSchedule::ROLE_ANGGOTA,
                'is_active' => array_key_exists('is_active', $data) ? (bool) $data['is_active'] : true,
                'notes' => $data['notes'] ?? null,
            ]
        );

        $this->audit($actor, 'duty_schedule.upserted', $schedule, [
            'day_of_week' => $dayOfWeek,
            'user_id' => $userId,
            'role_type' => $schedule->role_type,
        ]);

        return $schedule->load(['user:id,name,email,role', 'schoolYear:id,name']);
    }

    public function deleteSchedule(User $actor, DutyTeacherSchedule $schedule): void
    {
        if (! $this->canManageSchedules($actor)) {
            throw new AuthorizationException(__('Anda tidak berhak menghapus jadwal guru piket.'));
        }

        $this->audit($actor, 'duty_schedule.deleted', $schedule, [
            'day_of_week' => $schedule->day_of_week,
            'user_id' => $schedule->user_id,
        ]);

        $schedule->delete();
    }

    /**
     * Build the daily operational board for duty teachers & curriculum/student-affairs leadership.
     *
     * @return array<string, mixed>
     */
    public function getDailyBoard(string $date): array
    {
        $carbon = Carbon::parse($date);
        $dateStr = $carbon->toDateString();
        $dayOfWeek = $carbon->dayOfWeekIso;
        $dayName = ClassSessionService::dayName($carbon);
        $activeSchoolYearId = SchoolYear::active()?->id;
        $currentAcademicYear = AcademicYear::current();

        $dutyTeachers = DutyTeacherSchedule::query()
            ->with('user:id,name,email,role')
            ->active()
            ->where('day_of_week', $dayOfWeek)
            ->when($activeSchoolYearId !== null, function ($q) use ($activeSchoolYearId) {
                $q->where(fn ($sub) => $sub
                    ->where('school_year_id', $activeSchoolYearId)
                    ->orWhereNull('school_year_id'));
            })
            ->orderByRaw("CASE WHEN role_type = 'koordinator' THEN 0 ELSE 1 END")
            ->orderBy('id')
            ->get();

        $approvedLeaves = LeaveRequest::query()
            ->with(['employee.user:id,name,email'])
            ->approvedBetween($dateStr, $dateStr)
            ->get();

        $leaveByUserId = $approvedLeaves
            ->filter(fn (LeaveRequest $leave) => $leave->employee?->user_id !== null)
            ->keyBy(fn (LeaveRequest $leave) => (int) $leave->employee->user_id);

        $absentTeacherIds = $leaveByUserId->keys()->all();

        $substitutions = TeacherSubstitution::query()
            ->with([
                'schedule:id,day,session_start,session_end,classroom_id,subject_id,teacher_id',
                'classroom:id,name',
                'subject:id,name',
                'originalTeacher:id,name',
                'substituteTeacher:id,name',
                'classSession:id,status,actual_start,actual_end',
                'assigner:id,name',
            ])
            ->where('duty_date', $dateStr)
            ->orderBy('id')
            ->get();

        $activeSubScheduleIds = $substitutions
            ->where('status', '!=', TeacherSubstitution::STATUS_CANCELLED)
            ->pluck('schedule_id')
            ->all();

        $affectedSchedules = $absentTeacherIds === []
            ? collect()
            : Schedule::query()
                ->with(['classroom:id,name', 'subject:id,name', 'teacher:id,name'])
                ->where('day', $dayName)
                ->whereIn('teacher_id', $absentTeacherIds)
                ->when($currentAcademicYear, fn ($q) => $q->where('academic_year_id', $currentAcademicYear->id))
                ->orderBy('session_start')
                ->get();

        $unassignedSlots = $affectedSchedules
            ->reject(fn (Schedule $schedule) => in_array($schedule->id, $activeSubScheduleIds, true))
            ->values();

        // Empty class alerts: scheduled sessions past 15-minute grace window today + unassigned absent teacher schedules
        $overdueSessions = ClassSession::query()
            ->with(['classroom:id,name', 'subject:id,name', 'teacher:id,name', 'substituteTeacher:id,name'])
            ->forDate($dateStr)
            ->where('status', ClassSession::STATUS_SCHEDULED)
            ->get()
            ->filter(fn (ClassSession $session) => $dateStr === now()->toDateString()
                && $session->scheduledStartAt()->copy()->addMinutes(15)->lt(now()))
            ->values();

        $gatePasses = StudentGatePass::query()
            ->with(['student.user:id,name', 'classroom:id,name', 'approver:id,name', 'requester:id,name'])
            ->where('pass_date', $dateStr)
            ->whereIn('pass_type', StudentGatePass::SESSION_EXCUSE_TYPES)
            ->latest('id')
            ->get();

        $morningTardies = StudentGatePass::query()
            ->with(['student.user:id,name', 'classroom:id,name', 'disciplineLog'])
            ->where('pass_date', $dateStr)
            ->where('pass_type', StudentGatePass::TYPE_KETERLAMBATAN_MASUK)
            ->latest('id')
            ->get();

        $dailyLog = DailyDutyLog::query()
            ->with(['coordinator:id,name', 'reviewer:id,name'])
            ->where('duty_date', $dateStr)
            ->first();

        return [
            'date' => $dateStr,
            'day_name' => $dayName,
            'day_of_week' => $dayOfWeek,
            'summary' => [
                'duty_teacher_count' => $dutyTeachers->count(),
                'teachers_on_leave_count' => $leaveByUserId->count(),
                'unassigned_slots_count' => $unassignedSlots->count(),
                'substitutions_count' => $substitutions->where('status', '!=', TeacherSubstitution::STATUS_CANCELLED)->count(),
                'empty_class_count' => $unassignedSlots->count() + $overdueSessions->count(),
                'active_gate_passes_count' => $gatePasses->whereIn('status', [StudentGatePass::STATUS_APPROVED, StudentGatePass::STATUS_CHECKED_OUT])->count(),
                'checked_out_count' => $gatePasses->where('status', StudentGatePass::STATUS_CHECKED_OUT)->count(),
                'tardy_count' => $morningTardies->count(),
            ],
            'duty_teachers' => $dutyTeachers,
            'teachers_on_leave' => $approvedLeaves->values(),
            'unassigned_slots' => $unassignedSlots->map(function (Schedule $schedule) use ($leaveByUserId) {
                $leave = $leaveByUserId->get((int) $schedule->teacher_id);

                return [
                    'schedule_id' => $schedule->id,
                    'day' => $schedule->day,
                    'session_start' => $schedule->session_start,
                    'session_end' => $schedule->session_end,
                    'classroom_id' => $schedule->classroom_id,
                    'classroom_name' => $schedule->classroom?->name,
                    'subject_id' => $schedule->subject_id,
                    'subject_name' => $schedule->subject?->name,
                    'teacher_id' => $schedule->teacher_id,
                    'teacher_name' => $schedule->teacher?->name,
                    'leave_request_id' => $leave?->id,
                    'leave_type' => $leave?->type,
                    'leave_reason' => $leave?->reason,
                ];
            })->all(),
            'overdue_sessions' => $overdueSessions,
            'substitutions' => $substitutions,
            'gate_passes' => $gatePasses,
            'morning_tardies' => $morningTardies,
            'daily_log' => $dailyLog,
        ];
    }

    /**
     * Assign a substitute teacher (inval), independent task, or merged class to a timetable slot.
     */
    public function assignSubstitution(User $actor, array $data): TeacherSubstitution
    {
        $dutyDate = Carbon::parse((string) $data['duty_date'])->toDateString();
        if (! $this->canManageDuty($actor, Carbon::parse($dutyDate))) {
            throw new AuthorizationException(__('Anda bukan guru piket atau pengelola piket pada tanggal ini.'));
        }

        /** @var Schedule $schedule */
        $schedule = Schedule::with(['classroom.teacher', 'subject', 'teacher'])->findOrFail((int) $data['schedule_id']);
        $mode = (string) ($data['mode'] ?? TeacherSubstitution::MODE_INVAL_TEACHER);
        $substituteTeacherId = isset($data['substitute_teacher_id']) ? (int) $data['substitute_teacher_id'] : null;

        if ($mode === TeacherSubstitution::MODE_INVAL_TEACHER) {
            if ($substituteTeacherId === null) {
                throw ValidationException::withMessages([
                    'substitute_teacher_id' => __('Guru pengganti wajib dipilih untuk mode inval.'),
                ]);
            }
            if ($substituteTeacherId === (int) $schedule->teacher_id) {
                throw ValidationException::withMessages([
                    'substitute_teacher_id' => __('Guru pengganti tidak boleh sama dengan guru pengampu asal.'),
                ]);
            }

            $this->assertSubstituteTeacherAvailable($substituteTeacherId, $schedule, $dutyDate);
        }

        if ($mode === TeacherSubstitution::MODE_INDEPENDENT_TASK && blank($data['task_instruction'] ?? null)) {
            throw ValidationException::withMessages([
                'task_instruction' => __('Instruksi tugas mandiri wajib diisi untuk mode tugas mandiri.'),
            ]);
        }

        $leaveRequestId = $data['leave_request_id'] ?? null;
        if ($leaveRequestId === null) {
            $leaveRequestId = LeaveRequest::query()
                ->approvedBetween($dutyDate, $dutyDate)
                ->whereHas('employee', fn ($q) => $q->where('user_id', $schedule->teacher_id))
                ->value('id');
        }

        $substitution = DB::transaction(function () use ($actor, $schedule, $dutyDate, $mode, $substituteTeacherId, $leaveRequestId, $data) {
            $session = $this->classSessionService->materialize($schedule, $dutyDate);

            if ($session && in_array($session->status, [ClassSession::STATUS_SCHEDULED, ClassSession::STATUS_ACTIVE], true)) {
                $session->update([
                    'substitute_teacher_id' => $substituteTeacherId,
                    'substitution_mode' => $mode,
                ]);
            }

            $sub = TeacherSubstitution::query()->updateOrCreate(
                [
                    'duty_date' => $dutyDate,
                    'schedule_id' => $schedule->id,
                ],
                [
                    'class_session_id' => $session?->id,
                    'classroom_id' => $schedule->classroom_id,
                    'subject_id' => $schedule->subject_id,
                    'original_teacher_id' => $schedule->teacher_id,
                    'substitute_teacher_id' => $substituteTeacherId,
                    'leave_request_id' => $leaveRequestId,
                    'mode' => $mode,
                    'task_instruction' => $data['task_instruction'] ?? null,
                    'status' => TeacherSubstitution::STATUS_ASSIGNED,
                    'honor_eligible' => array_key_exists('honor_eligible', $data)
                        ? (bool) $data['honor_eligible']
                        : $mode === TeacherSubstitution::MODE_INVAL_TEACHER,
                    'assigned_by' => $actor->id,
                    'notes' => $data['notes'] ?? null,
                ]
            );

            return $sub;
        });

        $substitution->load([
            'schedule',
            'classroom.teacher',
            'subject',
            'originalTeacher:id,name',
            'substituteTeacher:id,name,phone_number',
            'classSession',
            'assigner:id,name',
        ]);

        if ($substitution->substituteTeacher && (int) $substitution->substituteTeacher->id !== (int) $actor->id) {
            $substitution->substituteTeacher->notify(new TeacherSubstitutionNotification($substitution, 'assigned'));
        }

        $homeroomTeacher = $substitution->classroom?->teacher;
        if ($homeroomTeacher
            && (int) $homeroomTeacher->id !== (int) $actor->id
            && (int) $homeroomTeacher->id !== (int) $substitution->substitute_teacher_id) {
            $homeroomTeacher->notify(new TeacherSubstitutionNotification($substitution, 'assigned'));
        }

        $this->audit($actor, 'teacher_substitution.assigned', $substitution, [
            'duty_date' => $dutyDate,
            'schedule_id' => $schedule->id,
            'substitute_teacher_id' => $substituteTeacherId,
            'mode' => $mode,
            'class_session_id' => $substitution->class_session_id,
        ]);

        return $substitution;
    }

    public function cancelSubstitution(User $actor, TeacherSubstitution $substitution, ?string $reason = null): TeacherSubstitution
    {
        if (! $this->canManageDuty($actor, Carbon::parse($substitution->duty_date))) {
            throw new AuthorizationException(__('Anda tidak berhak membatalkan penugasan guru pengganti.'));
        }

        if ($substitution->status === TeacherSubstitution::STATUS_COMPLETED) {
            throw ValidationException::withMessages([
                'status' => __('Penugasan inval yang sudah selesai tidak dapat dibatalkan.'),
            ]);
        }

        DB::transaction(function () use ($substitution, $reason) {
            $notes = trim(implode("\n", array_filter([$substitution->notes, $reason ? "Dibatalkan: {$reason}" : null])));
            $substitution->update([
                'status' => TeacherSubstitution::STATUS_CANCELLED,
                'notes' => $notes !== '' ? $notes : $substitution->notes,
            ]);

            if ($substitution->class_session_id) {
                ClassSession::query()
                    ->whereKey($substitution->class_session_id)
                    ->where('status', ClassSession::STATUS_SCHEDULED)
                    ->update([
                        'substitute_teacher_id' => null,
                        'substitution_mode' => null,
                    ]);
            }
        });

        $substitution->loadMissing(['substituteTeacher']);
        if ($substitution->substituteTeacher && (int) $substitution->substituteTeacher->id !== (int) $actor->id) {
            $substitution->substituteTeacher->notify(new TeacherSubstitutionNotification($substitution, 'cancelled'));
        }

        $this->audit($actor, 'teacher_substitution.cancelled', $substitution, ['reason' => $reason]);

        return $substitution->fresh(['schedule', 'classroom', 'subject', 'originalTeacher:id,name', 'substituteTeacher:id,name']);
    }

    /**
     * Monthly inval recap per substitute teacher for HRD/Payroll honorarium integration.
     *
     * @return array<string, mixed>
     */
    public function monthlyInvalRecap(int $year, int $month): array
    {
        $prefix = sprintf('%04d-%02d', $year, $month);

        $rows = TeacherSubstitution::query()
            ->with(['substituteTeacher:id,name', 'schedule:id,session_start,session_end', 'classroom:id,name', 'subject:id,name'])
            ->where('duty_date', 'like', "{$prefix}-%")
            ->where('honor_eligible', true)
            ->whereNotNull('substitute_teacher_id')
            ->whereIn('status', [TeacherSubstitution::STATUS_ASSIGNED, TeacherSubstitution::STATUS_COMPLETED])
            ->orderBy('duty_date')
            ->get();

        $byTeacher = $rows->groupBy('substitute_teacher_id')->map(function (Collection $items, int $teacherId) {
            $first = $items->first();
            $totalJp = $items->sum(function (TeacherSubstitution $sub) {
                if (! $sub->schedule) {
                    return 1;
                }

                return max(1, (int) $sub->schedule->session_end - (int) $sub->schedule->session_start + 1);
            });

            return [
                'teacher_id' => $teacherId,
                'teacher_name' => $first->substituteTeacher?->name ?? 'Guru',
                'completed_sessions' => $items->where('status', TeacherSubstitution::STATUS_COMPLETED)->count(),
                'assigned_sessions' => $items->where('status', TeacherSubstitution::STATUS_ASSIGNED)->count(),
                'total_sessions' => $items->count(),
                'total_jp' => $totalJp,
            ];
        })->values()->all();

        return [
            'period' => $prefix,
            'year' => $year,
            'month' => $month,
            'total_substitutions' => $rows->count(),
            'teachers' => $byTeacher,
        ];
    }

    public function saveDailyLog(User $actor, array $data): DailyDutyLog
    {
        $dutyDate = Carbon::parse((string) $data['duty_date'])->toDateString();
        if (! $this->canManageDuty($actor, Carbon::parse($dutyDate))) {
            throw new AuthorizationException(__('Anda bukan guru piket atau pengelola piket pada tanggal ini.'));
        }

        $existing = DailyDutyLog::query()->where('duty_date', $dutyDate)->first();
        if ($existing && $existing->status === DailyDutyLog::STATUS_REVIEWED) {
            throw ValidationException::withMessages([
                'duty_date' => __('Buku piket yang sudah ditinjau pimpinan tidak dapat diubah.'),
            ]);
        }

        $log = DailyDutyLog::query()->updateOrCreate(
            ['duty_date' => $dutyDate],
            [
                'school_year_id' => $existing?->school_year_id ?? SchoolYear::active()?->id,
                'coordinator_id' => $actor->id,
                'summary_notes' => $data['summary_notes'] ?? $existing?->summary_notes,
                'incidents_notes' => $data['incidents_notes'] ?? $existing?->incidents_notes,
                'guest_count' => isset($data['guest_count']) ? (int) $data['guest_count'] : ($existing?->guest_count ?? 0),
                'empty_class_count' => isset($data['empty_class_count']) ? (int) $data['empty_class_count'] : ($existing?->empty_class_count ?? 0),
                'status' => DailyDutyLog::STATUS_DRAFT,
            ]
        );

        $this->audit($actor, 'daily_duty_log.saved', $log, ['duty_date' => $dutyDate]);

        return $log->load(['coordinator:id,name', 'reviewer:id,name']);
    }

    public function submitDailyLog(User $actor, DailyDutyLog $log): DailyDutyLog
    {
        if (! $this->canManageDuty($actor, Carbon::parse($log->duty_date))) {
            throw new AuthorizationException(__('Anda tidak berhak mengajukan buku piket harian ini.'));
        }

        if ($log->status !== DailyDutyLog::STATUS_DRAFT) {
            throw ValidationException::withMessages([
                'status' => __('Hanya buku piket berstatus draf yang dapat diajukan.'),
            ]);
        }

        $log->update([
            'coordinator_id' => $log->coordinator_id ?: $actor->id,
            'status' => DailyDutyLog::STATUS_SUBMITTED,
            'submitted_at' => now(),
        ]);

        $this->audit($actor, 'daily_duty_log.submitted', $log, ['duty_date' => $log->duty_date]);

        return $log->fresh(['coordinator:id,name', 'reviewer:id,name']);
    }

    public function reviewDailyLog(User $reviewer, DailyDutyLog $log, ?string $reviewNotes = null): DailyDutyLog
    {
        if (! $this->canReviewDutyLog($reviewer)) {
            throw new AuthorizationException(__('Anda tidak berhak meninjau buku piket harian.'));
        }

        if ((int) $log->coordinator_id === (int) $reviewer->id) {
            throw new AuthorizationException(__('Penyusun buku piket tidak boleh meninjau laporannya sendiri.'));
        }

        if ($log->status !== DailyDutyLog::STATUS_SUBMITTED) {
            throw ValidationException::withMessages([
                'status' => __('Hanya buku piket yang sudah diajukan yang dapat ditinjau.'),
            ]);
        }

        $log->update([
            'status' => DailyDutyLog::STATUS_REVIEWED,
            'reviewed_by' => $reviewer->id,
            'reviewed_at' => now(),
            'review_notes' => $reviewNotes,
        ]);

        $this->audit($reviewer, 'daily_duty_log.reviewed', $log, [
            'duty_date' => $log->duty_date,
            'review_notes' => $reviewNotes,
        ]);

        return $log->fresh(['coordinator:id,name', 'reviewer:id,name']);
    }

    private function assertSubstituteTeacherAvailable(int $substituteTeacherId, Schedule $targetSchedule, string $dutyDate): void
    {
        $hasOwnScheduleConflict = Schedule::query()
            ->where('teacher_id', $substituteTeacherId)
            ->where('day', $targetSchedule->day)
            ->when($targetSchedule->academic_year_id, fn ($q, $ay) => $q->where('academic_year_id', $ay))
            ->where('session_start', '<=', $targetSchedule->session_end)
            ->where('session_end', '>=', $targetSchedule->session_start)
            ->exists();

        if ($hasOwnScheduleConflict) {
            throw ValidationException::withMessages([
                'substitute_teacher_id' => __('Guru pengganti memiliki jadwal mengajar bentrok pada jam pelajaran tersebut.'),
            ]);
        }

        $hasOtherSubstitutionConflict = TeacherSubstitution::query()
            ->where('duty_date', $dutyDate)
            ->where('substitute_teacher_id', $substituteTeacherId)
            ->where('schedule_id', '!=', $targetSchedule->id)
            ->whereIn('status', [TeacherSubstitution::STATUS_PENDING, TeacherSubstitution::STATUS_ASSIGNED])
            ->whereHas('schedule', function ($q) use ($targetSchedule) {
                $q->where('session_start', '<=', $targetSchedule->session_end)
                    ->where('session_end', '>=', $targetSchedule->session_start);
            })
            ->exists();

        if ($hasOtherSubstitutionConflict) {
            throw ValidationException::withMessages([
                'substitute_teacher_id' => __('Guru pengganti sudah mendapat penugasan inval lain pada jam pelajaran yang beririsan.'),
            ]);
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
