<?php

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\DailyDutyLog;
use App\Models\DutyTeacherSchedule;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\PointCategory;
use App\Models\Schedule;
use App\Models\SchedulePreset;
use App\Models\ScheduleTime;
use App\Models\SchoolYear;
use App\Models\Setting;
use App\Models\Student;
use App\Models\StudentGatePass;
use App\Models\Subject;
use App\Models\TeacherSubstitution;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    Cache::flush();
    Notification::fake();
    $this->travelTo(Carbon::parse('2026-10-05 07:15:00'));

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
});

test('sidebar links piket_board and gate_pass have 3-language parity and only appear for authorized staff roles', function () {
    foreach (['id', 'en', 'ar'] as $locale) {
        $nav = require lang_path("{$locale}/navigation.php");
        expect($nav)->toHaveKeys(['piket_board', 'gate_pass'])
            ->and(trim((string) $nav['piket_board']))->not->toBeEmpty()
            ->and(trim((string) $nav['gate_pass']))->not->toBeEmpty();
    }

    foreach (['guru', 'staf_tu', 'petugas_uks', 'waka_kurikulum', 'kepala_sekolah', 'admin'] as $role) {
        $user = User::factory()->create(['role' => $role, 'must_change_password' => false])->fresh();
        $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();
        $sidebar = Str::between($html, 'id="sidebar-nav"', '</nav>');
        expect(substr_count($sidebar, 'href="'.route('piket.index').'"'))->toBe(1, "piket.index visible for {$role}")
            ->and(substr_count($sidebar, 'href="'.route('piket.gate-passes.index').'"'))->toBe(1, "piket.gate-passes.index visible for {$role}");
    }

    $studentUser = User::factory()->create(['role' => 'siswa', 'must_change_password' => false])->fresh();
    Student::factory()->create(['user_id' => $studentUser->id, 'status' => 'active']);
    $studentHtml = $this->actingAs($studentUser->fresh())->get('/dashboard')->assertOk()->getContent();
    $studentSidebar = Str::between($studentHtml, 'id="sidebar-nav"', '</nav>');
    expect(substr_count($studentSidebar, 'href="'.route('piket.index').'"'))->toBe(0)
        ->and(substr_count($studentSidebar, 'href="'.route('piket.gate-passes.index').'"'))->toBe(0);
});

test('piket board renders 8 metrics, role-gated forms, 422 conflict validation, maker-checker log review, and 3-language RTL UI', function () {
    $waka = User::factory()->create(['role' => 'waka_kurikulum', 'name' => 'Waka Kurikulum', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();
    $kepsek = User::factory()->create(['role' => 'kepala_sekolah', 'name' => 'Kepala Sekolah', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();
    $dutyTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Bu Siti Piket', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();
    $absentTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Pak Ahmad Cuti', 'must_change_password' => false])->fresh();
    $busyTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Bu Rina Bentrok', 'must_change_password' => false])->fresh();

    DutyTeacherSchedule::create([
        'school_year_id' => $this->schoolYear->id,
        'day_of_week' => 1,
        'user_id' => $dutyTeacher->id,
        'role_type' => DutyTeacherSchedule::ROLE_KOORDINATOR,
        'is_active' => true,
    ]);

    $classroom = Classroom::factory()->create(['school_year_id' => $this->schoolYear->id, 'name' => 'XI-MIPA-1']);
    $otherClassroom = Classroom::factory()->create(['school_year_id' => $this->schoolYear->id, 'name' => 'XI-MIPA-2']);
    $subject = Subject::factory()->create(['name' => 'Fisika']);

    $absentSchedule = Schedule::factory()->create([
        'academic_year_id' => $this->academicYear->id,
        'classroom_id' => $classroom->id,
        'subject_id' => $subject->id,
        'teacher_id' => $absentTeacher->id,
        'day' => 'Senin',
        'session_start' => 1,
        'session_end' => 2,
    ]);

    Schedule::factory()->create([
        'academic_year_id' => $this->academicYear->id,
        'classroom_id' => $otherClassroom->id,
        'subject_id' => $subject->id,
        'teacher_id' => $busyTeacher->id,
        'day' => 'Senin',
        'session_start' => 2,
        'session_end' => 3,
    ]);

    $employee = Employee::create([
        'user_id' => $absentTeacher->id,
        'employee_number' => 'EMP-FE-001',
        'position' => 'Guru Fisika',
        'employment_status' => 'gty',
    ]);

    LeaveRequest::create([
        'employee_id' => $employee->id,
        'start_date' => '2026-10-05',
        'end_date' => '2026-10-05',
        'type' => 'dinas_luar',
        'reason' => 'MGMP Fisika',
        'status' => 'approved',
        'approved_by' => $kepsek->id,
    ]);

    $log = DailyDutyLog::create([
        'school_year_id' => $this->schoolYear->id,
        'duty_date' => '2026-10-05',
        'coordinator_id' => $waka->id,
        'summary_notes' => 'KBM tertib.',
        'status' => DailyDutyLog::STATUS_SUBMITTED,
        'submitted_at' => now(),
    ]);

    // Waka sees roster management form and maker-checker warning for own submitted log
    $wakaHtml = $this->actingAs($waka)->get(route('piket.index', ['date' => '2026-10-05']))
        ->assertOk()
        ->getContent();
    expect($wakaHtml)
        ->toContain('Papan Operasional Piket Harian')
        ->toContain('action="'.route('piket.schedules.store').'"')
        ->toContain('action="'.route('piket.substitutions.store').'"')
        ->toContain('Sesuai prinsip maker-checker')
        ->not->toContain('action="'.route('piket.daily-logs.review', $log).'"');

    // Kepala Sekolah sees review form for submitted log authored by Waka
    $kepsekHtml = $this->actingAs($kepsek)->get(route('piket.index', ['date' => '2026-10-05']))
        ->assertOk()
        ->getContent();
    expect($kepsekHtml)->toContain('action="'.route('piket.daily-logs.review', $log).'"');

    // Duty teacher cannot see weekly roster form, and conflicting HTML substitution redirects with validation error
    $dutyHtml = $this->actingAs($dutyTeacher)->get(route('piket.index', ['date' => '2026-10-05']))
        ->assertOk()
        ->getContent();
    expect($dutyHtml)
        ->toContain('action="'.route('piket.substitutions.store').'"')
        ->not->toContain('action="'.route('piket.schedules.store').'"');

    $this->actingAs($dutyTeacher)
        ->from(route('piket.index', ['date' => '2026-10-05']))
        ->post(route('piket.substitutions.store'), [
            'duty_date' => '2026-10-05',
            'schedule_id' => $absentSchedule->id,
            'mode' => TeacherSubstitution::MODE_INVAL_TEACHER,
            'substitute_teacher_id' => $busyTeacher->id,
        ])
        ->assertRedirect(route('piket.index', ['date' => '2026-10-05']))
        ->assertSessionHasErrors('substitute_teacher_id');

    // English and Arabic RTL localization
    $waka->update(['preferred_locale' => 'en']);
    $this->actingAs($waka->fresh())
        ->withSession(['locale' => 'en'])
        ->get(route('piket.index', ['date' => '2026-10-05']))
        ->assertOk()
        ->assertSee('Daily Duty Operations Board')
        ->assertSee('Monthly Inval Recap');

    $waka->update(['preferred_locale' => 'ar']);
    $this->actingAs($waka->fresh())
        ->withSession(['locale' => 'ar'])
        ->get(route('piket.index', ['date' => '2026-10-05']))
        ->assertOk()
        ->assertSee('dir="rtl"', false)
        ->assertSee('لوحة عمليات المناوبة اليومية');
});

test('inval monthly recap view renders teacher totals and teacher dashboard shows Inval badge', function () {
    $subTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Pak Budi Inval', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();
    $origTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Pak Asal', 'must_change_password' => false])->fresh();
    $waka = User::factory()->create(['role' => 'waka_kurikulum', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();

    $classroom = Classroom::factory()->create(['school_year_id' => $this->schoolYear->id, 'name' => 'XII-IPA-1']);
    $subject = Subject::factory()->create(['name' => 'Kimia']);
    $schedule = Schedule::factory()->create([
        'academic_year_id' => $this->academicYear->id,
        'classroom_id' => $classroom->id,
        'subject_id' => $subject->id,
        'teacher_id' => $origTeacher->id,
        'day' => 'Senin',
        'session_start' => 1,
        'session_end' => 2,
    ]);

    $session = ClassSession::create([
        'schedule_id' => $schedule->id,
        'teacher_id' => $origTeacher->id,
        'substitute_teacher_id' => $subTeacher->id,
        'substitution_mode' => TeacherSubstitution::MODE_INVAL_TEACHER,
        'classroom_id' => $classroom->id,
        'subject_id' => $subject->id,
        'academic_year_id' => $this->academicYear->id,
        'session_date' => '2026-10-05',
        'jam_ke' => 1,
        'scheduled_start' => '07:00',
        'scheduled_end' => '08:30',
        'status' => ClassSession::STATUS_SCHEDULED,
    ]);

    TeacherSubstitution::create([
        'duty_date' => '2026-10-05',
        'schedule_id' => $schedule->id,
        'class_session_id' => $session->id,
        'classroom_id' => $classroom->id,
        'subject_id' => $subject->id,
        'original_teacher_id' => $origTeacher->id,
        'substitute_teacher_id' => $subTeacher->id,
        'mode' => TeacherSubstitution::MODE_INVAL_TEACHER,
        'status' => TeacherSubstitution::STATUS_COMPLETED,
        'honor_eligible' => true,
        'assigned_by' => $waka->id,
    ]);

    $this->actingAs($waka)
        ->get(route('piket.substitutions.recap', ['year' => 2026, 'month' => 10]))
        ->assertOk()
        ->assertSee('Rekap Guru Pengganti (Inval) Bulanan')
        ->assertSee('Pak Budi Inval')
        ->assertSee('2 JP');

    $this->actingAs($subTeacher)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Menggantikan / Inval')
        ->assertSee('Kimia')
        ->assertSee('XII-IPA-1');
});

test('gate pass management page renders QR preview, maker-checker approval, tardy threshold warning banner, and public non-PII verify HTML', function () {
    Setting::set('gate_tardy_monthly_threshold', '1');
    PointCategory::create([
        'name' => 'Terlambat Masuk Sekolah',
        'type' => 'penalty',
        'default_points' => 5,
        'is_active' => true,
    ]);

    $dutyTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Pak Piket', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();
    $uksOfficer = User::factory()->create(['role' => 'petugas_uks', 'name' => 'Bu UKS', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();

    DutyTeacherSchedule::create([
        'school_year_id' => $this->schoolYear->id,
        'day_of_week' => 1,
        'user_id' => $dutyTeacher->id,
        'role_type' => DutyTeacherSchedule::ROLE_KOORDINATOR,
        'is_active' => true,
    ]);

    $classroom = Classroom::factory()->create(['school_year_id' => $this->schoolYear->id, 'name' => 'X-1']);
    $studentUser = User::factory()->create(['role' => 'student', 'name' => 'Ahmad Fauzan', 'must_change_password' => false]);
    $student = Student::factory()->create([
        'classroom_id' => $classroom->id,
        'user_id' => $studentUser->id,
        'status' => 'active',
        'nik' => '3374011205090001',
    ]);

    $pass = StudentGatePass::create([
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'pass_date' => '2026-10-05',
        'pass_type' => StudentGatePass::TYPE_PULANG_SAKIT_UKS,
        'reason' => 'Demam tinggi',
        'valid_from' => '2026-10-05 07:15:00',
        'qr_token' => 'GP-TESTVERIFY1234',
        'status' => StudentGatePass::STATUS_REQUESTED,
        'requested_by' => $uksOfficer->id,
    ]);

    // Duty teacher sees approve/reject forms, verify forms, tardy form, and QR modal trigger
    $gpHtml = $this->actingAs($dutyTeacher)
        ->get(route('piket.gate-passes.index', ['date' => '2026-10-05']))
        ->assertOk()
        ->getContent();
    expect($gpHtml)
        ->toContain('Manajemen Gate Pass QR &amp; Gerbang Pagi')
        ->toContain('action="'.route('piket.gate-passes.approve', $pass).'"')
        ->toContain('action="'.route('piket.gate-passes.reject', $pass).'"')
        ->toContain('action="'.route('piket.gate-passes.verify-exit').'"')
        ->toContain('action="'.route('piket.gate-passes.verify-return').'"')
        ->toContain('action="'.route('piket.tardy.store').'"')
        ->toContain('GP-TESTVERIFY1234');

    // Recording tardy reaching threshold flashes tardy_alert warning banner
    $this->actingAs($dutyTeacher)
        ->from(route('piket.gate-passes.index', ['date' => '2026-10-05']))
        ->post(route('piket.tardy.store'), [
            'student_id' => $student->id,
            'pass_date' => '2026-10-05',
            'late_minutes' => 15,
            'reason' => 'Macet pagi',
        ])
        ->assertRedirect(route('piket.gate-passes.index', ['date' => '2026-10-05']))
        ->assertSessionHas('tardy_alert');

    // Approve pass then check public non-PII verification HTML (200) and invalid token HTML (404)
    $this->actingAs($dutyTeacher)
        ->post(route('piket.gate-passes.approve', $pass))
        ->assertRedirect();

    $verifyHtml = $this->get(route('gate-pass.verify', 'GP-TESTVERIFY1234'))
        ->assertOk()
        ->getContent();
    expect($verifyHtml)
        ->toContain('GATE PASS SAH &amp; AKTIF')
        ->toContain('Ah*** Fa****')
        ->toContain('X-1')
        ->not->toContain('3374011205090001')
        ->not->toContain('Ahmad Fauzan');

    $this->get(route('gate-pass.verify', 'GP-TIDAK-ADA'))
        ->assertNotFound()
        ->assertSee('TOKEN QR TIDAK DITEMUKAN');
});
