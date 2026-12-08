<?php

use App\Models\Exam;
use App\Models\ParentMessage;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

Broadcast::channel('user.{id}', function (User $user, int $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('chat.{studentId}', function (User $user, int $studentId) {
    $student = Student::find($studentId);
    if (! $student) {
        return false;
    }

    // Legacy student-level channel is strictly restricted to the student's parent,
    // current homeroom teacher, and system administrators. Non-homeroom threads
    // (such as confidential BK counseling) must use chat.{studentId}.pair.{u1}.{u2}.
    return (int) $student->parent_id === (int) $user->id ||
           (int) $student->classroom?->teacher_id === (int) $user->id ||
           $user->role === 'admin' ||
           $user->role === 'superadmin';
});

Broadcast::channel('chat.{studentId}.pair.{userA}.{userB}', function (User $user, int $studentId, int $userA, int $userB) {
    if ($userA <= 0 || $userB <= 0 || $userA >= $userB) {
        return false;
    }

    $uid = (int) $user->id;
    if ($uid !== $userA && $uid !== $userB) {
        return false;
    }

    $student = Student::with('classroom:id,teacher_id')->find($studentId);
    if (! $student) {
        return false;
    }

    $parentId = (int) ($student->parent_id ?? 0);
    if ($parentId <= 0 || ($parentId !== $userA && $parentId !== $userB)) {
        return false;
    }

    $staffParticipantId = ($parentId === $userA) ? $userB : $userA;
    $homeroomTeacherId = (int) ($student->classroom?->teacher_id ?? 0);

    if ($homeroomTeacherId > 0 && $staffParticipantId === $homeroomTeacherId) {
        return true;
    }

    $staffUser = User::query()->select(['id', 'role'])->find($staffParticipantId);
    if (! $staffUser) {
        return false;
    }

    if (in_array(strtolower((string) $staffUser->role), ['guru', 'wali_kelas', 'bk', 'konselor'], true)) {
        return true;
    }

    return ParentMessage::query()
        ->where('student_id', $studentId)
        ->where(function ($query) use ($userA, $userB) {
            $query->where(function ($pair) use ($userA, $userB) {
                $pair->where('sender_id', $userA)->where('recipient_id', $userB);
            })->orWhere(function ($pair) use ($userA, $userB) {
                $pair->where('sender_id', $userB)->where('recipient_id', $userA);
            });
        })
        ->exists();
});

Broadcast::channel('dashboard', function (User $user) {
    return in_array($user->role, ['admin', 'superadmin', 'kepala_sekolah', 'waka_kesiswaan', 'waka_kurikulum']);
});

Broadcast::channel('cbt.exam.{examId}', function (User $user, int $examId) {
    $exam = Exam::find($examId);
    if (! $exam) {
        return false;
    }

    return (int) $exam->created_by === (int) $user->id ||
           in_array($user->role, ['admin', 'superadmin', 'waka_kurikulum', 'kepala_sekolah']);
});

// per-student proctor-intervention channel. Distinct from
// cbt.exam.{examId} above (proctor/admin only, also carries StudentCheatedEvent)
// — this is what lets the exam-taker themselves receive ProctorInterventionEvent
// (warnings, force-submit, extend-time, and per-student "broadcast to all"
// fan-out from CbtEnterpriseService::proctorBroadcastWarning()).
Broadcast::channel('cbt.exam.{examId}.student.{studentId}', function (User $user, int $examId, int $studentId) {
    $student = Student::find($studentId);
    if (! $student) {
        return false;
    }

    if ((int) $student->user_id === (int) $user->id) {
        return true;
    }

    $exam = Exam::find($examId);

    return $exam && (
        (int) $exam->created_by === (int) $user->id ||
        in_array($user->role, ['admin', 'superadmin', 'waka_kurikulum', 'kepala_sekolah'])
    );
});

Broadcast::channel('school.announcements', function (User $user) {
    return true; // Any authenticated user can listen
});

Broadcast::channel('campus.emergency', function (User $user) {
    return true; // Any authenticated user can listen to emergency alerts
});
