<?php

use App\Models\AcademicYear;
use App\Models\Achievement;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\ReportCard;
use App\Models\SchoolYear;
use App\Models\SnbpEligibilityBatch;
use App\Models\SnbpEligibilityRanking;
use App\Models\Student;
use App\Models\StudentUniversityPlan;
use App\Models\Subject;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->schoolYear = SchoolYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-13',
        'end_date' => '2027-06-25',
        'status' => SchoolYear::STATUS_ACTIVE,
    ]);

    $this->semesters = collect([
        ['year' => '2024/2025', 'semester' => 'Ganjil', 'is_active' => false],
        ['year' => '2024/2025', 'semester' => 'Genap', 'is_active' => false],
        ['year' => '2025/2026', 'semester' => 'Ganjil', 'is_active' => false],
        ['year' => '2025/2026', 'semester' => 'Genap', 'is_active' => false],
        ['year' => '2026/2027', 'semester' => 'Ganjil', 'is_active' => true],
    ])->map(fn (array $row) => AcademicYear::create([
        'school_year_id' => $this->schoolYear->id,
        'year' => $row['year'],
        'semester' => $row['semester'],
        'is_active' => $row['is_active'],
    ]));

    $this->wakaKurikulum = User::factory()->create(['role' => 'waka_kurikulum', 'name' => 'Waka Kurikulum FE']);
    $this->kepsek = User::factory()->create(['role' => 'kepala_sekolah', 'name' => 'Kepala Sekolah FE']);
    $this->bk = User::factory()->create(['role' => 'bk', 'name' => 'Guru BK FE']);
    $this->guru = User::factory()->create(['role' => 'guru', 'name' => 'Guru Mapel FE']);
    $this->stafTu = User::factory()->create(['role' => 'staf_tu', 'name' => 'Staf TU FE']);

    $this->classroom = Classroom::create([
        'school_year_id' => $this->schoolYear->id,
        'name' => 'XII-MIPA-1',
        'grade_level' => 'XII',
        'major' => 'MIPA',
        'teacher_id' => $this->guru->id,
        'academic_year' => '2026/2027',
    ]);

    $this->supportingSubject = Subject::create([
        'name' => 'Kimia Lanjut',
        'code' => 'KIM-PIL',
        'category' => 'Kejuruan',
        'display_group' => 'Mata Pelajaran Pilihan',
        'kkm' => 75,
    ]);
    $this->classroom->electiveSubjects()->attach($this->supportingSubject->id);

    $this->parentB = User::factory()->create(['role' => 'parent', 'name' => 'Orang Tua Siswa B']);

    $makeStudent = function (string $code, string $nis, ?User $parent = null): array {
        $user = User::factory()->create(['role' => 'student', 'name' => "Siswa {$code}"]);
        $student = Student::create([
            'user_id' => $user->id,
            'parent_id' => $parent?->id,
            'classroom_id' => $this->classroom->id,
            'nis' => $nis,
            'nisn' => '0088'.$nis,
            'gender' => 'L',
            'status' => 'active',
        ]);

        return [$user, $student];
    };

    [$this->userA, $this->studentA] = $makeStudent('A', '26001');
    [$this->userB, $this->studentB] = $makeStudent('B', '26002', $this->parentB);
    [$this->userC, $this->studentC] = $makeStudent('C', '26003');
    [$this->userD, $this->studentD] = $makeStudent('D', '26004');
    [$this->userE, $this->studentE] = $makeStudent('E', '26005');

    // Student A: 5 semesters @ 93.0 -> Rank 1 (Eligible)
    foreach ($this->semesters as $sem) {
        ReportCard::create([
            'student_id' => $this->studentA->id,
            'academic_year_id' => $sem->id,
            'classroom_id' => $this->classroom->id,
            'average_score' => 93.0,
        ]);
    }
    Grade::create([
        'student_id' => $this->studentA->id,
        'subject_id' => $this->supportingSubject->id,
        'academic_year_id' => $this->semesters[4]->id,
        'type' => 'pas',
        'score' => 94,
        'recorded_by' => $this->guru->id,
    ]);

    // Student B: 5 semesters @ 91.0 + achievement -> Rank 2 (Eligible)
    foreach ($this->semesters as $sem) {
        ReportCard::create([
            'student_id' => $this->studentB->id,
            'academic_year_id' => $sem->id,
            'classroom_id' => $this->classroom->id,
            'average_score' => 91.0,
        ]);
    }
    Achievement::create([
        'student_id' => $this->studentB->id,
        'title' => 'Juara 1 OSN Kimia',
        'field' => 'Akademik',
        'level' => 'PROVINSI',
        'organizer' => 'Puspresnas',
        'event_date' => '2025-10-10',
        'verification_status' => 'VALIDATED',
    ]);

    // Student C: 5 semesters @ 89.0 -> Rank 3 (Reserve)
    foreach ($this->semesters as $sem) {
        ReportCard::create([
            'student_id' => $this->studentC->id,
            'academic_year_id' => $sem->id,
            'classroom_id' => $this->classroom->id,
            'average_score' => 89.0,
        ]);
    }

    // Student D: only 3 semesters @ 87.0 -> incomplete semesters flagged honestly
    foreach ($this->semesters->take(3) as $sem) {
        ReportCard::create([
            'student_id' => $this->studentD->id,
            'academic_year_id' => $sem->id,
            'classroom_id' => $this->classroom->id,
            'average_score' => 87.0,
        ]);
    }

    // Student E: 0 grades -> not_eligible
});

test('sidebar menampilkan menu SNBP & Pemetaan PTN sesuai RBAC dan terjemahan navigasi 3 bahasa sinkron', function () {
    foreach (['id', 'en', 'ar'] as $locale) {
        $nav = require base_path("lang/{$locale}/navigation.php");
        expect($nav)->toHaveKey('snbp_portal');
    }

    foreach ([$this->wakaKurikulum, $this->kepsek, $this->bk, $this->guru, $this->stafTu] as $staff) {
        $page = $this->actingAs($staff)->get('/dashboard')->assertOk()->getContent();
        $sidebar = Str::between($page, 'id="sidebar-nav"', '</nav>');
        expect(substr_count($sidebar, 'href="'.route('snbp.index').'"'))->toBe(1);
    }

    foreach ([$this->userB, $this->parentB] as $portalUser) {
        $page = $this->actingAs($portalUser)->get('/dashboard')->assertOk()->getContent();
        $sidebar = Str::between($page, 'id="sidebar-nav"', '</nav>');
        expect(substr_count($sidebar, 'href="'.route('snbp.index').'"'))->toBe(0);
    }
});

test('papan SNBP web mendukung HTML dan JSON, menampilkan peringatan semester tidak lengkap, opt-out atomik, maker-checker, PDSS XLSX, dan RTL Arab', function () {
    Notification::fake();

    // JSON contract preserved
    $this->actingAs($this->wakaKurikulum)
        ->getJson(route('snbp.index', ['school_year_id' => $this->schoolYear->id]))
        ->assertOk()
        ->assertJsonStructure(['data' => ['school_year', 'permissions', 'batch', 'university_analytics', 'university_plans']]);

    // Regular teacher views HTML read-only without calculate button
    $this->actingAs($this->guru)
        ->get(route('snbp.index', ['school_year_id' => $this->schoolYear->id]))
        ->assertOk()
        ->assertSee('Pemeringkatan Eligible SNBP / PDSS & Pemetaan PTN Kelas XII')
        ->assertDontSee('Hitung Peringkat SNBP');

    // Waka Kurikulum calculates ranking via HTML POST
    $this->actingAs($this->wakaKurikulum)
        ->post(route('snbp.generate'), [
            'school_year_id' => $this->schoolYear->id,
            'accreditation_grade' => 'A',
        ])
        ->assertRedirect(route('snbp.index', ['school_year_id' => $this->schoolYear->id, 'tab' => 'ranking']))
        ->assertSessionHas('success');

    $batch = SnbpEligibilityBatch::query()->where('school_year_id', $this->schoolYear->id)->firstOrFail();

    // Board shows honest warning for incomplete semesters (< 5 semesters) and student badges
    $this->actingAs($this->wakaKurikulum)
        ->get(route('snbp.index', ['school_year_id' => $this->schoolYear->id]))
        ->assertOk()
        ->assertSee('Perhatian Kelengkapan Nilai Semester 1–5')
        ->assertSee('Belum Lengkap (< 5 Smt)')
        ->assertSee('Siswa A')
        ->assertSee('Siswa D')
        ->assertSee('Ajukan ke Kepala Sekolah');

    // BK records opt-out on Eligible Student A -> atomically promotes Reserve Student C with flash name
    $rankingA = SnbpEligibilityRanking::query()->where('batch_id', $batch->id)->where('student_id', $this->studentA->id)->firstOrFail();
    $rankingB = SnbpEligibilityRanking::query()->where('batch_id', $batch->id)->where('student_id', $this->studentB->id)->firstOrFail();

    $this->actingAs($this->bk)
        ->post(route('snbp.rankings.opt-out', $rankingA), [
            'reason' => 'Fokus seleksi sekolah kedinasan dan UTBK.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success', function (string $msg): bool {
            return str_contains($msg, 'Siswa C');
        });

    $this->actingAs($this->wakaKurikulum)
        ->get(route('snbp.index', ['school_year_id' => $this->schoolYear->id]))
        ->assertOk()
        ->assertSee('Promosi Cadangan')
        ->assertSee('Fokus seleksi sekolah kedinasan dan UTBK.');

    // Waka Kurikulum marks PDSS synced on Student B
    $this->actingAs($this->wakaKurikulum)
        ->post(route('snbp.rankings.pdss-sync', $rankingB))
        ->assertRedirect()
        ->assertSessionHas('success');

    // Waka Kurikulum submits batch to Kepala Sekolah
    $this->actingAs($this->wakaKurikulum)
        ->post(route('snbp.batches.submit', $batch), [
            'notes' => 'Siap disahkan Kepala Sekolah.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    // Maker-checker blocks self-approval
    $this->actingAs($this->wakaKurikulum)
        ->post(route('snbp.batches.approve', $batch))
        ->assertForbidden();

    // Kepala Sekolah sees approve button and approves
    $this->actingAs($this->kepsek)
        ->get(route('snbp.index', ['school_year_id' => $this->schoolYear->id]))
        ->assertOk()
        ->assertSee('Sahkan Batch SNBP');

    $this->actingAs($this->kepsek)
        ->post(route('snbp.batches.approve', $batch), [
            'remarks' => 'Disahkan sesuai rapat pleno.',
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    // Waka Kurikulum publishes batch
    $this->actingAs($this->wakaKurikulum)
        ->post(route('snbp.batches.publish', $batch))
        ->assertRedirect()
        ->assertSessionHas('success');

    // Authorized role downloads PDSS Excel; regular teacher gets 403
    $exportRes = $this->actingAs($this->wakaKurikulum)
        ->get(route('snbp.batches.export-pdss', $batch));
    $exportRes->assertOk();
    expect($exportRes->headers->get('content-disposition'))->toContain('pdss-snbp-');

    $this->actingAs($this->guru)
        ->get(route('snbp.batches.export-pdss', $batch))
        ->assertForbidden();

    // Arabic locale renders RTL cleanly
    $this->actingAs($this->wakaKurikulum)
        ->withSession(['locale' => 'ar'])
        ->get(route('snbp.index', ['school_year_id' => $this->schoolYear->id]))
        ->assertOk()
        ->assertSee('dir="rtl"', false);
});

test('tab pemetaan PTN dan privasi dasbor siswa serta portal orang tua bekerja ketat sesuai publikasi', function () {
    Notification::fake();

    // Generate draft batch (unpublished)
    $this->actingAs($this->wakaKurikulum)
        ->post(route('snbp.generate'), [
            'school_year_id' => $this->schoolYear->id,
            'accreditation_grade' => 'A',
        ])
        ->assertRedirect();

    $batch = SnbpEligibilityBatch::query()->where('school_year_id', $this->schoolYear->id)->firstOrFail();

    // BEFORE publish: Student B and Parent B MUST NOT see draft SNBP status
    $this->actingAs($this->userB)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Status eligibilitas SNBP belum diumumkan oleh sekolah.')
        ->assertDontSee('Peringkat Paralel Pribadi');

    $this->actingAs($this->parentB)
        ->get('/parent-portal')
        ->assertOk()
        ->assertSee('Status eligibilitas SNBP belum diumumkan oleh sekolah.')
        ->assertDontSee('Peringkat Paralel Anak');

    // BK records YBWSA-UNISSULA accepted university plan + counselor notes via web POST
    $this->actingAs($this->bk)
        ->post(route('snbp.university-plans.store'), [
            'student_id' => $this->studentB->id,
            'school_year_id' => $this->schoolYear->id,
            'pathway' => StudentUniversityPlan::PATHWAY_YBWSA_UNISSULA,
            'first_choice_university' => 'Universitas Islam Sultan Agung (UNISSULA)',
            'first_choice_major' => 'Pendidikan Dokter',
            'latest_tryout_score' => 655.5,
            'admission_status' => StudentUniversityPlan::ADMISSION_ACCEPTED,
            'accepted_university' => 'Universitas Islam Sultan Agung (UNISSULA)',
            'accepted_major' => 'Pendidikan Dokter',
            'counselor_notes' => 'Rekomendasi khusus jalur beasiswa YBWSA.',
        ])
        ->assertRedirect(route('snbp.index', ['school_year_id' => $this->schoolYear->id, 'tab' => 'plans']));

    $this->actingAs($this->bk)
        ->get(route('snbp.index', ['school_year_id' => $this->schoolYear->id, 'tab' => 'plans']))
        ->assertOk()
        ->assertSee('Jalur Khusus YBWSA–UNISSULA')
        ->assertSee('Universitas Islam Sultan Agung (UNISSULA)')
        ->assertSee('Rekomendasi khusus jalur beasiswa YBWSA.');

    // Student B attempts to tamper with BK-verified accepted_university -> blocked by POF-W2-03
    $this->actingAs($this->userB)
        ->post(route('student.university-plan.store'), [
            'pathway' => StudentUniversityPlan::PATHWAY_YBWSA_UNISSULA,
            'first_choice_university' => 'Universitas Islam Sultan Agung (UNISSULA)',
            'first_choice_major' => 'Pendidikan Dokter',
            'accepted_university' => 'Universitas Gadjah Mada',
        ])
        ->assertSessionHasErrors('admission_status');

    // Student B updates own university plan choices & tryout score from dashboard -> preserves BK-verified acceptance & counselor_notes!
    $this->actingAs($this->userB)
        ->post(route('student.university-plan.store'), [
            'pathway' => StudentUniversityPlan::PATHWAY_YBWSA_UNISSULA,
            'first_choice_university' => 'Universitas Islam Sultan Agung (UNISSULA)',
            'first_choice_major' => 'Pendidikan Dokter',
            'second_choice_university' => 'Universitas Diponegoro',
            'second_choice_major' => 'Kedokteran',
            'latest_tryout_score' => 672.0,
        ])
        ->assertRedirect(route('dashboard'))
        ->assertSessionHas('success');

    $savedPlan = StudentUniversityPlan::query()->where('student_id', $this->studentB->id)->firstOrFail();
    expect($savedPlan->second_choice_university)->toBe('Universitas Diponegoro')
        ->and($savedPlan->latest_tryout_score)->toBe(672.0)
        ->and($savedPlan->accepted_university)->toBe('Universitas Islam Sultan Agung (UNISSULA)')
        ->and($savedPlan->counselor_notes)->toBe('Rekomendasi khusus jalur beasiswa YBWSA.');

    // Submit -> Approve -> Publish batch
    $this->actingAs($this->wakaKurikulum)->post(route('snbp.batches.submit', $batch))->assertRedirect();
    $this->actingAs($this->kepsek)->post(route('snbp.batches.approve', $batch))->assertRedirect();
    $this->actingAs($this->wakaKurikulum)->post(route('snbp.batches.publish', $batch))->assertRedirect();

    // AFTER publish: Student B sees OWN published status + counselor notes, NEVER peer Student A
    $this->actingAs($this->userB)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Peringkat Paralel Pribadi')
        ->assertSee('Eligible (Masuk Kuota SNBP)')
        ->assertSee('Rekomendasi khusus jalur beasiswa YBWSA.')
        ->assertDontSee('Siswa A');

    // AFTER publish: Parent B sees child's published status + university plan + counselor notes
    $this->actingAs($this->parentB)
        ->get('/parent-portal')
        ->assertOk()
        ->assertSee('Peringkat Paralel Anak')
        ->assertSee('Eligible (Masuk Kuota SNBP)')
        ->assertSee('Universitas Islam Sultan Agung (UNISSULA)')
        ->assertSee('Rekomendasi khusus jalur beasiswa YBWSA.')
        ->assertDontSee('Siswa A');
});
