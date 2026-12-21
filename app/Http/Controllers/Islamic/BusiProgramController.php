<?php

namespace App\Http\Controllers\Islamic;

use App\Http\Controllers\Controller;
use App\Models\BusiDailyRecord;
use App\Models\BusiStudentException;
use App\Models\IslamicGraduationCertification;
use App\Models\MorningCharityCollection;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\Islamic\BusiProgramService;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class BusiProgramController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected BusiProgramService $busiService,
    ) {}

    public function verifySyahadahPublic(string $token): JsonResponse
    {
        $payload = $this->busiService->publicSyahadahVerification($token);
        if ($payload === null) {
            return $this->errorResponse(__('Token QR Syahadah Keislaman tidak ditemukan.'), 404);
        }

        return $this->successResponse($payload, __('Status verifikasi Syahadah Keislaman berhasil diambil.'));
    }

    public function index(Request $request): JsonResponse
    {
        $date = $request->filled('date')
            ? Carbon::parse((string) $request->query('date'))->toDateString()
            : now()->toDateString();

        $actor = $request->user();
        $records = BusiDailyRecord::query()
            ->with(['classroom:id,name', 'recorder:id,name', 'exceptions.student.user:id,name'])
            ->where('record_date', $date)
            ->orderBy('classroom_id')
            ->get();

        $charities = MorningCharityCollection::query()
            ->with(['classroom:id,name', 'collector:id,name', 'verifier:id,name', 'campaign:id,title'])
            ->where('collection_date', $date)
            ->latest('id')
            ->get();

        $certifications = IslamicGraduationCertification::query()
            ->with(['student.user:id,name', 'student.classroom:id,name', 'examiner:id,name', 'verifier:id,name'])
            ->when(SchoolYear::active()?->id, fn ($q, $sy) => $q->where('school_year_id', $sy))
            ->latest('id')
            ->limit(100)
            ->get();

        return $this->successResponse([
            'date' => $date,
            'summary' => $this->busiService->dailySummary($date),
            'records' => $records,
            'morning_charities' => $charities,
            'certifications' => $certifications,
            'canRecordBusi' => $this->busiService->canRecordBusi($actor),
            'canVerifyMorningCharity' => $this->busiService->canVerifyMorningCharity($actor),
            'canManageCertifications' => $this->busiService->canManageCertifications($actor),
        ], __('Dasbor program BUSI & Keislaman SULAONE berhasil diambil.'));
    }

    public function storeDaily(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'record_date' => ['nullable', 'date'],
            'activity_type' => ['required', Rule::in(BusiDailyRecord::ACTIVITY_TYPES)],
            'surah_name' => ['nullable', 'string', 'max:100'],
            'ayah_range' => ['nullable', 'string', 'max:60'],
            'total_students' => ['nullable', 'integer', 'min:0', 'max:200'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'exceptions' => ['nullable', 'array'],
            'exceptions.*.student_id' => ['required', 'integer', 'exists:students,id'],
            'exceptions.*.status' => ['required', Rule::in(BusiStudentException::STATUSES)],
            'exceptions.*.notes' => ['nullable', 'string', 'max:255'],
        ]);

        try {
            $record = $this->busiService->recordDailyActivity($request->user(), $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($record, __('Catatan BUSI harian berhasil disimpan.'), 201);
    }

    public function storeMorningCharity(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'classroom_id' => ['required', 'integer', 'exists:classrooms,id'],
            'collection_date' => ['nullable', 'date'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'charity_campaign_id' => ['nullable', 'integer', 'exists:charity_campaigns,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $item = $this->busiService->submitMorningCharity($request->user(), $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($item, __('Setoran Sedekah Pagi kolektif berhasil dicatat.'), 201);
    }

    public function verifyMorningCharity(Request $request, MorningCharityCollection $collection): JsonResponse
    {
        $validated = $request->validate([
            'charity_campaign_id' => ['nullable', 'integer', 'exists:charity_campaigns,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->busiService->verifyMorningCharity(
                $request->user(),
                $collection,
                isset($validated['charity_campaign_id']) ? (int) $validated['charity_campaign_id'] : null,
                $validated['notes'] ?? null,
            );
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Setoran Sedekah Pagi berhasil diverifikasi.'));
    }

    public function rejectMorningCharity(Request $request, MorningCharityCollection $collection): JsonResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->busiService->rejectMorningCharity($request->user(), $collection, $validated['reason']);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Setoran Sedekah Pagi ditolak.'));
    }

    public function morningCharityRecap(Request $request): JsonResponse
    {
        $year = (int) $request->query('year', (string) now()->year);
        $month = (int) $request->query('month', (string) now()->month);

        return $this->successResponse(
            $this->busiService->morningCharityRecap($year, $month),
            __('Rekap bulanan Sedekah Pagi kolektif berhasil diambil.'),
        );
    }

    public function storeCertification(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'student_id' => ['required', 'integer', 'exists:students,id'],
            'school_year_id' => ['nullable', 'integer', 'exists:school_years,id'],
            'tahfidz_juz_achieved' => ['nullable', 'numeric', 'min:0', 'max:30'],
            'btaq_predicate' => ['nullable', Rule::in(IslamicGraduationCertification::PREDICATES)],
            'ibadah_practice_predicate' => ['nullable', Rule::in(IslamicGraduationCertification::PREDICATES)],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $student = Student::findOrFail((int) $validated['student_id']);

        try {
            $cert = $this->busiService->upsertCertification($request->user(), $student, $validated);
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($cert, __('Penilaian Syahadah Keislaman berhasil disimpan.'), 201);
    }

    public function verifyCertification(Request $request, IslamicGraduationCertification $certification): JsonResponse
    {
        $validated = $request->validate([
            'certificate_number' => ['nullable', 'string', 'max:80'],
        ]);

        try {
            $updated = $this->busiService->verifyAndIssueCertification(
                $request->user(),
                $certification,
                $validated['certificate_number'] ?? null,
            );
        } catch (AuthorizationException $e) {
            return $this->errorResponse($e->getMessage(), 403);
        }

        return $this->successResponse($updated, __('Syahadah Kelulusan Keislaman resmi disahkan.'));
    }
}
