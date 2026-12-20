<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentGatePass;
use App\Services\Operations\StudentGatePassService;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class StudentGatePassController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected StudentGatePassService $gatePassService,
    ) {}

    /**
     * Public non-PII QR verification endpoint for gate passes.
     */
    public function verifyPublic(string $token): JsonResponse
    {
        $payload = $this->gatePassService->publicVerificationPayload($token);
        if ($payload === null) {
            return $this->errorResponse(__('Token QR gate pass tidak ditemukan.'), 404);
        }

        return $this->successResponse($payload, __('Status verifikasi gate pass berhasil diambil.'));
    }

    public function index(Request $request): JsonResponse
    {
        $date = $request->filled('date')
            ? Carbon::parse((string) $request->query('date'))->toDateString()
            : now()->toDateString();

        $passes = StudentGatePass::query()
            ->with(['student.user:id,name', 'classroom:id,name', 'requester:id,name', 'approver:id,name', 'gateExitVerifier:id,name', 'gateReturnVerifier:id,name'])
            ->where('pass_date', $date)
            ->latest('id')
            ->paginate(30);

        return $this->successResponse($passes, __('Daftar gate pass siswa berhasil diambil.'));
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'pass_date' => ['nullable', 'date'],
            'pass_type' => ['required', Rule::in(StudentGatePass::SESSION_EXCUSE_TYPES)],
            'reason' => ['required', 'string', 'max:1000'],
            'destination' => ['nullable', 'string', 'max:255'],
            'pickup_person_name' => ['nullable', 'string', 'max:120'],
            'pickup_person_relation' => ['nullable', 'string', 'max:60'],
            'uks_visit_id' => ['nullable', 'integer', 'exists:uks_visits,id'],
            'valid_from' => ['nullable', 'date'],
            'expected_return_at' => ['nullable', 'date'],
            'auto_approve' => ['nullable', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = Student::findOrFail((int) $validated['student_id']);

        try {
            $pass = $this->gatePassService->createPass($request->user(), $student, $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($pass, __('Gate pass siswa berhasil dibuat.'), 201);
    }

    public function approve(Request $request, StudentGatePass $pass): JsonResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->gatePassService->approve($request->user(), $pass, $validated['notes'] ?? null);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Gate pass disetujui.'));
    }

    public function reject(Request $request, StudentGatePass $pass): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->gatePassService->reject($request->user(), $pass, $validated['reason']);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Gate pass ditolak.'));
    }

    public function verifyExit(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qr_token' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->gatePassService->verifyGateExit($request->user(), $validated['qr_token'], $validated['notes'] ?? null);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Keluar gerbang terverifikasi.'));
    }

    public function verifyReturn(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'qr_token' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->gatePassService->verifyGateReturn($request->user(), $validated['qr_token'], $validated['notes'] ?? null);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Kembali ke sekolah terverifikasi.'));
    }

    public function storeTardy(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'pass_date' => ['nullable', 'date'],
            'arrived_at' => ['nullable', 'date'],
            'late_minutes' => ['required', 'integer', 'min:1', 'max:360'],
            'reason' => ['nullable', 'string', 'max:500'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $student = Student::findOrFail((int) $validated['student_id']);

        try {
            $result = $this->gatePassService->recordMorningTardy($request->user(), $student, $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($result, __('Keterlambatan gerbang pagi berhasil dicatat.'), 201);
    }
}
