<?php

namespace App\Http\Controllers\Academic;

use App\Exports\GraduationRegisterExport;
use App\Http\Controllers\Controller;
use App\Models\DocumentLegalizationRequest;
use App\Models\GraduationBatch;
use App\Models\GraduationDocument;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\Academic\GraduationDocumentService;
use App\Support\School;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Web backend controller for Post-Graduation TU SMA Operations (`ALUR_KERJA.md` A8):
 * SKL & Transkrip PDF ber-QR publik non-PII, Register & Serah Terima Ijazah (Cap 3 Jari +
 * Kliring Perpustakaan/Sarpras + Override Pimpinan beraudit), dan Antrean Legalisir Alumni.
 *
 * Returns JSON payloads & PDF/XLSX downloads; Frontend Engineer wires Blade views in follow-up PR.
 */
class GraduationDocumentController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected GraduationDocumentService $documentService,
    ) {}

    public function verifySklPublic(string $token): JsonResponse
    {
        $payload = $this->documentService->publicSklVerification($token);
        if ($payload === null) {
            return $this->errorResponse(__('Token QR Surat Keterangan Lulus (SKL) tidak ditemukan.'), 404);
        }

        return $this->successResponse($payload, __('Status verifikasi SKL berhasil diambil.'));
    }

    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        if (! $this->documentService->canViewBoard($actor)) {
            return $this->errorResponse(__('Anda tidak berwenang mengakses papan dokumen kelulusan.'), 403);
        }

        $schoolYear = $request->filled('school_year_id')
            ? SchoolYear::find((int) $request->query('school_year_id'))
            : (SchoolYear::active() ?? SchoolYear::query()->latest('id')->first());

        $documents = GraduationDocument::query()
            ->with([
                'graduationDecision.batch.schoolYear:id,name',
                'graduationDecision.classroom:id,name',
                'schoolYear:id,name',
                'student.user:id,name',
                'student.classroom:id,name',
                'sklIssuer:id,name',
                'thumbprintRecorder:id,name',
                'handedOverOfficer:id,name',
                'handoverOverrideOfficer:id,name',
            ])
            ->when($schoolYear !== null, fn ($q) => $q->where('school_year_id', $schoolYear->id))
            ->latest('id')
            ->get();

        $legalizations = DocumentLegalizationRequest::query()
            ->with(['graduationDocument:id,uuid,skl_number,ijazah_serial_number', 'student.user:id,name', 'requester:id,name', 'handler:id,name'])
            ->latest('id')
            ->limit(100)
            ->get();

        $batches = GraduationBatch::query()
            ->with('schoolYear:id,name')
            ->whereIn('status', [GraduationBatch::STATUS_APPROVED, GraduationBatch::STATUS_EXECUTED])
            ->latest('graduation_year')
            ->get();

        return $this->successResponse([
            'school_year' => $schoolYear,
            'permissions' => [
                'can_manage_documents' => $this->documentService->canManageDocuments($actor),
                'can_override_clearance' => $this->documentService->canOverrideClearance($actor),
            ],
            'missing_official_fields' => array_values(School::missingOfficialFields()),
            'available_batches' => $batches,
            'documents' => $documents,
            'legalizations' => $legalizations,
        ], __('Papan dokumen kelulusan TU (SKL, Ijazah & Legalisir Alumni) berhasil dimuat.'));
    }

    public function sync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'graduation_batch_id' => ['nullable', 'integer', 'exists:graduation_batches,id'],
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
        ]);

        $batch = isset($validated['graduation_batch_id'])
            ? GraduationBatch::findOrFail((int) $validated['graduation_batch_id'])
            : GraduationBatch::query()
                ->when(isset($validated['school_year_id']), fn ($q) => $q->where('school_year_id', (int) $validated['school_year_id']))
                ->whereIn('status', [GraduationBatch::STATUS_APPROVED, GraduationBatch::STATUS_EXECUTED])
                ->latest('id')
                ->first();

        if (! $batch) {
            return $this->errorResponse(__('Batch kelulusan yang sudah disahkan tidak ditemukan.'), 422);
        }

        try {
            $synced = $this->documentService->syncFromApprovedBatch($batch, $request->user());
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse([
            'graduation_batch_id' => $batch->id,
            'synced_count' => $synced->count(),
            'documents' => $synced,
        ], __('Dokumen kelulusan berhasil disinkronkan dari SK kelulusan.'), 201);
    }

    public function show(Request $request, GraduationDocument $document): JsonResponse
    {
        if (! $this->documentService->canViewBoard($request->user())) {
            return $this->errorResponse(__('Anda tidak berwenang melihat dokumen kelulusan ini.'), 403);
        }

        $document->load([
            'graduationDecision.batch.schoolYear:id,name',
            'graduationDecision.classroom:id,name',
            'schoolYear:id,name',
            'student.user:id,name',
            'student.classroom:id,name',
            'legalizationRequests.requester:id,name',
            'legalizationRequests.handler:id,name',
        ]);

        return $this->successResponse($document, __('Detail dokumen kelulusan berhasil diambil.'));
    }

    public function issueSkl(Request $request, GraduationDocument $document): JsonResponse
    {
        $validated = $request->validate([
            'skl_number' => ['nullable', 'string', 'max:100'],
            'final_exam_average' => ['nullable', 'numeric', 'between:0,100'],
        ]);

        try {
            $updated = $this->documentService->issueSkl(
                $document,
                $request->user(),
                $validated['skl_number'] ?? null,
                isset($validated['final_exam_average']) ? (float) $validated['final_exam_average'] : null,
            );
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('SKL resmi berhasil diterbitkan.'), 201);
    }

    public function downloadSklPdf(Request $request, GraduationDocument $document): Response|JsonResponse
    {
        if (! $this->documentService->canViewBoard($request->user())) {
            return $this->errorResponse(__('Anda tidak berwenang mengunduh PDF SKL ini.'), 403);
        }

        $pdf = $this->documentService->renderSklPdf($document);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) ($document->skl_number ?? $document->uuid));

        return $pdf->download("SKL_{$safeCode}.pdf");
    }

    public function refreshClearance(Request $request, GraduationDocument $document): JsonResponse
    {
        try {
            $updated = $this->documentService->refreshClearanceSnapshot($document, $request->user());
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Status kliring berhasil diperbarui.'));
    }

    public function recordIjazah(Request $request, GraduationDocument $document): JsonResponse
    {
        $validated = $request->validate([
            'ijazah_serial_number' => ['required', 'string', 'max:100'],
            'ijazah_received_at' => ['nullable', 'date'],
            'final_exam_average' => ['nullable', 'numeric', 'between:0,100'],
            'handover_status' => ['nullable', Rule::in([GraduationDocument::HANDOVER_STORED, GraduationDocument::HANDOVER_READY])],
            'handover_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $updated = $this->documentService->recordIjazahSerial($document, $request->user(), $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Nomor seri Ijazah berhasil dicatat.'));
    }

    public function recordThumbprint(Request $request, GraduationDocument $document): JsonResponse
    {
        $validated = $request->validate([
            'thumbprint_status' => ['nullable', Rule::in(GraduationDocument::THUMBPRINT_STATUSES)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->documentService->recordThumbprint(
                $document,
                $request->user(),
                $validated['thumbprint_status'] ?? GraduationDocument::THUMBPRINT_COMPLETED,
                $validated['notes'] ?? null,
            );
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Status cap tiga jari berhasil diperbarui.'));
    }

    public function recordHandover(Request $request, GraduationDocument $document): JsonResponse
    {
        $validated = $request->validate([
            'handed_over_to' => ['required', 'string', 'max:150'],
            'handed_over_relation' => ['nullable', Rule::in(GraduationDocument::HANDOVER_RELATIONS)],
            'handover_override_reason' => ['nullable', 'string', 'max:1000'],
            'handover_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $updated = $this->documentService->recordHandover($document, $request->user(), $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Serah terima Ijazah berhasil dicatat.'));
    }

    public function exportRegister(Request $request): BinaryFileResponse|JsonResponse
    {
        if (! $this->documentService->canViewBoard($request->user())) {
            return $this->errorResponse(__('Anda tidak berwenang mengekspor register SKL & Ijazah.'), 403);
        }

        $schoolYear = $request->filled('school_year_id')
            ? SchoolYear::find((int) $request->query('school_year_id'))
            : (SchoolYear::active() ?? SchoolYear::query()->latest('id')->first());

        $documents = GraduationDocument::query()
            ->with(['graduationDecision.batch', 'graduationDecision.classroom', 'student.user:id,name', 'student.classroom:id,name', 'handedOverOfficer:id,name'])
            ->when($schoolYear !== null, fn ($q) => $q->where('school_year_id', $schoolYear->id))
            ->orderBy('id')
            ->get();

        $suffix = preg_replace('/[^A-Za-z0-9\-]/', '_', (string) ($schoolYear?->name ?? now()->format('Y')));

        return Excel::download(
            new GraduationRegisterExport($documents, 'Register SKL Ijazah'),
            "Register_SKL_Ijazah_{$suffix}.xlsx"
        );
    }

    public function legalizationsIndex(Request $request): JsonResponse
    {
        if (! $this->documentService->canViewBoard($request->user())) {
            return $this->errorResponse(__('Anda tidak berwenang melihat antrean legalisir.'), 403);
        }

        $items = DocumentLegalizationRequest::query()
            ->with(['graduationDocument', 'student.user:id,name', 'requester:id,name', 'handler:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->query('status')))
            ->latest('id')
            ->limit(200)
            ->get();

        return $this->successResponse($items, __('Antrean legalisir alumni berhasil dimuat.'));
    }

    public function updateLegalizationStatus(Request $request, DocumentLegalizationRequest $legalization): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(DocumentLegalizationRequest::STATUSES)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'rejected_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $updated = $this->documentService->updateLegalizationStatus(
                $legalization,
                $request->user(),
                (string) $validated['status'],
                $validated['notes'] ?? null,
                $validated['rejected_reason'] ?? null,
            );
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Status legalisir alumni berhasil diperbarui.'));
    }

    public function myDocument(Request $request): JsonResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->first();
        if (! $student) {
            return $this->successResponse(['document' => null, 'legalizations' => []], __('Profil siswa/alumni belum ditemukan.'));
        }

        $document = GraduationDocument::query()
            ->with(['graduationDecision.batch.schoolYear:id,name', 'legalizationRequests'])
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        if ($document) {
            $document->clearance_snapshot = $this->documentService->computeClearanceSnapshot($student);
        }

        return $this->successResponse([
            'document' => $document,
            'legalizations' => $document?->legalizationRequests ?? [],
        ], __('Status dokumen kelulusan pribadi berhasil dimuat.'));
    }

    public function mySklPdf(Request $request): Response|JsonResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->first();
        if (! $student) {
            return $this->errorResponse(__('Profil siswa/alumni belum ditemukan.'), 404);
        }

        $document = GraduationDocument::query()->where('student_id', $student->id)->latest('id')->first();
        if (! $document) {
            return $this->errorResponse(__('Dokumen kelulusan Anda belum terdaftar.'), 404);
        }

        $pdf = $this->documentService->renderSklPdf($document);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) ($document->skl_number ?? $document->uuid));

        return $pdf->download("SKL_{$safeCode}.pdf");
    }

    public function submitOwnLegalization(Request $request): JsonResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->first();
        if (! $student) {
            return $this->errorResponse(__('Profil siswa/alumni belum ditemukan.'), 404);
        }

        $validated = $request->validate([
            'document_type' => ['required', Rule::in(DocumentLegalizationRequest::DOCUMENT_TYPES)],
            'copies_count' => ['required', 'integer', 'between:1,20'],
            'purpose' => ['required', 'string', 'min:3', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $created = $this->documentService->submitLegalization($request->user(), $student, $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($created, __('Permohonan legalisir berhasil diajukan.'), 201);
    }
}
