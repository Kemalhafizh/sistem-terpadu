<?php

namespace App\Http\Controllers;

use App\Models\AcademicEvent;
use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Attendance;
use App\Models\Billing;
use App\Models\Classroom;
use App\Models\ClassSession;
use App\Models\ElearningAssignment;
use App\Models\ElearningSubmission;
use App\Models\Grade;
use App\Models\GraduationDocument;
use App\Models\IslamicGraduationCertification;
use App\Models\LibraryLoan;
use App\Models\MentorMentoringLog;
use App\Models\MentorTeacherAssignment;
use App\Models\MutabaahItem;
use App\Models\MutabaahLog;
use App\Models\ParentMessage;
use App\Models\Payment;
use App\Models\Registration;
use App\Models\Schedule;
use App\Models\SchoolYear;
use App\Models\SnbpEligibilityBatch;
use App\Models\SnbpEligibilityRanking;
use App\Models\Student;
use App\Models\StudentUniversityPlan;
use App\Models\Subject;
use App\Models\TahfidzLog;
use App\Models\TeachingJournal;
use App\Models\User;
use App\Models\WorkflowRequest;
use App\Services\Dashboard\FinancialScoreboardService;
use App\Support\Access\RouteAccess;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

class DashboardController extends Controller
{
    /**
     * Handle the incoming request.
     */
    public function __invoke(Request $request)
    {
        /** @var User $user */
        $user = Auth::user();

        $cacheKey = 'dashboard_stats_general_'.$user->id;
        $stats = Cache::get($cacheKey);

        if ($stats === null || $stats instanceof \__PHP_Incomplete_Class || ! is_array($stats)) {
            $stats = [
                'total_students' => Student::count(),
                'total_teachers' => User::where('role', 'guru')->count(),
                'total_classes' => Classroom::count(),
                'total_subjects' => Subject::count(),
                'active_year_id' => AcademicYear::where('is_active', true)->value('id'),
            ];
            Cache::put($cacheKey, $stats, 60 * 15);
        }

        $data = $stats;
        $data['active_year'] = AcademicYear::find($stats['active_year_id']);

        $data['announcements'] = $this->getAnnouncements($user);

        // Specific data for roles
        $data = array_merge($data, $this->getRoleSpecificData($user));

        // Load dashboard layout configuration
        $data['dashboard_layout'] = $user->dashboard_layout ?? $user->getDefaultDashboardLayout();

        return view('dashboard', $data);
    }

    private function getAnnouncements(User $user)
    {
        return Announcement::visibleTo($user)->with('creator')->take(5)->get();
    }

    private function getRoleSpecificData(User $user)
    {
        // One dashboard per role, read from every spelling of it (User::dashboardRole()).
        $data = match ($user->dashboardRole()) {
            'leadership' => $this->getAdminStats($user),
            'teacher' => $this->getTeacherData($user),
            'student' => $this->getStudentData($user),
            'parent' => $this->getParentData($user),
            default => [],
        };

        // Cash position, monthly spending and runway from recorded transactions, for
        // whoever may open the treasury position (119.2: the useful part of Dashboard/*).
        if ($user->dashboardRole() === 'leadership' && RouteAccess::allowsRoute($user, 'treasury.position.dashboard')) {
            $data['financialHealth'] = app(FinancialScoreboardService::class)->computeFinancialHealth();
        }

        if ($user->role === 'waka_kurikulum') {
            $data['recent_subjects'] = Subject::latest()->take(5)->get();
        }
        if ($user->role === 'waka_kesiswaan') {
            $data['recent_students'] = Student::with(['user', 'classroom'])->latest()->take(5)->get();
        }

        return $data;
    }

    private function getAdminStats(User $user)
    {
        $cacheKey = 'admin_dashboard_stats_v3_'.$user->id;
        $stats = Cache::get($cacheKey);

        if ($stats === null || $stats instanceof \__PHP_Incomplete_Class || ! is_array($stats)) {
            // Data SPMB
            $spmb_stats = Registration::selectRaw('status, count(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');

            // Data Keuangan (Tren 7 Hari)
            $payment_trend = Payment::where('payment_date', '>=', now()->subDays(7)->format('Y-m-d'))
                ->selectRaw('payment_date as date, sum(amount_paid) as total')
                ->groupBy('payment_date')
                ->orderBy('payment_date')
                ->get();

            // 5 Pembayaran Terakhir
            $recent_payments = Payment::with(['billing.student.user', 'billing.category'])
                ->latest()
                ->take(5)
                ->get();

            // --- 1. Kehadiran Hari Ini ---
            $latestAttendanceDate = Attendance::latest('date')->value('date') ?? today()->format('Y-m-d');
            $totalStudentsWithAttendance = Attendance::where('date', $latestAttendanceDate)->distinct('student_id')->count('student_id');
            $presentStudentsCount = Attendance::where('date', $latestAttendanceDate)->where('status', 'H')->count();
            // No attendance taken yet is "no data" (null), not a 0% attendance rate.
            $todayAttendanceRate = $totalStudentsWithAttendance > 0 ? round(($presentStudentsCount / $totalStudentsWithAttendance) * 100, 1) : null;
            $todayAttendanceDateFormatted = Carbon::parse($latestAttendanceDate)->translatedFormat('d F Y');

            // --- 2. Status Keuangan Bulan Ini ---
            $indonesianMonths = [
                1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
                7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
            ];
            // The current month, else the latest month that has bills; with no bills at all there is no month to show.
            $currentMonthName = $indonesianMonths[now()->month];
            if (! Billing::where('month', $currentMonthName)->exists()) {
                $currentMonthName = Billing::latest('id')->value('month');
            }
            $totalBillings = $currentMonthName ? (float) Billing::where('month', $currentMonthName)->sum('amount') : null;
            $totalRemaining = $currentMonthName ? (float) Billing::where('month', $currentMonthName)->sum('remaining_balance') : null;
            $totalPaid = $currentMonthName ? $totalBillings - $totalRemaining : null;
            $collectionRate = $totalBillings > 0 ? round(($totalPaid / $totalBillings) * 100, 1) : null;

            // --- 3. Jurnal Mengajar Hari Ini ---
            $latestJournalDate = TeachingJournal::latest('teaching_date')->value('teaching_date') ?? today()->format('Y-m-d');
            $totalTeachers = User::where('role', 'guru')->count();
            $journalFilledCount = TeachingJournal::whereDate('teaching_date', $latestJournalDate)->distinct('user_id')->count('user_id');
            $journalFilledRate = $totalTeachers > 0 ? round(($journalFilledCount / $totalTeachers) * 100, 1) : null;

            $filledTeacherIds = TeachingJournal::whereDate('teaching_date', $latestJournalDate)->pluck('user_id');
            $unfilledTeachers = User::where('role', 'guru')->whereNotIn('id', $filledTeacherIds)->take(5)->get(['id', 'name'])->toArray();
            $journalDateFormatted = Carbon::parse($latestJournalDate)->translatedFormat('d F Y');

            // --- 4. Rata-rata Nilai Semester ---
            $subjectsForGrades = Subject::take(6)->get();
            $averageGrades = [];
            foreach ($subjectsForGrades as $subj) {
                $avgX = Grade::where('subject_id', $subj->id)
                    ->whereHas('student.classroom', function ($q) {
                        $q->where('grade_level', 'X');
                    })->avg('score') ?? 0;

                $avgXI = Grade::where('subject_id', $subj->id)
                    ->whereHas('student.classroom', function ($q) {
                        $q->where('grade_level', 'XI');
                    })->avg('score') ?? 0;

                $avgXII = Grade::where('subject_id', $subj->id)
                    ->whereHas('student.classroom', function ($q) {
                        $q->where('grade_level', 'XII');
                    })->avg('score') ?? 0;

                $averageGrades[] = [
                    'subject' => $subj->name,
                    'X' => round($avgX, 1),
                    'XI' => round($avgXI, 1),
                    'XII' => round($avgXII, 1),
                ];
            }

            // --- 6. Approval Pending ---
            $pendingApprovalsCount = WorkflowRequest::awaitingDecisionBy($user)->count();

            // --- 8. Rekap Mutaba'ah Minggu Ini ---
            $totalActiveItems = MutabaahItem::where('is_active', true)->count();
            $studentsCount = Student::count();
            $startOfWeek = now()->startOfWeek()->format('Y-m-d');
            $endOfWeek = now()->endOfWeek()->format('Y-m-d');
            $logsCount = MutabaahLog::whereBetween('date', [$startOfWeek, $endOfWeek])
                ->where('is_completed', true)
                ->count();
            $totalPossibleLogs = $totalActiveItems * $studentsCount * 7;
            // With no active items or no students there is no score (null), not a made-up one.
            $mutabaahAverageScore = $totalPossibleLogs > 0 ? round(($logsCount / $totalPossibleLogs) * 100, 1) : null;

            $gradeACount = 0;
            $students = Student::all();
            foreach ($students as $stud) {
                $studLogsCount = MutabaahLog::where('student_id', $stud->id)
                    ->whereBetween('date', [$startOfWeek, $endOfWeek])
                    ->where('is_completed', true)
                    ->count();
                $possibleStudLogs = $totalActiveItems * 7;
                $studScore = $possibleStudLogs > 0 ? ($studLogsCount / $possibleStudLogs) * 100 : 0;
                if ($studScore >= 80) {
                    $gradeACount++;
                }
            }
            $mutabaahGradeAPercent = $totalPossibleLogs > 0 ? round(($gradeACount / $studentsCount) * 100, 1) : null;

            $stats = [
                'spmb_stats' => $spmb_stats->toArray(),
                'pending_registrations' => $spmb_stats['pending'] ?? 0,
                'spmb_trend' => Registration::selectRaw('DATE(created_at) as date, count(*) as total')
                    ->where('created_at', '>=', now()->subDays(7))
                    ->groupBy('date')
                    ->orderBy('date')
                    ->get()
                    ->toArray(),
                'payment_trend' => $payment_trend->toArray(),
                'dashboard_recent_payments' => $recent_payments->toArray(),

                // NEW stats fields
                'todayAttendanceRate' => $todayAttendanceRate,
                'todayAttendanceDateFormatted' => $todayAttendanceDateFormatted,
                'currentMonthName' => $currentMonthName,
                'totalBillings' => $totalBillings,
                'totalRemaining' => $totalRemaining,
                'totalPaid' => $totalPaid,
                'collectionRate' => $collectionRate,
                'journalFilledCount' => $journalFilledCount,
                'totalTeachers' => $totalTeachers,
                'journalFilledRate' => $journalFilledRate,
                'unfilledTeachers' => $unfilledTeachers,
                'journalDateFormatted' => $journalDateFormatted,
                'averageGrades' => $averageGrades,
                'pendingApprovalsCount' => $pendingApprovalsCount,
                'mutabaahAverageScore' => $mutabaahAverageScore,
                'mutabaahGradeAPercent' => $mutabaahGradeAPercent,
            ];
            Cache::put($cacheKey, $stats, 60 * 15);
        }

        // Reconstruct collections and generic objects for the view
        $stats['spmb_stats'] = collect($stats['spmb_stats'] ?? []);
        $stats['payment_trend'] = collect($stats['payment_trend'] ?? [])->map(fn ($item) => (object) $item);
        $stats['spmb_trend'] = collect($stats['spmb_trend'] ?? [])->map(fn ($item) => (object) $item);
        $stats['dashboard_recent_payments'] = collect($stats['dashboard_recent_payments'] ?? [])->map(function ($item) {
            $obj = json_decode(json_encode($item));
            if (isset($obj->created_at)) {
                $obj->created_at = Carbon::parse($obj->created_at);
            }

            return $obj;
        });

        // Reconstruct collections

        return $stats;
    }

    private function getTeacherData(User $user)
    {
        $dayNamesIndonesian = [
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
        ];
        $todayDayName = $dayNamesIndonesian[now()->dayOfWeek] ?? 'Senin';
        $isWeekend = in_array(now()->dayOfWeek, [0, 6]);
        if ($isWeekend) {
            $todayDayName = 'Senin';
        }

        $teacherSchedulesToday = Schedule::where('teacher_id', $user->id)
            ->where('day', $todayDayName)
            ->with(['classroom', 'subject'])
            ->orderBy('session_start')
            ->get();

        // 1. Jadwal hari ini
        $schedules = $teacherSchedulesToday;
        $invalSessionsToday = ClassSession::query()
            ->where('substitute_teacher_id', $user->id)
            ->where('session_date', now()->toDateString())
            ->where('status', '!=', ClassSession::STATUS_CANCELLED)
            ->with(['classroom:id,name', 'subject:id,name', 'teacher:id,name', 'schedule:id,session_start,session_end'])
            ->orderBy('jam_ke')
            ->get();

        // 2. Absensi belum diinput
        $pendingAttendanceAlerts = [];
        foreach ($teacherSchedulesToday as $sched) {
            $attendanceExists = Attendance::where('classroom_id', $sched->classroom_id)
                ->where('date', today()->format('Y-m-d'))
                ->exists();
            if (! $attendanceExists) {
                $pendingAttendanceAlerts[] = [
                    'classroom_id' => $sched->classroom_id,
                    'classroom_name' => $sched->classroom?->name ?? 'Kelas',
                    'subject_name' => $sched->subject?->name ?? 'Mapel',
                ];
            }
        }
        $pendingAttendanceAlerts = collect($pendingAttendanceAlerts)->unique('classroom_id')->values()->all();

        // 3. Jurnal hari ini
        $journalTodayFilled = TeachingJournal::where('user_id', $user->id)
            ->whereDate('teaching_date', today())
            ->exists();

        // 4. Tugas belum dinilai
        $ungradedSubmissionsCount = ElearningSubmission::where('status', 'submitted')
            ->whereNull('score')
            ->whereHas('assignment.elearningClass', function ($q) use ($user) {
                $q->where('teacher_id', $user->id);
            })->count();

        // 5. Progress Tahfidz (setoran logs by this teacher in the last 7 days)
        $tahfidzLogsCount = TahfidzLog::where('teacher_id', $user->id)
            ->where('date', '>=', now()->subDays(7)->format('Y-m-d'))
            ->count();

        $tahfidzTrend = TahfidzLog::where('teacher_id', $user->id)
            ->where('date', '>=', now()->subDays(7)->format('Y-m-d'))
            ->selectRaw('date, count(*) as total')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // 6. Recent notifications
        $recentNotifications = [];

        $pendingApprovals = WorkflowRequest::awaitingDecisionBy($user)
            ->with(['requester', 'definition'])
            ->latest()
            ->take(5)
            ->get();

        foreach ($pendingApprovals as $pa) {
            $recentNotifications[] = (object) [
                'type' => 'workflow',
                'title' => 'Persetujuan: '.$pa->definition->name,
                'desc' => 'Diajukan oleh '.$pa->requester->name,
                'time' => $pa->created_at->diffForHumans(),
            ];
        }

        return [
            'isTahfidz' => $user->subjects()->whereIn('name', ['Tahfidz', 'PAI', 'Al-Quran Hadits'])->exists() || $user->role === 'guru',
            'isBK' => $user->subjects()->whereIn('name', ['BK', 'Bimbingan Konseling'])->exists(),
            'isWaliKelas' => $user->classrooms()->exists(),
            'my_classrooms' => $user->classrooms()->withCount('students')->get(),

            // NEW fields
            'schedules' => $schedules,
            'invalSessionsToday' => $invalSessionsToday,
            'todayDayName' => $todayDayName,
            'isWeekend' => $isWeekend,
            'pendingAttendanceAlerts' => $pendingAttendanceAlerts,
            'journalTodayFilled' => $journalTodayFilled,
            'ungradedSubmissionsCount' => $ungradedSubmissionsCount,
            'tahfidzLogsCount' => $tahfidzLogsCount,
            'tahfidzTrend' => $tahfidzTrend,
            'recentNotifications' => collect($recentNotifications)->take(5),
        ];
    }

    private function getStudentData(User $user)
    {
        $studentProfile = Student::where('user_id', $user->id)
            ->with(['pointLogs' => fn ($q) => $q->latest()->take(3), 'pointLogs.creator'])
            ->first();

        $billingStats = Billing::where('student_id', $studentProfile?->id)
            ->where('status', '!=', 'paid')
            ->selectRaw('count(*) as count, sum(remaining_balance) as total')
            ->first();

        // 1. Pelajaran hari ini
        $dayNamesIndonesian = [
            0 => 'Minggu', 1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu',
        ];
        $todayDayName = $dayNamesIndonesian[now()->dayOfWeek] ?? 'Senin';
        $isWeekend = in_array(now()->dayOfWeek, [0, 6]);
        if ($isWeekend) {
            $todayDayName = 'Senin';
        }

        $studentSchedulesToday = [];
        if ($studentProfile) {
            $studentSchedulesToday = Schedule::where('classroom_id', $studentProfile->classroom_id)
                ->where('day', $todayDayName)
                ->with(['subject', 'teacher'])
                ->orderBy('session_start')
                ->get();
        }

        // 2. Tugas Pending
        $unsubmittedAssignments = [];
        if ($studentProfile) {
            $unsubmittedAssignments = ElearningAssignment::where('due_at', '>', now())
                ->whereHas('elearningClass', function ($q) use ($studentProfile) {
                    $q->where('classroom_id', $studentProfile->classroom_id);
                })
                ->whereDoesntHave('submissions', function ($q) use ($studentProfile) {
                    $q->where('student_id', $studentProfile->id);
                })
                ->orderBy('due_at')
                ->take(5)
                ->get();
        }

        // 4. Nilai Terbaru
        $recentScores = [];
        if ($studentProfile) {
            $recentScores = Grade::where('student_id', $studentProfile->id)
                ->with('subject')
                ->latest()
                ->take(5)
                ->get();
        }

        // 5. Mutaba'ah Hari Ini
        $mutabaahItems = MutabaahItem::where('is_active', true)->get();
        $mutabaahTodayLogs = [];
        if ($studentProfile) {
            $mutabaahTodayLogs = MutabaahLog::where('student_id', $studentProfile->id)
                ->where('date', today()->format('Y-m-d'))
                ->get()
                ->keyBy('mutabaah_item_id');
        }

        // 6. Buku yang Dipinjam
        $borrowedBooks = [];
        $islamicCertification = null;
        $mentorAssignment = null;
        $mentorLogs = collect();
        $snbpPublishedRanking = null;
        $universityPlan = null;
        if ($studentProfile) {
            $borrowedBooks = LibraryLoan::where('student_id', $studentProfile->id)
                ->whereNull('returned_at')
                ->with('book')
                ->get();

            $activeSchoolYearId = SchoolYear::active()?->id;

            $islamicCertification = IslamicGraduationCertification::query()
                ->with(['schoolYear:id,name', 'examiner:id,name', 'verifier:id,name'])
                ->where('student_id', $studentProfile->id)
                ->when($activeSchoolYearId !== null, fn ($q) => $q->orderByRaw('CASE WHEN school_year_id = ? THEN 0 ELSE 1 END', [$activeSchoolYearId]))
                ->latest('id')
                ->first();

            $mentorAssignment = MentorTeacherAssignment::query()
                ->with(['teacher:id,name,email', 'schoolYear:id,name'])
                ->active()
                ->where('student_id', $studentProfile->id)
                ->when($activeSchoolYearId !== null, function ($q) use ($activeSchoolYearId) {
                    $q->where(fn ($sub) => $sub
                        ->where('school_year_id', $activeSchoolYearId)
                        ->orWhereNull('school_year_id'));
                })
                ->latest('id')
                ->first();

            $mentorLogs = MentorMentoringLog::query()
                ->with('teacher:id,name')
                ->where('student_id', $studentProfile->id)
                ->where('visible_to_parent', true)
                ->orderByDesc('session_date')
                ->orderByDesc('id')
                ->limit(5)
                ->get();

            // Strict privacy: ONLY expose SNBP ranking after batch is officially published
            $snbpPublishedRanking = SnbpEligibilityRanking::query()
                ->with(['batch.schoolYear:id,name', 'classroom:id,name'])
                ->where('student_id', $studentProfile->id)
                ->whereHas('batch', fn ($q) => $q->where('status', SnbpEligibilityBatch::STATUS_PUBLISHED))
                ->latest('id')
                ->first();

            $universityPlan = StudentUniversityPlan::query()
                ->with(['schoolYear:id,name', 'updater:id,name'])
                ->where('student_id', $studentProfile->id)
                ->latest('id')
                ->first();

            $graduationDocument = GraduationDocument::query()
                ->with(['schoolYear:id,name', 'graduationDecision.batch:id,graduation_year,sk_number'])
                ->where('student_id', $studentProfile->id)
                ->latest('id')
                ->first();
        }

        return [
            'student_profile' => $studentProfile,
            'total_points' => $studentProfile ? $studentProfile->total_points : 0,
            'recent_logs' => $studentProfile ? $studentProfile->pointLogs : [],
            'unpaid_billings_count' => $billingStats->count ?? 0,
            'total_unpaid_amount' => $billingStats->total ?? 0,

            // NEW fields
            'studentSchedulesToday' => $studentSchedulesToday,
            'todayDayName' => $todayDayName,
            'isWeekend' => $isWeekend,
            'unsubmittedAssignments' => $unsubmittedAssignments,
            'recentScores' => $recentScores,
            'mutabaahItems' => $mutabaahItems,
            'mutabaahTodayLogs' => $mutabaahTodayLogs,
            'borrowedBooks' => $borrowedBooks,
            'islamicCertification' => $islamicCertification,
            'mentorAssignment' => $mentorAssignment,
            'mentorLogs' => $mentorLogs,
            'snbpPublishedRanking' => $snbpPublishedRanking,
            'universityPlan' => $universityPlan,
            'graduationDocument' => $graduationDocument ?? null,
        ];
    }

    private function getParentData(User $user)
    {
        $children = Student::where('parent_id', $user->id)
            ->with(['user', 'classroom', 'pointLogs' => fn ($q) => $q->latest()->take(2)])
            ->withCount(['billings as unpaid_count' => fn ($q) => $q->where('status', '!=', 'paid')])
            ->withSum(['billings as total_unpaid' => fn ($q) => $q->where('status', '!=', 'paid')], 'remaining_balance')
            ->get();

        $startOfWeek = now()->startOfWeek()->format('Y-m-d');
        $endOfWeek = now()->endOfWeek()->format('Y-m-d');
        $totalActiveItems = MutabaahItem::where('is_active', true)->count();

        // Upcoming school events this parent's family is meant to see.
        $upcomingSchoolEvents = AcademicEvent::visibleTo($user)->where('start_date', '>=', now())
            ->orderBy('start_date')
            ->take(3)
            ->get();

        // Recent messages
        $recentHomeroomMessages = ParentMessage::where('recipient_id', $user->id)
            ->with('sender')
            ->latest()
            ->take(3)
            ->get();

        $unreadHomeroomMessagesCount = ParentMessage::where('recipient_id', $user->id)
            ->unread()
            ->count();

        $childrenData = $children->map(function (Student $child) use ($startOfWeek, $endOfWeek, $totalActiveItems) {
            // Attendance today
            $latestAttendanceDate = Attendance::where('student_id', $child->id)->latest('date')->value('date');
            $childAttendanceToday = null;
            if ($latestAttendanceDate) {
                $childAttendanceToday = Attendance::where('student_id', $child->id)
                    ->where('date', $latestAttendanceDate)
                    ->first();
            }

            // Recent scores
            $childRecentScores = Grade::where('student_id', $child->id)
                ->with('subject')
                ->latest()
                ->take(5)
                ->get();

            // Mutaba'ah Weekly Summary
            $childMutabaahLogsCount = MutabaahLog::where('student_id', $child->id)
                ->whereBetween('date', [$startOfWeek, $endOfWeek])
                ->where('is_completed', true)
                ->count();
            $childPossibleLogs = $totalActiveItems * 7;
            // No active mutaba'ah items means no score and no grade, not a D.
            $childMutabaahScore = $childPossibleLogs > 0 ? round(($childMutabaahLogsCount / $childPossibleLogs) * 100) : null;

            $childMutabaahGrade = match (true) {
                $childMutabaahScore === null => null,
                $childMutabaahScore >= 85 => 'A (Istimewa)',
                $childMutabaahScore >= 70 => 'B (Baik)',
                $childMutabaahScore >= 55 => 'C (Cukup)',
                default => 'D (Perlu Pembinaan)',
            };

            $latestUnverifiedDate = MutabaahLog::where('student_id', $child->id)
                ->whereBetween('date', [$startOfWeek, $endOfWeek])
                ->whereNull('verified_by')
                ->latest('date')
                ->value('date');

            $childGradesBySubject = Grade::where('student_id', $child->id)
                ->selectRaw('subject_id, avg(score) as avg_score')
                ->groupBy('subject_id')
                ->with('subject')
                ->get();

            return [
                'profile' => $child,
                'total_points' => $child->total_points,
                'unpaid_billings_count' => $child->unpaid_count,
                'total_unpaid_amount' => $child->total_unpaid ?? 0,
                'recent_logs' => $child->pointLogs,

                // NEW fields
                'childAttendanceToday' => $childAttendanceToday,
                'latestAttendanceDate' => $latestAttendanceDate ? Carbon::parse($latestAttendanceDate)->translatedFormat('d M Y') : null,
                'childRecentScores' => $childRecentScores,
                'childMutabaahScore' => $childMutabaahScore,
                'childMutabaahGrade' => $childMutabaahGrade,
                'latestUnverifiedDate' => $latestUnverifiedDate ? Carbon::parse($latestUnverifiedDate)->format('Y-m-d') : null,
                'childGradesBySubject' => $childGradesBySubject,
            ];
        });

        return [
            'children' => $childrenData,
            'upcomingSchoolEvents' => $upcomingSchoolEvents,
            'recentHomeroomMessages' => $recentHomeroomMessages,
            'unreadHomeroomMessagesCount' => $unreadHomeroomMessagesCount,
        ];
    }

    /**
     * Save customized dashboard layout.
     */
    public function saveLayout(Request $request)
    {
        $request->validate([
            'layout' => 'required|array',
            'layout.*.id' => 'required|string',
            'layout.*.name' => 'required|string',
            'layout.*.visible' => 'required|boolean',
        ]);

        /** @var User $user */
        $user = Auth::user();
        $user->dashboard_layout = $request->layout;
        $user->save();

        // Clear dashboard-related caches
        Cache::forget('dashboard_stats_general_'.$user->id);
        Cache::forget('admin_dashboard_stats_v3_'.$user->id);

        return response()->json([
            'status' => 'success',
            'message' => 'Tata letak dasbor berhasil disimpan!',
        ]);
    }
}
