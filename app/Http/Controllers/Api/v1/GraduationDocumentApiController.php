<?php

namespace App\Http\Controllers\Api\v1;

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

class GraduationDocumentApiController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected GraduationDocumentService $documentService,
    ) {}

    // ─────────────────────────────────────────────────────────────────────
    // Public Non-PII QR Verification
    // ─────────────────────────────────────────────────────────────────────

    public function verifySklPublic(string $token): JsonResponse
    {
        $payload = $this->documentService->publicSklVerification($token);
        if ($payload === null) {
            return $this->errorResponse(__('Token QR Surat Keterangan Lulus (SKL) tidak ditemukan.'), 404);
        }

        return $this->successResponse($payload, __('Status verifikasi SKL berhasil diambil.'));
    }

    // ─────────────────────────────────────────────────────────────────────
    // Staff TU / Waka Kurikulum / Pimpinan — Register SKL, Ijazah & Kliring
    // ─────────────────────────────────────────────────────────────────────

    public function index(Request $request): JsonResponse
    {
        $actor = $request->user();
        if (! $this->documentService->canViewBoard($actor)) {
            return $this->errorResponse(__('Anda tidak berwenang mengakses register dokumen kelulusan.'), 403);
        }

        $validated = $request->validate([
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'handover_status' => ['nullable', Rule::in(GraduationDocument::HANDOVER_STATUSES)],
            'thumbprint_status' => ['nullable', Rule::in(GraduationDocument::THUMBPRINT_STATUSES)],
            'skl_issued' => ['nullable', 'boolean'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $schoolYear = $this->resolveSchoolYear($validated['school_year_id'] ?? null);

        $permissions = [
            'can_manage_documents' => $this->documentService->canManageDocuments($actor),
            'can_override_clearance' => $this->documentService->canOverrideClearance($actor),
        ];

        $availableBatches = GraduationBatch::query()
            ->with('schoolYear:id,name')
            ->whereIn('status', [GraduationBatch::STATUS_APPROVED, GraduationBatch::STATUS_EXECUTED])
            ->latest('graduation_year')
            ->latest('id')
            ->get()
            ->map(fn (GraduationBatch $b) => [
                'id' => $b->id,
                'uuid' => $b->uuid,
                'school_year_id' => $b->school_year_id,
                'school_year_name' => $b->schoolYear?->name,
                'graduation_year' => $b->graduation_year,
                'sk_number' => $b->sk_number,
                'graduation_date' => $b->graduation_date?->toDateString(),
                'status' => $b->status,
            ])
            ->values();

        $allQuery = GraduationDocument::query()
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
            ->orderByDesc('id');

        $allDocuments = $allQuery->get();

        $search = isset($validated['search']) ? mb_strtolower(trim((string) $validated['search'])) : '';
        $filtered = $allDocuments
            ->when(isset($validated['handover_status']), fn ($c) => $c->where('handover_status', $validated['handover_status']))
            ->when(isset($validated['thumbprint_status']), fn ($c) => $c->where('thumbprint_status', $validated['thumbprint_status']))
            ->when(array_key_exists('skl_issued', $validated), function ($c) use ($validated) {
                return $validated['skl_issued']
                    ? $c->whereNotNull('skl_issued_at')
                    : $c->whereNull('skl_issued_at');
            })
            ->when($search !== '', function ($c) use ($search) {
                return $c->filter(function (GraduationDocument $doc) use ($search): bool {
                    $haystack = mb_strtolower(implode(' ', array_filter([
                        $doc->student?->user?->name,
                        $doc->student?->nis,
                        $doc->student?->nisn,
                        $doc->skl_number,
                        $doc->ijazah_serial_number,
                        $doc->handed_over_to,
                    ])));

                    return str_contains($haystack, $search);
                });
            })
            ->values();

        $openLegalizations = DocumentLegalizationRequest::query()
            ->whereIn('status', [
                DocumentLegalizationRequest::STATUS_SUBMITTED,
                DocumentLegalizationRequest::STATUS_VERIFIED,
                DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP,
            ])
            ->when($schoolYear !== null, fn ($q) => $q->whereHas('graduationDocument', fn ($dq) => $dq->where('school_year_id', $schoolYear->id)))
            ->count();

        $summary = [
            'total_documents' => $allDocuments->count(),
            'skl_issued_count' => $allDocuments->whereNotNull('skl_issued_at')->count(),
            'ijazah_registered_count' => $allDocuments->whereNotNull('ijazah_serial_number')->count(),
            'thumbprint_completed_count' => $allDocuments->where('thumbprint_status', GraduationDocument::THUMBPRINT_COMPLETED)->count(),
            'handover_stored_count' => $allDocuments->where('handover_status', GraduationDocument::HANDOVER_STORED)->count(),
            'handover_ready_count' => $allDocuments->where('handover_status', GraduationDocument::HANDOVER_READY)->count(),
            'handover_completed_count' => $allDocuments->where('handover_status', GraduationDocument::HANDOVER_HANDED_OVER)->count(),
            'outstanding_clearance_count' => $allDocuments->filter(fn (GraduationDocument $d) => (bool) ($d->clearance_snapshot['requires_leadership_override'] ?? false))->count(),
            'open_legalizations_count' => $openLegalizations,
        ];

        return $this->successResponse([
            'school_year' => $schoolYear ? [
                'id' => $schoolYear->id,
                'name' => $schoolYear->name,
            ] : null,
            'permissions' => $permissions,
            'missing_official_fields' => array_values(School::missingOfficialFields()),
            'available_batches' => $availableBatches,
            'summary' => $summary,
            'documents' => $filtered->map(fn (GraduationDocument $d) => $this->formatDocument($d))->values(),
        ], __('Register dokumen kelulusan, SKL & Ijazah berhasil diambil.'));
    }

    public function sync(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'graduation_batch_id' => ['nullable', 'integer', 'exists:graduation_batches,id'],
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
        ]);

        $batch = null;
        if (isset($validated['graduation_batch_id'])) {
            $batch = GraduationBatch::findOrFail((int) $validated['graduation_batch_id']);
        } else {
            $schoolYear = $this->resolveSchoolYear($validated['school_year_id'] ?? null);
            if ($schoolYear) {
                $batch = GraduationBatch::query()
                    ->where('school_year_id', $schoolYear->id)
                    ->first();
            }
        }

        if (! $batch) {
            return $this->errorResponse(__('Batch kelulusan yang sudah disahkan tidak ditemukan untuk tahun ajaran ini.'), 422);
        }

        try {
            $synced = $this->documentService->syncFromApprovedBatch($batch, $request->user());
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse([
            'graduation_batch_id' => $batch->id,
            'synced_count' => $synced->count(),
            'documents' => $synced->map(fn (GraduationDocument $d) => $this->formatDocument($d->loadMissing([
                'graduationDecision.batch.schoolYear:id,name',
                'graduationDecision.classroom:id,name',
                'schoolYear:id,name',
                'student.user:id,name',
                'student.classroom:id,name',
            ])))->values(),
        ], __('Sinkronisasi dokumen kelulusan dari SK kelulusan berhasil dijalankan.'), 201);
    }

    public function show(Request $request, string $documentKey): JsonResponse
    {
        if (! $this->documentService->canViewBoard($request->user())) {
            return $this->errorResponse(__('Anda tidak berwenang melihat detail dokumen kelulusan ini.'), 403);
        }

        $document = $this->resolveDocument($documentKey);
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

        return $this->successResponse($this->formatDocument($document, true), __('Detail dokumen kelulusan berhasil diambil.'));
    }

    public function issueSkl(Request $request, string $documentKey): JsonResponse
    {
        $validated = $request->validate([
            'skl_number' => ['nullable', 'string', 'max:100'],
            'final_exam_average' => ['nullable', 'numeric', 'between:0,100'],
        ]);

        $document = $this->resolveDocument($documentKey);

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

        return $this->successResponse(
            $this->formatDocument($updated, true),
            __('Surat Keterangan Lulus (SKL) berhasil diterbitkan.'),
            201
        );
    }

    public function downloadSklPdf(Request $request, string $documentKey): Response|JsonResponse
    {
        if (! $this->documentService->canViewBoard($request->user())) {
            return $this->errorResponse(__('Anda tidak berwenang mengunduh PDF SKL ini.'), 403);
        }

        $document = $this->resolveDocument($documentKey);
        $pdf = $this->documentService->renderSklPdf($document);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) ($document->skl_number ?? $document->uuid));

        return $pdf->download("SKL_{$safeCode}.pdf");
    }

    public function refreshClearance(Request $request, string $documentKey): JsonResponse
    {
        $document = $this->resolveDocument($documentKey);

        try {
            $updated = $this->documentService->refreshClearanceSnapshot($document, $request->user());
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse(
            $this->formatDocument($updated->loadMissing([
                'graduationDecision.batch.schoolYear:id,name',
                'graduationDecision.classroom:id,name',
                'schoolYear:id,name',
                'student.user:id,name',
                'student.classroom:id,name',
            ]), true),
            __('Status kliring perpustakaan, sarpras & pengingat administrasi berhasil diperbarui.')
        );
    }

    public function recordIjazah(Request $request, string $documentKey): JsonResponse
    {
        $validated = $request->validate([
            'ijazah_serial_number' => ['required', 'string', 'max:100'],
            'ijazah_received_at' => ['nullable', 'date'],
            'final_exam_average' => ['nullable', 'numeric', 'between:0,100'],
            'handover_status' => ['nullable', Rule::in([GraduationDocument::HANDOVER_STORED, GraduationDocument::HANDOVER_READY])],
            'handover_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $document = $this->resolveDocument($documentKey);

        try {
            $updated = $this->documentService->recordIjazahSerial($document, $request->user(), $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse(
            $this->formatDocument($updated, true),
            __('Nomor seri blanko Ijazah berhasil dicatat.')
        );
    }

    public function recordThumbprint(Request $request, string $documentKey): JsonResponse
    {
        $validated = $request->validate([
            'thumbprint_status' => ['nullable', Rule::in(GraduationDocument::THUMBPRINT_STATUSES)],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $document = $this->resolveDocument($documentKey);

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

        return $this->successResponse(
            $this->formatDocument($updated->loadMissing([
                'graduationDecision.batch.schoolYear:id,name',
                'graduationDecision.classroom:id,name',
                'schoolYear:id,name',
                'student.user:id,name',
                'student.classroom:id,name',
                'thumbprintRecorder:id,name',
            ]), true),
            __('Status cap tiga jari Ijazah berhasil diperbarui.')
        );
    }

    public function recordHandover(Request $request, string $documentKey): JsonResponse
    {
        $validated = $request->validate([
            'handed_over_to' => ['required', 'string', 'max:150'],
            'handed_over_relation' => ['nullable', Rule::in(GraduationDocument::HANDOVER_RELATIONS)],
            'handover_override_reason' => ['nullable', 'string', 'max:1000'],
            'handover_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $document = $this->resolveDocument($documentKey);

        try {
            $updated = $this->documentService->recordHandover($document, $request->user(), $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse(
            $this->formatDocument($updated, true),
            __('Berita acara serah terima Ijazah berhasil dicatat.')
        );
    }

    public function exportRegister(Request $request): BinaryFileResponse|JsonResponse
    {
        if (! $this->documentService->canViewBoard($request->user())) {
            return $this->errorResponse(__('Anda tidak berwenang mengekspor register SKL & Ijazah.'), 403);
        }

        $schoolYear = $this->resolveSchoolYear($request->filled('school_year_id') ? (int) $request->query('school_year_id') : null);

        $documents = GraduationDocument::query()
            ->with([
                'graduationDecision.batch',
                'graduationDecision.classroom',
                'student.user:id,name',
                'student.classroom:id,name',
                'handedOverOfficer:id,name',
            ])
            ->when($schoolYear !== null, fn ($q) => $q->where('school_year_id', $schoolYear->id))
            ->orderBy('id')
            ->get();

        $suffix = preg_replace('/[^A-Za-z0-9\-]/', '_', (string) ($schoolYear?->name ?? now()->format('Y')));

        return Excel::download(
            new GraduationRegisterExport($documents, 'Register SKL Ijazah'),
            "Register_SKL_Ijazah_{$suffix}.xlsx"
        );
    }

    // ─────────────────────────────────────────────────────────────────────
    // Staff TU — Antrean Legalisir Alumni
    // ─────────────────────────────────────────────────────────────────────

    public function legalizationsIndex(Request $request): JsonResponse
    {
        $actor = $request->user();
        if (! $this->documentService->canViewBoard($actor)) {
            return $this->errorResponse(__('Anda tidak berwenang mengakses antrean legalisir alumni.'), 403);
        }

        $validated = $request->validate([
            'status' => ['nullable', Rule::in(DocumentLegalizationRequest::STATUSES)],
            'document_type' => ['nullable', Rule::in(DocumentLegalizationRequest::DOCUMENT_TYPES)],
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
        ]);

        $items = DocumentLegalizationRequest::query()
            ->with([
                'graduationDocument:id,uuid,school_year_id,skl_number,ijazah_serial_number',
                'student.user:id,name',
                'student.classroom:id,name',
                'requester:id,name',
                'handler:id,name',
            ])
            ->when(isset($validated['status']), fn ($q) => $q->where('status', $validated['status']))
            ->when(isset($validated['document_type']), fn ($q) => $q->where('document_type', $validated['document_type']))
            ->when(isset($validated['school_year_id']), fn ($q) => $q->whereHas('graduationDocument', fn ($dq) => $dq->where('school_year_id', (int) $validated['school_year_id'])))
            ->latest('id')
            ->limit(200)
            ->get();

        return $this->successResponse([
            'can_manage_documents' => $this->documentService->canManageDocuments($actor),
            'legalizations' => $items->map(fn (DocumentLegalizationRequest $r) => $this->formatLegalization($r))->values(),
        ], __('Daftar antrean legalisir alumni berhasil diambil.'));
    }

    public function updateLegalizationStatus(Request $request, string $legalizationKey): JsonResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(DocumentLegalizationRequest::STATUSES)],
            'notes' => ['nullable', 'string', 'max:1000'],
            'rejected_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $legalization = $this->resolveLegalization($legalizationKey);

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

        return $this->successResponse(
            $this->formatLegalization($updated),
            __('Status permohonan legalisir alumni berhasil diperbarui.')
        );
    }

    // ─────────────────────────────────────────────────────────────────────
    // Student & Alumni Self-Service
    // ─────────────────────────────────────────────────────────────────────

    public function myDocument(Request $request): JsonResponse
    {
        $student = $this->resolveOwnStudent($request);
        if (! $student) {
            return $this->successResponse([
                'student_id' => null,
                'document' => null,
                'legalizations' => [],
            ], __('Profil siswa/alumni belum tertaut dengan akun ini.'));
        }

        return $this->successResponse(
            $this->buildStudentDocumentPayload($student, 'api.v1.graduation-documents.my.skl-pdf'),
            __('Data dokumen kelulusan pribadi berhasil diambil.')
        );
    }

    public function mySklPdf(Request $request): Response|JsonResponse
    {
        $student = $this->resolveOwnStudent($request);
        if (! $student) {
            return $this->errorResponse(__('Profil siswa/alumni belum ditemukan.'), 404);
        }

        $document = GraduationDocument::query()
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        if (! $document) {
            return $this->errorResponse(__('Dokumen kelulusan Anda belum terdaftar.'), 404);
        }

        $pdf = $this->documentService->renderSklPdf($document);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) ($document->skl_number ?? $document->uuid));

        return $pdf->download("SKL_{$safeCode}.pdf");
    }

    public function submitMyLegalization(Request $request): JsonResponse
    {
        $student = $this->resolveOwnStudent($request);
        if (! $student) {
            return $this->errorResponse(__('Profil siswa/alumni tidak ditemukan untuk akun ini.'), 404);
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

        return $this->successResponse(
            $this->formatLegalization($created),
            __('Permohonan legalisir berhasil diajukan ke Tata Usaha.'),
            201
        );
    }

    // ─────────────────────────────────────────────────────────────────────
    // Parent Portal (Strict Anti-IDOR)
    // ─────────────────────────────────────────────────────────────────────

    public function parentDocuments(Request $request): JsonResponse
    {
        $children = Student::query()
            ->with(['user:id,name', 'classroom:id,name'])
            ->where('parent_id', $request->user()->id)
            ->orderBy('id')
            ->get();

        $items = $children->map(function (Student $child): array {
            $payload = $this->buildStudentDocumentPayload($child, null, route('api.v1.parent.child.skl-pdf', ['student' => $child->id]));

            return [
                'student_id' => $child->id,
                'student_name' => $child->user?->name ?? __('Siswa'),
                'nis' => $child->nis,
                'classroom_name' => $child->classroom?->name,
                'document' => $payload['document'],
                'legalizations' => $payload['legalizations'],
            ];
        })->values();

        return $this->successResponse($items, __('Status dokumen kelulusan anak berhasil diambil.'));
    }

    public function parentChildDocument(Request $request, string $student): JsonResponse
    {
        $studentModel = $this->resolveStudentRouteParam($student);
        if ((int) $studentModel->parent_id !== (int) $request->user()->id) {
            return $this->errorResponse(__('Anda tidak berhak melihat dokumen kelulusan siswa ini.'), 403);
        }

        return $this->successResponse(
            $this->buildStudentDocumentPayload($studentModel, null, route('api.v1.parent.child.skl-pdf', ['student' => $studentModel->id])),
            __('Status dokumen kelulusan anak berhasil diambil.')
        );
    }

    public function parentChildSklPdf(Request $request, string $student): Response|JsonResponse
    {
        $studentModel = $this->resolveStudentRouteParam($student);
        if ((int) $studentModel->parent_id !== (int) $request->user()->id) {
            return $this->errorResponse(__('Anda tidak berhak mengunduh SKL siswa ini.'), 403);
        }

        $document = GraduationDocument::query()
            ->where('student_id', $studentModel->id)
            ->latest('id')
            ->first();

        if (! $document) {
            return $this->errorResponse(__('Dokumen kelulusan anak belum terdaftar.'), 404);
        }

        $pdf = $this->documentService->renderSklPdf($document);
        $safeCode = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) ($document->skl_number ?? $document->uuid));

        return $pdf->download("SKL_{$safeCode}.pdf");
    }

    // ─────────────────────────────────────────────────────────────────────
    // Helpers & Formatters
    // ─────────────────────────────────────────────────────────────────────

    private function resolveStudentRouteParam(string $key): Student
    {
        return ctype_digit($key)
            ? Student::findOrFail((int) $key)
            : Student::query()->where('uuid', $key)->firstOrFail();
    }

    private function resolveSchoolYear(?int $schoolYearId): ?SchoolYear
    {
        if ($schoolYearId !== null) {
            return SchoolYear::find($schoolYearId);
        }

        return SchoolYear::active() ?? SchoolYear::query()->latest('id')->first();
    }

    private function resolveDocument(string $key): GraduationDocument
    {
        return ctype_digit($key)
            ? GraduationDocument::findOrFail((int) $key)
            : GraduationDocument::query()->where('uuid', $key)->firstOrFail();
    }

    private function resolveLegalization(string $key): DocumentLegalizationRequest
    {
        return ctype_digit($key)
            ? DocumentLegalizationRequest::findOrFail((int) $key)
            : DocumentLegalizationRequest::query()->where('uuid', $key)->firstOrFail();
    }

    private function resolveOwnStudent(Request $request): ?Student
    {
        return Student::query()
            ->with(['user:id,name', 'classroom:id,name'])
            ->where('user_id', $request->user()->id)
            ->first();
    }

    /**
     * @return array{student_id: int, document: ?array<string, mixed>, legalizations: list<array<string, mixed>>}
     */
    private function buildStudentDocumentPayload(Student $student, ?string $pdfRouteName = null, ?string $explicitPdfUrl = null): array
    {
        $document = GraduationDocument::query()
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
                'legalizationRequests.requester:id,name',
                'legalizationRequests.handler:id,name',
            ])
            ->where('student_id', $student->id)
            ->latest('id')
            ->first();

        if (! $document) {
            return [
                'student_id' => $student->id,
                'document' => null,
                'legalizations' => [],
            ];
        }

        // Compute live clearance so student/parent always sees accurate pending books/assets.
        $liveClearance = $this->documentService->computeClearanceSnapshot($student);
        $document->clearance_snapshot = $liveClearance;

        $formatted = $this->formatDocument($document, true);
        if ($document->skl_issued_at !== null) {
            $formatted['skl_pdf_url'] = $explicitPdfUrl ?? ($pdfRouteName ? route($pdfRouteName) : $formatted['skl_pdf_url']);
        }

        $legalizations = $document->legalizationRequests
            ->map(fn (DocumentLegalizationRequest $r) => $this->formatLegalization($r))
            ->values()
            ->all();

        return [
            'student_id' => $student->id,
            'document' => $formatted,
            'legalizations' => $legalizations,
        ];
    }

    /** @return array<string, mixed> */
    private function formatDocument(GraduationDocument $doc, bool $includeDetails = false): array
    {
        $clearance = is_array($doc->clearance_snapshot) ? $doc->clearance_snapshot : [
            'checked_at' => null,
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

        $batch = $doc->graduationDecision?->batch;

        $payload = [
            'id' => $doc->id,
            'uuid' => $doc->uuid,
            'graduation_decision_id' => $doc->graduation_decision_id,
            'school_year_id' => $doc->school_year_id,
            'school_year_name' => $doc->schoolYear?->name ?? $batch?->schoolYear?->name,
            'graduation_year' => $batch?->graduation_year,
            'sk_number' => $batch?->sk_number,
            'graduation_date' => $batch?->graduation_date?->toDateString(),
            'student_id' => $doc->student_id,
            'student_name' => $doc->student?->user?->name,
            'nis' => $doc->student?->nis,
            'nisn' => $doc->student?->nisn,
            'classroom_name' => $doc->graduationDecision?->classroom?->name ?? $doc->student?->classroom?->name,
            'skl_number' => $doc->skl_number,
            'skl_issued' => $doc->skl_issued_at !== null,
            'skl_issued_at' => $doc->skl_issued_at?->toIso8601String(),
            'skl_issued_by_name' => $doc->sklIssuer?->name,
            'skl_verify_url' => $doc->skl_verification_token ? route('skl.verify', ['token' => $doc->skl_verification_token]) : null,
            'skl_pdf_url' => $doc->skl_issued_at !== null ? route('api.v1.graduation-documents.skl-pdf', ['document' => $doc->uuid]) : null,
            'final_exam_average' => $doc->final_exam_average !== null ? (float) $doc->final_exam_average : null,
            'ijazah_serial_number' => $doc->ijazah_serial_number,
            'ijazah_received_at' => $doc->ijazah_received_at?->toDateString(),
            'thumbprint_status' => $doc->thumbprint_status,
            'thumbprint_status_label' => GraduationDocument::thumbprintLabel($doc->thumbprint_status),
            'thumbprint_at' => $doc->thumbprint_at?->toIso8601String(),
            'thumbprint_recorded_by_name' => $doc->thumbprintRecorder?->name,
            'clearance' => $clearance,
            'handover_status' => $doc->handover_status,
            'handover_status_label' => GraduationDocument::handoverLabel($doc->handover_status),
            'handed_over_at' => $doc->handed_over_at?->toIso8601String(),
            'handed_over_to' => $doc->handed_over_to,
            'handed_over_relation' => $doc->handed_over_relation,
            'handed_over_relation_label' => GraduationDocument::relationLabel($doc->handed_over_relation),
            'handed_over_by_name' => $doc->handedOverOfficer?->name,
            'handover_override_by_name' => $doc->handoverOverrideOfficer?->name,
            'handover_override_reason' => $doc->handover_override_reason,
            'handover_notes' => $doc->handover_notes,
            'open_legalizations_count' => (int) ($doc->open_legalizations_count ?? 0),
        ];

        if ($includeDetails) {
            $payload['transcript_subjects'] = is_array($doc->transcript_snapshot) ? $doc->transcript_snapshot : [];
            if ($doc->relationLoaded('legalizationRequests')) {
                $payload['legalizations'] = $doc->legalizationRequests
                    ->map(fn (DocumentLegalizationRequest $r) => $this->formatLegalization($r))
                    ->values()
                    ->all();
            }
        }

        return $payload;
    }

    /** @return array<string, mixed> */
    private function formatLegalization(DocumentLegalizationRequest $req): array
    {
        return [
            'id' => $req->id,
            'uuid' => $req->uuid,
            'graduation_document_id' => $req->graduation_document_id,
            'student_id' => $req->student_id,
            'student_name' => $req->student?->user?->name,
            'nis' => $req->student?->nis,
            'classroom_name' => $req->student?->classroom?->name,
            'skl_number' => $req->graduationDocument?->skl_number,
            'ijazah_serial_number' => $req->graduationDocument?->ijazah_serial_number,
            'document_type' => $req->document_type,
            'document_type_label' => DocumentLegalizationRequest::typeLabel($req->document_type),
            'copies_count' => (int) $req->copies_count,
            'purpose' => $req->purpose,
            'status' => $req->status,
            'status_label' => DocumentLegalizationRequest::statusLabel($req->status),
            'requested_by_name' => $req->requester?->name,
            'handled_by_name' => $req->handler?->name,
            'verified_at' => $req->verified_at?->toIso8601String(),
            'ready_at' => $req->ready_at?->toIso8601String(),
            'completed_at' => $req->completed_at?->toIso8601String(),
            'rejected_reason' => $req->rejected_reason,
            'notes' => $req->notes,
            'created_at' => $req->created_at?->toIso8601String(),
        ];
    }
}
