<?php

use App\Models\BusiDailyRecord;
use App\Models\BusiStudentException;
use App\Models\Classroom;
use App\Models\CounselingSession;
use App\Models\MentorMentoringLog;
use App\Models\MentorTeacherAssignment;
use App\Models\SchoolYear;
use App\Models\Student;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    $this->schoolYear = SchoolYear::create([
        'name' => '2026/2027',
        'start_date' => '2026-07-13',
        'end_date' => '2027-06-20',
        'status' => SchoolYear::STATUS_ACTIVE,
    ]);

    $this->nextSchoolYear = SchoolYear::create([
        'name' => '2027/2028',
        'start_date' => '2027-07-12',
        'end_date' => '2028-06-18',
        'status' => SchoolYear::STATUS_DRAFT,
    ]);

    $this->wakaKurikulum = User::factory()->create(['role' => 'waka_kurikulum', 'name' => 'Pak Waka Kurikulum']);
    $this->mentorTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Bu Nur Guru Wali']);
    $this->unrelatedTeacher = User::factory()->create(['role' => 'guru', 'name' => 'Pak Guru Lain']);
    $this->bkCounselor = User::factory()->create(['role' => 'bk', 'name' => 'Bu Konselor BK']);
    $this->parentUser = User::factory()->create(['role' => 'parent', 'name' => 'Bapak Wali']);
    $this->otherParent = User::factory()->create(['role' => 'parent', 'name' => 'Ibu Orang Lain']);

    $this->classroom = Classroom::factory()->create([
        'school_year_id' => $this->schoolYear->id,
        'name' => 'X-3',
    ]);

    $this->student = Student::factory()->create([
        'classroom_id' => $this->classroom->id,
        'user_id' => User::factory()->create(['role' => 'student', 'name' => 'Nadia Salma'])->id,
        'parent_id' => $this->parentUser->id,
        'status' => 'active',
    ]);

    $this->graduatedStudent = Student::factory()->create([
        'classroom_id' => $this->classroom->id,
        'user_id' => User::factory()->create(['role' => 'student', 'name' => 'Alumni Lulus'])->id,
        'parent_id' => $this->otherParent->id,
        'status' => 'alumni',
    ]);
});

test('penugasan guru wali, carry-over lintas tahun ajaran, dan isolasi otorisasi lapis 3', function () {
    // Regular teacher cannot assign mentors
    Sanctum::actingAs($this->mentorTeacher);
    $this->postJson('/api/v1/mentor/assignments', [
        'teacher_id' => $this->mentorTeacher->id,
        'student_id' => $this->student->id,
    ])->assertForbidden();

    // Waka Kurikulum assigns mentor to active student and graduated student
    Sanctum::actingAs($this->wakaKurikulum);
    $this->postJson('/api/v1/mentor/assignments', [
        'school_year_id' => $this->schoolYear->id,
        'teacher_id' => $this->mentorTeacher->id,
        'student_id' => $this->student->id,
        'notes' => 'Pendampingan X sampai XII',
    ])->assertCreated()
        ->assertJsonPath('data.status', MentorTeacherAssignment::STATUS_ACTIVE);

    $this->postJson('/api/v1/mentor/assignments', [
        'school_year_id' => $this->schoolYear->id,
        'teacher_id' => $this->mentorTeacher->id,
        'student_id' => $this->graduatedStudent->id,
    ])->assertCreated();

    // Carry over to 2027/2028 copies active student and skips graduated student
    $this->postJson('/api/v1/mentor/assignments/carry-over', [
        'from_school_year_id' => $this->schoolYear->id,
        'to_school_year_id' => $this->nextSchoolYear->id,
    ])->assertOk()
        ->assertJsonPath('data.copied_count', 1)
        ->assertJsonPath('data.skipped_count', 1);

    // Assigned mentor sees own mentees and 360 summary
    Sanctum::actingAs($this->mentorTeacher);
    $this->getJson('/api/v1/mentor/mentees')
        ->assertOk()
        ->assertJsonCount(2, 'data.mentees');

    // Unrelated teacher gets 403 on mentee summary and recording logs
    Sanctum::actingAs($this->unrelatedTeacher);
    $this->getJson("/api/v1/mentor/mentees/{$this->student->id}/summary")->assertForbidden();
    $this->postJson('/api/v1/mentor/logs', [
        'student_id' => $this->student->id,
        'domain' => MentorMentoringLog::DOMAIN_KARAKTER_7_KASIAT,
        'summary' => 'Tidak berhak mencatat',
    ])->assertForbidden();
});

test('log bimbingan SIPENDIKAR 7 KASIAT, eskalasi 1-klik ke BK rahasia, dan filter privasi orang tua', function () {
    MentorTeacherAssignment::create([
        'school_year_id' => $this->schoolYear->id,
        'teacher_id' => $this->mentorTeacher->id,
        'student_id' => $this->student->id,
        'status' => MentorTeacherAssignment::STATUS_ACTIVE,
        'assigned_by' => $this->wakaKurikulum->id,
    ]);

    // Seed a BUSI uzur_syari exception to confirm 360 summary exposes it neutrally
    $busi = BusiDailyRecord::create([
        'school_year_id' => $this->schoolYear->id,
        'classroom_id' => $this->classroom->id,
        'record_date' => '2026-10-08',
        'activity_type' => BusiDailyRecord::ACTIVITY_SHOLAT_DZUHUR,
        'total_students' => 2,
        'present_count' => 1,
        'exempt_count' => 1,
        'absent_count' => 0,
        'recorded_by' => $this->mentorTeacher->id,
    ]);
    BusiStudentException::create([
        'busi_daily_record_id' => $busi->id,
        'student_id' => $this->student->id,
        'status' => BusiStudentException::STATUS_UZUR_SYARI,
    ]);

    Sanctum::actingAs($this->mentorTeacher);

    // Invalid habit score (>4) rejected with 422
    $this->postJson('/api/v1/mentor/logs', [
        'student_id' => $this->student->id,
        'domain' => MentorMentoringLog::DOMAIN_KARAKTER_7_KASIAT,
        'habit_scores' => ['bangun_pagi' => 9],
        'summary' => 'Skor tidak valid',
    ])->assertUnprocessable();

    // 1. Public-to-parent mentoring log with all 7 KASIAT scores
    $this->postJson('/api/v1/mentor/logs', [
        'student_id' => $this->student->id,
        'session_date' => '2026-10-08',
        'domain' => MentorMentoringLog::DOMAIN_KARAKTER_7_KASIAT,
        'habit_scores' => [
            'bangun_pagi' => 4,
            'beribadah' => 4,
            'berolahraga' => 3,
            'makan_sehat' => 3,
            'gemar_belajar' => 4,
            'bermasyarakat' => 3,
            'tidur_cepat' => 3,
        ],
        'summary' => 'Perkembangan 7 kebiasaan anak hebat sangat positif dan disiplin tadarus.',
        'follow_up_action' => 'Pertahankan jadwal tidur maksimal pukul 21.30.',
        'visible_to_parent' => true,
    ])->assertCreated()
        ->assertJsonPath('data.escalated_to_bk', false)
        ->assertJsonPath('data.visible_to_parent', true);

    // 2. Confidential BK escalation log (auto-creates CounselingSession & defaults visible_to_parent = false)
    $bkLog = $this->postJson('/api/v1/mentor/logs', [
        'student_id' => $this->student->id,
        'session_date' => '2026-10-09',
        'domain' => MentorMentoringLog::DOMAIN_KESEHATAN_MENTAL,
        'summary' => 'Siswa mengalami kecemasan ujian dan membutuhkan pendampingan konselor BK.',
        'escalate_to_bk' => true,
    ])->assertCreated()
        ->assertJsonPath('data.escalated_to_bk', true)
        ->assertJsonPath('data.visible_to_parent', false);

    $counselingId = $bkLog->json('data.counseling_session_id');
    expect($counselingId)->not->toBeNull();
    $bkSession = CounselingSession::findOrFail($counselingId);
    expect($bkSession->status)->toBe('requested')
        ->and($bkSession->is_confidential)->toBeTrue()
        ->and($bkSession->category)->toBe('pribadi');

    // 360 Summary shows BUSI uzur_syari + 7 KASIAT averages + both logs for mentor & BK
    $this->getJson("/api/v1/mentor/mentees/{$this->student->id}/summary")
        ->assertOk()
        ->assertJsonPath('data.busi.uzur_syari_count', 1)
        ->assertJsonPath('data.busi.tidak_hadir_count', 0)
        ->assertJsonPath('data.habit_7_kasiat_averages.bangun_pagi', 4)
        ->assertJsonPath('data.mentoring_logs_count', 2);

    Sanctum::actingAs($this->bkCounselor);
    $this->getJson("/api/v1/mentor/mentees/{$this->student->id}/summary")->assertOk();

    // Parent ONLY sees visible_to_parent = true logs (confidential BK escalation hidden) & anti-IDOR enforced
    Sanctum::actingAs($this->parentUser);
    $this->getJson('/api/v1/parent/mentoring')
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.domain', MentorMentoringLog::DOMAIN_KARAKTER_7_KASIAT);

    $this->getJson("/api/v1/parent/child/{$this->student->id}/mentoring")
        ->assertOk()
        ->assertJsonCount(1, 'data.logs');

    $this->getJson("/api/v1/parent/child/{$this->graduatedStudent->id}/mentoring")
        ->assertForbidden();

    // Student sees own non-confidential logs & mentor assignment, cannot access staff mentor endpoint
    Sanctum::actingAs($this->student->user);
    $this->getJson('/api/v1/student/mentoring')
        ->assertOk()
        ->assertJsonPath('data.assignment.teacher_id', $this->mentorTeacher->id)
        ->assertJsonCount(1, 'data.logs');
    $this->getJson('/api/v1/mentor/mentees')->assertForbidden();
    $this->actingAs($this->student->user)->getJson('/guru-wali')->assertForbidden();
});
