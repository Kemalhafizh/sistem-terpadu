<?php

use App\Models\AcademicYear;
use App\Models\BusiDailyRecord;
use App\Models\BusiStudentException;
use App\Models\CharityCampaign;
use App\Models\Classroom;
use App\Models\IslamicGraduationCertification;
use App\Models\MentorMentoringLog;
use App\Models\MentorTeacherAssignment;
use App\Models\MorningCharityCollection;
use App\Models\SchoolYear;
use App\Models\Setting;
use App\Models\Student;
use App\Models\TahfidzLog;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    Cache::flush();
    Notification::fake();
    $this->travelTo(Carbon::parse('2026-10-08 07:30:00'));

    $this->schoolYear = SchoolYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-13',
        'end_date' => '2027-06-20',
        'status' => SchoolYear::STATUS_ACTIVE,
    ]);

    $this->nextSchoolYear = SchoolYear::create([
        'name' => '2027/2028',
        'start_date' => '2027-07-12',
        'end_date' => '2028-06-18',
        'status' => SchoolYear::STATUS_DRAFT,
    ]);

    $this->academicYear = AcademicYear::factory()->create([
        'school_year_id' => $this->schoolYear->id,
        'is_active' => true,
    ]);
});

test('sidebar links busi_program and mentor_teacher have 3-language parity and follow route RBAC', function () {
    foreach (['id', 'en', 'ar'] as $locale) {
        $nav = require lang_path("{$locale}/navigation.php");
        expect($nav)->toHaveKeys(['busi_program', 'mentor_teacher'])
            ->and(trim((string) $nav['busi_program']))->not->toBeEmpty()
            ->and(trim((string) $nav['mentor_teacher']))->not->toBeEmpty();
    }

    foreach (['guru', 'bk', 'waka_kurikulum', 'waka_kesiswaan', 'kepala_sekolah', 'admin'] as $role) {
        $user = User::factory()->create(['role' => $role, 'must_change_password' => false])->fresh();
        $html = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();
        $sidebar = Str::between($html, 'id="sidebar-nav"', '</nav>');
        expect(substr_count($sidebar, 'href="'.route('busi.index').'"'))->toBe(1, "busi.index visible for {$role}")
            ->and(substr_count($sidebar, 'href="'.route('mentor.index').'"'))->toBe(1, "mentor.index visible for {$role}");
    }

    $bendahara = User::factory()->create(['role' => 'bendahara', 'must_change_password' => false])->fresh();
    $bendaharaSidebar = Str::between($this->actingAs($bendahara)->get('/dashboard')->assertOk()->getContent(), 'id="sidebar-nav"', '</nav>');
    expect(substr_count($bendaharaSidebar, 'href="'.route('busi.index').'"'))->toBe(1)
        ->and(substr_count($bendaharaSidebar, 'href="'.route('mentor.index').'"'))->toBe(0);

    $studentUser = User::factory()->create(['role' => 'siswa', 'must_change_password' => false])->fresh();
    Student::factory()->create(['user_id' => $studentUser->id, 'status' => 'active']);
    $studentSidebar = Str::between($this->actingAs($studentUser->fresh())->get('/dashboard')->assertOk()->getContent(), 'id="sidebar-nav"', '</nav>');
    expect(substr_count($studentSidebar, 'href="'.route('busi.index').'"'))->toBe(0)
        ->and(substr_count($studentSidebar, 'href="'.route('mentor.index').'"'))->toBe(0);
});

test('busi daily, collective morning charity maker-checker, and monthly recap render HTML UI in 3 languages including RTL', function () {
    $teacher = User::factory()->create(['role' => 'guru', 'name' => 'Ustadz Hasan', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();
    $bendahara = User::factory()->create(['role' => 'bendahara', 'name' => 'Bu Bendahara', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();

    $classroom = Classroom::factory()->create(['school_year_id' => $this->schoolYear->id, 'name' => 'XII-MIPA-1']);
    $studentA = Student::factory()->create([
        'classroom_id' => $classroom->id,
        'user_id' => User::factory()->create(['role' => 'student', 'name' => 'Aisyah Putri'])->id,
        'status' => 'active',
    ]);
    Student::factory()->create([
        'classroom_id' => $classroom->id,
        'user_id' => User::factory()->create(['role' => 'student', 'name' => 'Zaid Akbar'])->id,
        'status' => 'active',
    ]);

    $campaign = CharityCampaign::create([
        'title' => 'Menjemput Impian Sedekah Pagi',
        'type' => 'shodaqoh',
        'description' => 'Program kolektif kelas SULAONE',
        'target_amount' => 10000000,
        'collected_amount' => 100000,
        'is_active' => true,
    ]);

    // Teacher records BUSI daily activity via HTML form with ethical uzur_syari exception
    $this->actingAs($teacher)
        ->post(route('busi.daily.store'), [
            'classroom_id' => $classroom->id,
            'record_date' => '2026-10-08',
            'activity_type' => BusiDailyRecord::ACTIVITY_SHOLAT_DZUHUR,
            'surah_name' => 'Al-Mulk',
            'ayah_range' => '1-10',
            'exceptions' => [
                ['student_id' => $studentA->id, 'status' => BusiStudentException::STATUS_UZUR_SYARI, 'notes' => 'Berhalangan'],
            ],
        ])
        ->assertRedirect(route('busi.index', ['date' => '2026-10-08', 'tab' => 'daily']));

    // Teacher submits Morning Charity via HTML form
    $this->actingAs($teacher)
        ->post(route('busi.morning-charity.store'), [
            'classroom_id' => $classroom->id,
            'collection_date' => '2026-10-08',
            'amount' => 75000,
            'charity_campaign_id' => $campaign->id,
            'notes' => 'Kotak sedekah kelas XII-MIPA-1',
        ])
        ->assertRedirect(route('busi.index', ['date' => '2026-10-08', 'tab' => 'charity']));

    $collection = MorningCharityCollection::query()->latest('id')->firstOrFail();

    // Teacher sees ethical uzur_syari badge and maker-checker wait notice (no self-verify button)
    $this->actingAs($teacher)
        ->get(route('busi.index', ['date' => '2026-10-08']))
        ->assertOk()
        ->assertSee('XII-MIPA-1')
        ->assertSee('Aisyah Putri')
        ->assertSee("Uzur Syar'i (Dimaafkan)", false)
        ->assertSee('Menunggu verifikasi petugas lain (aturan maker-checker).')
        ->assertDontSee(route('busi.morning-charity.verify', $collection));

    // Bendahara sees Verify & Reject actions and verifies via HTML POST
    $this->actingAs($bendahara)
        ->get(route('busi.index', ['date' => '2026-10-08', 'tab' => 'charity']))
        ->assertOk()
        ->assertSee(route('busi.morning-charity.verify', $collection))
        ->assertSee(route('busi.morning-charity.reject', $collection));

    $this->actingAs($bendahara)
        ->post(route('busi.morning-charity.verify', $collection))
        ->assertRedirect(route('busi.index', ['date' => '2026-10-08', 'tab' => 'charity']));

    // Monthly recap HTML view shows classroom breakdown
    $this->actingAs($bendahara)
        ->get(route('busi.morning-charity.recap', ['year' => 2026, 'month' => 10]))
        ->assertOk()
        ->assertSee('XII-MIPA-1')
        ->assertSee('75.000');

    // Arabic RTL rendering works cleanly
    $teacher->update(['preferred_locale' => 'ar']);
    $this->actingAs($teacher->fresh())
        ->withSession(['locale' => 'ar'])
        ->get(route('busi.index', ['date' => '2026-10-08']))
        ->assertOk()
        ->assertSee('dir="rtl"', false);
});

test('syahadah certification enforces maker-checker UI and public non-PII QR verification omits null principal name', function () {
    $examiner = User::factory()->create(['role' => 'guru', 'name' => 'Ustadz Penguji', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();
    $waka = User::factory()->create(['role' => 'waka_kesiswaan', 'name' => 'Pak Waka', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();
    $classroom = Classroom::factory()->create(['school_year_id' => $this->schoolYear->id, 'name' => 'XII-IPA-2']);

    $student = Student::factory()->create([
        'classroom_id' => $classroom->id,
        'user_id' => User::factory()->create(['role' => 'student', 'name' => 'Aisyah Putri'])->id,
        'nik' => '3374011205080077',
        'status' => 'active',
    ]);

    TahfidzLog::create([
        'student_id' => $student->id,
        'teacher_id' => $examiner->id,
        'surah_number' => 78,
        'surah_name' => 'An-Naba',
        'from_ayat' => 1,
        'to_ayat' => 40,
        'type' => 'ziyadah',
        'juz' => 30,
        'pages_count' => 20,
        'date' => '2026-09-10',
    ]);

    // Examiner stores assessment via HTML POST
    $this->actingAs($examiner)
        ->post(route('busi.certifications.store'), [
            'student_id' => $student->id,
            'school_year_id' => $this->schoolYear->id,
            'btaq_predicate' => IslamicGraduationCertification::PREDICATE_MUMTAZ,
            'ibadah_practice_predicate' => IslamicGraduationCertification::PREDICATE_JAYYID_JIDDAN,
        ])
        ->assertRedirect(route('busi.index', ['tab' => 'certification']));

    $cert = IslamicGraduationCertification::query()->latest('id')->firstOrFail();

    // Examiner cannot see verify button on own assessment
    $this->actingAs($examiner)
        ->get(route('busi.index', ['tab' => 'certification']))
        ->assertOk()
        ->assertSee('Menunggu pengesahan verifikator lain.')
        ->assertDontSee(route('busi.certifications.verify', $cert));

    // Waka verifies & issues Syahadah via HTML POST
    $this->actingAs($waka)
        ->get(route('busi.index', ['tab' => 'certification']))
        ->assertOk()
        ->assertSee(route('busi.certifications.verify', $cert));

    $this->actingAs($waka)
        ->post(route('busi.certifications.verify', $cert))
        ->assertRedirect(route('busi.index', ['tab' => 'certification']));

    $cert->refresh();
    expect($cert->status)->toBe(IslamicGraduationCertification::STATUS_PASSED)
        ->and($cert->verification_token)->not->toBeNull();

    // Public verification without principal_name setting must NOT invent a principal name
    Setting::query()->where('key', 'principal_name')->delete();
    config()->set('school.principal_name', '');

    $this->get(route('syahadah.verify', $cert->verification_token))
        ->assertOk()
        ->assertSee('SYAHADAH SAH &amp; TERVERIFIKASI', false)
        ->assertSee('Ai**** Pu***')
        ->assertDontSee('3374011205080077')
        ->assertDontSee('Kepala Sekolah');

    // When principal_name IS configured, it renders cleanly
    Setting::set('principal_name', 'Dr. H. Ahmad Munir, M.Pd.');
    $this->get(route('syahadah.verify', $cert->verification_token))
        ->assertOk()
        ->assertSee('Dr. H. Ahmad Munir, M.Pd.');

    // Invalid token returns HTTP 404 HTML view
    $this->get(route('syahadah.verify', 'SYH-INVALID-TOKEN'))
        ->assertNotFound()
        ->assertSee('TOKEN QR SYAHADAH TIDAK DITEMUKAN');
});

test('guru wali dashboard, carry-over, 360 summary, 7 KASIAT log, and student/parent portal privacy work end-to-end', function () {
    $waka = User::factory()->create(['role' => 'waka_kurikulum', 'name' => 'Pak Waka Kurikulum', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();
    $mentor = User::factory()->create(['role' => 'guru', 'name' => 'Bu Nur Guru Wali', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();
    $otherTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Pak Guru Lain', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();
    $parentUser = User::factory()->create(['role' => 'parent', 'name' => 'Ibu Wali', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();
    $studentUser = User::factory()->create(['role' => 'siswa', 'name' => 'Nadia Salma', 'preferred_locale' => 'id', 'must_change_password' => false])->fresh();

    $classroom = Classroom::factory()->create(['school_year_id' => $this->schoolYear->id, 'name' => 'X-3']);
    $student = Student::factory()->create([
        'classroom_id' => $classroom->id,
        'user_id' => $studentUser->id,
        'parent_id' => $parentUser->id,
        'status' => 'active',
    ]);

    // Waka assigns mentor & carries over via HTML forms
    $this->actingAs($waka)
        ->get(route('mentor.index'))
        ->assertOk()
        ->assertSee('Tetapkan Penugasan Guru Wali')
        ->assertSee('Carry-Over Penugasan Lintas Tahun Ajaran');

    $this->actingAs($waka)
        ->post(route('mentor.assignments.store'), [
            'school_year_id' => $this->schoolYear->id,
            'teacher_id' => $mentor->id,
            'student_id' => $student->id,
            'notes' => 'Pendampingan kelas X sampai XII',
        ])
        ->assertRedirect(route('mentor.index', ['school_year_id' => $this->schoolYear->id]));

    $this->actingAs($waka)
        ->post(route('mentor.assignments.carry-over'), [
            'from_school_year_id' => $this->schoolYear->id,
            'to_school_year_id' => $this->nextSchoolYear->id,
        ])
        ->assertRedirect(route('mentor.index', ['school_year_id' => $this->nextSchoolYear->id]));

    expect(MentorTeacherAssignment::query()->where('school_year_id', $this->nextSchoolYear->id)->count())->toBe(1);

    // Mentor sees assigned mentee (no admin forms) & opens 360 summary
    $this->actingAs($mentor)
        ->get(route('mentor.index'))
        ->assertOk()
        ->assertSee('Nadia Salma')
        ->assertDontSee('Carry-Over Penugasan Lintas Tahun Ajaran');

    // Unrelated teacher is blocked (403)
    $this->actingAs($otherTeacher)
        ->get(route('mentor.mentees.summary', $student))
        ->assertForbidden();

    // Mentor submits public-to-parent 7 KASIAT log and confidential BK escalation log
    $this->actingAs($mentor)
        ->post(route('mentor.logs.store'), [
            'student_id' => $student->id,
            'session_date' => '2026-10-08',
            'domain' => MentorMentoringLog::DOMAIN_KARAKTER_7_KASIAT,
            'habit_scores' => [
                'bangun_pagi' => 4,
                'beribadah' => 4,
                'tidur_cepat' => 3,
            ],
            'summary' => 'Perkembangan tujuh kebiasaan anak hebat sangat baik.',
            'follow_up_action' => 'Jaga konsistensi jadwal belajar malam.',
            'visible_to_parent' => true,
        ])
        ->assertRedirect(route('mentor.mentees.summary', $student));

    $this->actingAs($mentor)
        ->post(route('mentor.logs.store'), [
            'student_id' => $student->id,
            'session_date' => '2026-10-08',
            'domain' => MentorMentoringLog::DOMAIN_KESEHATAN_MENTAL,
            'summary' => 'RAHASIA-BK-KECEMASAN-UJIAN',
            'escalate_to_bk' => true,
            'visible_to_parent' => false,
        ])
        ->assertRedirect(route('mentor.mentees.summary', $student));

    // Mentor sees both logs on 360 summary
    $this->actingAs($mentor)
        ->get(route('mentor.mentees.summary', $student))
        ->assertOk()
        ->assertSee('Perkembangan tujuh kebiasaan anak hebat sangat baik.')
        ->assertSee('RAHASIA-BK-KECEMASAN-UJIAN')
        ->assertSee('Eskalasi BK (Rahasia)');

    // Seed verified Syahadah for student
    $cert = IslamicGraduationCertification::create([
        'school_year_id' => $this->schoolYear->id,
        'student_id' => $student->id,
        'tahfidz_juz_achieved' => 2.5,
        'btaq_predicate' => IslamicGraduationCertification::PREDICATE_MUMTAZ,
        'ibadah_practice_predicate' => IslamicGraduationCertification::PREDICATE_JAYYID_JIDDAN,
        'status' => IslamicGraduationCertification::STATUS_PASSED,
        'certificate_number' => 'SYH-SULA1-2026-0099',
        'verification_token' => 'SYH-PORTAL-TEST99',
        'examiner_id' => $mentor->id,
        'verified_by' => $waka->id,
        'verified_at' => now(),
    ]);

    // Student dashboard shows Syahadah + public mentoring note, NEVER confidential BK note
    $this->actingAs($studentUser->fresh())
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('SYH-SULA1-2026-0099')
        ->assertSee(route('syahadah.verify', $cert->verification_token))
        ->assertSee('Bu Nur Guru Wali')
        ->assertSee('Perkembangan tujuh kebiasaan anak hebat sangat baik.')
        ->assertDontSee('RAHASIA-BK-KECEMASAN-UJIAN');

    // Parent portal shows Syahadah + public mentoring note, NEVER confidential BK note
    $this->actingAs($parentUser->fresh())
        ->get(route('parent-portal.dashboard'))
        ->assertOk()
        ->assertSee('SYH-SULA1-2026-0099')
        ->assertSee(route('syahadah.verify', $cert->verification_token))
        ->assertSee('Bu Nur Guru Wali')
        ->assertSee('Perkembangan tujuh kebiasaan anak hebat sangat baik.')
        ->assertDontSee('RAHASIA-BK-KECEMASAN-UJIAN');
});
