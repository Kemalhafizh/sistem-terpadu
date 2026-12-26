<?php

namespace App\Services\Academic;

use App\Http\Middleware\RoleMiddleware;
use App\Models\ActivityLog;
use App\Models\AssetLoan;
use App\Models\Billing;
use App\Models\DocumentLegalizationRequest;
use App\Models\Grade;
use App\Models\GraduationBatch;
use App\Models\GraduationDecision;
use App\Models\GraduationDocument;
use App\Models\LibraryLoan;
use App\Models\PositionAssignment;
use App\Models\ReportCard;
use App\Models\ReportCardEntry;
use App\Models\Student;
use App\Models\User;
use App\Notifications\GraduationDocumentNotification;
use App\Support\QrCodeSvg;
use App\Support\School;
use Barryvdh\DomPDF\Facade\Pdf;
use Barryvdh\DomPDF\PDF as DomPdfWrapper;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * Post-graduation TU SMA operational service (`ALUR_KERJA.md` A8):
 * - Syncs GraduationDocument rows from approved/executed GraduationBatch (A5).
 * - Issues SKL & Transkrip Nilai Akhir PDF with offline QR code & non-PII public verification.
 * - Tracks blanko Ijazah serial numbers, Cap 3 Jari status, live clearance checks
 *   (LibraryLoan & AssetLoan; unpaid billings shown strictly as non-blocking reminders),
 *   and audited leadership override for handover.
 * - Manages alumni legalization request queue (Ijazah / SKL / Transkrip).
 */
class GraduationDocumentService
{
    public const MAX_ACTIVE_LEGALIZATION_REQUESTS = 5;

    /**
     * Allowed legalization status transitions.
     *
     * @var array<string, list<string>>
     */
    private const LEGALIZATION_TRANSITIONS = [
        DocumentLegalizationRequest::STATUS_SUBMITTED => [
            DocumentLegalizationRequest::STATUS_VERIFIED,
            DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP,
            DocumentLegalizationRequest::STATUS_REJECTED,
        ],
        DocumentLegalizationRequest::STATUS_VERIFIED => [
            DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP,
            DocumentLegalizationRequest::STATUS_COMPLETED,
            DocumentLegalizationRequest::STATUS_REJECTED,
        ],
        DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP => [
            DocumentLegalizationRequest::STATUS_COMPLETED,
            DocumentLegalizationRequest::STATUS_REJECTED,
        ],
        DocumentLegalizationRequest::STATUS_COMPLETED => [],
        DocumentLegalizationRequest::STATUS_REJECTED => [],
    ];

    public function canViewBoard(User $user): bool
    {
        return $user->hasPermission('ijazah.kelola')
            || $user->hasPermission('tu.kelola')
            || $user->hasPermission('akademik.kelola_struktur')
            || $user->hasPermission('pimpinan.mengesahkan')
            || RoleMiddleware::allowsUser($user, [
                'staf_tu',
                'kepala_tu',
                'waka_kurikulum',
                'waka_humas',
                'kepala_sekolah',
                'kepsek',
                'admin',
                'superadmin',
            ]);
    }

    public function canManageDocuments(User $user): bool
    {
        return $user->hasPermission('ijazah.kelola')
            || $user->hasPermission('tu.kelola')
            || $user->hasPermission('akademik.kelola_struktur')
            || RoleMiddleware::allowsUser($user, [
                'staf_tu',
                'kepala_tu',
                'waka_kurikulum',
                'kepala_sekolah',
                'kepsek',
                'admin',
                'superadmin',
            ]);
    }

    /**
     * Only Kepala Sekolah, Kepala TU, or system administrator may override active
     * library/sarpras loan clearance during Ijazah handover, with mandatory written reason.
     */
    public function canOverrideClearance(User $user): bool
    {
        if ($user->hasPermission('pimpinan.mengesahkan')) {
            return true;
        }

        return RoleMiddleware::allowsUser($user, [
            'kepala_sekolah',
            'kepsek',
            'kepala_tu',
            'admin',
            'superadmin',
        ]);
    }

    /**
     * Sync GraduationDocument records for every `lulus` decision in an approved or executed GraduationBatch.
     *
     * @return Collection<int, GraduationDocument>
     */
    public function syncFromApprovedBatch(GraduationBatch $batch, User $actor): Collection
    {
        if (! $this->canManageDocuments($actor)) {
            throw new AuthorizationException(__('Hanya Tata Usaha, Waka Kurikulum, atau Pimpinan yang berwenang menyinkronkan dokumen kelulusan.'));
        }

        if (! in_array($batch->status, [GraduationBatch::STATUS_APPROVED, GraduationBatch::STATUS_EXECUTED], true)) {
            throw ValidationException::withMessages([
                'graduation_batch_id' => __('Dokumen kelulusan hanya dapat disinkronkan dari batch kelulusan yang sudah disahkan Kepala Sekolah (approved/dieksekusi).'),
            ]);
        }

        return DB::transaction(function () use ($batch, $actor) {
            $decisions = $batch->decisions()
                ->where('decision', GraduationDecision::DECISION_GRADUATED)
                ->with(['student.user:id,name', 'student.classroom:id,name', 'classroom:id,name', 'batch.schoolYear:id,name'])
                ->get();

            $synced = collect();

            foreach ($decisions as $decision) {
                $doc = $this->syncForDecision($decision);
                if ($doc !== null) {
                    $synced->push($doc);
                }
            }

            $this->audit($actor, 'graduation_documents.synced', $batch, [
                'graduation_batch_id' => $batch->id,
                'school_year_id' => $batch->school_year_id,
                'synced_count' => $synced->count(),
            ]);

            return $synced;
        });
    }

    /**
     * Ensure a GraduationDocument exists for a single graduated decision (used both on batch sync and A5 execution).
     */
    public function syncForDecision(GraduationDecision $decision): ?GraduationDocument
    {
        if ($decision->decision !== GraduationDecision::DECISION_GRADUATED) {
            return null;
        }

        $decision->loadMissing(['batch', 'student']);
        $batch = $decision->batch;
        $student = $decision->student;

        if (! $batch || ! $student) {
            return null;
        }

        $existing = GraduationDocument::query()
            ->where('graduation_decision_id', $decision->id)
            ->first();

        $clearance = $this->computeClearanceSnapshot($student);

        if ($existing) {
            $existing->update([
                'clearance_snapshot' => $clearance,
            ]);

            return $existing->refresh();
        }

        $transcriptRows = $this->buildTranscriptRows($student);
        $finalAverage = $this->resolveHonestFinalAverage($decision, $student, $transcriptRows);

        return GraduationDocument::create([
            'graduation_decision_id' => $decision->id,
            'school_year_id' => $batch->school_year_id,
            'student_id' => $student->id,
            'final_exam_average' => $finalAverage,
            'transcript_snapshot' => $transcriptRows,
            'thumbprint_status' => GraduationDocument::THUMBPRINT_PENDING,
            'clearance_snapshot' => $clearance,
            'handover_status' => GraduationDocument::HANDOVER_STORED,
        ]);
    }

    /**
     * Issue an official SKL with atomic sequential numbering, 64-char verification token,
     * and honest transcript snapshot (never fabricates grades or principal identity).
     */
    public function issueSkl(
        GraduationDocument $document,
        User $actor,
        ?string $customNumber = null,
        ?float $finalExamAverage = null,
    ): GraduationDocument {
        if (! $this->canManageDocuments($actor)) {
            throw new AuthorizationException(__('Anda tidak berwenang menerbitkan Surat Keterangan Lulus (SKL).'));
        }

        $updated = DB::transaction(function () use ($document, $actor, $customNumber, $finalExamAverage) {
            /** @var GraduationDocument $locked */
            $locked = GraduationDocument::query()
                ->lockForUpdate()
                ->with(['graduationDecision.batch.schoolYear', 'student.user', 'student.parent', 'student.classroom'])
                ->findOrFail($document->id);

            $decision = $locked->graduationDecision;
            $batch = $decision?->batch;

            if (! $decision || $decision->decision !== GraduationDecision::DECISION_GRADUATED) {
                throw ValidationException::withMessages([
                    'document' => __('SKL hanya dapat diterbitkan untuk siswa yang ditetapkan lulus.'),
                ]);
            }

            if (! $batch || ! in_array($batch->status, [GraduationBatch::STATUS_APPROVED, GraduationBatch::STATUS_EXECUTED], true)) {
                throw ValidationException::withMessages([
                    'batch' => __('Batch kelulusan wajib disahkan Kepala Sekolah terlebih dahulu sebelum SKL diterbitkan.'),
                ]);
            }

            $student = $locked->student;
            $transcriptRows = $student ? $this->buildTranscriptRows($student) : [];

            $resolvedAverage = $finalExamAverage !== null
                ? round($finalExamAverage, 2)
                : ($locked->final_exam_average ?? ($student ? $this->resolveHonestFinalAverage($decision, $student, $transcriptRows) : null));

            $sklNumber = $locked->skl_number;
            if (filled($customNumber)) {
                $candidate = trim((string) $customNumber);
                $duplicate = GraduationDocument::query()
                    ->where('skl_number', $candidate)
                    ->where('id', '!=', $locked->id)
                    ->exists();
                if ($duplicate) {
                    throw ValidationException::withMessages([
                        'skl_number' => __('Nomor SKL tersebut sudah digunakan oleh dokumen kelulusan lain.'),
                    ]);
                }
                $sklNumber = $candidate;
            } elseif (blank($sklNumber)) {
                $year = (int) ($batch->graduation_year ?: now()->year);
                $sklNumber = $this->generateUniqueSklNumber($year);
            }

            $token = filled($locked->skl_verification_token)
                ? (string) $locked->skl_verification_token
                : $this->generateUniqueVerificationToken();

            $wasAlreadyIssued = $locked->skl_issued_at !== null;

            $locked->update([
                'skl_number' => $sklNumber,
                'skl_issued_at' => $locked->skl_issued_at ?? now(),
                'skl_issued_by' => $actor->id,
                'skl_verification_token' => $token,
                'final_exam_average' => $resolvedAverage,
                'transcript_snapshot' => $transcriptRows,
            ]);

            $this->audit($actor, $wasAlreadyIssued ? 'graduation_document.skl_updated' : 'graduation_document.skl_issued', $locked, [
                'skl_number' => $sklNumber,
                'final_exam_average' => $resolvedAverage,
                'transcript_subjects_count' => count($transcriptRows),
            ]);

            return $locked->fresh([
                'graduationDecision.batch.schoolYear',
                'graduationDecision.classroom',
                'student.user',
                'student.parent',
                'student.classroom',
                'sklIssuer:id,name',
                'thumbprintRecorder:id,name',
                'handedOverOfficer:id,name',
                'handoverOverrideOfficer:id,name',
            ]);
        });

        $this->notifyStudentAndParent($updated, GraduationDocumentNotification::EVENT_SKL_ISSUED);

        return $updated;
    }

    /**
     * Render official SKL & Transkrip Nilai Akhir PDF via DomPDF (`loadHTML`) with offline QR SVG.
     * Never fabricates principal name/NIP or grades when unconfigured/unrecorded.
     */
    public function renderSklPdf(GraduationDocument $document): DomPdfWrapper
    {
        $document->loadMissing([
            'graduationDecision.batch.schoolYear',
            'graduationDecision.classroom.teacher',
            'student.user',
            'student.classroom',
            'schoolYear',
        ]);

        if (blank($document->skl_number) || $document->skl_issued_at === null || blank($document->skl_verification_token)) {
            throw ValidationException::withMessages([
                'skl' => __('SKL belum diterbitkan untuk siswa ini sehingga PDF belum tersedia.'),
            ]);
        }

        $student = $document->student;
        $batch = $document->graduationDecision?->batch;
        $issuedDate = CarbonImmutable::parse($document->skl_issued_at);

        $officials = $this->resolvePrincipalAt($issuedDate);
        $principalName = $officials['principal_name'];
        $principalNip = $officials['principal_nip'];

        $verifyUrl = route('skl.verify', ['token' => $document->skl_verification_token]);
        $qrDataUri = QrCodeSvg::dataUri($verifyUrl, 112, 3);

        $schoolName = School::name();
        $foundationName = School::foundationName();
        $npsn = School::npsn();
        $accreditation = School::accreditation();
        $contactLine = School::contactLine(['address', 'phone', 'email', 'website']);

        $transcriptRows = is_array($document->transcript_snapshot) && $document->transcript_snapshot !== []
            ? $document->transcript_snapshot
            : ($student ? $this->buildTranscriptRows($student) : []);

        $transcriptHtml = '';
        if ($transcriptRows !== []) {
            $rowsHtml = '';
            $no = 1;
            foreach ($transcriptRows as $row) {
                $subjectName = e((string) ($row['subject_name'] ?? '-'));
                $category = e((string) ($row['category'] ?? '-'));
                $score = isset($row['final_score']) && is_numeric($row['final_score'])
                    ? number_format((float) $row['final_score'], 2, '.', '')
                    : '-';
                $rowsHtml .= "<tr><td class='c'>{$no}</td><td>{$subjectName}</td><td class='c'>{$category}</td><td class='c'><strong>{$score}</strong></td></tr>";
                $no++;
            }

            $avgDisplay = $document->final_exam_average !== null
                ? number_format((float) $document->final_exam_average, 2, '.', '')
                : '-';

            $transcriptHtml = "
                <div class='section-title'>TRANSKRIP NILAI AKHIR</div>
                <table class='grade-table'>
                    <thead>
                        <tr>
                            <th style='width:34px;'>No</th>
                            <th>Mata Pelajaran</th>
                            <th style='width:110px;'>Kelompok</th>
                            <th style='width:85px;'>Nilai Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        {$rowsHtml}
                        <tr class='summary-row'>
                            <td colspan='3' style='text-align:right;font-weight:bold;'>Rata-rata Nilai Akhir</td>
                            <td class='c'><strong>".e($avgDisplay).'</strong></td>
                        </tr>
                    </tbody>
                </table>';
        } else {
            $avgNote = $document->final_exam_average !== null
                ? 'Rata-rata Nilai Akhir tercatat: <strong>'.e(number_format((float) $document->final_exam_average, 2, '.', '')).'</strong>.'
                : 'Daftar rincian nilai mata pelajaran belum tercatat pada basis data sistem.';
            $transcriptHtml = "<div class='notice'>{$avgNote}</div>";
        }

        $birthLine = trim(implode(', ', array_filter([
            $student?->birth_place,
            $student?->birth_date ? CarbonImmutable::parse((string) $student->birth_date)->format('d F Y') : null,
        ])));

        $accreditationLine = filled($accreditation)
            ? "<div class='kop-sub'>NPSN: ".e((string) ($npsn ?? '-')).' &bull; TERAKREDITASI '.e(mb_strtoupper((string) $accreditation)).'</div>'
            : "<div class='kop-sub'>NPSN: ".e((string) ($npsn ?? '-')).'</div>';

        $principalDisplay = filled($principalName)
            ? e((string) $principalName)
            : '<span class="muted">[Nama Kepala Sekolah belum diatur di Profil Sekolah]</span>';
        $nipDisplay = filled($principalNip)
            ? '<div class="nip">NIP. '.e((string) $principalNip).'</div>'
            : '';

        $skNumber = e((string) ($batch?->sk_number ?? '-'));
        $gradDate = $batch?->graduation_date ? CarbonImmutable::parse((string) $batch->graduation_date)->format('d F Y') : $issuedDate->format('d F Y');
        $taName = e((string) ($document->schoolYear?->name ?? $batch?->schoolYear?->name ?? '-'));
        $classroomName = e((string) ($document->graduationDecision?->classroom?->name ?? $student?->classroom?->name ?? '-'));

        $html = "<!DOCTYPE html>
<html lang='id'>
<head>
<meta charset='UTF-8'>
<style>
    @page { margin: 22px 32px; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #0f172a; line-height: 1.45; }
    .kop { text-align: center; border-bottom: 3px double #0f172a; padding-bottom: 8px; margin-bottom: 14px; }
    .kop-yayasan { font-size: 10px; font-weight: bold; letter-spacing: 0.5px; color: #065f46; text-transform: uppercase; }
    .kop-school { font-size: 16px; font-weight: bold; margin: 2px 0; text-transform: uppercase; }
    .kop-sub { font-size: 9.5px; color: #334155; }
    .title { text-align: center; margin: 10px 0 12px 0; }
    .title h1 { font-size: 14px; text-decoration: underline; margin: 0; letter-spacing: 0.6px; }
    .title .nomor { font-size: 10.5px; margin-top: 3px; }
    .bio-table { width: 100%; border-collapse: collapse; margin: 10px 0 12px 0; }
    .bio-table td { padding: 3px 4px; vertical-align: top; }
    .bio-label { width: 165px; color: #334155; }
    .bio-sep { width: 12px; }
    .lulus-box { border: 2px solid #065f46; background: #ecfdf5; text-align: center; padding: 8px 12px; margin: 10px 0 14px 0; }
    .lulus-box .badge { font-size: 15px; font-weight: bold; letter-spacing: 2px; color: #065f46; }
    .section-title { font-size: 11px; font-weight: bold; margin: 10px 0 6px 0; text-transform: uppercase; color: #0f172a; }
    .grade-table { width: 100%; border-collapse: collapse; font-size: 10px; margin-bottom: 12px; }
    .grade-table th, .grade-table td { border: 1px solid #cbd5e1; padding: 4px 6px; }
    .grade-table th { background: #f1f5f9; text-align: left; }
    .grade-table td.c, .grade-table th.c { text-align: center; }
    .summary-row td { background: #f8fafc; }
    .notice { border: 1px dashed #94a3b8; padding: 8px 10px; font-size: 10px; color: #475569; margin: 8px 0 12px 0; }
    .footer-grid { width: 100%; border-collapse: collapse; margin-top: 16px; }
    .footer-grid td { vertical-align: top; }
    .qr-box { width: 46%; font-size: 9px; color: #475569; }
    .qr-box img { border: 1px solid #cbd5e1; padding: 3px; background: #ffffff; }
    .sig-box { width: 54%; text-align: left; padding-left: 24px; }
    .sig-space { height: 54px; }
    .sig-name { font-weight: bold; text-decoration: underline; }
    .nip { font-size: 10px; color: #334155; }
    .muted { color: #64748b; font-style: italic; font-weight: normal; text-decoration: none; }
</style>
</head>
<body>
    <div class='kop'>
        <div class='kop-yayasan'>".e($foundationName)."</div>
        <div class='kop-school'>".e($schoolName)."</div>
        {$accreditationLine}
        <div class='kop-sub'>".e($contactLine)."</div>
    </div>

    <div class='title'>
        <h1>SURAT KETERANGAN LULUS</h1>
        <div class='nomor'>Nomor: ".e((string) $document->skl_number).'</div>
    </div>

    <p>Yang bertanda tangan di bawah ini, Kepala '.e($schoolName).", menerangkan bahwa peserta didik berikut:</p>

    <table class='bio-table'>
        <tr><td class='bio-label'>Nama Lengkap</td><td class='bio-sep'>:</td><td><strong>".e((string) ($student?->user?->name ?? '-'))."</strong></td></tr>
        <tr><td class='bio-label'>NIS / NISN</td><td class='bio-sep'>:</td><td>".e((string) ($student?->nis ?? '-')).' / '.e((string) ($student?->nisn ?? '-'))."</td></tr>
        <tr><td class='bio-label'>Tempat, Tanggal Lahir</td><td class='bio-sep'>:</td><td>".e($birthLine !== '' ? $birthLine : '-')."</td></tr>
        <tr><td class='bio-label'>Kelas / Rombongan Belajar</td><td class='bio-sep'>:</td><td>{$classroomName}</td></tr>
        <tr><td class='bio-label'>Tahun Ajaran</td><td class='bio-sep'>:</td><td>{$taName}</td></tr>
    </table>

    <p>Berdasarkan hasil rapat pleno dewan guru dan Surat Keputusan Kepala Sekolah Nomor <strong>{$skNumber}</strong> tanggal ".e($gradDate).", peserta didik tersebut dinyatakan:</p>

    <div class='lulus-box'>
        <div class='badge'>L U L U S</div>
        <div style='font-size:10px;margin-top:2px;'>Dari Satuan Pendidikan ".e($schoolName)." Tahun Pelajaran {$taName}</div>
    </div>

    {$transcriptHtml}

    <p>Surat Keterangan Lulus ini berlaku sementara sebagai bukti kelulusan resmi sampai diterbitkannya Ijazah asli oleh satuan pendidikan.</p>

    <table class='footer-grid'>
        <tr>
            <td class='qr-box'>
                <img src='{$qrDataUri}' width='96' height='96' alt='QR Verifikasi SKL' />
                <div style='margin-top:4px;'><strong>Verifikasi Keaslian Dokumen</strong></div>
                <div>Pindai QR atau buka:</div>
                <div style='word-break:break-all;font-size:8px;'>".e($verifyUrl)."</div>
            </td>
            <td class='sig-box'>
                <div>Semarang, ".e($issuedDate->format('d F Y'))."</div>
                <div>Kepala Sekolah,</div>
                <div class='sig-space'></div>
                <div class='sig-name'>{$principalDisplay}</div>
                {$nipDisplay}
            </td>
        </tr>
    </table>
</body>
</html>";

        return Pdf::loadHTML($html)->setPaper('a4', 'portrait');
    }

    /**
     * Public non-PII QR verification payload for SKL (`/verifikasi/skl/{token}` & `/api/v1/skl/verify/{token}`).
     * Never exposes raw full name, NIK, NISN, phone, address, or grades publicly.
     *
     * @return array<string, mixed>|null
     */
    public function publicSklVerification(string $token): ?array
    {
        $cleanToken = trim($token);
        if ($cleanToken === '') {
            return null;
        }

        $doc = GraduationDocument::query()
            ->with([
                'student.user:id,name',
                'student.classroom:id,name',
                'graduationDecision.batch.schoolYear:id,name',
                'graduationDecision.classroom:id,name',
                'schoolYear:id,name',
            ])
            ->where('skl_verification_token', $cleanToken)
            ->first();

        if (! $doc) {
            return null;
        }

        $decision = $doc->graduationDecision;
        $batch = $decision?->batch;
        $issuedDate = $doc->skl_issued_at ? CarbonImmutable::parse($doc->skl_issued_at) : CarbonImmutable::today();
        $officials = $this->resolvePrincipalAt($issuedDate);

        $isValid = filled($doc->skl_number)
            && $doc->skl_issued_at !== null
            && $decision?->decision === GraduationDecision::DECISION_GRADUATED;

        return [
            'valid' => $isValid,
            'document_type' => 'skl',
            'skl_number' => $doc->skl_number,
            'skl_issued_at' => $doc->skl_issued_at?->toIso8601String(),
            'decision' => $decision?->decision,
            'graduation_year' => $batch?->graduation_year,
            'sk_number' => $batch?->sk_number,
            'graduation_date' => $batch?->graduation_date?->toDateString(),
            'school_year_name' => $doc->schoolYear?->name ?? $batch?->schoolYear?->name,
            'student_masked_name' => $this->maskStudentName($doc->student?->user?->name ?? 'Alumni'),
            'classroom_name' => $decision?->classroom?->name ?? $doc->student?->classroom?->name,
            'school_name' => School::name(),
            'school_npsn' => School::npsn(),
            'principal_name' => $officials['principal_name'],
        ];
    }

    /**
     * Refresh and persist live clearance snapshot against LibraryLoan, AssetLoan, and Billing.
     */
    public function refreshClearanceSnapshot(GraduationDocument $document, ?User $actor = null): GraduationDocument
    {
        if ($actor !== null && ! $this->canManageDocuments($actor)) {
            throw new AuthorizationException(__('Anda tidak berwenang memperbarui status kliring dokumen kelulusan.'));
        }

        $document->loadMissing('student');
        if (! $document->student) {
            throw ValidationException::withMessages([
                'student' => __('Data siswa pada dokumen kelulusan tidak ditemukan.'),
            ]);
        }

        $snapshot = $this->computeClearanceSnapshot($document->student);
        $document->update([
            'clearance_snapshot' => $snapshot,
        ]);

        if ($actor !== null) {
            $this->audit($actor, 'graduation_document.clearance_refreshed', $document, [
                'active_library_loans' => $snapshot['active_library_loans'],
                'active_asset_loans' => $snapshot['active_asset_loans'],
                'unpaid_billings_count' => $snapshot['unpaid_billings_count'],
            ]);
        }

        return $document->refresh();
    }

    /**
     * Compute live clearance snapshot from real database records.
     * IMPORTANT: `requires_leadership_override` only checks unreturned physical school property
     * (LibraryLoan & AssetLoan). Unpaid billings are strictly informational reminders and NEVER
     * block diploma handover.
     *
     * @return array<string, mixed>
     */
    public function computeClearanceSnapshot(Student $student): array
    {
        $libraryLoans = LibraryLoan::query()
            ->with('book:id,title')
            ->where('student_id', $student->id)
            ->whereNull('returned_at')
            ->get();

        $overdueLibraryCount = $libraryLoans
            ->filter(fn (LibraryLoan $loan) => $loan->due_at !== null && $loan->due_at->isPast())
            ->count();

        $assetLoans = $student->user_id
            ? AssetLoan::query()
                ->with('asset:id,name,asset_code')
                ->where('borrower_id', $student->user_id)
                ->whereNull('returned_at')
                ->whereIn('status', ['approved', 'borrowed', 'overdue', 'lost'])
                ->get()
            : collect();

        $unpaidBillings = Billing::query()
            ->where('student_id', $student->id)
            ->whereIn('status', ['unpaid', 'partial'])
            ->get(['id', 'amount', 'remaining_balance', 'status']);

        $unpaidAmount = round((float) $unpaidBillings->sum(
            fn (Billing $b) => (float) ($b->remaining_balance ?? $b->amount ?? 0)
        ), 2);

        $activeLibraryCount = $libraryLoans->count();
        $activeAssetCount = $assetLoans->count();
        $hasOutstandingPhysical = ($activeLibraryCount + $activeAssetCount) > 0;

        return [
            'checked_at' => now()->toIso8601String(),
            'active_library_loans' => $activeLibraryCount,
            'overdue_library_loans' => $overdueLibraryCount,
            'active_asset_loans' => $activeAssetCount,
            'unpaid_billings_count' => $unpaidBillings->count(),
            'unpaid_billings_amount' => $unpaidAmount,
            'has_outstanding_items' => $hasOutstandingPhysical,
            'requires_leadership_override' => $hasOutstandingPhysical,
            'billing_blocks_handover' => false,
            'library_items' => $libraryLoans->map(fn (LibraryLoan $loan) => [
                'id' => $loan->id,
                'title' => (string) ($loan->book?->title ?? 'Buku Perpustakaan'),
                'status' => (string) $loan->status,
                'due_at' => $loan->due_at?->toDateString(),
            ])->values()->all(),
            'asset_items' => $assetLoans->map(fn (AssetLoan $loan) => [
                'id' => $loan->id,
                'title' => (string) ($loan->asset?->name ?? 'Inventaris Sekolah'),
                'asset_code' => $loan->asset?->asset_code,
                'status' => (string) $loan->status,
                'due_at' => $loan->expected_return_at?->toDateString(),
            ])->values()->all(),
        ];
    }

    /**
     * Register blanko Ijazah serial number & arrival date, optionally marking ready for pickup.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordIjazahSerial(GraduationDocument $document, User $actor, array $data): GraduationDocument
    {
        if (! $this->canManageDocuments($actor)) {
            throw new AuthorizationException(__('Anda tidak berwenang mencatat nomor seri Ijazah.'));
        }

        $serial = trim((string) ($data['ijazah_serial_number'] ?? ''));
        if ($serial === '') {
            throw ValidationException::withMessages([
                'ijazah_serial_number' => __('Nomor seri blanko Ijazah wajib diisi.'),
            ]);
        }

        $duplicate = GraduationDocument::query()
            ->where('ijazah_serial_number', $serial)
            ->where('id', '!=', $document->id)
            ->exists();

        if ($duplicate) {
            throw ValidationException::withMessages([
                'ijazah_serial_number' => __('Nomor seri Ijazah tersebut sudah terdaftar pada siswa lain.'),
            ]);
        }

        $previousStatus = $document->handover_status;
        $requestedStatus = isset($data['handover_status']) && filled($data['handover_status'])
            ? (string) $data['handover_status']
            : $previousStatus;

        if ($previousStatus === GraduationDocument::HANDOVER_HANDED_OVER && $requestedStatus !== GraduationDocument::HANDOVER_HANDED_OVER) {
            throw ValidationException::withMessages([
                'handover_status' => __('Status Ijazah yang sudah diserahkan tidak dapat dikembalikan ke belum diserahkan.'),
            ]);
        }

        if (! in_array($requestedStatus, [GraduationDocument::HANDOVER_STORED, GraduationDocument::HANDOVER_READY, GraduationDocument::HANDOVER_HANDED_OVER], true)) {
            throw ValidationException::withMessages([
                'handover_status' => __('Status penyimpanan Ijazah tidak valid.'),
            ]);
        }

        $updates = [
            'ijazah_serial_number' => $serial,
            'ijazah_received_at' => isset($data['ijazah_received_at']) && filled($data['ijazah_received_at'])
                ? CarbonImmutable::parse((string) $data['ijazah_received_at'])->toDateString()
                : ($document->ijazah_received_at?->toDateString() ?? CarbonImmutable::today()->toDateString()),
            'handover_status' => $previousStatus === GraduationDocument::HANDOVER_HANDED_OVER
                ? GraduationDocument::HANDOVER_HANDED_OVER
                : $requestedStatus,
        ];

        if (array_key_exists('final_exam_average', $data) && $data['final_exam_average'] !== null && $data['final_exam_average'] !== '') {
            $updates['final_exam_average'] = round((float) $data['final_exam_average'], 2);
        }

        if (array_key_exists('handover_notes', $data)) {
            $updates['handover_notes'] = $data['handover_notes'];
        }

        $document->update($updates);
        $document->refresh();

        $this->audit($actor, 'graduation_document.ijazah_recorded', $document, [
            'ijazah_serial_number' => $serial,
            'handover_status' => $document->handover_status,
        ]);

        if ($previousStatus !== GraduationDocument::HANDOVER_READY && $document->handover_status === GraduationDocument::HANDOVER_READY) {
            $this->notifyStudentAndParent($document, GraduationDocumentNotification::EVENT_IJAZAH_READY);
        }

        return $document->load([
            'graduationDecision.batch.schoolYear',
            'graduationDecision.classroom',
            'student.user',
            'student.classroom',
            'sklIssuer:id,name',
            'thumbprintRecorder:id,name',
            'handedOverOfficer:id,name',
            'handoverOverrideOfficer:id,name',
        ]);
    }

    /**
     * Record Cap 3 Jari status (pending / completed) for Ijazah.
     */
    public function recordThumbprint(
        GraduationDocument $document,
        User $actor,
        string $status = GraduationDocument::THUMBPRINT_COMPLETED,
        ?string $notes = null,
    ): GraduationDocument {
        if (! $this->canManageDocuments($actor)) {
            throw new AuthorizationException(__('Anda tidak berwenang mencatat status cap tiga jari Ijazah.'));
        }

        if (! in_array($status, GraduationDocument::THUMBPRINT_STATUSES, true)) {
            throw ValidationException::withMessages([
                'thumbprint_status' => __('Status cap tiga jari harus pending atau completed.'),
            ]);
        }

        if ($document->handover_status === GraduationDocument::HANDOVER_HANDED_OVER && $status !== GraduationDocument::THUMBPRINT_COMPLETED) {
            throw ValidationException::withMessages([
                'thumbprint_status' => __('Status cap tiga jari tidak dapat dibatalkan setelah Ijazah diserahkan.'),
            ]);
        }

        $document->update([
            'thumbprint_status' => $status,
            'thumbprint_at' => $status === GraduationDocument::THUMBPRINT_COMPLETED ? now() : null,
            'thumbprint_recorded_by' => $status === GraduationDocument::THUMBPRINT_COMPLETED ? $actor->id : null,
            'handover_notes' => $notes ?? $document->handover_notes,
        ]);

        $this->audit($actor, 'graduation_document.thumbprint_recorded', $document, [
            'thumbprint_status' => $status,
        ]);

        return $document->refresh();
    }

    /**
     * Record official Berita Acara Serah Terima Ijazah with live clearance verification
     * and audited Kepala TU / Kepala Sekolah override when active physical loans remain.
     *
     * @param  array<string, mixed>  $data
     */
    public function recordHandover(GraduationDocument $document, User $actor, array $data): GraduationDocument
    {
        if (! $this->canManageDocuments($actor)) {
            throw new AuthorizationException(__('Anda tidak berwenang mencatat serah terima Ijazah.'));
        }

        $handedOverTo = trim((string) ($data['handed_over_to'] ?? ''));
        if ($handedOverTo === '') {
            throw ValidationException::withMessages([
                'handed_over_to' => __('Nama penerima Ijazah wajib diisi pada berita acara serah terima.'),
            ]);
        }

        $relation = isset($data['handed_over_relation']) && filled($data['handed_over_relation'])
            ? (string) $data['handed_over_relation']
            : 'siswa_sendiri';

        if (! in_array($relation, GraduationDocument::HANDOVER_RELATIONS, true)) {
            throw ValidationException::withMessages([
                'handed_over_relation' => __('Hubungan penerima Ijazah tidak valid.'),
            ]);
        }

        $overrideReason = isset($data['handover_override_reason']) ? trim((string) $data['handover_override_reason']) : '';
        $notes = isset($data['handover_notes']) ? trim((string) $data['handover_notes']) : null;

        $updated = DB::transaction(function () use ($document, $actor, $handedOverTo, $relation, $overrideReason, $notes) {
            /** @var GraduationDocument $locked */
            $locked = GraduationDocument::query()
                ->lockForUpdate()
                ->with(['student.user', 'student.parent', 'schoolYear'])
                ->findOrFail($document->id);

            if ($locked->handover_status === GraduationDocument::HANDOVER_HANDED_OVER) {
                throw ValidationException::withMessages([
                    'handover_status' => __('Ijazah untuk siswa ini sudah tercatat diserahkan sebelumnya.'),
                ]);
            }

            if (blank($locked->ijazah_serial_number)) {
                throw ValidationException::withMessages([
                    'ijazah_serial_number' => __('Nomor seri blanko Ijazah wajib dicatat terlebih dahulu sebelum serah terima.'),
                ]);
            }

            $student = $locked->student;
            $clearance = $student ? $this->computeClearanceSnapshot($student) : [
                'checked_at' => now()->toIso8601String(),
                'active_library_loans' => 0,
                'overdue_library_loans' => 0,
                'active_asset_loans' => 0,
                'unpaid_billings_count' => 0,
                'unpaid_billings_amount' => 0.0,
                'has_outstanding_items' => false,
                'requires_leadership_override' => false,
                'billing_blocks_handover' => false,
                'library_items' => [],
                'asset_items' => [],
            ];

            $hasPhysicalLoans = (bool) ($clearance['requires_leadership_override'] ?? false);
            $usedOverride = false;

            if ($hasPhysicalLoans) {
                if (! $this->canOverrideClearance($actor)) {
                    throw new AuthorizationException(__(
                        'Siswa masih memiliki :lib pinjaman buku perpustakaan dan :asset pinjaman aset sarpras yang belum dikembalikan. Kembalikan pinjaman terlebih dahulu atau minta persetujuan override beraudit dari Kepala TU / Kepala Sekolah.',
                        [
                            'lib' => (int) ($clearance['active_library_loans'] ?? 0),
                            'asset' => (int) ($clearance['active_asset_loans'] ?? 0),
                        ]
                    ));
                }

                if (mb_strlen($overrideReason) < 10) {
                    throw ValidationException::withMessages([
                        'handover_override_reason' => __('Karena masih terdapat pinjaman buku/aset sekolah yang aktif, wajib mencantumkan alasan override pimpinan minimal 10 karakter demi akuntabilitas audit.'),
                    ]);
                }

                $usedOverride = true;
            }

            if ($locked->thumbprint_status !== GraduationDocument::THUMBPRINT_COMPLETED) {
                throw ValidationException::withMessages([
                    'thumbprint_status' => __('Ijazah fisik belum dapat diserahkan sebelum proses cap tiga jari berstatus selesai.'),
                ]);
            }

            $locked->update([
                'clearance_snapshot' => $clearance,
                'handover_status' => GraduationDocument::HANDOVER_HANDED_OVER,
                'handed_over_at' => now(),
                'handed_over_to' => $handedOverTo,
                'handed_over_relation' => $relation,
                'handed_over_by' => $actor->id,
                'handover_override_by' => $usedOverride ? $actor->id : null,
                'handover_override_reason' => $usedOverride ? $overrideReason : null,
                'handover_notes' => $notes !== '' ? $notes : $locked->handover_notes,
            ]);

            $this->audit($actor, $usedOverride ? 'graduation_document.handover_override' : 'graduation_document.handed_over', $locked, [
                'handed_over_to' => $handedOverTo,
                'handed_over_relation' => $relation,
                'used_leadership_override' => $usedOverride,
                'override_reason' => $usedOverride ? $overrideReason : null,
                'active_library_loans' => (int) ($clearance['active_library_loans'] ?? 0),
                'active_asset_loans' => (int) ($clearance['active_asset_loans'] ?? 0),
                'unpaid_billings_count' => (int) ($clearance['unpaid_billings_count'] ?? 0),
            ]);

            return $locked->fresh([
                'graduationDecision.batch.schoolYear',
                'graduationDecision.classroom',
                'student.user',
                'student.parent',
                'student.classroom',
                'sklIssuer:id,name',
                'thumbprintRecorder:id,name',
                'handedOverOfficer:id,name',
                'handoverOverrideOfficer:id,name',
            ]);
        });

        $this->notifyStudentAndParent($updated, GraduationDocumentNotification::EVENT_IJAZAH_HANDED_OVER);

        return $updated;
    }

    /**
     * Alumni / Graduated Student submits a legalization request (Ijazah / SKL / Transkrip).
     *
     * @param  array<string, mixed>  $data
     */
    public function submitLegalization(User $actor, Student $student, array $data): DocumentLegalizationRequest
    {
        $isOwnAccount = (int) $student->user_id === (int) $actor->id;
        if (! $isOwnAccount && ! $this->canManageDocuments($actor)) {
            throw new AuthorizationException(__('Anda hanya dapat mengajukan legalisir untuk dokumen kelulusan milik Anda sendiri.'));
        }

        $document = GraduationDocument::query()
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        if (! $document) {
            throw ValidationException::withMessages([
                'graduation_document' => __('Dokumen kelulusan Anda belum terdaftar di Tata Usaha. Silakan hubungi TU sekolah.'),
            ]);
        }

        $docType = (string) ($data['document_type'] ?? '');
        if (! in_array($docType, DocumentLegalizationRequest::DOCUMENT_TYPES, true)) {
            throw ValidationException::withMessages([
                'document_type' => __('Jenis dokumen legalisir harus berupa ijazah, skl, atau transkrip.'),
            ]);
        }

        if ($docType === DocumentLegalizationRequest::TYPE_SKL && blank($document->skl_number)) {
            throw ValidationException::withMessages([
                'document_type' => __('Legalisir SKL belum dapat diajukan karena SKL Anda belum diterbitkan.'),
            ]);
        }

        if ($docType === DocumentLegalizationRequest::TYPE_IJAZAH && blank($document->ijazah_serial_number)) {
            throw ValidationException::withMessages([
                'document_type' => __('Legalisir Ijazah belum dapat diajukan karena nomor seri Ijazah belum tercatat di register TU.'),
            ]);
        }

        $copies = (int) ($data['copies_count'] ?? 1);
        if ($copies < 1 || $copies > 20) {
            throw ValidationException::withMessages([
                'copies_count' => __('Jumlah lembar legalisir minimal 1 dan maksimal 20 lembar per pengajuan.'),
            ]);
        }

        $purpose = trim((string) ($data['purpose'] ?? ''));
        if (mb_strlen($purpose) < 3) {
            throw ValidationException::withMessages([
                'purpose' => __('Keperluan legalisir wajib diisi minimal 3 karakter.'),
            ]);
        }

        $openCount = DocumentLegalizationRequest::query()
            ->where('student_id', $student->id)
            ->whereIn('status', [
                DocumentLegalizationRequest::STATUS_SUBMITTED,
                DocumentLegalizationRequest::STATUS_VERIFIED,
                DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP,
            ])
            ->count();

        if ($openCount >= self::MAX_ACTIVE_LEGALIZATION_REQUESTS) {
            throw ValidationException::withMessages([
                'legalization' => __('Anda masih memiliki :max pengajuan legalisir aktif. Tunggu hingga permohonan sebelumnya selesai.', [
                    'max' => self::MAX_ACTIVE_LEGALIZATION_REQUESTS,
                ]),
            ]);
        }

        $request = DocumentLegalizationRequest::create([
            'graduation_document_id' => $document->id,
            'student_id' => $student->id,
            'document_type' => $docType,
            'copies_count' => $copies,
            'purpose' => $purpose,
            'status' => DocumentLegalizationRequest::STATUS_SUBMITTED,
            'requested_by' => $actor->id,
            'notes' => isset($data['notes']) ? trim((string) $data['notes']) : null,
        ]);

        $this->audit($actor, 'document_legalization.submitted', $request, [
            'document_type' => $docType,
            'copies_count' => $copies,
            'purpose' => $purpose,
        ]);

        return $request->load(['graduationDocument', 'student.user:id,name', 'requester:id,name', 'handler:id,name']);
    }

    /**
     * TU officer transitions an alumni legalization request across its lifecycle.
     */
    public function updateLegalizationStatus(
        DocumentLegalizationRequest $legalization,
        User $actor,
        string $newStatus,
        ?string $notes = null,
        ?string $rejectedReason = null,
    ): DocumentLegalizationRequest {
        if (! $this->canManageDocuments($actor)) {
            throw new AuthorizationException(__('Hanya Tata Usaha atau Pimpinan yang berwenang memproses antrean legalisir alumni.'));
        }

        $allowed = self::LEGALIZATION_TRANSITIONS[$legalization->status] ?? [];
        if (! in_array($newStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => __('Transisi status legalisir dari :from ke :to tidak diperbolehkan.', [
                    'from' => $legalization->status,
                    'to' => $newStatus,
                ]),
            ]);
        }

        $cleanReason = $rejectedReason !== null ? trim($rejectedReason) : '';
        if ($newStatus === DocumentLegalizationRequest::STATUS_REJECTED && mb_strlen($cleanReason) < 5) {
            throw ValidationException::withMessages([
                'rejected_reason' => __('Alasan penolakan permohonan legalisir wajib diisi minimal 5 karakter.'),
            ]);
        }

        $updates = [
            'status' => $newStatus,
            'handled_by' => $actor->id,
            'notes' => $notes !== null && trim($notes) !== '' ? trim($notes) : $legalization->notes,
        ];

        if ($newStatus === DocumentLegalizationRequest::STATUS_VERIFIED) {
            $updates['verified_at'] = now();
        } elseif ($newStatus === DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP) {
            $updates['verified_at'] = $legalization->verified_at ?? now();
            $updates['ready_at'] = now();
        } elseif ($newStatus === DocumentLegalizationRequest::STATUS_COMPLETED) {
            $updates['verified_at'] = $legalization->verified_at ?? now();
            $updates['ready_at'] = $legalization->ready_at ?? now();
            $updates['completed_at'] = now();
        } elseif ($newStatus === DocumentLegalizationRequest::STATUS_REJECTED) {
            $updates['rejected_reason'] = $cleanReason;
        }

        $legalization->update($updates);
        $legalization->load(['graduationDocument.student.user', 'graduationDocument.student.parent', 'graduationDocument.schoolYear', 'student.user:id,name', 'requester:id,name', 'handler:id,name']);

        $this->audit($actor, 'document_legalization.status_updated', $legalization, [
            'status' => $newStatus,
            'rejected_reason' => $newStatus === DocumentLegalizationRequest::STATUS_REJECTED ? $cleanReason : null,
        ]);

        if ($legalization->graduationDocument) {
            $event = match ($newStatus) {
                DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP => GraduationDocumentNotification::EVENT_LEGALIZATION_READY,
                DocumentLegalizationRequest::STATUS_COMPLETED => GraduationDocumentNotification::EVENT_LEGALIZATION_COMPLETED,
                DocumentLegalizationRequest::STATUS_REJECTED => GraduationDocumentNotification::EVENT_LEGALIZATION_REJECTED,
                default => null,
            };

            if ($event !== null) {
                $this->notifyStudentAndParent($legalization->graduationDocument, $event, $legalization);
            }
        }

        return $legalization;
    }

    /**
     * Build honest subject transcript averages from real `ReportCardEntry` or `Grade` rows.
     *
     * @return list<array{subject_id: int, subject_code: ?string, subject_name: string, category: string, final_score: float}>
     */
    public function buildTranscriptRows(Student $student): array
    {
        $bySubject = [];

        if ($student->user_id) {
            $entries = ReportCardEntry::query()
                ->with('subject:id,code,name,category')
                ->where('student_id', $student->user_id)
                ->get();

            foreach ($entries->groupBy('subject_id') as $subjectId => $group) {
                $subject = $group->first()?->subject;
                if (! $subject) {
                    continue;
                }
                $bySubject[(int) $subjectId] = [
                    'subject_id' => (int) $subjectId,
                    'subject_code' => $subject->code,
                    'subject_name' => (string) $subject->name,
                    'category' => (string) ($subject->category ?? 'Nasional'),
                    'final_score' => round((float) $group->avg('score'), 2),
                ];
            }
        }

        $grades = Grade::query()
            ->with('subject:id,code,name,category')
            ->where('student_id', $student->id)
            ->get();

        foreach ($grades->groupBy('subject_id') as $subjectId => $group) {
            if (isset($bySubject[(int) $subjectId])) {
                continue;
            }
            $subject = $group->first()?->subject;
            if (! $subject) {
                continue;
            }
            $bySubject[(int) $subjectId] = [
                'subject_id' => (int) $subjectId,
                'subject_code' => $subject->code,
                'subject_name' => (string) $subject->name,
                'category' => (string) ($subject->category ?? 'Nasional'),
                'final_score' => round((float) $group->avg('score'), 2),
            ];
        }

        usort($bySubject, static function (array $a, array $b): int {
            $catCmp = strcmp($a['category'], $b['category']);

            return $catCmp !== 0 ? $catCmp : strcmp($a['subject_name'], $b['subject_name']);
        });

        return array_values($bySubject);
    }

    /**
     * @param  list<array{subject_id: int, subject_code: ?string, subject_name: string, category: string, final_score: float}>  $transcriptRows
     */
    private function resolveHonestFinalAverage(GraduationDecision $decision, Student $student, array $transcriptRows): ?float
    {
        if ($transcriptRows !== []) {
            $sum = array_sum(array_column($transcriptRows, 'final_score'));

            return round($sum / count($transcriptRows), 2);
        }

        $basis = is_array($decision->basis) ? $decision->basis : [];
        if (isset($basis['report_card_average']) && is_numeric($basis['report_card_average'])) {
            return round((float) $basis['report_card_average'], 2);
        }

        $reportAvg = ReportCard::query()
            ->where('student_id', $student->id)
            ->whereNotNull('average_score')
            ->avg('average_score');

        return $reportAvg !== null ? round((float) $reportAvg, 2) : null;
    }

    /**
     * Resolve historical principal on a given date without inventing names or NIPs.
     *
     * @return array{principal_name: ?string, principal_nip: ?string}
     */
    private function resolvePrincipalAt(CarbonImmutable $date): array
    {
        $principalUser = Schema::hasTable('position_assignments')
            ? PositionAssignment::holderOn('kepala_sekolah', $date)
            : null;

        $configuredName = School::principalName();
        $principalName = $principalUser?->name ?? $configuredName;

        $principalNip = null;
        if ($configuredName === null || $principalName === $configuredName) {
            $principalNip = School::principalNip();
        }

        return [
            'principal_name' => filled($principalName) ? (string) $principalName : null,
            'principal_nip' => filled($principalNip) ? (string) $principalNip : null,
        ];
    }

    private function generateUniqueSklNumber(int $year): string
    {
        $prefix = "SKL-SULA1-{$year}-";
        $seq = GraduationDocument::query()
            ->where('skl_number', 'like', "{$prefix}%")
            ->count() + 1;

        do {
            $candidate = sprintf('%s%04d', $prefix, $seq);
            $seq++;
        } while (GraduationDocument::query()->where('skl_number', $candidate)->exists());

        return $candidate;
    }

    private function generateUniqueVerificationToken(): string
    {
        do {
            $token = bin2hex(random_bytes(32));
        } while (GraduationDocument::query()->where('skl_verification_token', $token)->exists());

        return $token;
    }

    private function maskStudentName(string $name): string
    {
        $parts = preg_split('/\s+/', trim($name)) ?: [];
        $masked = array_map(static function (string $part): string {
            $len = mb_strlen($part);
            if ($len <= 1) {
                return $part;
            }
            if ($len === 2) {
                return mb_substr($part, 0, 1).'*';
            }

            return mb_substr($part, 0, 1).str_repeat('*', min(4, $len - 1));
        }, array_filter($parts, static fn (string $p) => $p !== ''));

        return implode(' ', $masked) ?: 'Alumni';
    }

    private function notifyStudentAndParent(
        GraduationDocument $document,
        string $event,
        ?DocumentLegalizationRequest $legalization = null,
    ): void {
        $document->loadMissing(['student.user', 'student.parent', 'schoolYear']);
        $notification = new GraduationDocumentNotification($document, $event, $legalization);

        if ($document->student?->user) {
            $document->student->user->notify($notification);
        }
        if ($document->student?->parent) {
            $document->student->parent->notify($notification);
        }
    }

    /**
     * @param  array<string, mixed>  $newValues
     */
    private function audit(User $actor, string $event, object $model, array $newValues = []): void
    {
        ActivityLog::create([
            'user_id' => $actor->id,
            'event' => $event,
            'auditable_type' => $model::class,
            'auditable_id' => $model->id,
            'new_values' => $newValues,
        ]);
    }
}
