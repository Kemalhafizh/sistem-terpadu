<?php

use App\Models\AcademicYear;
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
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->schoolYear = SchoolYear::create([
        'name' => '2025/2026',
        'start_date' => '2025-07-14',
        'end_date' => '2026-06-20',
        'status' => SchoolYear::STATUS_ACTIVE,
    ]);

    $this->semester = AcademicYear::create([
        'school_year_id' => $this->schoolYear->id,
        'year' => '2025/2026',
        'semester' => 'Genap',
        'is_active' => true,
    ]);

    $this->stafTu = User::factory()->create(['role' => 'staf_tu', 'name' => 'Petugas TU FE', 'must_change_password' => false]);
    $this->kepalaTu = User::factory()->create(['role' => 'kepala_tu', 'name' => 'Kepala TU FE', 'must_change_password' => false]);
    $this->wakaKurikulum = User::factory()->create(['role' => 'waka_kurikulum', 'name' => 'Waka Kurikulum FE', 'must_change_password' => false]);
    $this->wakaKesiswaan = User::factory()->create(['role' => 'waka_kesiswaan', 'name' => 'Waka Kesiswaan FE', 'must_change_password' => false]);
    $this->kepsek = User::factory()->create(['role' => 'kepala_sekolah', 'name' => 'Dr. H. Kepala Sekolah FE', 'must_change_password' => false]);
    $this->guru = User::factory()->create(['role' => 'guru', 'name' => 'Guru Mapel FE', 'must_change_password' => false]);
    $this->parentA = User::factory()->create(['role' => 'parent', 'name' => 'Orang Tua Ahmad FE', 'must_change_password' => false]);

    $this->classroom = Classroom::create([
        'name' => 'XII-MIPA-1',
        'grade_level' => 'XII',
        'major' => 'MIPA',
        'school_year_id' => $this->schoolYear->id,
        'academic_year' => '2025/2026',
        'teacher_id' => $this->guru->id,
    ]);

    $this->studentUserA = User::factory()->create(['role' => 'student', 'name' => 'Ahmad Fauzan Rahman', 'must_change_password' => false]);
    $this->studentA = Student::create([
        'user_id' => $this->studentUserA->id,
        'parent_id' => $this->parentA->id,
        'classroom_id' => $this->classroom->id,
        'nis' => '2023101',
        'nisn' => '0081234901',
        'nik' => '3374011001089901',
        'gender' => 'L',
        'status' => 'active',
    ]);

    $this->alumniUserB = User::factory()->create(['role' => 'alumni', 'name' => 'Budi Santoso Alumni', 'must_change_password' => false]);
    $this->studentB = Student::create([
        'user_id' => $this->alumniUserB->id,
        'classroom_id' => $this->classroom->id,
        'nis' => '2023102',
        'nisn' => '0081234902',
        'nik' => '3374011001089902',
        'gender' => 'L',
        'status' => 'alumni',
    ]);

    $math = Subject::create(['code' => 'MTK-FE', 'name' => 'Matematika', 'category' => 'Nasional', 'kkm' => 75]);
    Grade::create([
        'student_id' => $this->studentA->id,
        'subject_id' => $math->id,
        'academic_year_id' => $this->semester->id,
        'type' => 'pas',
        'score' => 93.0,
        'recorded_by' => $this->guru->id,
    ]);

    $meetingNote = MeetingNote::create([
        'title' => 'Rapat Pleno Kelulusan FE 2026',
        'meeting_date' => '2026-05-02',
        'start_time' => '08:00',
        'type' => 'rapat_guru',
        'location' => 'Aula SULAONE',
        'status' => 'finalized',
        'created_by' => $this->wakaKurikulum->id,
    ]);

    $this->batch = GraduationBatch::create([
        'school_year_id' => $this->schoolYear->id,
        'graduation_year' => 2026,
        'sk_number' => '421.3/SK-LULUS/FE/2026',
        'sk_date' => '2026-05-04',
        'graduation_date' => '2026-05-05',
        'meeting_note_id' => $meetingNote->id,
        'status' => GraduationBatch::STATUS_APPROVED,
        'created_by' => $this->wakaKurikulum->id,
        'submitted_by' => $this->wakaKurikulum->id,
        'approved_by' => $this->kepsek->id,
        'approved_at' => now(),
    ]);

    GraduationDecision::create([
        'graduation_batch_id' => $this->batch->id,
        'student_id' => $this->studentA->id,
        'classroom_id' => $this->classroom->id,
        'decision' => GraduationDecision::DECISION_GRADUATED,
        'basis' => ['report_card_average' => 93.0, 'completed_semesters' => 6],
        'decided_by' => $this->wakaKurikulum->id,
    ]);

    GraduationDecision::create([
        'graduation_batch_id' => $this->batch->id,
        'student_id' => $this->studentB->id,
        'classroom_id' => $this->classroom->id,
        'decision' => GraduationDecision::DECISION_GRADUATED,
        'basis' => ['report_card_average' => null, 'completed_semesters' => 0],
        'decided_by' => $this->wakaKurikulum->id,
    ]);
});

test('sidebar menampilkan menu dokumen kelulusan sesuai RBAC tanpa link 403 untuk waka kesiswaan serta terjemahan 3 bahasa sinkron', function () {
    foreach (['id', 'en', 'ar'] as $locale) {
        $nav = require base_path("lang/{$locale}/navigation.php");
        expect($nav)->toHaveKey('graduation_documents')
            ->and($nav)->toHaveKey('my_graduation_documents');
    }

    foreach ([$this->stafTu, $this->kepalaTu, $this->wakaKurikulum, $this->kepsek] as $staff) {
        $page = $this->actingAs($staff)->get('/dashboard')->assertOk()->getContent();
        $sidebar = Str::between($page, 'id="sidebar-nav"', '</nav>');
        expect(substr_count($sidebar, 'href="'.route('graduation-documents.index').'"'))->toBe(1);
    }

    // waka_kesiswaan & guru MUST NOT see staff board link (prevents 403 in NavigationMatchesAccessTest)
    foreach ([$this->wakaKesiswaan, $this->guru] as $otherStaff) {
        $page = $this->actingAs($otherStaff)->get('/dashboard')->assertOk()->getContent();
        $sidebar = Str::between($page, 'id="sidebar-nav"', '</nav>');
        expect(substr_count($sidebar, 'href="'.route('graduation-documents.index').'"'))->toBe(0);
    }

    // Student sees personal graduation documents menu, never staff board
    $studentPage = $this->actingAs($this->studentUserA)->get('/dashboard')->assertOk()->getContent();
    $studentSidebar = Str::between($studentPage, 'id="sidebar-nav"', '</nav>');
    expect(substr_count($studentSidebar, 'href="'.route('student.graduation-documents.show').'"'))->toBe(1)
        ->and(substr_count($studentSidebar, 'href="'.route('graduation-documents.index').'"'))->toBe(0);
});

test('papan TU pasca-kelulusan mendukung HTML & JSON, SKL PDF + QR publik non-PII, kliring non-blokir tagihan vs override pimpinan, XLSX, dan RTL Arab', function () {
    Notification::fake();

    // JSON contract preserved
    $this->actingAs($this->stafTu)
        ->getJson(route('graduation-documents.index'))
        ->assertOk()
        ->assertJsonStructure(['data' => ['school_year', 'permissions', 'missing_official_fields', 'available_batches', 'documents', 'legalizations']]);

    // Sync from approved graduation batch via HTML POST
    $this->actingAs($this->stafTu)
        ->post(route('graduation-documents.sync'), [
            'graduation_batch_id' => $this->batch->id,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $docA = GraduationDocument::where('student_id', $this->studentA->id)->firstOrFail();
    $docB = GraduationDocument::where('student_id', $this->studentB->id)->firstOrFail();

    // Board renders honestly including missing official fields warning when principal settings absent
    Setting::whereIn('key', ['principal_name', 'principal_nip'])->delete();
    $this->actingAs($this->stafTu)
        ->get(route('graduation-documents.index'))
        ->assertOk()
        ->assertSee('Pasca-Kelulusan TU SMA: SKL ber-QR, Ijazah & Legalisir Alumni')
        ->assertSee('Ahmad Fauzan Rahman')
        ->assertSee('Belum tersedia');

    // Issue SKL via HTML POST & verify PDF binary download
    $this->actingAs($this->stafTu)
        ->post(route('graduation-documents.issue-skl', $docA))
        ->assertRedirect()
        ->assertSessionHas('success');

    $docA->refresh();
    $pdfRes = $this->actingAs($this->stafTu)->get(route('graduation-documents.skl-pdf', $docA))->assertOk();
    expect(substr($pdfRes->getContent(), 0, 5))->toBe('%PDF-');

    // Public SKL QR HTML page is strictly Non-PII (masked name, zero NIK/NISN/raw full name)
    $this->get(route('skl.verify', $docA->skl_verification_token))
        ->assertOk()
        ->assertSee('SKL SAH & TERVERIFIKASI')
        ->assertSee($docA->skl_number)
        ->assertSee('A**** F**** R****')
        ->assertDontSee('Ahmad Fauzan')
        ->assertDontSee('3374011001089901')
        ->assertDontSee('0081234901');

    // Invalid token renders clean 404 HTML page
    $this->get(route('skl.verify', 'invalid-skl-token-xyz'))
        ->assertNotFound()
        ->assertSee('TOKEN QR SKL TIDAK DITEMUKAN');

    // Unpaid billing on Student A does NOT block regular Staf TU handover
    $payCat = PaymentCategory::create(['name' => 'SPP XII FE', 'default_amount' => 300000, 'is_monthly' => true]);
    Billing::create([
        'student_id' => $this->studentA->id,
        'payment_category_id' => $payCat->id,
        'academic_year_id' => $this->semester->id,
        'month' => 'Mei 2026',
        'amount' => 300000,
        'remaining_balance' => 300000,
        'status' => 'unpaid',
    ]);

    $this->actingAs($this->stafTu)->post(route('graduation-documents.refresh-clearance', $docA))->assertRedirect();
    $this->actingAs($this->stafTu)
        ->get(route('graduation-documents.show', $docA))
        ->assertOk()
        ->assertSee('Pengingat 1 tagihan (Non-Blokir)');

    $this->actingAs($this->stafTu)->post(route('graduation-documents.ijazah', $docA), [
        'ijazah_serial_number' => 'M-SMA/FE/2026/001',
        'handover_status' => GraduationDocument::HANDOVER_READY,
    ])->assertRedirect();

    $this->actingAs($this->stafTu)->post(route('graduation-documents.thumbprint', $docA), [
        'thumbprint_status' => GraduationDocument::THUMBPRINT_COMPLETED,
    ])->assertRedirect();

    $this->actingAs($this->stafTu)->post(route('graduation-documents.handover', $docA), [
        'handed_over_to' => 'Ahmad Fauzan Rahman',
        'handed_over_relation' => 'siswa_sendiri',
    ])->assertRedirect()->assertSessionHas('success');

    // Active physical loans on Student B require audited leadership override
    $libCat = LibraryCategory::create(['name' => 'Buku Paket FE']);
    $book = LibraryBook::create(['title' => 'Kimia XII', 'category_id' => $libCat->id, 'type' => 'physical', 'created_by' => $this->stafTu->id]);
    LibraryLoan::create([
        'student_id' => $this->studentB->id,
        'library_book_id' => $book->id,
        'borrowed_at' => now()->subDays(10),
        'due_at' => now()->subDays(2),
        'status' => 'overdue',
        'created_by' => $this->stafTu->id,
    ]);
    $assetCat = AssetCategory::create(['name' => 'Lab FE', 'code' => 'LAB-FE']);
    $room = Room::create(['name' => 'Lab Kimia FE', 'location' => 'Gedung A']);
    $asset = Asset::create(['asset_code' => 'AST-FE-01', 'name' => 'Mikroskop', 'category_id' => $assetCat->id, 'room_id' => $room->id, 'created_by' => $this->stafTu->id]);
    AssetLoan::create([
        'asset_id' => $asset->id,
        'borrower_id' => $this->alumniUserB->id,
        'borrowed_at' => now()->subDays(5),
        'expected_return_at' => now()->subDay(),
        'status' => 'borrowed',
    ]);

    $this->actingAs($this->stafTu)->post(route('graduation-documents.ijazah', $docB), [
        'ijazah_serial_number' => 'M-SMA/FE/2026/002',
    ])->assertRedirect();

    $this->actingAs($this->stafTu)->post(route('graduation-documents.thumbprint', $docB), [
        'thumbprint_status' => GraduationDocument::THUMBPRINT_COMPLETED,
    ])->assertRedirect();

    $this->actingAs($this->stafTu)->post(route('graduation-documents.handover', $docB), [
        'handed_over_to' => 'Budi Santoso',
        'handover_override_reason' => 'Staf biasa tidak berwenang override',
    ])->assertForbidden();

    $this->actingAs($this->kepalaTu)->post(route('graduation-documents.handover', $docB), [
        'handed_over_to' => 'Budi Santoso',
        'handed_over_relation' => 'siswa_sendiri',
        'handover_override_reason' => 'Disetujui Kepala TU dengan surat pernyataan pengembalian barang 7 hari.',
    ])->assertRedirect()->assertSessionHas('success');

    // Register XLSX export works cleanly
    $exportRes = $this->actingAs($this->stafTu)->get(route('graduation-documents.export-register'))->assertOk();
    expect($exportRes->headers->get('content-disposition'))->toContain('Register_SKL_Ijazah_');

    // Arabic RTL renders cleanly
    $this->actingAs($this->stafTu)
        ->withSession(['locale' => 'ar'])
        ->get(route('graduation-documents.index'))
        ->assertOk()
        ->assertSee('dir="rtl"', false);
});

test('portal mandiri siswa/alumni, antrean legalisir TU, kartu dasbor siswa, dan portal orang tua berjalan penuh', function () {
    Notification::fake();

    $this->actingAs($this->stafTu)->post(route('graduation-documents.sync'), [
        'graduation_batch_id' => $this->batch->id,
    ])->assertRedirect();

    $docA = GraduationDocument::where('student_id', $this->studentA->id)->firstOrFail();
    $this->actingAs($this->stafTu)->post(route('graduation-documents.issue-skl', $docA))->assertRedirect();
    $this->actingAs($this->stafTu)->post(route('graduation-documents.ijazah', $docA), [
        'ijazah_serial_number' => 'M-SMA/FE/2026/010',
        'handover_status' => GraduationDocument::HANDOVER_READY,
    ])->assertRedirect();
    $docA->refresh();

    // Student views self-service portal, downloads own SKL PDF, and submits legalization request
    $this->actingAs($this->studentUserA)
        ->get(route('student.graduation-documents.show'))
        ->assertOk()
        ->assertSee($docA->skl_number)
        ->assertSee('M-SMA/FE/2026/010')
        ->assertSee('Non-Blokir');

    $myPdf = $this->actingAs($this->studentUserA)->get(route('student.graduation-documents.skl-pdf'))->assertOk();
    expect(substr($myPdf->getContent(), 0, 5))->toBe('%PDF-');

    $this->actingAs($this->studentUserA)
        ->post(route('student.graduation-documents.legalizations.store'), [
            'document_type' => DocumentLegalizationRequest::TYPE_IJAZAH,
            'copies_count' => 4,
            'purpose' => 'Daftar Ulang UNISSULA',
        ])
        ->assertRedirect(route('student.graduation-documents.show'))
        ->assertSessionHas('success');

    $legReq = DocumentLegalizationRequest::where('student_id', $this->studentA->id)->firstOrFail();

    // TU processes legalization queue through HTML POST
    $this->actingAs($this->stafTu)
        ->get(route('graduation-documents.index', ['tab' => 'legalizations']))
        ->assertOk()
        ->assertSee('Daftar Ulang UNISSULA');

    $this->actingAs($this->stafTu)
        ->post(route('graduation-documents.legalizations.status', $legReq), [
            'status' => DocumentLegalizationRequest::STATUS_VERIFIED,
        ])
        ->assertRedirect(route('graduation-documents.index', ['tab' => 'legalizations']));

    $this->actingAs($this->stafTu)
        ->post(route('graduation-documents.legalizations.status', $legReq), [
            'status' => DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP,
        ])
        ->assertRedirect();

    $this->actingAs($this->stafTu)
        ->post(route('graduation-documents.legalizations.status', $legReq), [
            'status' => DocumentLegalizationRequest::STATUS_COMPLETED,
        ])
        ->assertRedirect();

    // Student dashboard and parent portal display compact graduation document card
    $this->actingAs($this->studentUserA)
        ->get('/dashboard')
        ->assertOk()
        ->assertSee('Dokumen Kelulusan (SKL, Ijazah & Legalisir)')
        ->assertSee($docA->skl_number);

    $this->actingAs($this->parentA)
        ->get('/parent-portal')
        ->assertOk()
        ->assertSee('Dokumen Kelulusan Anak (SKL & Ijazah)')
        ->assertSee($docA->skl_number)
        ->assertSee('M-SMA/FE/2026/010');
});
