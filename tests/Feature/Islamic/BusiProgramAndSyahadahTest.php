<?php

use App\Models\BusiDailyRecord;
use App\Models\BusiStudentException;
use App\Models\CharityCampaign;
use App\Models\CharityDonation;
use App\Models\Classroom;
use App\Models\IslamicGraduationCertification;
use App\Models\MorningCharityCollection;
use App\Models\SchoolYear;
use App\Models\Setting;
use App\Models\Student;
use App\Models\TahfidzLog;
use App\Models\User;
use App\Notifications\IslamicCertificationNotification;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

const BUSI_DATE = '2026-10-08';

beforeEach(function () {
    $this->schoolYear = SchoolYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-13',
        'end_date' => '2027-06-20',
        'status' => SchoolYear::STATUS_ACTIVE,
    ]);

    $this->teacher = User::factory()->create(['role' => 'guru', 'name' => 'Ustadz Hasan']);
    $this->bendahara = User::factory()->create(['role' => 'bendahara', 'name' => 'Bu Bendahara']);
    $this->wakaKesiswaan = User::factory()->create(['role' => 'waka_kesiswaan', 'name' => 'Pak Waka Kesiswaan']);
    $this->parentUser = User::factory()->create(['role' => 'parent', 'name' => 'Ibu Fatimah']);
    $this->otherParent = User::factory()->create(['role' => 'parent', 'name' => 'Bapak Lain']);

    $this->classroom = Classroom::factory()->create([
        'school_year_id' => $this->schoolYear->id,
        'name' => 'XII-MIPA-1',
    ]);
    $this->otherClassroom = Classroom::factory()->create([
        'school_year_id' => $this->schoolYear->id,
        'name' => 'XII-IPS-1',
    ]);

    $this->studentA = Student::factory()->create([
        'classroom_id' => $this->classroom->id,
        'user_id' => User::factory()->create(['role' => 'student', 'name' => 'Aisyah Putri'])->id,
        'parent_id' => $this->parentUser->id,
        'nik' => '3374011205080099',
    ]);
    $this->studentB = Student::factory()->create([
        'classroom_id' => $this->classroom->id,
        'user_id' => User::factory()->create(['role' => 'student', 'name' => 'Zaid Akbar'])->id,
    ]);
    $this->studentC = Student::factory()->create([
        'classroom_id' => $this->classroom->id,
        'user_id' => User::factory()->create(['role' => 'student', 'name' => 'Hafidz Rahman'])->id,
    ]);
    $this->outsiderStudent = Student::factory()->create([
        'classroom_id' => $this->otherClassroom->id,
        'user_id' => User::factory()->create(['role' => 'student', 'name' => 'Siswa Kelas Lain'])->id,
        'parent_id' => $this->otherParent->id,
    ]);
});

test('pencatatan harian BUSI menghitung uzur syari sebagai exempt bukan alpha dan menolak siswa lintas kelas', function () {
    Sanctum::actingAs($this->teacher);

    // Cross-classroom student must be rejected (422)
    $this->postJson('/api/v1/busi/daily', [
        'classroom_id' => $this->classroom->id,
        'record_date' => BUSI_DATE,
        'activity_type' => BusiDailyRecord::ACTIVITY_SHOLAT_DZUHUR,
        'exceptions' => [
            ['student_id' => $this->outsiderStudent->id, 'status' => BusiStudentException::STATUS_TIDAK_HADIR],
        ],
    ])->assertUnprocessable();

    // Valid recording: 3 students -> 1 uzur_syari (exempt), 1 tidak_hadir (absent), 1 present
    $res = $this->postJson('/api/v1/busi/daily', [
        'classroom_id' => $this->classroom->id,
        'record_date' => BUSI_DATE,
        'activity_type' => BusiDailyRecord::ACTIVITY_SHOLAT_DZUHUR,
        'surah_name' => 'Al-Mulk',
        'ayah_range' => '1-15',
        'exceptions' => [
            ['student_id' => $this->studentA->id, 'status' => BusiStudentException::STATUS_UZUR_SYARI, 'notes' => 'Berhalangan'],
            ['student_id' => $this->studentB->id, 'status' => BusiStudentException::STATUS_TIDAK_HADIR, 'notes' => 'Belum ke masjid'],
        ],
    ])->assertCreated()
        ->assertJsonPath('data.total_students', 3)
        ->assertJsonPath('data.present_count', 1)
        ->assertJsonPath('data.exempt_count', 1)
        ->assertJsonPath('data.absent_count', 1);

    // Daily summary exposes total_uzur_syari distinctly
    $this->getJson('/api/v1/busi/daily?date='.BUSI_DATE)
        ->assertOk()
        ->assertJsonPath('data.summary.records_count', 1)
        ->assertJsonPath('data.summary.total_uzur_syari', 1)
        ->assertJsonPath('data.summary.total_exempt', 1)
        ->assertJsonPath('data.summary.total_absent', 1);
});

test('sedekah pagi kolektif kelas menegakkan maker-checker dan menyinkronkan CharityDonation dan CharityCampaign secara atomik', function () {
    $campaign = CharityCampaign::create([
        'title' => 'Menjemput Impian Sedekah Pagi SULAONE',
        'type' => 'shodaqoh',
        'description' => 'Program sedekah pagi kolektif SMA Islam Sultan Agung 1 Semarang',
        'target_amount' => 10000000,
        'collected_amount' => 500000,
        'is_active' => true,
    ]);

    // Teacher submits voluntary collective morning charity
    Sanctum::actingAs($this->teacher);
    $created = $this->postJson('/api/v1/busi/morning-charity', [
        'classroom_id' => $this->classroom->id,
        'collection_date' => BUSI_DATE,
        'amount' => 75000,
        'charity_campaign_id' => $campaign->id,
        'notes' => 'Kotak sedekah pagi XII-MIPA-1',
    ])->assertCreated()
        ->assertJsonPath('data.status', MorningCharityCollection::STATUS_SUBMITTED)
        ->assertJsonPath('data.amount', 75000);

    $collectionId = $created->json('data.id');
    expect($created->json('data.receipt_number'))->toStartWith('SPG-20261008-');

    // Collector cannot verify own submission (403)
    $this->postJson("/api/v1/busi/morning-charity/{$collectionId}/verify")
        ->assertForbidden();

    // Even a bendahara who submitted their own collection cannot self-verify
    Sanctum::actingAs($this->bendahara);
    $selfRes = $this->postJson('/api/v1/busi/morning-charity', [
        'classroom_id' => $this->otherClassroom->id,
        'collection_date' => BUSI_DATE,
        'amount' => 25000,
    ])->assertCreated();
    $this->postJson("/api/v1/busi/morning-charity/{$selfRes->json('data.id')}/verify")
        ->assertForbidden();

    // Bendahara verifies teacher's submission -> deposited + CharityDonation created + campaign collected_amount incremented
    $verified = $this->postJson("/api/v1/busi/morning-charity/{$collectionId}/verify", [
        'notes' => 'Diterima kas ZIS sekolah',
    ])->assertOk()
        ->assertJsonPath('data.status', MorningCharityCollection::STATUS_DEPOSITED);

    $donationId = $verified->json('data.charity_donation_id');
    expect($donationId)->not->toBeNull();

    $donation = CharityDonation::findOrFail($donationId);
    expect((float) $donation->amount)->toBe(75000.0)
        ->and($donation->status)->toBe('verified')
        ->and($donation->payment_method)->toBe('cash');

    $campaign->refresh();
    expect((float) $campaign->collected_amount)->toBe(575000.0);

    // Monthly recap aggregates verified/deposited collections
    $this->getJson('/api/v1/busi/morning-charity/recap?year=2026&month=10')
        ->assertOk()
        ->assertJsonPath('data.total_collections', 1)
        ->assertJsonPath('data.grand_total_amount', 75000)
        ->assertJsonPath('data.classrooms.0.classroom_id', $this->classroom->id);
});

test('syahadah kelulusan keislaman membaca TahfidzLog, menegakkan maker-checker, menerbitkan QR non-PII, dan menjaga anti-IDOR', function () {
    Notification::fake();
    Setting::set('principal_name', 'Dr. H. Ahmad Munir, M.Pd.');

    // Real TahfidzLog records (2 distinct juz)
    TahfidzLog::create([
        'student_id' => $this->studentA->id,
        'teacher_id' => $this->teacher->id,
        'surah_number' => 78,
        'surah_name' => 'An-Naba',
        'from_ayat' => 1,
        'to_ayat' => 40,
        'type' => 'ziyadah',
        'juz' => 30,
        'pages_count' => 20,
        'date' => '2026-09-10',
    ]);
    TahfidzLog::create([
        'student_id' => $this->studentA->id,
        'teacher_id' => $this->teacher->id,
        'surah_number' => 67,
        'surah_name' => 'Al-Mulk',
        'from_ayat' => 1,
        'to_ayat' => 30,
        'type' => 'ziyadah',
        'juz' => 29,
        'pages_count' => 20,
        'date' => '2026-10-01',
    ]);

    // Examiner assesses student (auto-computes 2 juz from TahfidzLog)
    Sanctum::actingAs($this->teacher);
    $examined = $this->postJson('/api/v1/busi/certifications', [
        'student_id' => $this->studentA->id,
        'btaq_predicate' => IslamicGraduationCertification::PREDICATE_MUMTAZ,
        'ibadah_practice_predicate' => IslamicGraduationCertification::PREDICATE_JAYYID_JIDDAN,
        'notes' => 'Bacaan tartil dan praktik wudhu/sholat baik sekali',
    ])->assertCreated()
        ->assertJsonPath('data.tahfidz_juz_achieved', 2)
        ->assertJsonPath('data.status', IslamicGraduationCertification::STATUS_IN_PROGRESS);

    $certId = $examined->json('data.id');

    // Examiner cannot verify/issue their own assessment (403)
    $this->postJson("/api/v1/busi/certifications/{$certId}/verify")->assertForbidden();

    // Remedial student cannot be issued Syahadah (422)
    $remedialRes = $this->postJson('/api/v1/busi/certifications', [
        'student_id' => $this->studentB->id,
        'btaq_predicate' => IslamicGraduationCertification::PREDICATE_REMEDIAL,
        'ibadah_practice_predicate' => IslamicGraduationCertification::PREDICATE_JAYYID,
    ])->assertCreated()
        ->assertJsonPath('data.status', IslamicGraduationCertification::STATUS_REMEDIAL);

    Sanctum::actingAs($this->wakaKesiswaan);
    $this->postJson("/api/v1/busi/certifications/{$remedialRes->json('data.id')}/verify")
        ->assertUnprocessable();

    // Waka Kesiswaan verifies & issues Syahadah for studentA
    $issued = $this->postJson("/api/v1/busi/certifications/{$certId}/verify")
        ->assertOk()
        ->assertJsonPath('data.status', IslamicGraduationCertification::STATUS_PASSED);

    $token = $issued->json('data.verification_token');
    expect($issued->json('data.certificate_number'))->toStartWith('SYH-SULA1-')
        ->and($token)->toStartWith('SYH-');

    Notification::assertSentTo($this->studentA->user, IslamicCertificationNotification::class);
    Notification::assertSentTo($this->parentUser, IslamicCertificationNotification::class);

    // Public non-PII QR verification works without auth & masks name / never leaks NIK
    $publicApi = $this->getJson("/api/v1/syahadah/verify/{$token}")->assertOk();
    $publicApi->assertJsonPath('data.valid', true)
        ->assertJsonPath('data.student_masked_name', 'Ai**** Pu***')
        ->assertJsonPath('data.principal_name', 'Dr. H. Ahmad Munir, M.Pd.');
    expect(json_encode($publicApi->json()))->not->toContain('3374011205080099');

    $this->getJson("/verifikasi/syahadah/{$token}")->assertOk()->assertJsonPath('data.valid', true);
    $this->getJson('/verifikasi/syahadah/TOKEN-PALSU')->assertNotFound();

    // Student portal sees own certification
    Sanctum::actingAs($this->studentA->user);
    $this->getJson('/api/v1/student/islamic-certification')
        ->assertOk()
        ->assertJsonPath('data.status', IslamicGraduationCertification::STATUS_PASSED);

    // Parent portal sees own child & blocked from other parent's child (anti-IDOR)
    Sanctum::actingAs($this->parentUser);
    $this->getJson("/api/v1/parent/child/{$this->studentA->id}/islamic-certification")
        ->assertOk()
        ->assertJsonPath('data.status', IslamicGraduationCertification::STATUS_PASSED);
    $this->getJson("/api/v1/parent/child/{$this->outsiderStudent->id}/islamic-certification")
        ->assertForbidden();

    // Non-staff blocked from BUSI staff endpoints
    Sanctum::actingAs($this->studentA->user);
    $this->getJson('/api/v1/busi/daily')->assertForbidden();
    $this->actingAs($this->studentA->user)->getJson('/keislaman/busi')->assertForbidden();
});
