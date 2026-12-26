<?php

namespace App\Services\Student;

use App\Models\ActivityLog;
use App\Models\BusiStudentException;
use App\Models\CounselingSession;
use App\Models\IslamicGraduationCertification;
use App\Models\MentorMentoringLog;
use App\Models\MentorTeacherAssignment;
use App\Models\SchoolYear;
use App\Models\SessionAttendance;
use App\Models\Student;
use App\Models\StudentPointLog;
use App\Models\TahfidzLog;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MentorTeacherService
{
    public const ASSIGNMENT_MANAGER_ROLES = [
        'superadmin',
        'admin',
        'kepala_sekolah',
        'kepsek',
        'waka_kurikulum',
        'waka_kesiswaan',
    ];

    public const COUNSELING_ROLES = [
        'bk',
    ];

    public function canManageAssignments(User $user): bool
    {
        if ($user->hasPermission('akademik.kelola_struktur')
            || $user->hasPermission('kurikulum.kelola')
            || $user->hasPermission('kesiswaan.kelola')) {
            return true;
        }

        return array_intersect($user->effectiveRoles(), self::ASSIGNMENT_MANAGER_ROLES) !== [];
    }

    public function canViewMentee(User $user, Student $student, ?int $schoolYearId = null): bool
    {
        if ($this->canManageAssignments($user)
            || array_intersect($user->effectiveRoles(), self::COUNSELING_ROLES) !== []) {
            return true;
        }

        return $this->isMentorOf($user, $student, $schoolYearId);
    }

    /**
     * Layer-3 auto-authorization: checks whether the teacher is the active Guru Wali for this student.
     */
    public function isMentorOf(User $teacher, Student $student, ?int $schoolYearId = null): bool
    {
        $schoolYearId ??= SchoolYear::active()?->id;

        return MentorTeacherAssignment::query()
            ->active()
            ->where('teacher_id', $teacher->id)
            ->where('student_id', $student->id)
            ->when($schoolYearId !== null, function ($q) use ($schoolYearId) {
                $q->where(fn ($sub) => $sub
                    ->where('school_year_id', $schoolYearId)
                    ->orWhereNull('school_year_id'));
            })
            ->exists();
    }

    public function assignMentor(User $actor, array $data): MentorTeacherAssignment
    {
        if (! $this->canManageAssignments($actor)) {
            throw new AuthorizationException(__('Anda tidak berhak menetapkan penugasan Guru Wali.'));
        }

        $schoolYearId = $data['school_year_id'] ?? SchoolYear::active()?->id;
        $teacherId = (int) $data['teacher_id'];
        $studentId = (int) $data['student_id'];

        $assignment = MentorTeacherAssignment::query()->updateOrCreate(
            [
                'school_year_id' => $schoolYearId,
                'student_id' => $studentId,
            ],
            [
                'teacher_id' => $teacherId,
                'status' => MentorTeacherAssignment::STATUS_ACTIVE,
                'assigned_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]
        );

        $this->audit($actor, 'mentor_assignment.saved', $assignment, [
            'school_year_id' => $schoolYearId,
            'teacher_id' => $teacherId,
            'student_id' => $studentId,
        ]);

        return $assignment->load(['teacher:id,name,email', 'student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name']);
    }

    public function endAssignment(User $actor, MentorTeacherAssignment $assignment): MentorTeacherAssignment
    {
        if (! $this->canManageAssignments($actor)) {
            throw new AuthorizationException(__('Anda tidak berhak mengakhiri penugasan Guru Wali.'));
        }

        $assignment->update(['status' => MentorTeacherAssignment::STATUS_ENDED]);

        $this->audit($actor, 'mentor_assignment.ended', $assignment, [
            'student_id' => $assignment->student_id,
            'teacher_id' => $assignment->teacher_id,
        ]);

        return $assignment->fresh(['teacher:id,name', 'student.user:id,name', 'student.classroom:id,name']);
    }

    /**
     * Carry over active Guru Wali assignments from previous school year to the next year
     * so one Guru Wali accompanies each student from Grade X through XII (Kepmendikdasmen 221/P/2025).
     *
     * @return array{copied_count: int, skipped_count: int}
     */
    public function carryOverFromPreviousYear(User $actor, SchoolYear $fromYear, SchoolYear $toYear): array
    {
        if (! $this->canManageAssignments($actor)) {
            throw new AuthorizationException(__('Anda tidak berhak menyalin penugasan Guru Wali lintas tahun ajaran.'));
        }

        if ($fromYear->id === $toYear->id) {
            throw ValidationException::withMessages([
                'to_school_year_id' => __('Tahun ajaran tujuan harus berbeda dari tahun ajaran asal.'),
            ]);
        }

        $previousAssignments = MentorTeacherAssignment::query()
            ->with('student')
            ->active()
            ->where('school_year_id', $fromYear->id)
            ->get();

        $copied = 0;
        $skipped = 0;

        DB::transaction(function () use ($actor, $toYear, $previousAssignments, &$copied, &$skipped) {
            foreach ($previousAssignments as $prev) {
                $student = $prev->student;
                if (! $student || ($student->status !== null && ! in_array(strtolower((string) $student->status), ['aktif', 'active'], true))) {
                    $skipped++;

                    continue;
                }

                $exists = MentorTeacherAssignment::query()
                    ->where('school_year_id', $toYear->id)
                    ->where('student_id', $student->id)
                    ->exists();

                if ($exists) {
                    $skipped++;

                    continue;
                }

                MentorTeacherAssignment::create([
                    'school_year_id' => $toYear->id,
                    'teacher_id' => $prev->teacher_id,
                    'student_id' => $student->id,
                    'status' => MentorTeacherAssignment::STATUS_ACTIVE,
                    'assigned_by' => $actor->id,
                    'notes' => $prev->notes,
                ]);
                $copied++;
            }
        });

        $this->audit($actor, 'mentor_assignment.carried_over', $toYear, [
            'from_school_year_id' => $fromYear->id,
            'to_school_year_id' => $toYear->id,
            'copied_count' => $copied,
            'skipped_count' => $skipped,
        ]);

        return [
            'copied_count' => $copied,
            'skipped_count' => $skipped,
        ];
    }

    /**
     * List active mentees assigned to this teacher (or filtered by teacher_id for leadership).
     *
     * @return Collection<int, MentorTeacherAssignment>
     */
    public function myMentees(User $actor, ?int $schoolYearId = null, ?int $teacherIdFilter = null): Collection
    {
        $schoolYearId ??= SchoolYear::active()?->id;
        $targetTeacherId = ($teacherIdFilter !== null && $this->canManageAssignments($actor))
            ? $teacherIdFilter
            : $actor->id;

        return MentorTeacherAssignment::query()
            ->with([
                'teacher:id,name,email',
                'student.user:id,name',
                'student.classroom:id,name',
                'schoolYear:id,name',
            ])
            ->withCount('logs')
            ->active()
            ->where('teacher_id', $targetTeacherId)
            ->when($schoolYearId !== null, function ($q) use ($schoolYearId) {
                $q->where(fn ($sub) => $sub
                    ->where('school_year_id', $schoolYearId)
                    ->orWhereNull('school_year_id'));
            })
            ->orderBy('id')
            ->get();
    }

    /**
     * 360-degree mentee snapshot from real school records (attendance, points, tahfidz, BUSI, 7 KASIAT).
     *
     * @return array<string, mixed>
     */
    public function getMenteeSummary(User $actor, Student $student): array
    {
        if (! $this->canViewMentee($actor, $student)) {
            throw new AuthorizationException(__('Anda bukan Guru Wali atau pengelola yang berwenang atas siswa bimbingan ini.'));
        }

        $student->loadMissing(['user:id,name', 'classroom:id,name']);
        $activeSchoolYearId = SchoolYear::active()?->id;

        $assignment = MentorTeacherAssignment::query()
            ->with(['teacher:id,name,email', 'schoolYear:id,name'])
            ->active()
            ->where('student_id', $student->id)
            ->when($activeSchoolYearId !== null, function ($q) use ($activeSchoolYearId) {
                $q->where(fn ($sub) => $sub
                    ->where('school_year_id', $activeSchoolYearId)
                    ->orWhereNull('school_year_id'));
            })
            ->first();

        $sinceDate = now()->subDays(30)->toDateString();

        $attendanceCounts = SessionAttendance::query()
            ->join('class_sessions as cs', 'cs.id', '=', 'session_attendances.class_session_id')
            ->where('session_attendances.student_id', $student->id)
            ->where('cs.session_date', '>=', $sinceDate)
            ->selectRaw('session_attendances.status, COUNT(*) as total')
            ->groupBy('session_attendances.status')
            ->pluck('total', 'status')
            ->all();

        $penaltyPoints = (int) StudentPointLog::query()
            ->where('student_id', $student->id)
            ->where('type', 'penalty')
            ->sum('points');

        $rewardPoints = (int) StudentPointLog::query()
            ->where('student_id', $student->id)
            ->where('type', 'reward')
            ->sum('points');

        $busiCounts = BusiStudentException::query()
            ->where('student_id', $student->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $tahfidzCount = TahfidzLog::query()->where('student_id', $student->id)->count();

        $certification = IslamicGraduationCertification::query()
            ->where('student_id', $student->id)
            ->when($activeSchoolYearId !== null, fn ($q) => $q->where('school_year_id', $activeSchoolYearId))
            ->latest('id')
            ->first();

        $recentLogs = MentorMentoringLog::query()
            ->with(['teacher:id,name', 'student.user:id,name', 'student.classroom:id,name', 'counselingSession:id,uuid,status,scheduled_at'])
            ->where('student_id', $student->id)
            ->orderByDesc('session_date')
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        // Average 7 KASIAT habit scores across recent logs that carry scores
        $habitAverages = [];
        foreach (MentorMentoringLog::HABIT_KEYS as $habitKey) {
            $values = $recentLogs
                ->map(fn (MentorMentoringLog $log) => $log->habit_scores[$habitKey] ?? null)
                ->filter(fn ($v) => is_numeric($v))
                ->map(fn ($v) => (float) $v);

            $habitAverages[$habitKey] = $values->isNotEmpty() ? round($values->avg(), 2) : null;
        }

        return [
            'student' => [
                'id' => $student->id,
                'uuid' => $student->uuid,
                'name' => $student->user?->name,
                'nis' => $student->nis,
                'classroom_id' => $student->classroom_id,
                'classroom_name' => $student->classroom?->name,
            ],
            'assignment' => $assignment ? [
                'id' => $assignment->id,
                'teacher_id' => $assignment->teacher_id,
                'teacher_name' => $assignment->teacher?->name,
                'school_year_name' => $assignment->schoolYear?->name,
                'status' => $assignment->status,
            ] : null,
            'attendance_last_30_days' => [
                'hadir' => (int) ($attendanceCounts[SessionAttendance::STATUS_HADIR] ?? 0),
                'telat' => (int) ($attendanceCounts[SessionAttendance::STATUS_TELAT] ?? 0),
                'sakit' => (int) ($attendanceCounts[SessionAttendance::STATUS_SAKIT] ?? 0),
                'izin' => (int) ($attendanceCounts[SessionAttendance::STATUS_IZIN] ?? 0),
                'alpha' => (int) ($attendanceCounts[SessionAttendance::STATUS_ALPHA] ?? 0),
            ],
            'discipline' => [
                'penalty_points' => $penaltyPoints,
                'reward_points' => $rewardPoints,
            ],
            'busi' => [
                'uzur_syari_count' => (int) ($busiCounts[BusiStudentException::STATUS_UZUR_SYARI] ?? 0),
                'izin_count' => (int) ($busiCounts[BusiStudentException::STATUS_IZIN] ?? 0),
                'tidak_hadir_count' => (int) ($busiCounts[BusiStudentException::STATUS_TIDAK_HADIR] ?? 0),
                'tahfidz_logs_count' => $tahfidzCount,
                'certification_status' => $certification?->status,
                'tahfidz_juz_achieved' => $certification ? (float) $certification->tahfidz_juz_achieved : null,
            ],
            'habit_7_kasiat_averages' => $habitAverages,
            'mentoring_logs_count' => $recentLogs->count(),
            'recent_logs' => $recentLogs,
        ];
    }

    public function recordMentoringLog(User $actor, Student $student, array $data): MentorMentoringLog
    {
        if (! $this->canViewMentee($actor, $student)) {
            throw new AuthorizationException(__('Anda bukan Guru Wali atau pengelola yang berwenang mencatat bimbingan untuk siswa ini.'));
        }

        $activeSchoolYearId = SchoolYear::active()?->id;
        $assignment = MentorTeacherAssignment::query()
            ->active()
            ->where('student_id', $student->id)
            ->when($activeSchoolYearId !== null, function ($q) use ($activeSchoolYearId) {
                $q->where(fn ($sub) => $sub
                    ->where('school_year_id', $activeSchoolYearId)
                    ->orWhereNull('school_year_id'));
            })
            ->first();

        if (! $assignment) {
            throw ValidationException::withMessages([
                'student_id' => __('Siswa ini belum memiliki penugasan Guru Wali aktif.'),
            ]);
        }

        $sessionDate = Carbon::parse((string) ($data['session_date'] ?? now()->toDateString()))->toDateString();
        $domain = (string) $data['domain'];
        $habitScores = $this->normalizeHabitScores($data['habit_scores'] ?? null);
        $escalateToBk = (bool) ($data['escalate_to_bk'] ?? false);
        $visibleToParent = $escalateToBk
            ? false
            : (array_key_exists('visible_to_parent', $data) ? (bool) $data['visible_to_parent'] : true);

        $log = DB::transaction(function () use ($actor, $assignment, $student, $sessionDate, $domain, $habitScores, $data, $escalateToBk, $visibleToParent) {
            $counselingSessionId = null;

            if ($escalateToBk) {
                $bkCategory = match ($domain) {
                    MentorMentoringLog::DOMAIN_AKADEMIK => 'akademik',
                    MentorMentoringLog::DOMAIN_KARIER_PTN => 'karir',
                    default => 'pribadi',
                };

                $bkSession = CounselingSession::create([
                    'student_id' => $student->id,
                    'requested_by' => $actor->id,
                    'scheduled_at' => now()->addDay()->setHour(9)->setMinute(0)->setSecond(0),
                    'type' => 'individual',
                    'category' => $bkCategory,
                    'status' => 'requested',
                    'reason' => 'Eskalasi Guru Wali ('.$actor->name.'): '.trim((string) $data['summary']),
                    'is_confidential' => true,
                ]);
                $counselingSessionId = $bkSession->id;
            }

            return MentorMentoringLog::create([
                'assignment_id' => $assignment->id,
                'student_id' => $student->id,
                'teacher_id' => $actor->id,
                'session_date' => $sessionDate,
                'domain' => $domain,
                'habit_scores' => $habitScores,
                'summary' => trim((string) $data['summary']),
                'follow_up_action' => isset($data['follow_up_action']) && trim((string) $data['follow_up_action']) !== ''
                    ? trim((string) $data['follow_up_action'])
                    : null,
                'escalated_to_bk' => $escalateToBk,
                'counseling_session_id' => $counselingSessionId,
                'visible_to_parent' => $visibleToParent,
            ]);
        });

        $this->audit($actor, 'mentor_log.recorded', $log, [
            'student_id' => $student->id,
            'domain' => $domain,
            'escalated_to_bk' => $escalateToBk,
            'counseling_session_id' => $log->counseling_session_id,
        ]);

        return $log->load(['teacher:id,name', 'student.user:id,name', 'student.classroom:id,name', 'counselingSession:id,uuid,status,category']);
    }

    /**
     * @param  array<string, mixed>|null  $raw
     * @return array<string, int>|null
     */
    private function normalizeHabitScores(?array $raw): ?array
    {
        if ($raw === null || $raw === []) {
            return null;
        }

        $clean = [];
        foreach ($raw as $key => $value) {
            if (! in_array($key, MentorMentoringLog::HABIT_KEYS, true)) {
                throw ValidationException::withMessages([
                    'habit_scores' => __("Dimensi kebiasaan 7 KASIAT '{$key}' tidak dikenali."),
                ]);
            }
            if ($value === null || $value === '') {
                continue;
            }
            $score = (int) $value;
            if ($score < 1 || $score > 4) {
                throw ValidationException::withMessages([
                    'habit_scores' => __('Skor setiap dimensi 7 KASIAT harus berada pada rentang 1 sampai 4.'),
                ]);
            }
            $clean[$key] = $score;
        }

        return $clean === [] ? null : $clean;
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
