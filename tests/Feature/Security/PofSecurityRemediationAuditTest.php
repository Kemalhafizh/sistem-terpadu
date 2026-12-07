<?php

declare(strict_types=1);

use App\Events\ChatMessageSent;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\Exam;
use App\Models\Letter;
use App\Models\LetterTemplate;
use App\Models\MobileBiometricCredential;
use App\Models\ParentMessage;
use App\Models\QuestionBank;
use App\Models\Registration;
use App\Models\Setting;
use App\Models\SpmbPeriod;
use App\Models\SpmbTrack;
use App\Models\SpmbWave;
use App\Models\Student;
use App\Models\Subject;
use App\Models\User;
use App\Models\UserDeviceToken;
use App\Services\CbtEnterpriseService;
use App\Services\LetterService;
use App\Services\TotpSecurityService;
use App\Support\SafeHtmlSanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;

test('POF-02: Setting encrypts sensitive tokens at rest and admin whatsapp settings page never renders raw token in DOM', function () {
    $admin = User::factory()->create(['role' => 'admin']);

    Setting::set('whatsapp_api_token', 'fonnte-secret-token-example-9911');

    $rawRow = DB::table('settings')->where('key', 'whatsapp_api_token')->first();
    expect($rawRow)->not->toBeNull()
        ->and($rawRow->value)->toStartWith('enc:')
        ->and($rawRow->value)->not->toContain('fonnte-secret-token-example-9911')
        ->and(Setting::get('whatsapp_api_token'))->toBe('fonnte-secret-token-example-9911');

    $response = $this->actingAs($admin)->get(route('admin.whatsapp.index'));
    $response->assertOk();
    $response->assertDontSee('fonnte-secret-token-example-9911', false);

    // Submitting settings with blank password field preserves existing encrypted token
    $this->actingAs($admin)->post(route('admin.whatsapp.settings-update'), [
        'whatsapp_sandbox_mode' => '1',
        'whatsapp_api_token' => '',
        'whatsapp_sender' => '628111222333',
    ])->assertRedirect();

    expect(Setting::get('whatsapp_api_token'))->toBe('fonnte-secret-token-example-9911');
});

test('POF-02: Midtrans webhook mismatch never logs expected signature oracle', function () {
    config([
        'services.midtrans.server_key' => 'Mid-server-unit-test-secret',
        'services.midtrans.simulator' => false,
    ]);

    $expectedSig = hash('sha512', 'BILL-1-TEST200150000.00Mid-server-unit-test-secret');

    Log::spy();

    $this->postJson('/api/midtrans/webhook', [
        'order_id' => 'BILL-1-TEST',
        'status_code' => '200',
        'gross_amount' => '150000.00',
        'transaction_status' => 'settlement',
        'signature_key' => 'wrong-signature',
    ])->assertForbidden();

    Log::shouldHaveReceived('warning')->withArgs(function (string $message, array $context = []) use ($expectedSig): bool {
        $serialized = json_encode([$message, $context]) ?: '';

        return str_contains($message, 'Midtrans Webhook Signature Mismatch')
            && ! str_contains($serialized, $expectedSig);
    })->once();
});

test('POF-03: privileged superadmin and admin roles cannot self-reset password via WhatsApp OTP', function () {
    Setting::set('whatsapp_otp_enabled', '1');

    $superadmin = User::factory()->create([
        'role' => 'superadmin',
        'phone_number' => '081299990001',
    ]);

    $this->postJson('/api/v1/auth/whatsapp-otp/request', [
        'identifier' => $superadmin->phone_number,
    ])->assertStatus(422);

    $this->assertDatabaseMissing('whatsapp_logs', [
        'recipient' => '6281299990001',
        'type' => 'password_reset_otp',
    ]);
});

test('POF-04: API login enforces 2FA TOTP when enabled, API blocks must_change_password accounts, and revokeDevice revokes Sanctum tokens', function () {
    $totpService = app(TotpSecurityService::class);
    $secret = $totpService->generateSecret();

    $admin = User::factory()->create([
        'email' => 'sec.admin@sultanagung1.sch.id',
        'password' => Hash::make('StrongPass2026!'),
        'role' => 'admin',
        'totp_secret' => $secret,
        'totp_enabled_at' => now(),
    ]);

    // 1. Login without TOTP is blocked with 403 TWO_FACTOR_REQUIRED
    $this->postJson('/api/v1/login', [
        'email' => $admin->email,
        'password' => 'StrongPass2026!',
        'device_name' => 'Pixel-Test',
    ])->assertStatus(403)
        ->assertJsonPath('code', 'TWO_FACTOR_REQUIRED');

    $this->postJson('/api/v1/mobile/auth/login', [
        'email' => $admin->email,
        'password' => 'StrongPass2026!',
        'device_id' => 'dev-sec-01',
        'platform' => 'android',
        'fcm_token' => 'fcm-token-test',
    ])->assertStatus(403)
        ->assertJsonPath('code', 'TWO_FACTOR_REQUIRED');

    // 2. Valid TOTP code computed from RFC 6238 allows mobile login
    $ref = new ReflectionMethod(TotpSecurityService::class, 'base32Decode');
    $ref->setAccessible(true);
    $binarySecret = $ref->invoke($totpService, $secret);
    $counter = (int) floor(time() / 30);
    $hash = hash_hmac('sha1', pack('N*', 0).pack('N*', $counter), $binarySecret, true);
    $offset = ord($hash[19]) & 0xF;
    $otp = str_pad((string) ((
        ((ord($hash[$offset]) & 0x7F) << 24) |
        ((ord($hash[$offset + 1]) & 0xFF) << 16) |
        ((ord($hash[$offset + 2]) & 0xFF) << 8) |
        (ord($hash[$offset + 3]) & 0xFF)
    ) % 1000000), 6, '0', STR_PAD_LEFT);

    $loginRes = $this->postJson('/api/v1/mobile/auth/login', [
        'email' => $admin->email,
        'password' => 'StrongPass2026!',
        'device_id' => 'dev-sec-01',
        'platform' => 'android',
        'fcm_token' => 'fcm-token-test',
        'totp_code' => $otp,
    ])->assertOk();

    $stolenDeviceToken = (string) $loginRes->json('token');
    expect($stolenDeviceToken)->not->toBeEmpty();

    MobileBiometricCredential::create([
        'user_id' => $admin->id,
        'device_id' => 'dev-sec-01',
        'public_key' => 'test-public-key-value-123456',
        'biometric_type' => 'fingerprint',
        'is_enabled' => true,
    ]);

    // 3. Revoking dev-sec-01 from another session must delete its Sanctum token & biometric credential
    $otherSessionToken = $admin->createToken('MobileApp-dev-sec-02')->plainTextToken;
    $this->withHeader('Authorization', 'Bearer '.$otherSessionToken)
        ->deleteJson('/api/v1/mobile/devices/dev-sec-01')
        ->assertOk();

    expect($admin->tokens()->where('name', 'MobileApp-dev-sec-01')->exists())->toBeFalse()
        ->and(UserDeviceToken::where('user_id', $admin->id)->where('device_id', 'dev-sec-01')->exists())->toBeFalse()
        ->and(MobileBiometricCredential::where('user_id', $admin->id)->where('device_id', 'dev-sec-01')->exists())->toBeFalse();
});

test('POF-04b: API enforces must_change_password and SystemLockdownMiddleware on stateless Bearer requests', function () {
    $tempStudentUser = User::factory()->create([
        'role' => 'student',
        'must_change_password' => true,
    ]);
    Student::factory()->create(['user_id' => $tempStudentUser->id]);
    $tempToken = $tempStudentUser->createToken('Android')->plainTextToken;

    $this->withHeader('Authorization', 'Bearer '.$tempToken)
        ->getJson('/api/v1/announcements')
        ->assertStatus(403)
        ->assertJsonPath('code', 'PASSWORD_CHANGE_REQUIRED');

    $this->withHeader('Authorization', 'Bearer '.$tempToken)
        ->getJson('/api/v1/me')
        ->assertOk();

    // Emergency System Lockdown blocks non-admin API access with 503
    $normalStudent = User::factory()->create(['role' => 'student', 'must_change_password' => false]);
    $normalToken = $normalStudent->createToken('Android')->plainTextToken;
    Setting::set('is_system_lockdown', '1');

    $this->withHeader('Authorization', 'Bearer '.$normalToken)
        ->getJson('/api/v1/announcements')
        ->assertStatus(503)
        ->assertJsonPath('code', 'SYSTEM_LOCKDOWN');

    Setting::set('is_system_lockdown', '0');
});

test('POF-05: SafeHtmlSanitizer and LetterService neutralize dangerous tags, event attributes, and javascript URIs', function () {
    $dirty = '<p class="lead">Pengumuman <strong>Resmi</strong></p><img src="https://example.com/logo.png" onerror="bad()"><a href="javascript:bad()">Klik</a><script>bad()</script>';
    $clean = SafeHtmlSanitizer::clean($dirty);

    expect($clean)->toContain('<strong>Resmi</strong>')
        ->and($clean)->not->toContain('<script')
        ->and($clean)->not->toContain('onerror')
        ->and($clean)->not->toContain('javascript:');

    $creator = User::factory()->create(['role' => 'staf_tu']);
    $template = LetterTemplate::create([
        'name' => 'Surat Keterangan',
        'code' => 'SK',
        'body_template' => '<p>Menerangkan bahwa {{keperluan}}</p><script>bad()</script>',
        'header_html' => '<div>HEADER</div><img src="x" onerror="bad()">',
        'required_fields' => ['keperluan'],
        'is_active' => true,
    ]);

    $letter = Letter::create([
        'template_id' => $template->id,
        'created_by' => $creator->id,
        'issue_date' => now()->toDateString(),
        'status' => 'draft',
        'field_values' => [
            'keperluan' => '<b>Lomba</b><img src=x onerror=bad()>',
        ],
    ]);

    $rendered = app(LetterService::class)->renderLetterBody($letter);
    expect($rendered)->toContain('&lt;b&gt;Lomba&lt;/b&gt;')
        ->and($rendered)->not->toContain('<script')
        ->and($rendered)->not->toContain('<img');
});

test('POF-06: SPMB registration generates non-sequential code and enforces upload_token on document uploads', function () {
    Storage::fake('local');

    $year = AcademicYear::factory()->create(['is_active' => true]);
    $period = SpmbPeriod::create([
        'academic_year_id' => $year->id,
        'name' => 'SPMB Sec',
        'total_quota' => 50,
        'status' => 'open',
    ]);
    SpmbWave::create([
        'spmb_period_id' => $period->id,
        'name' => 'Gelombang 1',
        'registration_start' => now()->subDay()->toDateString(),
        'registration_end' => now()->addDays(10)->toDateString(),
        'announcement_date' => now()->addDays(15)->toDateString(),
        'quota' => 50,
        'registration_fee' => 100000,
        'status' => 'open',
    ]);
    SpmbTrack::create([
        'spmb_period_id' => $period->id,
        'name' => 'Reguler',
        'quota' => 50,
    ]);

    $regRes = $this->postJson('/api/v1/spmb/register', [
        'full_name' => 'Calon Siswa Aman',
        'nisn' => '0099887766',
        'school_origin' => 'SMPN 1 Semarang',
        'phone_number' => '081234560000',
        'track_name' => 'Reguler',
    ])->assertCreated();

    $regNo = (string) $regRes->json('data.registration_number');
    $uploadToken = (string) $regRes->json('data.upload_token');

    expect($regNo)->toMatch('/^SPMB-\d{4}-[A-Z2-9]{8}$/')
        ->and($uploadToken)->toHaveLength(40);

    // Upload without upload_token is rejected with 403
    $this->postJson("/api/v1/spmb/registrations/{$regNo}/documents", [
        'document_type' => 'kk',
        'file' => UploadedFile::fake()->createWithContent('kk.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"),
    ])->assertForbidden();

    // Disguised script payload with .pdf extension is rejected by magic-byte check (422)
    $this->withHeader('X-SPMB-Upload-Token', $uploadToken)
        ->postJson("/api/v1/spmb/registrations/{$regNo}/documents", [
            'document_type' => 'kk',
            'file' => UploadedFile::fake()->createWithContent('disguised.pdf', '<html><script>bad()</script></html>'),
        ])->assertStatus(422);

    // Upload with valid X-SPMB-Upload-Token and real PDF header succeeds
    $this->withHeader('X-SPMB-Upload-Token', $uploadToken)
        ->postJson("/api/v1/spmb/registrations/{$regNo}/documents", [
            'document_type' => 'kk',
            'file' => UploadedFile::fake()->createWithContent('kk.pdf', "%PDF-1.4\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF"),
        ])->assertCreated();
});

test('POF-07: CBT encryption key is isolated per student, BK chat broadcasts stay private from homeroom, and GET credential sheet ignores reset_all', function () {
    $year = AcademicYear::factory()->create(['is_active' => true, 'year' => '2026/2027']);
    $homeroom = User::factory()->create(['role' => 'guru']);
    $bkCounselor = User::factory()->create(['role' => 'bk']);
    $parent = User::factory()->create(['role' => 'parent']);
    $classroom = Classroom::factory()->create([
        'teacher_id' => $homeroom->id,
        'academic_year' => '2026/2027',
    ]);

    $studentUserA = User::factory()->create([
        'role' => 'student',
        'password' => Hash::make('ActivatedStudentSecret!'),
        'must_change_password' => false,
    ]);
    $studentUserB = User::factory()->create(['role' => 'student']);

    $studentA = Student::factory()->create([
        'user_id' => $studentUserA->id,
        'parent_id' => $parent->id,
        'classroom_id' => $classroom->id,
    ]);
    $studentB = Student::factory()->create([
        'user_id' => $studentUserB->id,
        'classroom_id' => $classroom->id,
    ]);

    // 1. Per-student CBT key derivation prevents Student A's key from decrypting Student B's payload
    $subject = Subject::factory()->create();
    $exam = Exam::create([
        'title' => 'UTS Fisika',
        'subject_id' => $subject->id,
        'classroom_id' => $classroom->id,
        'academic_year_id' => $year->id,
        'created_by' => $homeroom->id,
        'type' => 'uts',
        'start_time' => now()->subMinutes(5),
        'end_time' => now()->addHour(),
        'duration_minutes' => 60,
        'total_questions' => 1,
        'status' => 'published',
    ]);
    $q = QuestionBank::create([
        'subject_id' => $subject->id,
        'created_by' => $homeroom->id,
        'question_text' => 'Soal Uji Isolasi Kunci CBT',
        'type' => 'multiple_choice',
        'options' => ['A' => 'Satu', 'B' => 'Dua', 'C' => 'Tiga', 'D' => 'Empat'],
        'correct_answer' => 'A',
        'difficulty' => 'medium',
        'grade_level' => 'X',
    ]);
    $exam->questions()->attach($q->id, ['order' => 1, 'weight' => 1.0]);

    $cbtEnterprise = app(CbtEnterpriseService::class);
    $payloadA = $cbtEnterprise->generateEncryptedPayload($exam, $studentA);
    $payloadB = $cbtEnterprise->generateEncryptedPayload($exam, $studentB);

    expect($payloadA['hmac'])->not->toBeEmpty();
    // Same exam, different students -> keys must differ so cross-student decryption fails
    $refKey = new ReflectionMethod(CbtEnterpriseService::class, 'deriveExamKey');
    $refKey->setAccessible(true);
    $keyA = $refKey->invoke($cbtEnterprise, $exam, $studentA);
    $keyB = $refKey->invoke($cbtEnterprise, $exam, $studentB);
    expect($keyA)->not->toBe($keyB);

    // 2. Confidential BK <-> Parent chat does not broadcast onto shared private-chat.{studentId}
    $bkMessage = ParentMessage::create([
        'sender_id' => $parent->id,
        'recipient_id' => $bkCounselor->id,
        'student_id' => $studentA->id,
        'message' => 'Konsultasi BK rahasia',
    ]);
    $event = new ChatMessageSent($bkMessage);
    $channelNames = array_map(fn ($ch) => $ch->name, $event->broadcastOn());

    expect($channelNames)->not->toContain('private-chat.'.$studentA->id)
        ->and($channelNames)->toContain('private-user.'.$parent->id)
        ->and($channelNames)->toContain('private-user.'.$bkCounselor->id);

    // 3. GET /classrooms/{id}/credentials-pdf?reset_all=1 must NOT reset already-activated student password
    $this->actingAs($homeroom)
        ->get(route('classrooms.credentials-pdf', ['classroom' => $classroom->id, 'reset_all' => 1]))
        ->assertOk();

    $studentUserA->refresh();
    expect($studentUserA->must_change_password)->toBeFalse()
        ->and(Hash::check('ActivatedStudentSecret!', $studentUserA->password))->toBeTrue();

    // 4. Student cannot access school-wide viz endpoints or WhatsApp gateway
    Sanctum::actingAs($studentUserA);
    $this->getJson('/api/v1/viz/counters/live')->assertForbidden();
    $this->postJson('/api/v1/gateway/whatsapp/send', [
        'phone' => '08123456789',
        'message' => 'Test',
    ])->assertForbidden();
});

test('POF-04/POF-09 follow-up: standard API login returns numeric user.id and binds device_id token so revokeDevice revokes it cleanly', function () {
    $user = User::factory()->create([
        'email' => 'device.bind@sultanagung1.sch.id',
        'password' => Hash::make('StrongPass2026!'),
        'role' => 'student',
        'must_change_password' => false,
    ]);
    Student::factory()->create(['user_id' => $user->id]);

    $loginRes = $this->postJson('/api/v1/login', [
        'email' => $user->email,
        'password' => 'StrongPass2026!',
        'device_name' => 'Android Device',
        'device_id' => 'android-uuid-device-01',
    ])->assertOk()
        ->assertJsonPath('data.user.id', $user->id)
        ->assertJsonPath('data.user.uuid', $user->uuid);

    $device1Token = (string) $loginRes->json('data.token');
    expect($user->tokens()->where('name', 'MobileApp-android-uuid-device-01')->exists())->toBeTrue();

    // /api/v1/me also includes numeric id alongside uuid
    $this->withHeader('Authorization', 'Bearer '.$device1Token)
        ->getJson('/api/v1/me')
        ->assertOk()
        ->assertJsonPath('data.id', $user->id)
        ->assertJsonPath('data.uuid', $user->uuid);

    // Refreshing token preserves MobileApp-{device_id} naming
    $refreshedRes = $this->withHeader('Authorization', 'Bearer '.$device1Token)
        ->postJson('/api/v1/refresh-token')
        ->assertOk();
    $refreshedToken = (string) $refreshedRes->json('data.token');
    expect($refreshedToken)->not->toBeEmpty()
        ->and($user->tokens()->where('name', 'MobileApp-android-uuid-device-01')->exists())->toBeTrue();

    // Another device logs in with a different device_id and revokes device 01
    $device2Login = $this->postJson('/api/v1/login', [
        'email' => $user->email,
        'password' => 'StrongPass2026!',
        'device_name' => 'Android Device',
        'device_id' => 'android-uuid-device-02',
    ])->assertOk();
    $device2Token = (string) $device2Login->json('data.token');

    $this->withHeader('Authorization', 'Bearer '.$device2Token)
        ->deleteJson('/api/v1/mobile/devices/android-uuid-device-01')
        ->assertOk();

    // Device 01 token must be revoked while device 02 stays active
    expect($user->tokens()->where('name', 'MobileApp-android-uuid-device-01')->exists())->toBeFalse()
        ->and($user->tokens()->where('name', 'MobileApp-android-uuid-device-02')->exists())->toBeTrue();
});

test('POF-06 follow-up: SPMB upload_token is fail-closed when missing, survives cache flush via DB hash, rejects expired tokens, and hides hash', function () {
    Storage::fake('local');

    $year = AcademicYear::factory()->create(['is_active' => true]);
    $period = SpmbPeriod::create([
        'academic_year_id' => $year->id,
        'name' => 'SPMB Fail-Closed',
        'total_quota' => 50,
        'status' => 'open',
    ]);
    SpmbWave::create([
        'spmb_period_id' => $period->id,
        'name' => 'Gelombang 1',
        'registration_start' => now()->subDay()->toDateString(),
        'registration_end' => now()->addDays(10)->toDateString(),
        'announcement_date' => now()->addDays(15)->toDateString(),
        'quota' => 50,
        'registration_fee' => 100000,
        'status' => 'open',
    ]);
    SpmbTrack::create([
        'spmb_period_id' => $period->id,
        'name' => 'Reguler',
        'quota' => 50,
    ]);

    // 1. Legacy/orphan pending registration without any upload token fails closed with 403
    $orphan = Registration::factory()->create([
        'registration_number' => 'SPMB-2026-ORPHAN01',
        'status' => 'pending',
        'upload_token_hash' => null,
        'upload_token_expires_at' => null,
    ]);
    $this->postJson("/api/v1/spmb/registrations/{$orphan->registration_number}/documents", [
        'document_type' => 'kk',
        'file' => UploadedFile::fake()->createWithContent('kk.pdf', "%PDF-1.4\n%%EOF"),
    ])->assertForbidden()
        ->assertJsonPath('code', 'SPMB_UPLOAD_TOKEN_INVALID');

    // 2. Registered applicant gets persistent DB hash (hidden from serialization) that survives Cache::flush()
    $regRes = $this->postJson('/api/v1/spmb/register', [
        'full_name' => 'Calon Siswa Persisten',
        'nisn' => '0099112233',
        'school_origin' => 'SMPN 2 Semarang',
        'phone_number' => '081234561111',
        'track_name' => 'Reguler',
    ])->assertCreated();

    $regNo = (string) $regRes->json('data.registration_number');
    $uploadToken = (string) $regRes->json('data.upload_token');
    $registration = Registration::where('registration_number', $regNo)->firstOrFail();

    expect($registration->upload_token_hash)->toBe(hash('sha256', $uploadToken))
        ->and(array_key_exists('upload_token_hash', $registration->toArray()))->toBeFalse();

    Cache::flush();

    $this->withHeader('X-SPMB-Upload-Token', $uploadToken)
        ->postJson("/api/v1/spmb/registrations/{$regNo}/documents", [
            'document_type' => 'kk',
            'file' => UploadedFile::fake()->createWithContent('kk.pdf', "%PDF-1.4\n%%EOF"),
        ])->assertCreated();

    // 3. Once upload_token_expires_at passes, even the original token is rejected (fail-closed)
    $registration->forceFill(['upload_token_expires_at' => now()->subMinute()])->save();

    $this->withHeader('X-SPMB-Upload-Token', $uploadToken)
        ->postJson("/api/v1/spmb/registrations/{$regNo}/documents", [
            'document_type' => 'rapor',
            'file' => UploadedFile::fake()->createWithContent('rapor.pdf', "%PDF-1.4\n%%EOF"),
        ])->assertForbidden()
        ->assertJsonPath('code', 'SPMB_UPLOAD_TOKEN_INVALID');
});

test('POF-02 follow-up: security:encrypt-sensitive-settings encrypts legacy plaintext settings idempotently without echoing secrets', function () {
    $legacyToken = 'legacy-plain-whatsapp-secret-987654';
    DB::table('settings')->updateOrInsert(
        ['key' => 'whatsapp_api_token'],
        [
            'value' => $legacyToken,
            'group' => 'whatsapp',
            'type' => 'text',
            'created_at' => now(),
            'updated_at' => now(),
        ]
    );
    Cache::forget('setting_whatsapp_api_token');

    // Dry-run detects plaintext without mutating DB and never prints the raw secret
    $this->artisan('security:encrypt-sensitive-settings', ['--dry-run' => true])
        ->expectsOutputToContain('whatsapp_api_token')
        ->doesntExpectOutputToContain($legacyToken)
        ->assertExitCode(0);

    expect(DB::table('settings')->where('key', 'whatsapp_api_token')->value('value'))
        ->toBe($legacyToken);

    // Real execution encrypts in-place with enc: prefix and keeps decrypted value intact
    $this->artisan('security:encrypt-sensitive-settings')
        ->expectsOutputToContain('[ENCRYPTED] whatsapp_api_token')
        ->doesntExpectOutputToContain($legacyToken)
        ->assertExitCode(0);

    $encryptedRaw = (string) DB::table('settings')->where('key', 'whatsapp_api_token')->value('value');
    expect($encryptedRaw)->toStartWith('enc:')
        ->and($encryptedRaw)->not->toContain($legacyToken)
        ->and(Setting::get('whatsapp_api_token'))->toBe($legacyToken);

    // Re-running is idempotent and leaves ciphertext untouched
    $this->artisan('security:encrypt-sensitive-settings')
        ->expectsOutputToContain('sudah terenkripsi')
        ->assertExitCode(0);

    expect(DB::table('settings')->where('key', 'whatsapp_api_token')->value('value'))
        ->toBe($encryptedRaw);
});
