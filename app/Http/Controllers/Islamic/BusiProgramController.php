<?php

namespace App\Http\Controllers\Islamic;

use App\Http\Controllers\Controller;
use App\Models\BusiDailyRecord;
use App\Models\BusiStudentException;
use App\Models\CharityCampaign;
use App\Models\Classroom;
use App\Models\IslamicGraduationCertification;
use App\Models\MorningCharityCollection;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Services\Islamic\BusiProgramService;
use App\Traits\ApiResponseTrait;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BusiProgramController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected BusiProgramService $busiService,
    ) {}

    public function verifySyahadahPublic(Request $request, string $token): JsonResponse|View|Response
    {
        $payload = $this->busiService->publicSyahadahVerification($token);
        if ($payload === null) {
            if ($request->expectsJson()) {
                return $this->errorResponse(__('Token QR Syahadah Keislaman tidak ditemukan.'), 404);
            }

            return response()->view('islamic.syahadah.verify', [
                'payload' => null,
                'token' => $token,
            ], 404);
        }

        if ($request->expectsJson()) {
            return $this->successResponse($payload, __('Status verifikasi Syahadah Keislaman berhasil diambil.'));
        }

        return view('islamic.syahadah.verify', [
            'payload' => $payload,
            'token' => $token,
        ]);
    }

    public function index(Request $request): JsonResponse|View
    {
        $date = $request->filled('date')
            ? Carbon::parse((string) $request->query('date'))->toDateString()
            : now()->toDateString();

        $selectedActivity = $request->filled('activity_type') && in_array((string) $request->query('activity_type'), BusiDailyRecord::ACTIVITY_TYPES, true)
            ? (string) $request->query('activity_type')
            : null;

        $activeTab = in_array((string) $request->query('tab'), ['daily', 'charity', 'certification'], true)
            ? (string) $request->query('tab')
            : 'daily';

        $actor = $request->user();
        $activeSchoolYear = SchoolYear::active();

        $records = BusiDailyRecord::query()
            ->with(['classroom:id,name', 'recorder:id,name', 'exceptions.student.user:id,name'])
            ->where('record_date', $date)
            ->when($selectedActivity !== null, fn ($q) => $q->where('activity_type', $selectedActivity))
            ->orderBy('classroom_id')
            ->orderBy('activity_type')
            ->get();

        $charities = MorningCharityCollection::query()
            ->with(['classroom:id,name', 'collector:id,name', 'verifier:id,name', 'campaign:id,title'])
            ->where('collection_date', $date)
            ->latest('id')
            ->get();

        $certifications = IslamicGraduationCertification::query()
            ->with(['student.user:id,name', 'student.classroom:id,name', 'schoolYear:id,name', 'examiner:id,name', 'verifier:id,name'])
            ->when($activeSchoolYear?->id, fn ($q, $sy) => $q->where('school_year_id', $sy))
            ->latest('id')
            ->limit(100)
            ->get();

        $summary = $this->busiService->dailySummary($date);
        $canRecordBusi = $this->busiService->canRecordBusi($actor);
        $canVerifyMorningCharity = $this->busiService->canVerifyMorningCharity($actor);
        $canManageCertifications = $this->busiService->canManageCertifications($actor);
        $canExamineCertification = $this->busiService->canExamineCertification($actor);

        if ($request->expectsJson()) {
            return $this->successResponse([
                'date' => $date,
                'summary' => $summary,
                'records' => $records,
                'morning_charities' => $charities,
                'certifications' => $certifications,
                'canRecordBusi' => $canRecordBusi,
                'canVerifyMorningCharity' => $canVerifyMorningCharity,
                'canManageCertifications' => $canManageCertifications,
            ], __('Dasbor program BUSI & Keislaman SULAONE berhasil diambil.'));
        }

        $classrooms = Classroom::query()
            ->with(['students' => fn ($q) => $q->with('user:id,name')->orderBy('id')])
            ->orderBy('name')
            ->get(['id', 'name']);

        $classroomStudentsMap = $classrooms->mapWithKeys(function (Classroom $classroom) {
            return [
                (string) $classroom->id => $classroom->students->map(fn (Student $student) => [
                    'id' => $student->id,
                    'name' => $student->user?->name ?? __('Siswa').' #'.$student->id,
                    'nis' => $student->nis,
                ])->values()->all(),
            ];
        })->all();

        $campaigns = CharityCampaign::query()
            ->active()
            ->orderBy('title')
            ->get(['id', 'title', 'target_amount', 'collected_amount']);

        $students = Student::query()
            ->with(['user:id,name', 'classroom:id,name'])
            ->where(function ($q) {
                $q->whereNull('status')->orWhereIn('status', ['active', 'aktif']);
            })
            ->orderBy('id')
            ->get(['id', 'user_id', 'classroom_id', 'nis', 'status']);

        $schoolYears = SchoolYear::query()
            ->orderByDesc('start_date')
            ->get(['id', 'name', 'status']);

        return view('islamic.busi.index', [
            'date' => $date,
            'selectedActivity' => $selectedActivity,
            'activeTab' => $activeTab,
            'summary' => $summary,
            'records' => $records,
            'morningCharities' => $charities,
            'certifications' => $certifications,
            'canRecordBusi' => $canRecordBusi,
            'canVerifyMorningCharity' => $canVerifyMorningCharity,
            'canManageCertifications' => $canManageCertifications,
            'canExamineCertification' => $canExamineCertification,
            'classrooms' => $classrooms,
            'classroomStudentsMap' => $classroomStudentsMap,
            'campaigns' => $campaigns,
            'students' => $students,
            'schoolYears' => $schoolYears,
            'activeSchoolYear' => $activeSchoolYear,
        ]);
    }

    public function storeDaily(Request $request): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($record, __('Catatan BUSI harian berhasil disimpan.'), 201);
        }

        return redirect()
            ->route('busi.index', ['date' => $record->record_date, 'tab' => 'daily'])
            ->with('success', __('Catatan BUSI harian berhasil disimpan.'));
    }

    public function storeMorningCharity(Request $request): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($item, __('Setoran Sedekah Pagi kolektif berhasil dicatat.'), 201);
        }

        return redirect()
            ->route('busi.index', ['date' => $item->collection_date, 'tab' => 'charity'])
            ->with('success', __('Setoran Sedekah Pagi kolektif berhasil dicatat.'));
    }

    public function verifyMorningCharity(Request $request, MorningCharityCollection $collection): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Setoran Sedekah Pagi berhasil diverifikasi.'));
        }

        return redirect()
            ->route('busi.index', ['date' => $updated->collection_date, 'tab' => 'charity'])
            ->with('success', __('Setoran Sedekah Pagi berhasil diverifikasi.'));
    }

    public function rejectMorningCharity(Request $request, MorningCharityCollection $collection): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $updated = $this->busiService->rejectMorningCharity($request->user(), $collection, $validated['reason']);
        } catch (AuthorizationException $e) {
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Setoran Sedekah Pagi ditolak.'));
        }

        return redirect()
            ->route('busi.index', ['date' => $updated->collection_date, 'tab' => 'charity'])
            ->with('success', __('Setoran Sedekah Pagi ditolak.'));
    }

    public function morningCharityRecap(Request $request): JsonResponse|View
    {
        $year = (int) $request->query('year', (string) now()->year);
        $month = (int) $request->query('month', (string) now()->month);
        $recap = $this->busiService->morningCharityRecap($year, $month);

        if ($request->expectsJson()) {
            return $this->successResponse(
                $recap,
                __('Rekap bulanan Sedekah Pagi kolektif berhasil diambil.'),
            );
        }

        return view('islamic.busi.recap', [
            'recap' => $recap,
            'year' => $year,
            'month' => $month,
        ]);
    }

    public function storeCertification(Request $request): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($cert, __('Penilaian Syahadah Keislaman berhasil disimpan.'), 201);
        }

        return redirect()
            ->route('busi.index', ['tab' => 'certification'])
            ->with('success', __('Penilaian Syahadah Keislaman berhasil disimpan.'));
    }

    public function verifyCertification(Request $request, IslamicGraduationCertification $certification): JsonResponse|RedirectResponse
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
            if ($request->expectsJson()) {
                return $this->errorResponse($e->getMessage(), 403);
            }
            abort(403, $e->getMessage());
        }

        if ($request->expectsJson()) {
            return $this->successResponse($updated, __('Syahadah Kelulusan Keislaman resmi disahkan.'));
        }

        return redirect()
            ->route('busi.index', ['tab' => 'certification'])
            ->with('success', __('Syahadah Kelulusan Keislaman resmi disahkan.'));
    }
}
