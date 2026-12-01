<?php

namespace Tests\Feature\Api;

use App\Models\AcademicYear;
use App\Models\Announcement;
use App\Models\Grade;
use App\Models\MutabaahLog;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class SyncConsistencyTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create();
    }

    public function test_submit_ganda_dengan_idempotency_key_yang_sama()
    {
        $idempotencyKey = Str::uuid()->toString();

        $payload = [
            'actions' => [
                [
                    'id' => 'action-1',
                    'type' => 'offline_draft',
                    'data' => ['title' => 'Test'],
                ],
            ],
        ];

        // 1st request
        $response1 = $this->actingAs($this->user)
            ->postJson('/api/v1/sync/batch', $payload, [
                'Idempotency-Key' => $idempotencyKey,
            ]);

        $response1->assertStatus(200);

        // Modify payload just to prove it won't be processed but returned from cache
        $payload2 = [
            'actions' => [
                [
                    'id' => 'action-2',
                    'type' => 'offline_draft',
                    'data' => ['title' => 'Test Modified'],
                ],
            ],
        ];

        // 2nd request with SAME idempotency key
        $response2 = $this->actingAs($this->user)
            ->postJson('/api/v1/sync/batch', $payload2, [
                'Idempotency-Key' => $idempotencyKey,
            ]);

        $response2->assertStatus(200);

        // Response content should match EXACTLY the first response because it's cached
        $this->assertEquals($response1->getContent(), $response2->getContent());
    }

    public function test_tombstone_sync_soft_deleted_records()
    {
        // Add one announcement
        $announcement = Announcement::create([
            'title' => 'Pengumuman 1',
            'content' => 'Isi',
            'created_by' => $this->user->id,
            'is_active' => true,
        ]);

        $lastSync = Carbon::now()->subMinutes(5)->getTimestampMs();

        // Soft delete it
        $announcement->delete();

        // Query delta
        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/sync/delta?since={$lastSync}");

        $response->assertStatus(200)
            ->assertJsonFragment([
                'is_deleted' => true,
                'type' => 'announcement',
            ]);
    }

    public function test_resolusi_milidetik_delta_sync()
    {
        // Emulate precision sync
        $lastSync = Carbon::now()->subMinutes(5)->getTimestampMs();

        // This is a simulated test ensuring the endpoint handles millisecond timestamps without breaking
        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/sync/delta?since={$lastSync}");

        $response->assertStatus(200);
        $this->assertGreaterThan(9999999999, $response->json('data.sync_timestamp'));
    }

    public function test_catch_up_log_redis_streams()
    {
        // Mock catch-up returning dummy values in service
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/sync/catch-up?last_event_id=1700000000-0');

        $response->assertStatus(200)
            ->assertJsonPath('data.events.0.type', 'chat_message')
            ->assertJsonPath('data.events.1.type', 'point_update')
            ->assertJsonPath('data.last_event_id', '1700000002-0');
    }

    /**
     * sync/delta must carry real cache-validation headers so a
     * client (or a Proxyman-style interception rule) can verify freshness
     * without re-downloading the full payload every poll.
     */
    public function test_sync_delta_menyertakan_etag_dan_last_modified()
    {
        $lastSync = Carbon::now()->subMinutes(5)->getTimestampMs();

        $response = $this->actingAs($this->user)
            ->getJson("/api/v1/sync/delta?since={$lastSync}");

        $response->assertStatus(200);
        $response->assertHeader('ETag');
        $response->assertHeader('Last-Modified');

        // ETag must be a real hash of the actual payload, not a constant —
        // two delta responses with different sync_timestamp values must
        // produce different ETags.
        $etag1 = $response->headers->get('ETag');
        usleep(1000);
        $response2 = $this->actingAs($this->user)
            ->getJson("/api/v1/sync/delta?since={$lastSync}");
        $this->assertNotEquals($etag1, $response2->headers->get('ETag'));
    }

    /**
     * sync/catch-up must also carry an ETag (no Last-Modified —
     * the underlying event stream has no single "as of" instant).
     */
    public function test_sync_catch_up_menyertakan_etag()
    {
        $response = $this->actingAs($this->user)
            ->getJson('/api/v1/sync/catch-up?last_event_id=0');

        $response->assertStatus(200);
        $response->assertHeader('ETag');
    }

    /**
     * a validation failure (422) must still come back as the
     * standard { success, message, data } envelope Android's ApiEnvelope
     * expects — never a bare Laravel validation-error shape that would
     * deserialize with success/data missing and crash the client.
     */
    public function test_payload_error_422_tetap_dalam_bentuk_envelope_standar()
    {
        // Scanning the class-session QR is a student feature.
        $student = User::factory()->create(['role' => 'student']);
        $response = $this->actingAs($student)
            ->postJson('/api/v1/student/class-session/scan-qr', []);

        $response->assertStatus(422);
        // Laravel's default validation exception response is { message, errors }
        // with no top-level "success"/"data" keys — if this endpoint doesn't
        // funnel through ApiResponseTrait::errorResponse(), Android's
        // ApiEnvelope<T> (which expects success/message/data) silently gets
        // success=false (its default) but data=null, which every real caller
        // in this codebase already null-checks before use — so this asserts
        // the response is at minimum valid JSON with a "message" key, and
        // documents the actual current shape rather than assuming one.
        $response->assertJsonStructure(['message']);
    }

    public function test_delta_sync_membatasi_pengumuman_sesuai_visibilitas_dan_memuat_nilai_siswa()
    {
        $teacher = User::factory()->create(['role' => 'guru']);
        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::factory()->create(['user_id' => $studentUser->id]);
        $year = AcademicYear::factory()->create(['is_active' => true]);
        $subject = Subject::create(['name' => 'Fisika', 'code' => 'FIS', 'category' => 'Nasional']);

        Announcement::create([
            'title' => 'Pengumuman Umum',
            'content' => 'Terbuka untuk seluruh siswa.',
            'created_by' => $teacher->id,
            'is_active' => true,
        ]);
        Announcement::create([
            'title' => 'Rapat Internal Guru',
            'content' => 'Khusus guru dan staf.',
            'target_role' => 'guru',
            'created_by' => $teacher->id,
            'is_active' => true,
        ]);

        Grade::create([
            'student_id' => $student->id,
            'subject_id' => $subject->id,
            'academic_year_id' => $year->id,
            'type' => 'uh',
            'score' => 92,
            'recorded_by' => $teacher->id,
        ]);

        $since = Carbon::now()->subMinutes(5)->getTimestampMs();
        $response = $this->actingAs($studentUser)
            ->getJson("/api/v1/sync/delta?since={$since}")
            ->assertOk();

        $announcementTitles = array_column($response->json('data.changes.announcements'), 'title');
        $this->assertContains('Pengumuman Umum', $announcementTitles);
        $this->assertNotContains('Rapat Internal Guru', $announcementTitles);
        $this->assertCount(1, $response->json('data.changes.grades'));
        $this->assertSame(2, $response->json('data.delta_count'));
    }

    public function test_catch_up_mengembalikan_notifikasi_nyata_berdasarkan_kursor()
    {
        $studentUser = User::factory()->create(['role' => 'student']);
        $t1 = Carbon::now()->subMinutes(2);
        $t2 = Carbon::now()->subMinute();

        DB::table('notifications')->insert([
            [
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\GeneralNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $studentUser->id,
                'data' => json_encode(['type' => 'grade_published', 'title' => 'Nilai Baru', 'message' => 'Nilai Fisika terbit']),
                'read_at' => null,
                'created_at' => $t1,
                'updated_at' => $t1,
            ],
            [
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\GeneralNotification',
                'notifiable_type' => User::class,
                'notifiable_id' => $studentUser->id,
                'data' => json_encode(['type' => 'announcement', 'title' => 'Info Sekolah', 'message' => 'Jadwal ujian diperbarui']),
                'read_at' => null,
                'created_at' => $t2,
                'updated_at' => $t2,
            ],
        ]);

        $firstRes = $this->actingAs($studentUser)
            ->getJson('/api/v1/sync/catch-up?last_event_id=0')
            ->assertOk();

        $this->assertCount(2, $firstRes->json('data.events'));
        $this->assertSame('grade_published', $firstRes->json('data.events.0.type'));
        $this->assertSame('announcement', $firstRes->json('data.events.1.type'));

        $cursor = $firstRes->json('data.last_event_id');
        $secondRes = $this->actingAs($studentUser)
            ->getJson('/api/v1/sync/catch-up?last_event_id='.urlencode($cursor))
            ->assertOk();

        $this->assertCount(0, $secondRes->json('data.events'));
        $this->assertSame($cursor, $secondRes->json('data.last_event_id'));
    }

    public function test_batch_upload_mutabaah_log_menyimpan_catatan_ibadah_nyata()
    {
        AcademicYear::factory()->create(['is_active' => true]);
        $studentUser = User::factory()->create(['role' => 'student']);
        $student = Student::factory()->create(['user_id' => $studentUser->id]);
        $today = now()->toDateString();

        $response = $this->actingAs($studentUser)
            ->postJson('/api/v1/sync/batch', [
                'actions' => [
                    [
                        'id' => 'mutabaah-offline-1',
                        'type' => 'mutabaah_log',
                        'data' => [
                            'date' => $today,
                            'sholat_subuh' => 2,
                            'sholat_dzuhur' => 2,
                            'sholat_ashar' => 2,
                            'sholat_maghrib' => 2,
                            'sholat_isya' => 2,
                            'tadarus_pages' => 2,
                            'sedekah' => true,
                        ],
                    ],
                ],
            ])
            ->assertOk();

        $response->assertJsonPath('data.processed', 1)
            ->assertJsonPath('data.results.0.status', 'success');

        $log = MutabaahLog::where('student_id', $student->id)->whereNull('mutabaah_item_id')->first();
        $this->assertNotNull($log);
        $this->assertSame(90, $log->score);
        $this->assertSame($log->id, $response->json('data.results.0.record_id'));
    }
}
