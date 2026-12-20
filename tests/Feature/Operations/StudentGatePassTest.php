<?php

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\DutyTeacherSchedule;
use App\Models\PointCategory;
use App\Models\Schedule;
use App\Models\SchedulePreset;
use App\Models\ScheduleTime;
use App\Models\SchoolYear;
use App\Models\SessionAttendance;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentGatePass;
use App\Models\StudentPointLog;
use App\Models\Subject;
use App\Models\User;
use App\Notifications\StudentGatePassNotification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

const GATE_MONDAY = '2026-10-05';

beforeEach(function () {
    Cache::forget('academic_year_current');
    $this->travelTo(Carbon::parse(GATE_MONDAY.' 07:10:00'));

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

    $this->dutyTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Pak Piket']);
    $this->uksOfficer = User::factory()->create(['role' => 'petugas_uks', 'name' => 'Bu UKS']);
    $this->tuStaff = User::factory()->create(['role' => 'staf_tu', 'name' => 'Pak Gerbang TU']);
    $this->subjectTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Bu Guru Biologi']);
    $this->homeroomTeacher = User::factory()->create(['role' => 'wali_kelas', 'name' => 'Pak Wali X']);

    DutyTeacherSchedule::create([
        'school_year_id' => $this->schoolYear->id,
        'day_of_week' => 1,
        'user_id' => $this->dutyTeacher->id,
        'role_type' => DutyTeacherSchedule::ROLE_KOORDINATOR,
        'is_active' => true,
    ]);

    $this->classroom = Classroom::factory()->create([
        'school_year_id' => $this->schoolYear->id,
        'name' => 'X-1',
        'teacher_id' => $this->homeroomTeacher->id,
    ]);
    $this->subject = Subject::factory()->create(['name' => 'Biologi']);

    $this->parentUser = User::factory()->create(['role' => 'parent', 'name' => 'Bapak Ahmad']);
    $this->otherParentUser = User::factory()->create(['role' => 'parent', 'name' => 'Ibu Lain']);
    $this->studentUser = User::factory()->create(['role' => 'student', 'name' => 'Ahmad Fauzan']);
    $this->otherStudentUser = User::factory()->create(['role' => 'student', 'name' => 'Siti Aisyah']);

    $this->student = Student::factory()->create([
        'classroom_id' => $this->classroom->id,
        'user_id' => $this->studentUser->id,
        'parent_id' => $this->parentUser->id,
        'nik' => '3374011205090001',
    ]);

    $this->otherStudent = Student::factory()->create([
        'classroom_id' => $this->classroom->id,
        'user_id' => $this->otherStudentUser->id,
        'parent_id' => $this->otherParentUser->id,
    ]);

    $this->schedule = Schedule::factory()->create([
        'academic_year_id' => $this->academicYear->id,
        'classroom_id' => $this->classroom->id,
        'subject_id' => $this->subject->id,
        'teacher_id' => $this->subjectTeacher->id,
        'day' => 'Senin',
        'session_start' => 1,
        'session_end' => 2,
    ]);
});

test('pengajuan pulang sakit UKS menunggu persetujuan piket lalu otomatis sinkron sakit pada sesi kelas dan notifikasi orang tua', function () {
    Notification::fake();

    // Teacher starts class session first; student is initially alpha
    Sanctum::actingAs($this->subjectTeacher);
    $sessionRes = $this->postJson("/api/v1/teacher/class-sessions/{$this->schedule->id}/start")
        ->assertCreated();
    $sessionId = $sessionRes->json('data.id');

    expect(SessionAttendance::where('class_session_id', $sessionId)->where('student_id', $this->student->id)->value('status'))
        ->toBe(SessionAttendance::STATUS_ALPHA);

    // Petugas UKS submits pulang_sakit_uks -> status is requested
    Sanctum::actingAs($this->uksOfficer);
    $created = $this->postJson('/api/v1/piket/gate-passes', [
        'student_id' => $this->student->id,
        'pass_date' => GATE_MONDAY,
        'pass_type' => StudentGatePass::TYPE_PULANG_SAKIT_UKS,
        'reason' => 'Demam tinggi 38.5C, dijemput ayah',
        'pickup_person_name' => 'Bapak Ahmad',
        'pickup_person_relation' => 'Ayah',
        'valid_from' => GATE_MONDAY.' 07:15:00',
        'expected_return_at' => GATE_MONDAY.' 14:00:00',
    ])->assertCreated()
        ->assertJsonPath('data.status', StudentGatePass::STATUS_REQUESTED);

    $passId = $created->json('data.id');

    // Petugas UKS cannot approve
    $this->postJson("/api/v1/piket/gate-passes/{$passId}/approve")
        ->assertForbidden();

    // Duty teacher approves -> syncs SessionAttendance to sakit & notifies parent
    Sanctum::actingAs($this->dutyTeacher);
    $this->postJson("/api/v1/piket/gate-passes/{$passId}/approve", [
        'notes' => 'Sudah konfirmasi orang tua via telepon',
    ])->assertOk()
        ->assertJsonPath('data.status', StudentGatePass::STATUS_APPROVED);

    expect(SessionAttendance::where('class_session_id', $sessionId)->where('student_id', $this->student->id)->value('status'))
        ->toBe(SessionAttendance::STATUS_SAKIT);

    Notification::assertSentTo($this->parentUser, StudentGatePassNotification::class);
});

test('alur gate pass QR keluar dan kembali gerbang, verifikasi publik non-PII, serta populateRoster sesi kelas', function () {
    Notification::fake();

    // Duty teacher issues auto-approved dispensasi_lomba BEFORE class starts
    Sanctum::actingAs($this->dutyTeacher);
    $created = $this->postJson('/api/v1/piket/gate-passes', [
        'student_id' => $this->student->id,
        'pass_date' => GATE_MONDAY,
        'pass_type' => StudentGatePass::TYPE_DISPENSASI_LOMBA,
        'reason' => 'Mewakili SULAONE pada OSN Biologi Kota Semarang',
        'destination' => 'Dinas Pendidikan Provinsi Jateng',
        'valid_from' => GATE_MONDAY.' 07:00:00',
        'expected_return_at' => GATE_MONDAY.' 12:00:00',
    ])->assertCreated()
        ->assertJsonPath('data.status', StudentGatePass::STATUS_APPROVED);

    $qrToken = $created->json('data.qr_token');
    expect($qrToken)->toStartWith('GP-');

    // When teacher starts class session, populateRoster marks student as izin automatically
    Sanctum::actingAs($this->subjectTeacher);
    $sessionId = $this->postJson("/api/v1/teacher/class-sessions/{$this->schedule->id}/start")
        ->assertCreated()
        ->json('data.id');

    expect(SessionAttendance::where('class_session_id', $sessionId)->where('student_id', $this->student->id)->value('status'))
        ->toBe(SessionAttendance::STATUS_IZIN);

    // Public QR verification (no auth) returns non-PII masked info
    $publicApi = $this->getJson("/api/v1/gate-pass/verify/{$qrToken}")->assertOk();
    $publicApi->assertJsonPath('data.valid', true)
        ->assertJsonPath('data.status', StudentGatePass::STATUS_APPROVED)
        ->assertJsonPath('data.classroom_name', 'X-1')
        ->assertJsonPath('data.student_masked_name', 'Ah*** Fa****');
    expect(json_encode($publicApi->json()))->not->toContain('3374011205090001');

    // Public Web verify route also responds cleanly
    $this->getJson("/verifikasi/gate-pass/{$qrToken}")->assertOk()
        ->assertJsonPath('data.valid', true);
    $this->getJson('/verifikasi/gate-pass/TOKEN-PALSU')->assertNotFound();

    // Staf TU verifies exit at gate -> checked_out
    Sanctum::actingAs($this->tuStaff);
    $this->postJson('/api/v1/piket/gate-passes/verify-exit', [
        'qr_token' => $qrToken,
        'notes' => 'Berangkat bersama pembina OSN',
    ])->assertOk()
        ->assertJsonPath('data.status', StudentGatePass::STATUS_CHECKED_OUT);

    // Duplicate exit scan is rejected
    $this->postJson('/api/v1/piket/gate-passes/verify-exit', ['qr_token' => $qrToken])
        ->assertUnprocessable();

    // Staf TU verifies return at gate -> returned
    $this->postJson('/api/v1/piket/gate-passes/verify-return', [
        'qr_token' => $qrToken,
    ])->assertOk()
        ->assertJsonPath('data.status', StudentGatePass::STATUS_RETURNED);

    Notification::assertSentTo($this->parentUser, StudentGatePassNotification::class);
    Notification::assertSentTo($this->homeroomTeacher, StudentGatePassNotification::class);
});

test('keterlambatan gerbang pagi ke-3 dalam satu bulan otomatis mencatat poin kedisiplinan BK', function () {
    Notification::fake();

    Setting::set('gate_tardy_monthly_threshold', '3');
    $tardyCategory = PointCategory::create([
        'name' => 'Terlambat Masuk Sekolah',
        'type' => 'penalty',
        'default_points' => 5,
        'is_active' => true,
    ]);

    Sanctum::actingAs($this->dutyTeacher);

    // Non-duty day (Thursday 2026-10-01) is forbidden for a Monday-only duty teacher
    $this->postJson('/api/v1/piket/tardy', [
        'student_id' => $this->student->id,
        'pass_date' => '2026-10-01',
        'late_minutes' => 12,
        'reason' => 'Di luar jadwal piket Senin',
    ])->assertForbidden();

    // Tardy #1 (Monday 2026-10-05) -> no point log yet
    $this->postJson('/api/v1/piket/tardy', [
        'student_id' => $this->student->id,
        'pass_date' => '2026-10-05',
        'late_minutes' => 12,
        'reason' => 'Macet Kaligawe',
    ])->assertCreated()
        ->assertJsonPath('data.monthly_tardy_count', 1)
        ->assertJsonPath('data.threshold_reached', false)
        ->assertJsonPath('data.discipline_log_created', false);

    // Tardy #2 (Monday 2026-10-12) -> no point log yet
    $this->postJson('/api/v1/piket/tardy', [
        'student_id' => $this->student->id,
        'pass_date' => '2026-10-12',
        'late_minutes' => 15,
        'reason' => 'Ban bocor',
    ])->assertCreated()
        ->assertJsonPath('data.monthly_tardy_count', 2)
        ->assertJsonPath('data.threshold_reached', false)
        ->assertJsonPath('data.discipline_log_created', false);

    // Tardy #3 (Monday 2026-10-19) -> reaches threshold 3 -> auto creates StudentPointLog!
    $r3 = $this->postJson('/api/v1/piket/tardy', [
        'student_id' => $this->student->id,
        'pass_date' => '2026-10-19',
        'late_minutes' => 20,
        'reason' => 'Bangun kesiangan',
    ])->assertCreated()
        ->assertJsonPath('data.monthly_tardy_count', 3)
        ->assertJsonPath('data.monthly_threshold', 3)
        ->assertJsonPath('data.threshold_reached', true)
        ->assertJsonPath('data.discipline_log_created', true);

    $pointLog = StudentPointLog::where('student_id', $this->student->id)
        ->where('point_category_id', $tardyCategory->id)
        ->first();

    expect($pointLog)->not->toBeNull()
        ->and((int) $pointLog->points)->toBe(5)
        ->and($pointLog->type)->toBe('penalty')
        ->and($r3->json('data.gate_pass.discipline_log_id'))->toBe($pointLog->id);
});

test('portal siswa dan orang tua menegakkan anti-IDOR ketat pada riwayat gate pass', function () {
    Sanctum::actingAs($this->dutyTeacher);
    $this->postJson('/api/v1/piket/gate-passes', [
        'student_id' => $this->student->id,
        'pass_date' => GATE_MONDAY,
        'pass_type' => StudentGatePass::TYPE_IZIN_KELUAR,
        'reason' => 'Urusan keluarga mendesak',
    ])->assertCreated();

    $this->postJson('/api/v1/piket/gate-passes', [
        'student_id' => $this->otherStudent->id,
        'pass_date' => GATE_MONDAY,
        'pass_type' => StudentGatePass::TYPE_IZIN_KELUAR,
        'reason' => 'Izin siswa lain',
    ])->assertCreated();

    // Student only sees own gate pass
    Sanctum::actingAs($this->studentUser);
    $this->getJson('/api/v1/student/gate-passes')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.student_id', $this->student->id);

    // Parent sees own child's gate pass and is blocked from viewing another parent's child
    Sanctum::actingAs($this->parentUser);
    $this->getJson('/api/v1/parent/gate-passes')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.student_id', $this->student->id);

    $this->getJson("/api/v1/parent/child/{$this->student->id}/gate-passes")
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson("/api/v1/parent/child/{$this->otherStudent->id}/gate-passes")
        ->assertForbidden();
});
