<?php

use App\Models\AcademicYear;
use App\Models\Achievement;
use App\Models\AlumniData;
use App\Models\Classroom;
use App\Models\Grade;
use App\Models\GraduationBatch;
use App\Models\GraduationDecision;
use App\Models\MeetingNote;
use App\Models\ReportCard;
use App\Models\SchoolYear;
use App\Models\SnbpEligibilityBatch;
use App\Models\SnbpEligibilityRanking;
use App\Models\Student;
use App\Models\StudentUniversityPlan;
use App\Models\Subject;
use App\Models\User;
use App\Notifications\SnbpEligibilityNotification;
use App\Services\Academic\GraduationService;
use App\Services\ApprovalInboxService;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->schoolYear = SchoolYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-13',
        'end_date' => '2027-06-25',
        'status' => SchoolYear::STATUS_ACTIVE,
    ]);

    // 5 chronological semesters (X Ganjil, X Genap, XI Ganjil, XI Genap, XII Ganjil)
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

    $this->wakaKurikulum = User::factory()->create(['role' => 'waka_kurikulum', 'name' => 'Waka Kurikulum SULAONE']);
    $this->kepsek = User::factory()->create(['role' => 'kepala_sekolah', 'name' => 'Kepala Sekolah SULAONE']);
    $this->bk = User::factory()->create(['role' => 'bk', 'name' => 'Guru BK SULAONE']);
    $this->guru = User::factory()->create(['role' => 'guru', 'name' => 'Guru Biasa']);

    $this->classroom = Classroom::create([
        'school_year_id' => $this->schoolYear->id,
        'name' => 'XII-MIPA-1',
        'grade_level' => 'XII',
        'major' => 'MIPA',
        'teacher_id' => $this->guru->id,
        'academic_year' => '2026/2027',
    ]);

    $this->supportingSubject = Subject::create([
        'name' => 'Biologi Lanjut',
        'code' => 'BIO-PIL',
        'category' => 'Kejuruan',
        'display_group' => 'Mata Pelajaran Pilihan',
        'kkm' => 75,
    ]);
    $this->classroom->electiveSubjects()->attach($this->supportingSubject->id);

    $this->parentB = User::factory()->create(['role' => 'parent', 'name' => 'Orang Tua B']);
    $this->parentC = User::factory()->create(['role' => 'parent', 'name' => 'Orang Tua C']);

    $makeStudent = function (string $code, string $nis, ?User $parent = null): array {
        $user = User::factory()->create(['role' => 'student', 'name' => "Siswa {$code}"]);
        $student = Student::create([
            'user_id' => $user->id,
            'parent_id' => $parent?->id,
            'classroom_id' => $this->classroom->id,
            'nis' => $nis,
            'nisn' => '0099'.$nis,
            'gender' => 'L',
            'status' => 'active',
        ]);

        return [$user, $student];
    };

    [$this->userA, $this->studentA] = $makeStudent('A', '24001');
    [$this->userB, $this->studentB] = $makeStudent('B', '24002', $this->parentB);
    [$this->userC, $this->studentC] = $makeStudent('C', '24003', $this->parentC);
    [$this->userD, $this->studentD] = $makeStudent('D', '24004');
    [$this->userE, $this->studentE] = $makeStudent('E', '24005');

    // Student A: 5 semesters @ 92.0 + supporting 95.0 + 1 validated achievement -> Rank 1
    foreach ($this->semesters as $sem) {
        ReportCard::create([
            'student_id' => $this->studentA->id,
            'academic_year_id' => $sem->id,
            'classroom_id' => $this->classroom->id,
            'average_score' => 92.0,
        ]);
    }
    Grade::create([
        'student_id' => $this->studentA->id,
        'subject_id' => $this->supportingSubject->id,
        'academic_year_id' => $this->semesters[4]->id,
        'type' => 'pas',
        'score' => 95,
        'recorded_by' => $this->guru->id,
    ]);
    Achievement::create([
        'student_id' => $this->studentA->id,
        'title' => 'OSN Biologi Provinsi',
        'field' => 'Akademik',
        'level' => 'PROVINSI',
        'organizer' => 'Puspresnas',
        'event_date' => '2025-08-10',
        'verification_status' => 'VALIDATED',
    ]);

    // Student B & C tied at 90.0 avg and 92.0 supporting, broken by B having 2 validated achievements vs C having 0
    foreach ([$this->studentB, $this->studentC] as $st) {
        foreach ($this->semesters as $sem) {
            ReportCard::create([
                'student_id' => $st->id,
                'academic_year_id' => $sem->id,
                'classroom_id' => $this->classroom->id,
                'average_score' => 90.0,
            ]);
        }
        Grade::create([
            'student_id' => $st->id,
            'subject_id' => $this->supportingSubject->id,
            'academic_year_id' => $this->semesters[4]->id,
            'type' => 'pas',
            'score' => 92,
            'recorded_by' => $this->guru->id,
        ]);
    }
    Achievement::create([
        'student_id' => $this->studentB->id,
        'title' => 'Juara 1 KSM Fisika',
        'field' => 'Akademik',
        'level' => 'KOTA',
        'organizer' => 'Kemenag',
        'event_date' => '2025-09-01',
        'verification_status' => 'VALIDATED',
    ]);
    Achievement::create([
        'student_id' => $this->studentB->id,
        'title' => 'Juara 2 Olimpiade Sains',
        'field' => 'Akademik',
        'level' => 'NASIONAL',
        'organizer' => 'UNISSULA',
        'event_date' => '2025-10-12',
        'verification_status' => 'VALIDATED',
    ]);

    // Student D: ONLY 3 semesters recorded @ 88.0 -> incomplete semesters flagged honestly (never fabricated!)
    foreach ($this->semesters->take(3) as $sem) {
        ReportCard::create([
            'student_id' => $this->studentD->id,
            'academic_year_id' => $sem->id,
            'classroom_id' => $this->classroom->id,
            'average_score' => 88.0,
        ]);
    }

    // Student E: 0 grades recorded -> not_eligible, overall_average = null
});

test('pemeringkatan SNBP 40% deterministik, menandai semester tidak lengkap secara jujur, opt-out atomik mempromosikan cadangan, dan ekspor PDSS XLSX', function () {
    // Regular teacher cannot generate SNBP batch
    Sanctum::actingAs($this->guru);
    $this->postJson('/api/v1/snbp/batch/generate', [
        'school_year_id' => $this->schoolYear->id,
    ])->assertForbidden();

    // Waka Kurikulum generates Grade XII Akreditasi A (40% of 5 = ceil(2.0) = 2 eligible)
    Sanctum::actingAs($this->wakaKurikulum);
    $generated = $this->postJson('/api/v1/snbp/batch/generate', [
        'school_year_id' => $this->schoolYear->id,
        'accreditation_grade' => 'A',
    ])->assertCreated()
        ->assertJsonPath('data.batch.accreditation_grade', 'A')
        ->assertJsonPath('data.batch.quota_percent', 40)
        ->assertJsonPath('data.batch.total_grade12_students', 5)
        ->assertJsonPath('data.batch.eligible_quota_count', 2);

    $batchId = $generated->json('data.batch.id');
    $rankings = collect($generated->json('data.rankings'));

    expect($rankings->pluck('student_id')->all())->toBe([
        $this->studentA->id,
        $this->studentB->id,
        $this->studentC->id,
        $this->studentD->id,
        $this->studentE->id,
    ]);

    expect($rankings[0]['eligibility_status'])->toBe(SnbpEligibilityRanking::STATUS_ELIGIBLE)
        ->and($rankings[0]['is_complete_semesters'])->toBeTrue()
        ->and($rankings[1]['eligibility_status'])->toBe(SnbpEligibilityRanking::STATUS_ELIGIBLE)
        ->and($rankings[2]['eligibility_status'])->toBe(SnbpEligibilityRanking::STATUS_RESERVE)
        ->and($rankings[3]['eligibility_status'])->toBe(SnbpEligibilityRanking::STATUS_RESERVE)
        ->and($rankings[3]['semesters_count'])->toBe(3)
        ->and($rankings[3]['is_complete_semesters'])->toBeFalse()
        ->and($rankings[4]['eligibility_status'])->toBe(SnbpEligibilityRanking::STATUS_NOT_ELIGIBLE)
        ->and($rankings[4]['overall_average'])->toBeNull();

    // Summary surfaces incomplete semesters honestly
    $this->getJson("/api/v1/snbp/batch?school_year_id={$this->schoolYear->id}")
        ->assertOk()
        ->assertJsonPath('data.summary.eligible_count', 2)
        ->assertJsonPath('data.summary.reserve_count', 2)
        ->assertJsonPath('data.summary.not_eligible_count', 1)
        ->assertJsonPath('data.summary.incomplete_semesters_count', 2);

    // Opt-out Student A by BK -> atomically promotes top reserve Student C to eligible
    $rankingAId = $rankings[0]['id'];
    $rankingBId = $rankings[1]['id'];
    Sanctum::actingAs($this->bk);
    $optOutRes = $this->postJson("/api/v1/snbp/rankings/{$rankingAId}/opt-out", [
        'reason' => 'Memilih fokus jalur sekolah kedinasan dan UTBK.',
    ])->assertOk()
        ->assertJsonPath('data.opted_out.eligibility_status', SnbpEligibilityRanking::STATUS_OPTED_OUT)
        ->assertJsonPath('data.promoted.student_id', $this->studentC->id)
        ->assertJsonPath('data.promoted.eligibility_status', SnbpEligibilityRanking::STATUS_ELIGIBLE);

    expect($optOutRes->json('data.promoted.promoted_from_reserve_at'))->not->toBeNull();

    // Cannot opt-out twice
    $this->postJson("/api/v1/snbp/rankings/{$rankingAId}/opt-out", [
        'reason' => 'Duplikat',
    ])->assertUnprocessable();

    // Waka Kurikulum marks PDSS synced on eligible Student B and downloads XLSX
    Sanctum::actingAs($this->wakaKurikulum);
    $this->postJson("/api/v1/snbp/rankings/{$rankingBId}/pdss-sync")
        ->assertOk()
        ->assertJsonPath('data.student_id', $this->studentB->id);

    $this->postJson("/api/v1/snbp/rankings/{$rankingAId}/pdss-sync")
        ->assertUnprocessable();

    $exportRes = $this->get("/api/v1/snbp/batch/{$batchId}/export-pdss");
    $exportRes->assertOk();
    expect($exportRes->headers->get('content-disposition'))->toContain('pdss-snbp-');

    // Regular teacher cannot export PDSS
    Sanctum::actingAs($this->guru);
    $this->get("/api/v1/snbp/batch/{$batchId}/export-pdss")->assertForbidden();
});

test('alur persetujuan WorkflowService tampil di ApprovalInboxService, menegakkan maker-checker, dan menjaga privasi siswa serta anti-IDOR orang tua', function () {
    Notification::fake();

    Sanctum::actingAs($this->wakaKurikulum);
    $batchId = $this->postJson('/api/v1/snbp/batch/generate', [
        'school_year_id' => $this->schoolYear->id,
    ])->assertCreated()->json('data.batch.id');

    // Unpublished batch MUST NOT leak draft ranking to student
    Sanctum::actingAs($this->userB);
    $this->getJson('/api/v1/student/snbp')
        ->assertOk()
        ->assertJsonPath('data.published', false)
        ->assertJsonPath('data.ranking', null);

    // Waka Kurikulum submits batch to Kepala Sekolah via WorkflowService
    Sanctum::actingAs($this->wakaKurikulum);
    $this->postJson("/api/v1/snbp/batch/{$batchId}/submit", [
        'notes' => 'Mohon pengesahan daftar eligible SNBP TA 2026/2027.',
    ])->assertOk()
        ->assertJsonPath('data.batch.status', SnbpEligibilityBatch::STATUS_PENDING);

    // Verify it appears in Kepala Sekolah's Unified Approval Inbox
    $inbox = app(ApprovalInboxService::class)->forUser($this->kepsek);
    $snbpItem = $inbox->first(fn (array $item) => str_contains((string) $item['subtitle'], 'Akreditasi A (40%)'));
    expect($snbpItem)->not->toBeNull()
        ->and($snbpItem['urgency'])->toBe('high');

    // Waka Kurikulum cannot self-approve (403)
    $this->postJson("/api/v1/snbp/batch/{$batchId}/approve")
        ->assertForbidden();

    // Cannot publish before approval (422)
    $this->postJson("/api/v1/snbp/batch/{$batchId}/publish")
        ->assertUnprocessable();

    // Kepala Sekolah approves batch
    Sanctum::actingAs($this->kepsek);
    $this->postJson("/api/v1/snbp/batch/{$batchId}/approve", [
        'remarks' => 'Disetujui sesuai rapat pleno kurikulum.',
    ])->assertOk()
        ->assertJsonPath('data.status', SnbpEligibilityBatch::STATUS_APPROVED);

    // Waka Kurikulum publishes batch -> notifications sent
    Sanctum::actingAs($this->wakaKurikulum);
    $this->postJson("/api/v1/snbp/batch/{$batchId}/publish")
        ->assertOk()
        ->assertJsonPath('data.status', SnbpEligibilityBatch::STATUS_PUBLISHED);

    Notification::assertSentTo([$this->userB, $this->parentB], SnbpEligibilityNotification::class);

    // Student B now sees ONLY their own status (no rankings array of peers)
    Sanctum::actingAs($this->userB);
    $studentRes = $this->getJson('/api/v1/student/snbp')
        ->assertOk()
        ->assertJsonPath('data.published', true)
        ->assertJsonPath('data.ranking.student_id', $this->studentB->id)
        ->assertJsonPath('data.ranking.eligibility_status', SnbpEligibilityRanking::STATUS_ELIGIBLE);

    expect($studentRes->json('data'))->not->toHaveKey('rankings');

    // Parent B sees own child B, blocked (403) from probing child C (Anti-IDOR)
    Sanctum::actingAs($this->parentB);
    $this->getJson('/api/v1/parent/snbp')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.student_id', $this->studentB->id)
        ->assertJsonPath('data.0.ranking.eligibility_status', SnbpEligibilityRanking::STATUS_ELIGIBLE);

    $this->getJson("/api/v1/parent/child/{$this->studentB->id}/snbp")
        ->assertOk()
        ->assertJsonPath('data.ranking.student_id', $this->studentB->id);

    $this->getJson("/api/v1/parent/child/{$this->studentC->id}/snbp")
        ->assertForbidden();
});

test('pemetaan PTN / jalur YBWSA-UNISSULA Kelas XII mengalir otomatis ke AlumniData saat kelulusan dieksekusi', function () {
    Notification::fake();

    // Student B records own YBWSA-UNISSULA plan
    Sanctum::actingAs($this->userB);
    $this->postJson('/api/v1/student/university-plan', [
        'school_year_id' => $this->schoolYear->id,
        'pathway' => StudentUniversityPlan::PATHWAY_YBWSA_UNISSULA,
        'first_choice_university' => 'Universitas Islam Sultan Agung (UNISSULA)',
        'first_choice_major' => 'Pendidikan Dokter',
        'second_choice_university' => 'Universitas Diponegoro',
        'second_choice_major' => 'Farmasi',
        'latest_tryout_score' => 645.5,
    ])->assertCreated()
        ->assertJsonPath('data.pathway', StudentUniversityPlan::PATHWAY_YBWSA_UNISSULA);

    // BK counselor records acceptance + counselor_notes
    Sanctum::actingAs($this->bk);
    $this->postJson('/api/v1/snbp/university-plans', [
        'student_id' => $this->studentB->id,
        'school_year_id' => $this->schoolYear->id,
        'pathway' => StudentUniversityPlan::PATHWAY_YBWSA_UNISSULA,
        'first_choice_university' => 'Universitas Islam Sultan Agung (UNISSULA)',
        'first_choice_major' => 'Pendidikan Dokter',
        'latest_tryout_score' => 660.0,
        'admission_status' => StudentUniversityPlan::ADMISSION_ACCEPTED,
        'accepted_university' => 'Universitas Islam Sultan Agung (UNISSULA)',
        'accepted_major' => 'Pendidikan Dokter',
        'counselor_notes' => 'Diterima melalui jalur khusus YBWSA.',
    ])->assertCreated()
        ->assertJsonPath('data.admission_status', StudentUniversityPlan::ADMISSION_ACCEPTED)
        ->assertJsonPath('data.counselor_notes', 'Diterima melalui jalur khusus YBWSA.');

    // Student B re-saving own plan preserves counselor_notes
    Sanctum::actingAs($this->userB);
    $this->postJson('/api/v1/student/university-plan', [
        'school_year_id' => $this->schoolYear->id,
        'pathway' => StudentUniversityPlan::PATHWAY_YBWSA_UNISSULA,
        'first_choice_university' => 'Universitas Islam Sultan Agung (UNISSULA)',
        'first_choice_major' => 'Pendidikan Dokter',
        'latest_tryout_score' => 665.0,
        'admission_status' => StudentUniversityPlan::ADMISSION_ACCEPTED,
        'accepted_university' => 'Universitas Islam Sultan Agung (UNISSULA)',
        'accepted_major' => 'Pendidikan Dokter',
    ])->assertCreated()
        ->assertJsonPath('data.counselor_notes', 'Diterima melalui jalur khusus YBWSA.');

    // Analytics tracks YBWSA-UNISSULA interest and acceptance
    Sanctum::actingAs($this->bk);
    $this->getJson("/api/v1/snbp/university-plans?school_year_id={$this->schoolYear->id}")
        ->assertOk()
        ->assertJsonPath('data.analytics.total_plans', 1)
        ->assertJsonPath('data.analytics.ybwsa_unissula_count', 1)
        ->assertJsonPath('data.analytics.ybwsa_unissula_accepted_count', 1)
        ->assertJsonPath('data.analytics.accepted_count', 1);

    // Graduation execution automatically populates AlumniData with accepted university & major
    $meeting = MeetingNote::create([
        'title' => 'Rapat Pleno Kelulusan XII 2027',
        'type' => 'rapat_guru',
        'meeting_date' => '2027-05-02',
        'start_time' => '09:00:00',
        'status' => 'finalized',
        'created_by' => $this->wakaKurikulum->id,
    ]);

    $graduationBatch = GraduationBatch::create([
        'school_year_id' => $this->schoolYear->id,
        'graduation_year' => 2027,
        'sk_number' => '421.3/SK-LULUS/2027/001',
        'sk_date' => '2027-05-05',
        'graduation_date' => '2027-05-05',
        'meeting_note_id' => $meeting->id,
        'status' => GraduationBatch::STATUS_APPROVED,
        'created_by' => $this->wakaKurikulum->id,
        'approved_by' => $this->kepsek->id,
        'approved_at' => now(),
    ]);

    GraduationDecision::create([
        'graduation_batch_id' => $graduationBatch->id,
        'student_id' => $this->studentB->id,
        'classroom_id' => $this->classroom->id,
        'decision' => GraduationDecision::DECISION_GRADUATED,
        'decided_by' => $this->wakaKurikulum->id,
    ]);

    app(GraduationService::class)->executeAndAnnounce($graduationBatch, $this->wakaKurikulum);

    $alumni = AlumniData::query()->where('student_id', $this->studentB->id)->first();
    expect($alumni)->not->toBeNull()
        ->and($alumni->current_activity)->toBe('study')
        ->and($alumni->institution_name)->toBe('Universitas Islam Sultan Agung (UNISSULA)')
        ->and($alumni->current_position)->toBe('Pendidikan Dokter');

    // Web endpoint RBAC guard check
    $this->actingAs($this->wakaKurikulum)->getJson('/akademik/snbp')->assertOk();
    $this->actingAs($this->userB)->getJson('/akademik/snbp')->assertForbidden();
});
