<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Student;
use App\Models\StudentGatePass;
use App\Services\Operations\StudentGatePassService;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class StudentGatePassController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected StudentGatePassService $gatePassService,
    ) {}

    /**
     * Public non-PII QR verification endpoint for gate passes.
     */
    public function verifyPublic(Request $request, string $token): JsonResponse|View|Response
    {
        $payload = $this->gatePassService->publicVerificationPayload($token);
        if ($payload === null) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Token QR gate pass tidak ditemukan.'), 404);
            }

            return response()->view('operations.gate-pass.verify', [
                'payload' => null,
                'token' => $token,
            ], 404);
        }

        if ($request->expectsJson()) {
            return $this->successResponse($payload, __('Status verifikasi gate pass berhasil diambil.'));
        }

        return view('operations.gate-pass.verify', [
            'payload' => $payload,
            'token' => $token,
        ]);
    }

    public function index(Request $request): JsonResponse|View
    {
        $date = $request->filled('date')
            ? Carbon::parse((string) $request->query('date'))->toDateString()
            : now()->toDateString();

        $selectedStatus = $request->filled('status') ? trim((string) $request->query('status')) : null;
        $selectedType = $request->filled('pass_type') ? trim((string) $request->query('pass_type')) : null;

        $passes = StudentGatePass::query()
            ->with(['student.user:id,name', 'classroom:id,name', 'requester:id,name', 'approver:id,name', 'gateExitVerifier:id,name', 'gateReturnVerifier:id,name'])
            ->where('pass_date', $date)
            ->when($selectedStatus && in_array($selectedStatus, StudentGatePass::STATUSES, true), fn ($q) => $q->where('status', $selectedStatus))
            ->when($selectedType && in_array($selectedType, StudentGatePass::TYPES, true), fn ($q) => $q->where('pass_type', $selectedType))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        if ($request->expectsJson()) {
            return $this->successResponse($passes, __('Daftar gate pass siswa berhasil diambil.'));
        }

        $actor = $request->user();
        $dateCarbon = Carbon::parse($date);

        $morningTardies = StudentGatePass::query()
            ->with(['student.user:id,name', 'classroom:id,name', 'disciplineLog'])
            ->where('pass_date', $date)
            ->where('pass_type', StudentGatePass::TYPE_KETERLAMBATAN_MASUK)
            ->latest('id')
            ->get();

        $students = Student::query()
            ->with(['user:id,name', 'classroom:id,name'])
            ->where(function ($q) {
                $q->whereNull('status')->orWhere('status', 'active');
            })
            ->orderBy('id')
            ->get(['id', 'user_id', 'classroom_id', 'nis', 'status']);

        $dailyExcuseBase = StudentGatePass::query()
            ->where('pass_date', $date)
            ->whereIn('pass_type', StudentGatePass::SESSION_EXCUSE_TYPES);

        $summary = [
            'requested' => (clone $dailyExcuseBase)->where('status', StudentGatePass::STATUS_REQUESTED)->count(),
            'approved' => (clone $dailyExcuseBase)->where('status', StudentGatePass::STATUS_APPROVED)->count(),
            'checked_out' => (clone $dailyExcuseBase)->where('status', StudentGatePass::STATUS_CHECKED_OUT)->count(),
            'returned' => (clone $dailyExcuseBase)->where('status', StudentGatePass::STATUS_RETURNED)->count(),
            'tardy' => $morningTardies->count(),
        ];

        return view('operations.gate-pass.index', [
            'passes' => $passes,
            'morningTardies' => $morningTardies,
            'students' => $students,
            'selectedDate' => $date,
            'selectedStatus' => $selectedStatus,
            'selectedType' => $selectedType,
            'summary' => $summary,
            'canRequestPass' => $this->gatePassService->canRequestPass($actor),
            'canManageDuty' => $this->gatePassService->canApprovePass($actor, $dateCarbon),
            'canVerifyGate' => $this->gatePassService->canVerifyAtGate($actor, $dateCarbon),
        ]);
    }

    public function store(Request $request): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($pass, __('Gate pass siswa berhasil dibuat.'), 201);
        }

        return back()->with('success', __('Gate pass siswa berhasil dibuat.'));
    }

    public function approve(Request $request, StudentGatePass $pass): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->gatePassService->approve($request->user(), $pass, $validated['notes'] ?? null);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Gate pass disetujui.'));
        }

        return back()->with('success', __('Gate pass disetujui.'));
    }

    public function reject(Request $request, StudentGatePass $pass): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->gatePassService->reject($request->user(), $pass, $validated['reason']);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Gate pass ditolak.'));
        }

        return back()->with('success', __('Gate pass ditolak.'));
    }

    public function verifyExit(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'qr_token' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->gatePassService->verifyGateExit($request->user(), $validated['qr_token'], $validated['notes'] ?? null);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Keluar gerbang terverifikasi.'));
        }

        return back()->with('success', __('Keluar gerbang terverifikasi.'));
    }

    public function verifyReturn(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'qr_token' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->gatePassService->verifyGateReturn($request->user(), $validated['qr_token'], $validated['notes'] ?? null);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Kembali ke sekolah terverifikasi.'));
        }

        return back()->with('success', __('Kembali ke sekolah terverifikasi.'));
    }

    public function storeTardy(Request $request): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }

            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($result, __('Keterlambatan gerbang pagi berhasil dicatat.'), 201);
        }

        $redirect = back()->with('success', __('Keterlambatan gerbang pagi berhasil dicatat.'));
        if ($result['threshold_reached']) {
            $redirect->with('tardy_alert', [
                'student_name' => $student->user?->name ?? __('Siswa'),
                'monthly_tardy_count' => $result['monthly_tardy_count'],
                'monthly_threshold' => $result['monthly_threshold'],
                'discipline_log_created' => $result['discipline_log_created'],
            ]);
        }

        return $redirect;
    }
}
