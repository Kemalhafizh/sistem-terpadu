<?php

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\DailyDutyLog;
use App\Models\DutyTeacherSchedule;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\Schedule;
use App\Models\SchedulePreset;
use App\Models\ScheduleTime;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\Subject;
use App\Models\TeacherSubstitution;
use App\Models\TeachingJournal;
use App\Models\User;
use App\Notifications\TeacherSubstitutionNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

const PIKET_MONDAY = '2026-10-05';

beforeEach(function () {
    Cache::forget('academic_year_current');
    $this->travelTo(Carbon::parse(PIKET_MONDAY.' 07:05:00'));

    $this->schoolYear = SchoolYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-13',
        'end_date' => '2027-06-20',
        'status' => SchoolYear::STATUS_ACTIVE,
    ]);

    $this->academicYear = AcademicYear::factory()->create([
        'school_year_id' => $this->schoolYear->id,
        'is_active' => true,
    ]);

    $preset = SchedulePreset::create(['name' => 'Reguler SMA', 'is_active' => true]);
    foreach ([[1, '07:00', '07:45'], [2, '07:45', '08:30'], [3, '08:30', '09:15']] as [$n, $start, $end]) {
        ScheduleTime::create([
            'schedule_preset_id' => $preset->id,
            'session_number' => $n,
            'start_time' => $start,
            'end_time' => $end,
        ]);
    }

    $this->wakaKurikulum = User::factory()->create(['role' => 'waka_kurikulum', 'name' => 'Waka Kurikulum']);
    $this->kepsek = User::factory()->create(['role' => 'kepala_sekolah', 'name' => 'Kepala Sekolah']);
    $this->dutyTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Bu Siti Piket']);
    $this->absentTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Pak Ahmad Cuti']);
    $this->substituteTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Pak Budi Inval']);
    $this->busyTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Bu Rina Bentrok']);
    $this->regularTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Pak Biasa']);
    $this->homeroomTeacher = User::factory()->create(['role' => 'wali_kelas', 'name' => 'Bu Wali XI']);

    $this->classroom = Classroom::factory()->create([
        'school_year_id' => $this->schoolYear->id,
        'name' => 'XI-MIPA-1',
        'teacher_id' => $this->homeroomTeacher->id,
    ]);
    $this->otherClassroom = Classroom::factory()->create([
        'school_year_id' => $this->schoolYear->id,
        'name' => 'XI-MIPA-2',
    ]);
    $this->subject = Subject::factory()->create(['name' => 'Fisika']);

    Student::factory()->create([
        'classroom_id' => $this->classroom->id,
        'user_id' => User::factory()->create(['role' => 'student', 'name' => 'Farhan'])->id,
    ]);

    $this->absentSchedule = Schedule::factory()->create([
        'academic_year_id' => $this->academicYear->id,
        'classroom_id' => $this->classroom->id,
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->absentTeacher->id,
        'day' => 'Senin',
        'session_start' => 1,
        'session_end' => 2,
    ]);

    // Conflicting schedule for busyTeacher on Monday period 2
    Schedule::factory()->create([
        'academic_year_id' => $this->academicYear->id,
        'classroom_id' => $this->otherClassroom->id,
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->busyTeacher->id,
        'day' => 'Senin',
        'session_start' => 2,
        'session_end' => 3,
    ]);

    $employee = Employee::create([
        'user_id' => $this->absentTeacher->id,
        'employee_number' => 'EMP-2026-001',
        'position' => 'Guru Fisika',
        'employment_status' => 'gty',
    ]);

    $this->approvedLeave = LeaveRequest::create([
        'employee_id' => $employee->id,
        'start_date' => PIKET_MONDAY,
        'end_date' => PIKET_MONDAY,
        'type' => 'dinas_luar',
        'reason' => 'MGMP Fisika Kota Semarang',
        'status' => 'approved',
        'approved_by' => $this->kepsek->id,
    ]);
});

test('waka kurikulum mengatur roster guru piket dan guru piket hari ini mendapat otorisasi lapis 3', function () {
    // Regular teacher cannot configure weekly roster
    Sanctum::actingAs($this->regularTeacher);
    $this->postJson('/api/v1/piket/schedules', [
        'day_of_week' => 1,
        'user_id' => $this->dutyTeacher->id,
        'role_type' => DutyTeacherSchedule::ROLE_KOORDINATOR,
    ])->assertForbidden();

    // Waka Kurikulum can configure weekly roster
    Sanctum::actingAs($this->wakaKurikulum);
    $this->postJson('/api/v1/piket/schedules', [
        'day_of_week' => 1,
        'user_id' => $this->dutyTeacher->id,
        'role_type' => DutyTeacherSchedule::ROLE_KOORDINATOR,
        'notes' => 'Koordinator Piket Senin',
    ])->assertCreated()
        ->assertJsonPath('data.day_name', 'Senin')
        ->assertJsonPath('data.role_type', 'koordinator');

    // Duty teacher scheduled on Monday automatically gets can_manage_duty = true
    Sanctum::actingAs($this->dutyTeacher);
    $board = $this->getJson('/api/v1/piket/board?date='.PIKET_MONDAY)->assertOk();
    $board->assertJsonPath('data.permissions.is_on_duty', true)
        ->assertJsonPath('data.permissions.can_manage_duty', true)
        ->assertJsonPath('data.summary.duty_teacher_count', 1)
        ->assertJsonPath('data.summary.teachers_on_leave_count', 1)
        ->assertJsonPath('data.summary.unassigned_slots_count', 1)
        ->assertJsonPath('data.unassigned_slots.0.schedule_id', $this->absentSchedule->id)
        ->assertJsonPath('data.unassigned_slots.0.leave_request_id', $this->approvedLeave->id);

    // Non-duty teacher cannot assign substitutions
    Sanctum::actingAs($this->regularTeacher);
    $this->postJson('/api/v1/piket/substitutions', [
        'duty_date' => PIKET_MONDAY,
        'schedule_id' => $this->absentSchedule->id,
        'mode' => TeacherSubstitution::MODE_INVAL_TEACHER,
        'substitute_teacher_id' => $this->substituteTeacher->id,
    ])->assertForbidden();
});

test('penugasan guru pengganti menolak jadwal bentrok dan terintegrasi penuh dengan ClassSession dan Jurnal Mengajar', function () {
    Notification::fake();

    DutyTeacherSchedule::create([
        'school_year_id' => $this->schoolYear->id,
        'day_of_week' => 1,
        'user_id' => $this->dutyTeacher->id,
        'role_type' => DutyTeacherSchedule::ROLE_KOORDINATOR,
        'is_active' => true,
    ]);

    // 1. Conflicting teacher must be rejected (422)
    Sanctum::actingAs($this->dutyTeacher);
    $this->postJson('/api/v1/piket/substitutions', [
        'duty_date' => PIKET_MONDAY,
        'schedule_id' => $this->absentSchedule->id,
        'mode' => TeacherSubstitution::MODE_INVAL_TEACHER,
        'substitute_teacher_id' => $this->busyTeacher->id,
    ])->assertUnprocessable()
        ->assertJsonValidationErrors(['substitute_teacher_id']);

    // 2. Assign available substitute teacher
    $assignRes = $this->postJson('/api/v1/piket/substitutions', [
        'duty_date' => PIKET_MONDAY,
        'schedule_id' => $this->absentSchedule->id,
        'mode' => TeacherSubstitution::MODE_INVAL_TEACHER,
        'substitute_teacher_id' => $this->substituteTeacher->id,
        'notes' => 'Lanjutkan latihan soal Hukum Newton',
    ])->assertCreated()
        ->assertJsonPath('data.status', TeacherSubstitution::STATUS_ASSIGNED)
        ->assertJsonPath('data.substitute_teacher_id', $this->substituteTeacher->id)
        ->assertJsonPath('data.honor_eligible', true);

    $substitutionId = $assignRes->json('data.id');
    $classSessionId = $assignRes->json('data.class_session_id');
    expect($classSessionId)->not->toBeNull();

    Notification::assertSentTo($this->substituteTeacher, TeacherSubstitutionNotification::class);
    Notification::assertSentTo($this->homeroomTeacher, TeacherSubstitutionNotification::class);

    // Board now shows 0 unassigned slots
    $this->getJson('/api/v1/piket/board?date='.PIKET_MONDAY)
        ->assertOk()
        ->assertJsonPath('data.summary.unassigned_slots_count', 0)
        ->assertJsonPath('data.summary.substitutions_count', 1);

    // 3. Substitute teacher sees the session in todaySessions, starts it, and ends it with a topic
    Sanctum::actingAs($this->substituteTeacher);
    $this->getJson('/api/v1/teacher/class-sessions/today')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.id', $classSessionId)
        ->assertJsonPath('data.0.substitute_teacher_id', $this->substituteTeacher->id)
        ->assertJsonPath('data.0.substitution_mode', TeacherSubstitution::MODE_INVAL_TEACHER);

    $this->postJson("/api/v1/teacher/class-sessions/{$this->absentSchedule->id}/start", [
        'topic' => 'Latihan Soal Dinamika Partikel',
    ])->assertCreated()
        ->assertJsonPath('data.status', ClassSession::STATUS_ACTIVE)
        ->assertJsonPath('data.substitute_teacher_id', $this->substituteTeacher->id);

    $this->postJson("/api/v1/teacher/class-sessions/{$classSessionId}/end", [
        'topic' => 'Latihan Soal Dinamika Partikel (Inval)',
        'notes' => 'Kelas kondusif',
    ])->assertOk()
        ->assertJsonPath('data.status', ClassSession::STATUS_COMPLETED);

    // 4. Substitution automatically transitions to completed & TeachingJournal draft belongs to substituteTeacher
    $sub = TeacherSubstitution::findOrFail($substitutionId);
    expect($sub->status)->toBe(TeacherSubstitution::STATUS_COMPLETED);

    $journal = TeachingJournal::where('classroom_id', $this->classroom->id)->first();
    expect($journal)->not->toBeNull()
        ->and((int) $journal->user_id)->toBe($this->substituteTeacher->id);

    // 5. Completed substitution cannot be cancelled
    Sanctum::actingAs($this->dutyTeacher);
    $this->postJson("/api/v1/piket/substitutions/{$substitutionId}/cancel", ['reason' => 'Salah'])
        ->assertUnprocessable();

    // 6. Monthly inval recap counts 1 completed session and 2 JP for substituteTeacher
    $this->getJson('/api/v1/piket/substitutions/recap?year=2026&month=10')
        ->assertOk()
        ->assertJsonPath('data.total_substitutions', 1)
        ->assertJsonPath('data.teachers.0.teacher_id', $this->substituteTeacher->id)
        ->assertJsonPath('data.teachers.0.completed_sessions', 1)
        ->assertJsonPath('data.teachers.0.total_jp', 2);
});

test('buku piket harian menerapkan alur draft -> submitted -> reviewed dengan maker-checker ketat', function () {
    DutyTeacherSchedule::create([
        'school_year_id' => $this->schoolYear->id,
        'day_of_week' => 1,
        'user_id' => $this->wakaKurikulum->id,
        'role_type' => DutyTeacherSchedule::ROLE_KOORDINATOR,
        'is_active' => true,
    ]);

    // Waka Kurikulum drafts and submits daily duty log
    Sanctum::actingAs($this->wakaKurikulum);
    $logRes = $this->postJson('/api/v1/piket/daily-logs', [
        'duty_date' => PIKET_MONDAY,
        'summary_notes' => 'KBM berjalan tertib, 1 kelas diinval.',
        'incidents_notes' => 'Tidak ada insiden besar.',
        'guest_count' => 4,
        'empty_class_count' => 0,
    ])->assertCreated()
        ->assertJsonPath('data.status', DailyDutyLog::STATUS_DRAFT);

    $logId = $logRes->json('data.id');

    $this->postJson("/api/v1/piket/daily-logs/{$logId}/submit")
        ->assertOk()
        ->assertJsonPath('data.status', DailyDutyLog::STATUS_SUBMITTED);

    // Maker-checker: Waka Kurikulum (coordinator) cannot review their own log!
    $this->postJson("/api/v1/piket/daily-logs/{$logId}/review", [
        'review_notes' => 'Setuju sendiri',
    ])->assertForbidden();

    // Kepala Sekolah reviews the submitted log
    Sanctum::actingAs($this->kepsek);
    $this->postJson("/api/v1/piket/daily-logs/{$logId}/review", [
        'review_notes' => 'Terima kasih, lanjutkan pemantauan jam ke-7.',
    ])->assertOk()
        ->assertJsonPath('data.status', DailyDutyLog::STATUS_REVIEWED)
        ->assertJsonPath('data.reviewed_by', $this->kepsek->id);
});

test('pembatalan penugasan inval membersihkan substitute_teacher_id pada sesi kelas dan non-staf ditolak', function () {
    DutyTeacherSchedule::create([
        'school_year_id' => $this->schoolYear->id,
        'day_of_week' => 1,
        'user_id' => $this->dutyTeacher->id,
        'role_type' => DutyTeacherSchedule::ROLE_ANGGOTA,
        'is_active' => true,
    ]);

    Sanctum::actingAs($this->dutyTeacher);
    $created = $this->postJson('/api/v1/piket/substitutions', [
        'duty_date' => PIKET_MONDAY,
        'schedule_id' => $this->absentSchedule->id,
        'mode' => TeacherSubstitution::MODE_INVAL_TEACHER,
        'substitute_teacher_id' => $this->substituteTeacher->id,
    ])->assertCreated();

    $subId = $created->json('data.id');
    $sessionId = $created->json('data.class_session_id');

    $this->postJson("/api/v1/piket/substitutions/{$subId}/cancel", [
        'reason' => 'Guru pengampu jadi hadir',
    ])->assertOk()
        ->assertJsonPath('data.status', TeacherSubstitution::STATUS_CANCELLED);

    $session = ClassSession::findOrFail($sessionId);
    expect($session->substitute_teacher_id)->toBeNull()
        ->and($session->substitution_mode)->toBeNull();

    // Student & parent cannot access piket endpoints (API or Web)
    $studentUser = User::factory()->create(['role' => 'student']);
    Sanctum::actingAs($studentUser);
    $this->getJson('/api/v1/piket/board')->assertForbidden();

    $this->actingAs($studentUser)->getJson('/piket')->assertForbidden();
});
