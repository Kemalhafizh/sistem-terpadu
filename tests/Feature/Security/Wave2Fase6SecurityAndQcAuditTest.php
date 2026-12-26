<?php

declare(strict_types=1);

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\ElearningAssignment;
use App\Models\ElearningClass;
use App\Models\ElearningMaterial;
use App\Models\ElearningSubmission;
use App\Models\GraduationBatch;
use App\Models\GraduationDecision;
use App\Models\GraduationDocument;
use App\Models\IslamicGraduationCertification;
use App\Models\MeetingNote;
use App\Models\MentorMentoringLog;
use App\Models\MentorTeacherAssignment;
use App\Models\ReportCard;
use App\Models\SchoolYear;
use App\Models\SnbpEligibilityBatch;
use App\Models\SnbpEligibilityRanking;
use App\Models\Student;
use App\Models\StudentGatePass;
use App\Models\StudentUniversityPlan;
use App\Models\Subject;
use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use App\Notifications\GraduationDocumentNotification;
use App\Notifications\IslamicCertificationNotification;
use App\Notifications\SnbpEligibilityNotification;
use App\Notifications\StudentGatePassNotification;
use App\Support\SafeFileStorage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

test('POF-W2-01: E-Learning ignores dangerous client extensions, stores materials and submissions on private local disk, and forces attachment + nosniff + sandbox CSP', function () {
    Storage::fake('local');
    Storage::fake('public');

    $teacher = User::factory()->create(['role' => 'guru', 'must_change_password' => false]);
    $classroom = Classroom::create(['name' => 'XI-MIPA-1', 'grade_level' => 'XI', 'major' => 'MIPA', 'academic_year' => '2026/2027', 'teacher_id' => $teacher->id]);
    $otherClassroom = Classroom::create(['name' => 'XI-MIPA-2', 'grade_level' => 'XI', 'major' => 'MIPA', 'academic_year' => '2026/2027']);
    $subject = Subject::create(['code' => 'FIS-11', 'name' => 'Fisika', 'category' => 'Nasional', 'kkm' => 75]);

    $studentUser = User::factory()->create(['role' => 'student', 'must_change_password' => false]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'classroom_id' => $classroom->id,
        'nis' => '25001',
        'nisn' => '009925001',
        'gender' => 'L',
        'status' => 'active',
    ]);

    $outsiderUser = User::factory()->create(['role' => 'student', 'must_change_password' => false]);
    Student::create([
        'user_id' => $outsiderUser->id,
        'classroom_id' => $otherClassroom->id,
        'nis' => '25002',
        'nisn' => '009925002',
        'gender' => 'P',
        'status' => 'active',
    ]);

    $elearningClass = ElearningClass::create([
        'uuid' => (string) Str::uuid(),
        'classroom_id' => $classroom->id,
        'subject_id' => $subject->id,
        'teacher_id' => $teacher->id,
        'name' => 'Fisika Kelas XI',
    ]);

    // 1. SafeFileStorage directly rewrites untrusted .php / .html / .svg client extensions to server-detected .pdf
    $polyglotPhpPdf = UploadedFile::fake()->createWithContent('shell.php', "%PDF-1.4\n%%EOF");
    $storedDirect = SafeFileStorage::storePrivate(
        $polyglotPhpPdf,
        'private/elearning/materials',
        ['pdf', 'zip', 'doc', 'docx', 'ppt', 'pptx'],
        'Modul Uji'
    );
    expect($storedDirect)->toStartWith('private/elearning/materials/')
        ->and($storedDirect)->toEndWith('.pdf')
        ->and($storedDirect)->not->toContain('.php')
        ->and(Storage::disk('local')->exists($storedDirect))->toBeTrue();

    // 2. ElearningController::storeMaterial stores materials on private local disk (never public_path) and serves as attachment
    $materialPdf = UploadedFile::fake()->createWithContent('materi-double.php.pdf', "%PDF-1.4\n%%EOF");
    $this->actingAs($teacher)
        ->post(route('elearning.material.store', $elearningClass->uuid), [
            'title' => 'Modul Kinematika',
            'description' => 'Materi resmi',
            'file' => $materialPdf,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $material = ElearningMaterial::query()
        ->where('elearning_class_id', $elearningClass->id)
        ->where('title', 'Modul Kinematika')
        ->firstOrFail();
    expect($material->file_path)->toStartWith('private/elearning/materials/')
        ->and($material->file_path)->toEndWith('.pdf')
        ->and($material->file_path)->not->toContain('.php')
        ->and(Storage::disk('local')->exists($material->file_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($material->file_path))->toBeFalse();

    $matRes = $this->actingAs($studentUser)
        ->get(route('elearning.material.download', [$elearningClass->uuid, $material->uuid]))
        ->assertOk();
    expect((string) $matRes->headers->get('content-disposition'))->toContain('attachment')
        ->and($matRes->headers->get('x-content-type-options'))->toBe('nosniff')
        ->and((string) $matRes->headers->get('content-security-policy'))->toContain('sandbox');

    $this->actingAs($outsiderUser)
        ->get(route('elearning.material.download', [$elearningClass->uuid, $material->uuid]))
        ->assertForbidden();

    // 3. Student assignment submission stores on private local disk and serves strictly as attachment + nosniff + sandbox
    $assignment = ElearningAssignment::create([
        'uuid' => (string) Str::uuid(),
        'elearning_class_id' => $elearningClass->id,
        'title' => 'Tugas Kinematika',
        'description' => 'Kerjakan soal 1-5',
        'due_at' => now()->addDays(2),
        'allow_late' => true,
    ]);

    $submissionPdf = UploadedFile::fake()->createWithContent('tugas.html.pdf', "%PDF-1.4\n%%EOF");
    $this->actingAs($studentUser)
        ->post(route('elearning.assignment.submit', $assignment->uuid), [
            'file' => $submissionPdf,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect();

    $submission = ElearningSubmission::query()
        ->where('elearning_assignment_id', $assignment->id)
        ->where('student_id', $student->id)
        ->firstOrFail();

    expect($submission->file_path)->toStartWith('private/elearning/submissions/')
        ->and($submission->file_path)->toEndWith('.pdf')
        ->and($submission->file_path)->not->toContain('.html');

    $subRes = $this->actingAs($teacher)
        ->get(route('elearning.submission.download', $submission->id))
        ->assertOk();
    expect((string) $subRes->headers->get('content-disposition'))->toContain('attachment')
        ->and($subRes->headers->get('x-content-type-options'))->toBe('nosniff')
        ->and((string) $subRes->headers->get('content-security-policy'))->toContain('sandbox');
});

test('POF-W2-03: SNBP blocks draft batch leaks, student PTN acceptance forgery, cross-classroom wali_kelas IDOR, and post-PDSS opt-out', function () {
    Notification::fake();

    $schoolYear = SchoolYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-13',
        'end_date' => '2027-06-25',
        'status' => SchoolYear::STATUS_ACTIVE,
    ]);

    $semester = AcademicYear::create([
        'school_year_id' => $schoolYear->id,
        'year' => '2026/2027',
        'semester' => 'Ganjil',
        'is_active' => true,
    ]);

    $waka = User::factory()->create(['role' => 'waka_kurikulum', 'must_change_password' => false]);
    $bk = User::factory()->create(['role' => 'bk', 'must_change_password' => false]);
    $stafTu = User::factory()->create(['role' => 'staf_tu', 'must_change_password' => false]);
    $homeroomX = User::factory()->create(['role' => 'wali_kelas', 'must_change_password' => false]);
    $homeroomXII = User::factory()->create(['role' => 'wali_kelas', 'must_change_password' => false]);

    Classroom::create([
        'school_year_id' => $schoolYear->id,
        'name' => 'X-1',
        'grade_level' => 'X',
        'major' => 'UMUM',
        'academic_year' => '2026/2027',
        'teacher_id' => $homeroomX->id,
    ]);

    $classXII = Classroom::create([
        'school_year_id' => $schoolYear->id,
        'name' => 'XII-1',
        'grade_level' => 'XII',
        'major' => 'MIPA',
        'academic_year' => '2026/2027',
        'teacher_id' => $homeroomXII->id,
    ]);

    $studentUser = User::factory()->create(['role' => 'student', 'must_change_password' => false]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'classroom_id' => $classXII->id,
        'nis' => '26001',
        'nisn' => '009926001',
        'gender' => 'L',
        'status' => 'active',
    ]);

    ReportCard::create([
        'student_id' => $student->id,
        'academic_year_id' => $semester->id,
        'classroom_id' => $classXII->id,
        'average_score' => 91.5,
    ]);

    Sanctum::actingAs($waka);
    $gen = $this->postJson('/api/v1/snbp/batch/generate', [
        'school_year_id' => $schoolYear->id,
    ])->assertCreated();
    $rankingId = $gen->json('data.rankings.0.id');

    // 1. Draft batch rankings MUST NOT leak to Staf TU or homeroom teachers before publication
    Sanctum::actingAs($stafTu);
    $this->getJson("/api/v1/snbp/batch?school_year_id={$schoolYear->id}")
        ->assertOk()
        ->assertJsonPath('data.batch.status', SnbpEligibilityBatch::STATUS_DRAFT)
        ->assertJsonPath('data.summary', null)
        ->assertJsonCount(0, 'data.rankings');

    Sanctum::actingAs($homeroomX);
    $this->getJson("/api/v1/snbp/batch?school_year_id={$schoolYear->id}")
        ->assertOk()
        ->assertJsonCount(0, 'data.rankings');

    // 2. Student cannot self-forge admission_status = accepted or accepted_university
    Sanctum::actingAs($studentUser);
    $this->postJson('/api/v1/student/university-plan', [
        'school_year_id' => $schoolYear->id,
        'pathway' => StudentUniversityPlan::PATHWAY_SNBP,
        'first_choice_university' => 'Universitas Indonesia',
        'first_choice_major' => 'Ilmu Komputer',
        'admission_status' => StudentUniversityPlan::ADMISSION_ACCEPTED,
        'accepted_university' => 'Universitas Indonesia',
    ])->assertUnprocessable();

    // 3. Grade X wali_kelas cannot modify Grade XII student's university plan (Anti-IDOR)
    Sanctum::actingAs($homeroomX);
    $this->postJson('/api/v1/snbp/university-plans', [
        'student_id' => $student->id,
        'school_year_id' => $schoolYear->id,
        'pathway' => StudentUniversityPlan::PATHWAY_SNBP,
        'first_choice_university' => 'Universitas Diponegoro',
        'first_choice_major' => 'Teknik Informatika',
        'counselor_notes' => 'Catatan tidak sah lintas kelas',
    ])->assertForbidden();

    // Own Grade XII wali_kelas IS allowed to counsel their own student
    Sanctum::actingAs($homeroomXII);
    $this->postJson('/api/v1/snbp/university-plans', [
        'student_id' => $student->id,
        'school_year_id' => $schoolYear->id,
        'pathway' => StudentUniversityPlan::PATHWAY_SNBP,
        'first_choice_university' => 'Universitas Diponegoro',
        'first_choice_major' => 'Teknik Informatika',
        'counselor_notes' => 'Pendampingan wali kelas XII-1',
    ])->assertCreated();

    // Grade X wali_kelas cannot dump Grade XII university plans or counselor_notes
    Sanctum::actingAs($homeroomX);
    $this->getJson("/api/v1/snbp/university-plans?school_year_id={$schoolYear->id}")
        ->assertOk()
        ->assertJsonCount(0, 'data.plans');

    // 4. Post-PDSS sync locks out automatic opt-out
    Sanctum::actingAs($waka);
    $this->postJson("/api/v1/snbp/rankings/{$rankingId}/pdss-sync")->assertOk();

    Sanctum::actingAs($bk);
    $this->postJson("/api/v1/snbp/rankings/{$rankingId}/opt-out", [
        'reason' => 'Mencoba opt-out setelah PDSS dikunci',
    ])->assertUnprocessable();
});

test('POF-W2-04: MentorTeacherService forces visible_to_parent = false whenever escalate_to_bk = true even if client tampers payload', function () {
    $schoolYear = SchoolYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-13',
        'end_date' => '2027-06-25',
        'status' => SchoolYear::STATUS_ACTIVE,
    ]);

    $mentor = User::factory()->create(['role' => 'guru', 'must_change_password' => false]);
    $parent = User::factory()->create(['role' => 'parent', 'must_change_password' => false]);
    $classroom = Classroom::create(['name' => 'X-2', 'grade_level' => 'X', 'major' => 'UMUM', 'academic_year' => '2026/2027', 'school_year_id' => $schoolYear->id]);
    $studentUser = User::factory()->create(['role' => 'student', 'must_change_password' => false]);
    $student = Student::create([
        'user_id' => $studentUser->id,
        'parent_id' => $parent->id,
        'classroom_id' => $classroom->id,
        'nis' => '26101',
        'nisn' => '009926101',
        'gender' => 'P',
        'status' => 'active',
    ]);

    MentorTeacherAssignment::create([
        'school_year_id' => $schoolYear->id,
        'teacher_id' => $mentor->id,
        'student_id' => $student->id,
        'status' => 'active',
    ]);

    Sanctum::actingAs($mentor);
    $res = $this->postJson('/api/v1/mentor/logs', [
        'student_id' => $student->id,
        'session_date' => now()->toDateString(),
        'domain' => MentorMentoringLog::DOMAIN_KESEHATAN_MENTAL,
        'summary' => 'Catatan konseling krisis sangat rahasia untuk eskalasi BK.',
        'escalate_to_bk' => true,
        'visible_to_parent' => true, // Tampered client payload trying to leak confidential BK note
    ])->assertCreated();

    expect($res->json('data.escalated_to_bk'))->toBeTrue()
        ->and($res->json('data.visible_to_parent'))->toBeFalse();

    // Parent endpoint must NOT expose the confidential escalated log
    Sanctum::actingAs($parent);
    $parentRes = $this->getJson("/api/v1/parent/child/{$student->id}/mentoring")->assertOk();
    expect($parentRes->getContent())->not->toContain('Catatan konseling krisis sangat rahasia');
});

test('POF-W2-05: Helpdesk internal staff comment attachments are stored on private local disk and blocked (403) from ticket reporter', function () {
    Storage::fake('local');
    Storage::fake('public');
    Notification::fake();

    $reporter = User::factory()->create(['role' => 'student', 'must_change_password' => false]);
    $staff = User::factory()->create(['role' => 'staf_tu', 'must_change_password' => false]);

    $this->actingAs($reporter)
        ->post(route('helpdesk.tickets.store'), [
            'title' => 'Kendala Kartu Pelajar',
            'description' => 'Mohon bantuan cetak ulang kartu.',
            'category' => 'umum',
            'priority' => 'medium',
            'attachment' => UploadedFile::fake()->createWithContent('bukti.pdf', "%PDF-1.4\n%%EOF"),
        ])
        ->assertRedirect();

    $ticket = Ticket::query()->where('reporter_id', $reporter->id)->firstOrFail();
    expect($ticket->attachment_path)->toStartWith('private/helpdesk/attachments/')
        ->and(Storage::disk('local')->exists($ticket->attachment_path))->toBeTrue()
        ->and(Storage::disk('public')->exists($ticket->attachment_path))->toBeFalse();

    // Staff posts an INTERNAL-ONLY comment with sensitive attachment
    $this->actingAs($staff)
        ->post(route('helpdesk.tickets.comment', $ticket->uuid), [
            'body' => 'Audit internal staf TU.',
            'is_internal' => '1',
            'attachment' => UploadedFile::fake()->createWithContent('audit-internal.pdf', "%PDF-1.4\n%%EOF"),
        ])
        ->assertRedirect();

    $internalComment = TicketComment::query()->where('ticket_id', $ticket->id)->where('is_internal', true)->firstOrFail();
    expect($internalComment->attachment_path)->toStartWith('private/helpdesk/attachments/')
        ->and(Storage::disk('local')->exists($internalComment->attachment_path))->toBeTrue();

    // Reporter can download their own main ticket attachment, but gets 403 on internal staff comment attachment
    $this->actingAs($reporter)
        ->get(route('helpdesk.tickets.attachment', $ticket->uuid))
        ->assertOk();

    $this->actingAs($reporter)
        ->get(route('helpdesk.tickets.comments.attachment', [$ticket->uuid, $internalComment->id]))
        ->assertForbidden();

    $staffDl = $this->actingAs($staff)
        ->get(route('helpdesk.tickets.comments.attachment', [$ticket->uuid, $internalComment->id]))
        ->assertOk();
    expect((string) $staffDl->headers->get('content-disposition'))->toContain('attachment')
        ->and($staffDl->headers->get('x-content-type-options'))->toBe('nosniff');
});

test('POF-W2-09: Fase 6A-6D notifications resolve role-appropriate action_url and mobile route, and Parent Web SKL PDF enforces Anti-IDOR', function () {
    $schoolYear = SchoolYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-13',
        'end_date' => '2027-06-25',
        'status' => SchoolYear::STATUS_ACTIVE,
    ]);

    $parentA = User::factory()->create(['role' => 'parent', 'must_change_password' => false]);
    $parentB = User::factory()->create(['role' => 'parent', 'must_change_password' => false]);
    $teacher = User::factory()->create(['role' => 'guru', 'must_change_password' => false]);
    $studentUser = User::factory()->create(['role' => 'student', 'must_change_password' => false]);
    $classroom = Classroom::create(['name' => 'XII-2', 'grade_level' => 'XII', 'major' => 'MIPA', 'academic_year' => '2026/2027', 'school_year_id' => $schoolYear->id, 'teacher_id' => $teacher->id]);

    $student = Student::create([
        'user_id' => $studentUser->id,
        'parent_id' => $parentA->id,
        'classroom_id' => $classroom->id,
        'nis' => '26201',
        'nisn' => '009926201',
        'gender' => 'L',
        'status' => 'active',
    ]);

    $gatePass = StudentGatePass::create([
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'pass_date' => now()->toDateString(),
        'pass_type' => StudentGatePass::TYPE_IZIN_KELUAR,
        'reason' => 'Kontrol dokter gigi',
        'valid_from' => now(),
        'qr_token' => 'GP-TEST01-ABCDEF123456',
        'status' => StudentGatePass::STATUS_APPROVED,
        'requested_by' => $teacher->id,
        'approved_by' => $teacher->id,
        'approved_at' => now(),
    ]);

    $gpNotif = new StudentGatePassNotification($gatePass, 'approved');
    expect($gpNotif->toArray($parentA)['action_url'])->toBe('/parent-portal')
        ->and($gpNotif->toArray($parentA)['route'])->toBe("parent/gate_passes/{$student->id}")
        ->and($gpNotif->toArray($studentUser)['action_url'])->toBe('/dashboard')
        ->and($gpNotif->toArray($studentUser)['route'])->toBe('student/gate_passes')
        ->and($gpNotif->toArray($teacher)['action_url'])->toBe('/piket/gate-passes');

    $cert = IslamicGraduationCertification::create([
        'school_year_id' => $schoolYear->id,
        'student_id' => $student->id,
        'btaq_predicate' => 'Mumtaz',
        'tahfidz_juz_achieved' => 2.0,
        'ibadah_practice_predicate' => 'Sangat Baik',
        'status' => 'passed',
        'certificate_number' => 'SYH-2026-0001',
        'verification_token' => str_repeat('a1b2c3d4', 6),
    ]);
    $certNotif = new IslamicCertificationNotification($cert);
    expect($certNotif->toArray($parentA)['action_url'])->toBe('/parent-portal')
        ->and($certNotif->toArray($studentUser)['action_url'])->toBe('/dashboard')
        ->and($certNotif->toArray($studentUser)['route'])->toBe('student/islamic_certification');

    $snbpBatch = SnbpEligibilityBatch::create([
        'school_year_id' => $schoolYear->id,
        'accreditation_grade' => 'A',
        'quota_percent' => 40,
        'total_grade12_students' => 1,
        'eligible_quota_count' => 1,
        'status' => SnbpEligibilityBatch::STATUS_PUBLISHED,
        'created_by' => $teacher->id,
    ]);
    $ranking = SnbpEligibilityRanking::create([
        'batch_id' => $snbpBatch->id,
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'rank_position' => 1,
        'overall_average' => 92.0,
        'semesters_count' => 5,
        'is_complete_semesters' => true,
        'eligibility_status' => SnbpEligibilityRanking::STATUS_ELIGIBLE,
    ]);
    $snbpNotif = new SnbpEligibilityNotification($ranking);
    expect($snbpNotif->toArray($parentA)['action_url'])->toBe('/parent-portal')
        ->and($snbpNotif->toArray($parentA)['route'])->toBe("parent/snbp/{$student->id}")
        ->and($snbpNotif->toArray($studentUser)['action_url'])->toBe('/dashboard')
        ->and($snbpNotif->toArray($studentUser)['route'])->toBe('student/snbp');

    $meeting = MeetingNote::create([
        'title' => 'Pleno Kelulusan',
        'meeting_date' => '2027-05-02',
        'start_time' => '08:00',
        'type' => 'rapat_guru',
        'status' => 'finalized',
        'created_by' => $teacher->id,
    ]);
    $gradBatch = GraduationBatch::create([
        'school_year_id' => $schoolYear->id,
        'graduation_year' => 2027,
        'sk_number' => '421/SK/2027',
        'sk_date' => '2027-05-03',
        'graduation_date' => '2027-05-04',
        'meeting_note_id' => $meeting->id,
        'status' => GraduationBatch::STATUS_APPROVED,
        'created_by' => $teacher->id,
    ]);
    $decision = GraduationDecision::create([
        'graduation_batch_id' => $gradBatch->id,
        'student_id' => $student->id,
        'classroom_id' => $classroom->id,
        'decision' => GraduationDecision::DECISION_GRADUATED,
        'decided_by' => $teacher->id,
    ]);
    $doc = GraduationDocument::create([
        'graduation_decision_id' => $decision->id,
        'student_id' => $student->id,
        'school_year_id' => $schoolYear->id,
        'skl_number' => 'SKL-SULA1-2027-0001',
        'skl_issued_at' => now(),
        'skl_verification_token' => str_repeat('f0e1d2c3', 6),
        'thumbprint_status' => GraduationDocument::THUMBPRINT_PENDING,
        'handover_status' => GraduationDocument::HANDOVER_STORED,
    ]);
    $docNotif = new GraduationDocumentNotification($doc, GraduationDocumentNotification::EVENT_SKL_ISSUED);
    expect($docNotif->toArray($parentA)['action_url'])->toBe('/parent-portal')
        ->and($docNotif->toArray($parentA)['route'])->toBe("parent/graduation_documents/{$student->id}")
        ->and($docNotif->toArray($studentUser)['action_url'])->toBe('/siswa/dokumen-kelulusan')
        ->and($docNotif->toArray($studentUser)['route'])->toBe('graduation/my');

    // Parent A can download own child's SKL PDF on Web; Parent B gets 403
    $pdfRes = $this->actingAs($parentA)
        ->get(route('parent-portal.graduation-documents.skl-pdf', $student))
        ->assertOk();
    expect(substr($pdfRes->getContent(), 0, 5))->toBe('%PDF-');

    $this->actingAs($parentB)
        ->get(route('parent-portal.graduation-documents.skl-pdf', $student))
        ->assertForbidden();
});
