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
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Web controller for Post-Graduation TU SMA Operations (`ALUR_KERJA.md` A8):
 * SKL & Transkrip PDF ber-QR publik non-PII, Register & Serah Terima Ijazah (Cap 3 Jari +
 * Kliring Perpustakaan/Sarpras + Override Pimpinan beraudit), dan Antrean Legalisir Alumni.
 * Supports both Blade HTML views and JSON / PDF / XLSX responses.
 */
class GraduationDocumentController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected GraduationDocumentService $documentService,
    ) {}

    public function verifySklPublic(Request $request, string $token): JsonResponse|View|Response
    {
        $payload = $this->documentService->publicSklVerification($token);
        if ($payload === null) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Token QR Surat Keterangan Lulus (SKL) tidak ditemukan.'), 404);
            }

            return response()->view('academic.graduation-documents.verify', [
                'payload' => null,
                'token' => $token,
            ], 404);
        }

        if ($request->expectsJson()) {
            return $this->successResponse($payload, __('Status verifikasi SKL berhasil diambil.'));
        }

        return view('academic.graduation-documents.verify', [
            'payload' => $payload,
            'token' => $token,
        ]);
    }

    public function index(Request $request): JsonResponse|View
    {
        $actor = $request->user();
        if (! $this->documentService->canViewBoard($actor)) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Anda tidak berwenang mengakses papan dokumen kelulusan.'), 403);
            }
            abort(403, __('Anda tidak berwenang mengakses papan dokumen kelulusan.'));
        }

        $schoolYear = $request->filled('school_year_id')
            ? SchoolYear::find((int) $request->query('school_year_id'))
            : (SchoolYear::active() ?? SchoolYear::query()->latest('id')->first());

        $permissions = [
            'can_manage_documents' => $this->documentService->canManageDocuments($actor),
            'can_override_clearance' => $this->documentService->canOverrideClearance($actor),
        ];

        $allDocuments = GraduationDocument::query()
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
            ->withCount([
                'legalizationRequests as open_legalizations_count' => fn ($q) => $q->whereIn('status', [
                    DocumentLegalizationRequest::STATUS_SUBMITTED,
                    DocumentLegalizationRequest::STATUS_VERIFIED,
                    DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP,
                ]),
            ])
            ->when($schoolYear !== null, fn ($q) => $q->where('school_year_id', $schoolYear->id))
            ->latest('id')
            ->get();

        $allLegalizations = DocumentLegalizationRequest::query()
            ->with(['graduationDocument:id,uuid,skl_number,ijazah_serial_number', 'student.user:id,name', 'student.classroom:id,name', 'requester:id,name', 'handler:id,name'])
            ->latest('id')
            ->limit(100)
            ->get();

        $batches = GraduationBatch::query()
            ->with('schoolYear:id,name')
            ->whereIn('status', [GraduationBatch::STATUS_APPROVED, GraduationBatch::STATUS_EXECUTED])
            ->latest('graduation_year')
            ->get();

        $missingOfficialFields = array_values(School::missingOfficialFields());

        if ($request->expectsJson()) {
            return $this->successResponse([
                'school_year' => $schoolYear,
                'permissions' => $permissions,
                'missing_official_fields' => $missingOfficialFields,
                'available_batches' => $batches,
                'documents' => $allDocuments,
                'legalizations' => $allLegalizations,
            ], __('Papan dokumen kelulusan TU (SKL, Ijazah & Legalisir Alumni) berhasil dimuat.'));
        }

        $selectedHandoverStatus = $request->filled('handover_status') && in_array($request->query('handover_status'), GraduationDocument::HANDOVER_STATUSES, true)
            ? (string) $request->query('handover_status')
            : null;
        $selectedThumbprintStatus = $request->filled('thumbprint_status') && in_array($request->query('thumbprint_status'), GraduationDocument::THUMBPRINT_STATUSES, true)
            ? (string) $request->query('thumbprint_status')
            : null;
        $selectedSklIssued = $request->filled('skl_issued') && in_array((string) $request->query('skl_issued'), ['0', '1'], true)
            ? (string) $request->query('skl_issued')
            : null;
        $searchQuery = trim((string) $request->query('search', ''));
        $selectedLegalizationStatus = $request->filled('legalization_status') && in_array($request->query('legalization_status'), DocumentLegalizationRequest::STATUSES, true)
            ? (string) $request->query('legalization_status')
            : null;

        $filteredDocuments = $allDocuments
            ->when($selectedHandoverStatus !== null, fn ($c) => $c->where('handover_status', $selectedHandoverStatus))
            ->when($selectedThumbprintStatus !== null, fn ($c) => $c->where('thumbprint_status', $selectedThumbprintStatus))
            ->when($selectedSklIssued !== null, fn ($c) => $selectedSklIssued === '1' ? $c->whereNotNull('skl_issued_at') : $c->whereNull('skl_issued_at'))
            ->when($searchQuery !== '', function ($c) use ($searchQuery) {
                $needle = mb_strtolower($searchQuery);

                return $c->filter(function (GraduationDocument $doc) use ($needle): bool {
                    $haystack = mb_strtolower(implode(' ', array_filter([
                        $doc->student?->user?->name,
                        $doc->student?->nis,
                        $doc->student?->nisn,
                        $doc->skl_number,
                        $doc->ijazah_serial_number,
                        $doc->handed_over_to,
                    ])));

                    return str_contains($haystack, $needle);
                });
            })
            ->values();

        $filteredLegalizations = $allLegalizations
            ->when($selectedLegalizationStatus !== null, fn ($c) => $c->where('status', $selectedLegalizationStatus))
            ->values();

        $summary = [
            'total_documents' => $allDocuments->count(),
            'skl_issued_count' => $allDocuments->whereNotNull('skl_issued_at')->count(),
            'ijazah_registered_count' => $allDocuments->filter(fn (GraduationDocument $d) => filled($d->ijazah_serial_number))->count(),
            'thumbprint_completed_count' => $allDocuments->where('thumbprint_status', GraduationDocument::THUMBPRINT_COMPLETED)->count(),
            'handover_stored_count' => $allDocuments->where('handover_status', GraduationDocument::HANDOVER_STORED)->count(),
            'handover_ready_count' => $allDocuments->where('handover_status', GraduationDocument::HANDOVER_READY)->count(),
            'handover_completed_count' => $allDocuments->where('handover_status', GraduationDocument::HANDOVER_HANDED_OVER)->count(),
            'outstanding_clearance_count' => $allDocuments->filter(fn (GraduationDocument $d) => (bool) (($d->clearance_snapshot ?? [])['requires_leadership_override'] ?? false))->count(),
            'open_legalizations_count' => $allLegalizations->whereIn('status', [
                DocumentLegalizationRequest::STATUS_SUBMITTED,
                DocumentLegalizationRequest::STATUS_VERIFIED,
                DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP,
            ])->count(),
        ];

        $schoolYears = SchoolYear::query()
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'status']);

        $activeTab = in_array($request->query('tab'), ['register', 'legalizations'], true)
            ? (string) $request->query('tab')
            : 'register';

        return view('academic.graduation-documents.index', [
            'schoolYears' => $schoolYears,
            'schoolYear' => $schoolYear,
            'activeTab' => $activeTab,
            'permissions' => $permissions,
            'missingOfficialFields' => $missingOfficialFields,
            'batches' => $batches,
            'summary' => $summary,
            'documents' => $filteredDocuments,
            'legalizations' => $filteredLegalizations,
            'selectedHandoverStatus' => $selectedHandoverStatus,
            'selectedThumbprintStatus' => $selectedThumbprintStatus,
            'selectedSklIssued' => $selectedSklIssued,
            'searchQuery' => $searchQuery,
            'selectedLegalizationStatus' => $selectedLegalizationStatus,
            'handoverStatuses' => GraduationDocument::HANDOVER_STATUSES,
            'thumbprintStatuses' => GraduationDocument::THUMBPRINT_STATUSES,
            'handoverRelations' => GraduationDocument::HANDOVER_RELATIONS,
            'legalizationStatuses' => DocumentLegalizationRequest::STATUSES,
        ]);
    }

    public function sync(Request $request): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Batch kelulusan yang sudah disahkan tidak ditemukan.'), 422);
            }

            return redirect()
                ->route('graduation-documents.index')
                ->withErrors(['graduation_batch_id' => __('Batch kelulusan yang sudah disahkan tidak ditemukan.')]);
        }

        try {
            $synced = $this->documentService->syncFromApprovedBatch($batch, $request->user());
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse([
                'graduation_batch_id' => $batch->id,
                'synced_count' => $synced->count(),
                'documents' => $synced,
            ], __('Dokumen kelulusan berhasil disinkronkan dari SK kelulusan.'), 201);
        }

        return redirect()
            ->route('graduation-documents.index', ['school_year_id' => $batch->school_year_id, 'tab' => 'register'])
            ->with('success', __('Berhasil menyinkronkan :count dokumen kelulusan dari SK Kelulusan.', ['count' => $synced->count()]));
    }

    public function show(Request $request, GraduationDocument $document): JsonResponse|View
    {
        $actor = $request->user();
        if (! $this->documentService->canViewBoard($actor)) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Anda tidak berwenang melihat dokumen kelulusan ini.'), 403);
            }
            abort(403, __('Anda tidak berwenang melihat dokumen kelulusan ini.'));
        }

        $document->load([
            'graduationDecision.batch.schoolYear:id,name',
            'graduationDecision.classroom:id,name',
            'schoolYear:id,name',
            'student.user:id,name',
            'student.classroom:id,name',
            'sklIssuer:id,name',
            'thumbprintRecorder:id,name',
            'handedOverOfficer:id,name',
            'handoverOverrideOfficer:id,name',
            'legalizationRequests.requester:id,name',
            'legalizationRequests.handler:id,name',
        ]);

        if ($request->expectsJson()) {
            return $this->successResponse($document, __('Detail dokumen kelulusan berhasil diambil.'));
        }

        $clearance = $document->clearance_snapshot ?? ($document->student ? $this->documentService->computeClearanceSnapshot($document->student) : []);

        return view('academic.graduation-documents.show', [
            'document' => $document,
            'clearance' => $clearance,
            'permissions' => [
                'can_manage_documents' => $this->documentService->canManageDocuments($actor),
                'can_override_clearance' => $this->documentService->canOverrideClearance($actor),
            ],
            'missingOfficialFields' => array_values(School::missingOfficialFields()),
            'handoverRelations' => GraduationDocument::HANDOVER_RELATIONS,
        ]);
    }

    public function issueSkl(Request $request, GraduationDocument $document): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('SKL resmi berhasil diterbitkan.'), 201);
        }

        return redirect()
            ->back()
            ->with('success', __('SKL resmi berhasil diterbitkan dengan nomor :number.', ['number' => $updated->skl_number ?? '-']));
    }

    public function downloadSklPdf(Request $request, GraduationDocument $document): Response|JsonResponse
    {
        if (! $this->documentService->canViewBoard($request->user())) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Anda tidak berwenang mengunduh PDF SKL ini.'), 403);
            }
            abort(403, __('Anda tidak berwenang mengunduh PDF SKL ini.'));
        }

        $pdf = $this->documentService->renderSklPdf($document);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) ($document->skl_number ?? $document->uuid));

        return $pdf->download("SKL_{$safeCode}.pdf");
    }

    public function refreshClearance(Request $request, GraduationDocument $document): JsonResponse|RedirectResponse
    {
        try {
            $updated = $this->documentService->refreshClearanceSnapshot($document, $request->user());
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Status kliring berhasil diperbarui.'));
        }

        return redirect()
            ->back()
            ->with('success', __('Status kliring live berhasil diperbarui.'));
    }

    public function recordIjazah(Request $request, GraduationDocument $document): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Nomor seri Ijazah berhasil dicatat.'));
        }

        return redirect()
            ->back()
            ->with('success', __('Nomor seri Ijazah berhasil dicatat.'));
    }

    public function recordThumbprint(Request $request, GraduationDocument $document): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Status cap tiga jari berhasil diperbarui.'));
        }

        return redirect()
            ->back()
            ->with('success', __('Status cap tiga jari berhasil diperbarui.'));
    }

    public function recordHandover(Request $request, GraduationDocument $document): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Serah terima Ijazah berhasil dicatat.'));
        }

        return redirect()
            ->back()
            ->with('success', __('Berita acara serah terima Ijazah berhasil dicatat.'));
    }

    public function exportRegister(Request $request): BinaryFileResponse|JsonResponse
    {
        if (! $this->documentService->canViewBoard($request->user())) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Anda tidak berwenang mengekspor register SKL & Ijazah.'), 403);
            }
            abort(403, __('Anda tidak berwenang mengekspor register SKL & Ijazah.'));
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

    public function legalizationsIndex(Request $request): JsonResponse|RedirectResponse
    {
        if (! $this->documentService->canViewBoard($request->user())) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Anda tidak berwenang melihat antrean legalisir.'), 403);
            }
            abort(403, __('Anda tidak berwenang melihat antrean legalisir.'));
        }

        if (! $request->expectsJson()) {
            return redirect()->route('graduation-documents.index', array_filter([
                'tab' => 'legalizations',
                'legalization_status' => $request->query('status'),
            ]));
        }

        $items = DocumentLegalizationRequest::query()
            ->with(['graduationDocument', 'student.user:id,name', 'requester:id,name', 'handler:id,name'])
            ->when($request->filled('status'), fn ($q) => $q->where('status', (string) $request->query('status')))
            ->latest('id')
            ->limit(200)
            ->get();

        return $this->successResponse($items, __('Antrean legalisir alumni berhasil dimuat.'));
    }

    public function updateLegalizationStatus(Request $request, DocumentLegalizationRequest $legalization): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Status legalisir alumni berhasil diperbarui.'));
        }

        return redirect()
            ->route('graduation-documents.index', ['tab' => 'legalizations'])
            ->with('success', __('Status legalisir alumni berhasil diperbarui.'));
    }

    public function myDocument(Request $request): JsonResponse|View
    {
        $student = Student::query()
            ->with(['user:id,name', 'classroom:id,name'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $student) {
            if ($request->expectsJson()) {
                return $this->successResponse(['document' => null, 'legalizations' => []], __('Profil siswa/alumni belum ditemukan.'));
            }

            return view('academic.graduation-documents.my', [
                'student' => null,
                'document' => null,
                'clearance' => null,
                'legalizations' => collect(),
                'documentTypes' => DocumentLegalizationRequest::DOCUMENT_TYPES,
            ]);
        }

        $document = GraduationDocument::query()
            ->with([
                'graduationDecision.batch.schoolYear:id,name',
                'graduationDecision.classroom:id,name',
                'schoolYear:id,name',
                'handedOverOfficer:id,name',
                'legalizationRequests.handler:id,name',
            ])
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        $clearance = null;
        if ($document) {
            $clearance = $this->documentService->computeClearanceSnapshot($student);
            $document->clearance_snapshot = $clearance;
        }

        if ($request->expectsJson()) {
            return $this->successResponse([
                'document' => $document,
                'legalizations' => $document?->legalizationRequests ?? [],
            ], __('Status dokumen kelulusan pribadi berhasil dimuat.'));
        }

        return view('academic.graduation-documents.my', [
            'student' => $student,
            'document' => $document,
            'clearance' => $clearance,
            'legalizations' => $document?->legalizationRequests ?? collect(),
            'documentTypes' => DocumentLegalizationRequest::DOCUMENT_TYPES,
        ]);
    }

    public function mySklPdf(Request $request): Response|JsonResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->first();
        if (! $student) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Profil siswa/alumni belum ditemukan.'), 404);
            }
            abort(404, __('Profil siswa/alumni belum ditemukan.'));
        }

        $document = GraduationDocument::query()->where('student_id', $student->id)->latest('id')->first();
        if (! $document) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Dokumen kelulusan Anda belum terdaftar.'), 404);
            }
            abort(404, __('Dokumen kelulusan Anda belum terdaftar.'));
        }

        $pdf = $this->documentService->renderSklPdf($document);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) ($document->skl_number ?? $document->uuid));

        return $pdf->download("SKL_{$safeCode}.pdf");
    }

    public function submitOwnLegalization(Request $request): JsonResponse|RedirectResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->first();
        if (! $student) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Profil siswa/alumni belum ditemukan.'), 404);
            }

            return redirect()
                ->route('student.graduation-documents.show')
                ->withErrors(['student' => __('Profil siswa/alumni belum ditemukan.')]);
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($created, __('Permohonan legalisir berhasil diajukan.'), 201);
        }

        return redirect()
            ->route('student.graduation-documents.show')
            ->with('success', __('Permohonan legalisir berhasil diajukan.'));
    }
}
