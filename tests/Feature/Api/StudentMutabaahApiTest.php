<?php

use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\MutabaahLog;
use App\Models\MutabaahWeeklySummary;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

beforeEach(function () {
    AcademicYear::factory()->create(['is_active' => true]);
    $this->teacher = User::factory()->create(['role' => 'guru']);
    $this->classroom = Classroom::factory()->create(['teacher_id' => $this->teacher->id]);
    $this->studentUser = User::factory()->create(['role' => 'student']);
    $this->student = Student::factory()->create([
        'user_id' => $this->studentUser->id,
        'classroom_id' => $this->classroom->id,
    ]);
});

test('student can submit daily mutabaah with integer statuses and read clean date format', function () {
    $today = now()->toDateString();
    Sanctum::actingAs($this->studentUser);

    $postResponse = $this->postJson('/api/v1/student/mutabaah', [
        'date' => $today,
        'sholat_subuh' => 2,
        'sholat_dzuhur' => 2,
        'sholat_ashar' => 2,
        'sholat_maghrib' => 2,
        'sholat_isya' => 2,
        'sholat_dhuha' => 1,
        'sholat_tahajud' => 1,
        'tadarus_pages' => 3,
        'puasa_sunnah' => false,
        'sedekah' => true,
        'dzikir_pagi' => true,
        'dzikir_sore' => true,
        'catatan_harian' => 'Alhamdulillah sholat berjamaah lengkap',
    ])->assertCreated();

    $postResponse
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.date', $today)
        ->assertJsonPath('data.score', 100)
        ->assertJsonPath('data.sholat_subuh', 2)
        ->assertJsonPath('data.tadarus_pages', 3)
        ->assertJsonPath('data.sedekah', true);

    expect(MutabaahWeeklySummary::where('student_id', $this->student->id)->exists())->toBeTrue();

    $getResponse = $this->getJson('/api/v1/student/mutabaah')->assertOk();
    $getResponse
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.date', $today)
        ->assertJsonPath('data.0.score', 100);
});

test('student can upsert same day mutabaah using boolean prayer values without creating duplicates', function () {
    $today = now()->toDateString();
    Sanctum::actingAs($this->studentUser);

    $this->postJson('/api/v1/student/mutabaah', [
        'date' => $today,
        'sholat_subuh' => 2,
        'sholat_dzuhur' => 2,
        'sholat_ashar' => 2,
        'sholat_maghrib' => 2,
        'sholat_isya' => 2,
    ])->assertCreated();

    // Upsert same day using booleans (from mobile toggle compatibility)
    $updateResponse = $this->postJson('/api/v1/student/mutabaah', [
        'date' => $today,
        'sholat_subuh' => true,
        'sholat_dzuhur' => true,
        'sholat_ashar' => true,
        'sholat_maghrib' => false,
        'sholat_isya' => true,
        'sholat_dhuha' => true,
        'tadarus_pages' => 1,
    ])->assertOk();

    // 4 wajib munfarid (40) + dhuha (5) + tadarus (10) = 55
    $updateResponse
        ->assertJsonPath('data.sholat_subuh', 1)
        ->assertJsonPath('data.sholat_maghrib', 0)
        ->assertJsonPath('data.score', 55);

    expect(MutabaahLog::where('student_id', $this->student->id)->whereNull('mutabaah_item_id')->count())->toBe(1);
});

test('mutabaah api rejects future dates, out-of-range prayer values, and non-student callers', function () {
    Sanctum::actingAs($this->studentUser);

    $this->postJson('/api/v1/student/mutabaah', [
        'date' => now()->addDay()->toDateString(),
        'sholat_subuh' => 1,
    ])->assertUnprocessable();

    $this->postJson('/api/v1/student/mutabaah', [
        'date' => now()->toDateString(),
        'sholat_subuh' => 5,
    ])->assertUnprocessable();

    Sanctum::actingAs($this->teacher);
    $this->postJson('/api/v1/student/mutabaah', [
        'date' => now()->toDateString(),
        'sholat_subuh' => 1,
    ])->assertForbidden();
});
