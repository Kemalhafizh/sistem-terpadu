<?php

use App\Models\AcademicYear;
use App\Models\ActivityLog;
use App\Models\Asset;
use App\Models\AssetCategory;
use App\Models\AssetLoan;
use App\Models\Billing;
use App\Models\Classroom;
use App\Models\DocumentLegalizationRequest;
use App\Models\Grade;
use App\Models\GraduationBatch;
use App\Models\GraduationDecision;
use App\Models\GraduationDocument;
use App\Models\LibraryBook;
use App\Models\LibraryCategory;
use App\Models\LibraryLoan;
use App\Models\MeetingNote;
use App\Models\PaymentCategory;
use App\Models\Room;
use App\Models\SchoolYear;
use App\Models\Setting;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Services\Academic\GraduationService;
use App\Support\QrCodeSvg;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function seedGraduationDocumentFixture(): array
{
    $schoolYear = SchoolYear::create([
        'name' => '2025/2026',
        'start_date' => '2025-07-14',
        'end_date' => '2026-06-20',
        'status' => SchoolYear::STATUS_ACTIVE,
    ]);

    $semester = AcademicYear::create([
        'school_year_id' => $schoolYear->id,
        'year' => '2025/2026',
        'semester' => 'Genap',
        'is_active' => true,
    ]);

    $stafTu = User::factory()->create(['role' => 'staf_tu', 'name' => 'Petugas TU SULAONE', 'must_change_password' => false]);
    $kepalaTu = User::factory()->create(['role' => 'kepala_tu', 'name' => 'Kepala TU SULAONE', 'must_change_password' => false]);
    $wakaKurikulum = User::factory()->create(['role' => 'waka_kurikulum', 'name' => 'Waka Kurikulum', 'must_change_password' => false]);
    $kepsek = User::factory()->create(['role' => 'kepala_sekolah', 'name' => 'Dr. H. Kepala Sekolah', 'must_change_password' => false]);
    $guru = User::factory()->create(['role' => 'guru', 'name' => 'Guru Mapel', 'must_change_password' => false]);

    $parentA = User::factory()->create(['role' => 'parent', 'name' => 'Wali Murid Ahmad', 'must_change_password' => false]);
    $parentB = User::factory()->create(['role' => 'parent', 'name' => 'Wali Murid Budi', 'must_change_password' => false]);

    $classroom = Classroom::create([
        'name' => 'XII-1',
        'grade_level' => 'XII',
        'major' => 'MIPA',
        'school_year_id' => $schoolYear->id,
        'academic_year' => '2025/2026',
        'teacher_id' => $guru->id,
    ]);

    $studentUserA = User::factory()->create(['role' => 'student', 'name' => 'Ahmad Fauzan Rahman', 'must_change_password' => false]);
    $studentA = Student::create([
        'user_id' => $studentUserA->id,
        'parent_id' => $parentA->id,
        'classroom_id' => $classroom->id,
        'nis' => '2023001',
        'nisn' => '0081234561',
        'nik' => '3374011001080001',
        'gender' => 'L',
        'birth_place' => 'Semarang',
        'birth_date' => '2008-05-12',
        'status' => 'active',
    ]);

    $studentUserB = User::factory()->create(['role' => 'alumni', 'name' => 'Budi Santoso', 'must_change_password' => false]);
    $studentB = Student::create([
        'user_id' => $studentUserB->id,
        'parent_id' => $parentB->id,
        'classroom_id' => $classroom->id,
        'nis' => '2023002',
        'nisn' => '0081234562',
        'nik' => '3374011001080002',
        'gender' => 'L',
        'birth_place' => 'Semarang',
        'birth_date' => '2008-08-21',
        'status' => 'active',
    ]);

    $studentUserC = User::factory()->create(['role' => 'student', 'name' => 'Citra Belum Lulus', 'must_change_password' => false]);
    $studentC = Student::create([
        'user_id' => $studentUserC->id,
        'parent_id' => $parentB->id,
        'classroom_id' => $classroom->id,
        'nis' => '2023003',
        'nisn' => '0081234563',
        'gender' => 'P',
        'status' => 'active',
    ]);

    $math = Subject::create(['code' => 'MTK-XII', 'name' => 'Matematika', 'category' => 'Nasional', 'kkm' => 75]);
    $pai = Subject::create(['code' => 'PAI-XII', 'name' => 'Pendidikan Agama Islam', 'category' => 'Ciri Khas', 'kkm' => 75]);

    Grade::create([
        'student_id' => $studentA->id,
        'subject_id' => $math->id,
        'academic_year_id' => $semester->id,
        'type' => 'pas',
        'score' => 92.00,
        'recorded_by' => $guru->id,
    ]);
    Grade::create([
        'student_id' => $studentA->id,
        'subject_id' => $pai->id,
        'academic_year_id' => $semester->id,
        'type' => 'pas',
        'score' => 96.00,
        'recorded_by' => $guru->id,
    ]);

    $meetingNote = MeetingNote::create([
        'title' => 'Rapat Pleno Kelulusan Kelas XII TA 2025/2026',
        'meeting_date' => '2026-05-02',
        'start_time' => '08:00',
        'type' => 'rapat_guru',
        'location' => 'Aula SULAONE',
        'agenda' => 'Penetapan kelulusan kelas XII',
        'decisions' => 'Menetapkan kelulusan angkatan 2026',
        'status' => 'finalized',
        'created_by' => $wakaKurikulum->id,
    ]);

    $batch = GraduationBatch::create([
        'school_year_id' => $schoolYear->id,
        'graduation_year' => 2026,
        'sk_number' => '421.3/SK-LULUS/SULA1/V/2026',
        'sk_date' => '2026-05-04',
        'graduation_date' => '2026-05-05',
        'meeting_note_id' => $meetingNote->id,
        'status' => GraduationBatch::STATUS_APPROVED,
        'created_by' => $wakaKurikulum->id,
        'submitted_by' => $wakaKurikulum->id,
        'approved_by' => $kepsek->id,
        'approved_at' => now(),
    ]);

    $decisionA = GraduationDecision::create([
        'graduation_batch_id' => $batch->id,
        'student_id' => $studentA->id,
        'classroom_id' => $classroom->id,
        'decision' => GraduationDecision::DECISION_GRADUATED,
        'basis' => ['report_card_average' => 94.0, 'completed_semesters' => 6],
        'decided_by' => $wakaKurikulum->id,
    ]);

    $decisionB = GraduationDecision::create([
        'graduation_batch_id' => $batch->id,
        'student_id' => $studentB->id,
        'classroom_id' => $classroom->id,
        'decision' => GraduationDecision::DECISION_GRADUATED,
        'basis' => ['report_card_average' => null, 'completed_semesters' => 0],
        'decided_by' => $wakaKurikulum->id,
    ]);

    $decisionC = GraduationDecision::create([
        'graduation_batch_id' => $batch->id,
        'student_id' => $studentC->id,
        'classroom_id' => $classroom->id,
        'decision' => GraduationDecision::DECISION_NOT_GRADUATED,
        'decided_by' => $wakaKurikulum->id,
    ]);

    return compact(
        'schoolYear',
        'semester',
        'stafTu',
        'kepalaTu',
        'wakaKurikulum',
        'kepsek',
        'guru',
        'parentA',
        'parentB',
        'classroom',
        'studentUserA',
        'studentA',
        'studentUserB',
        'studentB',
        'studentUserC',
        'studentC',
        'batch',
        'decisionA',
        'decisionB',
        'decisionC',
    );
}

test('pure-PHP QrCodeSvg generates valid offline ISO 18004 SVG and data URI for long verification URLs', function () {
    $url = 'https://sista.smaislamsultanagung1smg.sch.id/verifikasi/skl/'.str_repeat('a1b2c3d4', 8);

    $svg = QrCodeSvg::svg($url, 120, 3);
    $dataUri = QrCodeSvg::dataUri($url, 120, 3);

    expect($svg)->toStartWith('<svg ')
        ->and($svg)->toContain('</svg>')
        ->and($svg)->toContain('<path d="M')
        ->and($dataUri)->toStartWith('data:image/svg+xml;base64,');
});

test('A5 graduation execution auto-creates GraduationDocument rows only for lulus decisions without fabricating missing grades', function () {
    Notification::fake();
    $fx = seedGraduationDocumentFixture();

    app(GraduationService::class)->executeAndAnnounce($fx['batch'], $fx['wakaKurikulum']);

    expect(GraduationDocument::count())->toBe(2);

    $docA = GraduationDocument::where('student_id', $fx['studentA']->id)->firstOrFail();
    $docB = GraduationDocument::where('student_id', $fx['studentB']->id)->firstOrFail();
    $docC = GraduationDocument::where('student_id', $fx['studentC']->id)->first();

    expect($docC)->toBeNull()
        ->and((float) $docA->final_exam_average)->toBe(94.0)
        ->and(count($docA->transcript_snapshot ?? []))->toBe(2)
        ->and($docB->final_exam_average)->toBeNull()
        ->and($docB->transcript_snapshot)->toBe([]);
});

test('TU can sync approved batch, issue SKL with PDF + offline QR, and public verification stays strictly non-PII', function () {
    Notification::fake();
    $fx = seedGraduationDocumentFixture();

    Sanctum::actingAs($fx['stafTu']);

    $syncRes = $this->postJson('/api/v1/graduation-documents/sync', [
        'graduation_batch_id' => $fx['batch']->id,
    ])->assertCreated();

    expect($syncRes->json('data.synced_count'))->toBe(2);

    $docA = GraduationDocument::where('student_id', $fx['studentA']->id)->firstOrFail();

    // Ensure missing principal setting is honestly reported and never fabricated
    Setting::whereIn('key', ['principal_name', 'principal_nip'])->delete();

    $issueRes = $this->postJson("/api/v1/graduation-documents/{$docA->uuid}/issue-skl")
        ->assertCreated();

    expect($issueRes->json('data.skl_number'))->toBe('SKL-SULA1-2026-0001')
        ->and($issueRes->json('data.skl_issued'))->toBeTrue()
        ->and($issueRes->json('data.skl_verify_url'))->toContain('/verifikasi/skl/')
        ->and((float) $issueRes->json('data.final_exam_average'))->toBe(94.0);

    // Duplicate SKL number on student B must be rejected
    $docB = GraduationDocument::where('student_id', $fx['studentB']->id)->firstOrFail();
    $this->postJson("/api/v1/graduation-documents/{$docB->uuid}/issue-skl", [
        'skl_number' => 'SKL-SULA1-2026-0001',
    ])->assertUnprocessable();

    // PDF download returns valid PDF binary
    $pdfRes = $this->get("/api/v1/graduation-documents/{$docA->uuid}/skl-pdf")
        ->assertOk();
    expect($pdfRes->headers->get('content-type'))->toContain('application/pdf')
        ->and(substr($pdfRes->getContent(), 0, 5))->toBe('%PDF-');

    // Public API & Web QR verification returns valid non-PII payload (masked name, zero NIK/NISN/grades)
    $docA->refresh();
    $token = $docA->skl_verification_token;

    $verifyApi = $this->getJson("/api/v1/skl/verify/{$token}")->assertOk();
    expect($verifyApi->json('data.valid'))->toBeTrue()
        ->and($verifyApi->json('data.skl_number'))->toBe('SKL-SULA1-2026-0001')
        ->and($verifyApi->json('data.student_masked_name'))->toBe('A**** F**** R****')
        ->and($verifyApi->json('data.student_masked_name'))->not->toContain('Ahmad')
        ->and($verifyApi->getContent())->not->toContain('3374011001080001')
        ->and($verifyApi->getContent())->not->toContain('0081234561')
        ->and($verifyApi->json('data.principal_name'))->toBe($fx['kepsek']->name);

    // When no kepala_sekolah user and no setting exist, principal_name stays honestly null (never fabricated)
    $fx['kepsek']->update(['role' => 'guru']);
    $this->getJson("/api/v1/skl/verify/{$token}")->assertOk()
        ->assertJsonPath('data.principal_name', null);

    $this->getJson("/verifikasi/skl/{$token}")->assertOk()
        ->assertJsonPath('data.valid', true);

    $this->getJson('/api/v1/skl/verify/invalid-token-does-not-exist')->assertNotFound();
});

test('Ijazah handover never blocks on unpaid billings, but requires audited Kepala TU / Kepsek override for active physical loans', function () {
    Notification::fake();
    $fx = seedGraduationDocumentFixture();

    Sanctum::actingAs($fx['stafTu']);
    $this->postJson('/api/v1/graduation-documents/sync', ['graduation_batch_id' => $fx['batch']->id])->assertCreated();

    $docA = GraduationDocument::where('student_id', $fx['studentA']->id)->firstOrFail();
    $docB = GraduationDocument::where('student_id', $fx['studentB']->id)->firstOrFail();

    // 1. Student A has unpaid tuition billing ONLY -> handover MUST succeed for regular Staf TU without override!
    $payCategory = PaymentCategory::create([
        'name' => 'SPP Kelas XII',
        'default_amount' => 450000,
        'is_monthly' => true,
    ]);
    Billing::create([
        'student_id' => $fx['studentA']->id,
        'payment_category_id' => $payCategory->id,
        'academic_year_id' => $fx['semester']->id,
        'month' => 'Mei 2026',
        'amount' => 450000,
        'remaining_balance' => 450000,
        'status' => 'unpaid',
    ]);

    // Cannot hand over before blanko serial number is recorded
    $this->postJson("/api/v1/graduation-documents/{$docA->uuid}/handover", [
        'handed_over_to' => 'Ahmad Fauzan Rahman',
    ])->assertUnprocessable();

    $this->postJson("/api/v1/graduation-documents/{$docA->uuid}/ijazah", [
        'ijazah_serial_number' => 'M-SMA/KM/2026/000101',
        'handover_status' => GraduationDocument::HANDOVER_READY,
    ])->assertOk();

    // Duplicate serial number rejected
    $this->postJson("/api/v1/graduation-documents/{$docB->uuid}/ijazah", [
        'ijazah_serial_number' => 'M-SMA/KM/2026/000101',
    ])->assertUnprocessable();

    $this->postJson("/api/v1/graduation-documents/{$docA->uuid}/thumbprint", [
        'thumbprint_status' => GraduationDocument::THUMBPRINT_COMPLETED,
    ])->assertOk()->assertJsonPath('data.thumbprint_status', 'completed');

    $handoverA = $this->postJson("/api/v1/graduation-documents/{$docA->uuid}/handover", [
        'handed_over_to' => 'Ahmad Fauzan Rahman',
        'handed_over_relation' => 'siswa_sendiri',
    ])->assertOk();

    expect($handoverA->json('data.handover_status'))->toBe('handed_over')
        ->and($handoverA->json('data.clearance.unpaid_billings_count'))->toBe(1)
        ->and($handoverA->json('data.clearance.billing_blocks_handover'))->toBeFalse()
        ->and($handoverA->json('data.handover_override_reason'))->toBeNull();

    // Cannot revert thumbprint after handover
    $this->postJson("/api/v1/graduation-documents/{$docA->uuid}/thumbprint", [
        'thumbprint_status' => GraduationDocument::THUMBPRINT_PENDING,
    ])->assertUnprocessable();

    // 2. Student B has active LibraryLoan + active AssetLoan -> Staf TU gets 403; Kepsek needs written override reason!
    $libCat = LibraryCategory::create(['name' => 'Paket Pelajaran']);
    $book = LibraryBook::create([
        'title' => 'Fisika SMA Kelas XII',
        'category_id' => $libCat->id,
        'type' => 'physical',
        'created_by' => $fx['stafTu']->id,
    ]);
    LibraryLoan::create([
        'student_id' => $fx['studentB']->id,
        'library_book_id' => $book->id,
        'borrowed_at' => now()->subDays(20),
        'due_at' => now()->subDays(5),
        'status' => 'overdue',
        'created_by' => $fx['stafTu']->id,
    ]);

    $assetCat = AssetCategory::create(['name' => 'Laboratorium', 'code' => 'LAB-6D']);
    $room = Room::create(['name' => 'Lab Fisika', 'location' => 'Gedung B Lt 2']);
    $asset = Asset::create([
        'asset_code' => 'AST-LAB-001',
        'name' => 'Mikrometer Sekrup',
        'category_id' => $assetCat->id,
        'room_id' => $room->id,
        'created_by' => $fx['stafTu']->id,
    ]);
    AssetLoan::create([
        'asset_id' => $asset->id,
        'borrower_id' => $fx['studentUserB']->id,
        'borrowed_at' => now()->subDays(10),
        'expected_return_at' => now()->subDays(2),
        'status' => 'borrowed',
        'purpose' => 'Praktikum ujian sekolah',
    ]);

    $this->postJson("/api/v1/graduation-documents/{$docB->uuid}/ijazah", [
        'ijazah_serial_number' => 'M-SMA/KM/2026/000102',
    ])->assertOk();

    // Refresh clearance shows both active loans
    $clearanceRes = $this->postJson("/api/v1/graduation-documents/{$docB->uuid}/refresh-clearance")
        ->assertOk();
    expect($clearanceRes->json('data.clearance.active_library_loans'))->toBe(1)
        ->and($clearanceRes->json('data.clearance.active_asset_loans'))->toBe(1)
        ->and($clearanceRes->json('data.clearance.requires_leadership_override'))->toBeTrue();

    // Cannot hand over before mandatory Cap Tiga Jari (thumbprint_status = completed), even with leadership override
    Sanctum::actingAs($fx['kepsek']);
    $this->postJson("/api/v1/graduation-documents/{$docB->uuid}/handover", [
        'handed_over_to' => 'Budi Santoso',
        'handed_over_relation' => 'siswa_sendiri',
        'handover_override_reason' => 'Surat pernyataan pengembalian buku & alat lab dalam 7 hari disetujui Kepala Sekolah.',
    ])->assertUnprocessable();

    Sanctum::actingAs($fx['stafTu']);
    $this->postJson("/api/v1/graduation-documents/{$docB->uuid}/thumbprint", [
        'thumbprint_status' => GraduationDocument::THUMBPRINT_COMPLETED,
    ])->assertOk();

    // Regular Staf TU cannot override active library/asset loans (403)
    $this->postJson("/api/v1/graduation-documents/{$docB->uuid}/handover", [
        'handed_over_to' => 'Budi Santoso',
        'handover_override_reason' => 'Dicoba oleh staf biasa tanpa kewenangan override',
    ])->assertForbidden();

    // Kepala Sekolah without override reason gets 422
    Sanctum::actingAs($fx['kepsek']);
    $this->postJson("/api/v1/graduation-documents/{$docB->uuid}/handover", [
        'handed_over_to' => 'Budi Santoso',
    ])->assertUnprocessable();

    // Kepala Sekolah with clear written override reason succeeds & writes audit log
    $overrideRes = $this->postJson("/api/v1/graduation-documents/{$docB->uuid}/handover", [
        'handed_over_to' => 'Budi Santoso',
        'handed_over_relation' => 'siswa_sendiri',
        'handover_override_reason' => 'Surat pernyataan pengembalian buku & alat lab dalam 7 hari disetujui Kepala Sekolah.',
    ])->assertOk();

    expect($overrideRes->json('data.handover_status'))->toBe('handed_over')
        ->and($overrideRes->json('data.handover_override_by_name'))->toBe($fx['kepsek']->name)
        ->and(ActivityLog::where('event', 'graduation_document.handover_override')->where('auditable_id', $docB->id)->exists())->toBeTrue();

    // Register XLSX export succeeds
    $exportRes = $this->get('/api/v1/graduation-documents/export-register')->assertOk();
    expect($exportRes->headers->get('content-disposition'))->toContain('Register_SKL_Ijazah_');
});

test('student and alumni self-service, legalization queue lifecycle, parent portal Anti-IDOR, and RBAC matrix work strictly', function () {
    Notification::fake();
    $fx = seedGraduationDocumentFixture();

    Sanctum::actingAs($fx['stafTu']);
    $this->postJson('/api/v1/graduation-documents/sync', ['graduation_batch_id' => $fx['batch']->id])->assertCreated();

    $docA = GraduationDocument::where('student_id', $fx['studentA']->id)->firstOrFail();
    $docB = GraduationDocument::where('student_id', $fx['studentB']->id)->firstOrFail();

    $this->postJson("/api/v1/graduation-documents/{$docA->uuid}/issue-skl")->assertCreated();
    $this->postJson("/api/v1/graduation-documents/{$docB->uuid}/issue-skl")->assertCreated();
    $this->postJson("/api/v1/graduation-documents/{$docB->uuid}/ijazah", [
        'ijazah_serial_number' => 'M-SMA/KM/2026/000202',
    ])->assertOk();

    // Student A (role = student) checks own document & downloads own SKL PDF
    Sanctum::actingAs($fx['studentUserA']);
    $this->getJson('/api/v1/graduation-documents/my')
        ->assertOk()
        ->assertJsonPath('data.document.skl_number', 'SKL-SULA1-2026-0001');

    $myPdf = $this->get('/api/v1/graduation-documents/my/skl-pdf')->assertOk();
    expect(substr($myPdf->getContent(), 0, 5))->toBe('%PDF-');

    // Student A cannot request Ijazah legalization before Ijazah serial recorded
    $this->postJson('/api/v1/graduation-documents/my/legalizations', [
        'document_type' => 'ijazah',
        'copies_count' => 3,
        'purpose' => 'Daftar ulang PTN',
    ])->assertUnprocessable();

    // Student A cannot reach staff TU board (403)
    $this->getJson('/api/v1/graduation-documents')->assertForbidden();

    // Alumni B (role = alumni) submits Ijazah legalization request
    Sanctum::actingAs($fx['studentUserB']);
    $legRes = $this->postJson('/api/v1/graduation-documents/my/legalizations', [
        'document_type' => 'ijazah',
        'copies_count' => 5,
        'purpose' => 'Daftar Ulang UNISSULA Semarang',
    ])->assertCreated();

    $legUuid = $legRes->json('data.uuid');
    expect($legRes->json('data.status'))->toBe('submitted');

    // TU processes legalization queue: submitted -> verified -> ready_for_pickup -> completed
    Sanctum::actingAs($fx['stafTu']);
    $this->getJson('/api/v1/graduation-documents/legalizations')
        ->assertOk()
        ->assertJsonCount(1, 'data.legalizations');

    $this->postJson("/api/v1/graduation-documents/legalizations/{$legUuid}/status", [
        'status' => DocumentLegalizationRequest::STATUS_VERIFIED,
    ])->assertOk()->assertJsonPath('data.status', 'verified');

    $this->postJson("/api/v1/graduation-documents/legalizations/{$legUuid}/status", [
        'status' => DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP,
    ])->assertOk()->assertJsonPath('data.status', 'ready_for_pickup');

    $this->postJson("/api/v1/graduation-documents/legalizations/{$legUuid}/status", [
        'status' => DocumentLegalizationRequest::STATUS_COMPLETED,
    ])->assertOk()->assertJsonPath('data.status', 'completed');

    // Terminal state cannot be transitioned again
    $this->postJson("/api/v1/graduation-documents/legalizations/{$legUuid}/status", [
        'status' => DocumentLegalizationRequest::STATUS_REJECTED,
        'rejected_reason' => 'Sudah selesai tidak boleh ditolak',
    ])->assertUnprocessable();

    // Parent A can view & download child A's SKL, but gets 403 on child B (Anti-IDOR)
    Sanctum::actingAs($fx['parentA']);
    $this->getJson('/api/v1/parent/graduation-documents')
        ->assertOk()
        ->assertJsonCount(1, 'data');

    $this->getJson("/api/v1/parent/child/{$fx['studentA']->id}/graduation-documents")
        ->assertOk()
        ->assertJsonPath('data.document.skl_number', 'SKL-SULA1-2026-0001');

    $childPdf = $this->get("/api/v1/parent/child/{$fx['studentA']->id}/skl-pdf")->assertOk();
    expect(substr($childPdf->getContent(), 0, 5))->toBe('%PDF-');

    $this->getJson("/api/v1/parent/child/{$fx['studentB']->id}/graduation-documents")->assertForbidden();
    $this->get("/api/v1/parent/child/{$fx['studentB']->id}/skl-pdf")->assertForbidden();

    // Regular guru cannot access TU graduation documents board
    Sanctum::actingAs($fx['guru']);
    $this->getJson('/api/v1/graduation-documents')->assertForbidden();

    // Web controller JSON & RBAC checks
    $this->actingAs($fx['stafTu'])
        ->getJson('/akademik/dokumen-kelulusan')
        ->assertOk()
        ->assertJsonPath('data.permissions.can_manage_documents', true)
        ->assertJsonPath('data.permissions.can_override_clearance', false);

    $this->actingAs($fx['kepalaTu'])
        ->getJson('/akademik/dokumen-kelulusan')
        ->assertOk()
        ->assertJsonPath('data.permissions.can_override_clearance', true);
});
