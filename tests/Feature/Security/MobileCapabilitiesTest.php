<?php

use App\Models\User;
use App\Support\Access\MobileCapabilities;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Sanctum;

/*
 * The app draws its menus from GET me/capabilities. These tests hold that list
 * to what the server enforces: a feature an account does not get is refused
 * when called directly (no bypass by typing the URL or a deep link), and a
 * feature it does get is never stopped at the role gate.
 */

const CAPABILITY_ROLES = [
    'student', 'siswa', 'parent', 'orang_tua', 'guru', 'bk', 'wali_kelas',
    'kepala_sekolah', 'waka_kurikulum', 'waka_kesiswaan', 'staf_tu',
    'petugas_uks', 'admin', 'superadmin', 'alumni', 'merchant',
];

const ROLE_GATE_MESSAGES = ['Anda tidak memiliki akses ke halaman ini.', 'This action is unauthorized.'];

function capabilityUser(string $role): User
{
    return User::factory()->create(['role' => $role, 'must_change_password' => false]);
}

function capabilityKeys(User $user): array
{
    return array_column(MobileCapabilities::for($user), 'key');
}

function callFeature(object $test, string $endpoint)
{
    [$method, $uri] = MobileCapabilities::split($endpoint);

    return $test->json($method, '/'.$uri, []);
}

test('every feature points at a real, signed-in API route', function () {
    $groups = array_keys(MobileCapabilities::groups());

    foreach (MobileCapabilities::registry() as $key => $feature) {
        expect($feature['group'])->toBeIn($groups, "$key: unknown group");
        expect(array_diff($feature['hardware'] ?? [], ['camera', 'location', 'microphone', 'audio_output', 'nfc', 'biometric']))
            ->toBe([], "$key: unknown hardware");

        [$method, $uri] = MobileCapabilities::split($feature['endpoint']);
        $route = Route::getRoutes()->match(Request::create('/'.$uri, $method));
        expect(in_array('auth:sanctum', $route->gatherMiddleware(), true))->toBeTrue("$key: {$feature['endpoint']} is not behind sign-in");
    }
});

test('the capabilities endpoint needs a signed-in user', function () {
    $this->getJson('/api/v1/me/capabilities')->assertUnauthorized();
});

test('the endpoint returns the features this account has', function () {
    $student = capabilityUser('student');
    Sanctum::actingAs($student);

    $response = $this->getJson('/api/v1/me/capabilities')->assertOk()
        ->assertJsonStructure(['success', 'data' => ['role', 'version', 'groups' => [['key', 'title']], 'features' => [['key', 'title', 'group', 'hardware']]]]);

    expect($response->json('data.role'))->toBe('student')
        ->and(array_column($response->json('data.features'), 'key'))->toBe(capabilityKeys($student));
});

test('a hidden feature is refused when called directly', function () {
    foreach (CAPABILITY_ROLES as $role) {
        $user = capabilityUser($role);
        $granted = capabilityKeys($user);
        Sanctum::actingAs($user);
        $calls = 0;

        foreach (MobileCapabilities::registry() as $key => $feature) {
            if (in_array($key, $granted, true)) {
                continue;
            }
            if ($calls > 0 && $calls % 40 === 0) {
                $this->travel(2)->minutes();
            }
            $calls++;
            $status = callFeature($this, $feature['endpoint'])->status();
            expect($status)->toBe(403, "$role reached hidden feature $key ({$feature['endpoint']})");
        }
    }
});

test('a shown feature is never stopped at the role gate', function () {
    foreach (CAPABILITY_ROLES as $role) {
        $user = capabilityUser($role);
        Sanctum::actingAs($user);
        $calls = 0;

        foreach (MobileCapabilities::for($user) as $feature) {
            if ($calls > 0 && $calls % 40 === 0) {
                $this->travel(2)->minutes();
            }
            $calls++;
            $endpoint = MobileCapabilities::registry()[$feature['key']]['endpoint'];
            $response = callFeature($this, $endpoint);
            $roleGate = $response->status() === 403 && in_array($response->json('message'), ROLE_GATE_MESSAGES, true);
            expect($roleGate)->toBeFalse("$role was shown {$feature['key']} but the route refuses it");
        }
    }
});

test('each role sees its own features and nobody else\'s', function () {
    $prefixed = fn (array $keys, string $prefix) => array_values(array_filter($keys, fn ($k) => str_starts_with($k, $prefix)));

    $student = capabilityKeys(capabilityUser('student'));
    expect($student)->toContain('student.schedule', 'student.grades', 'attendance.class_scan', 'profile.change_requests')
        ->and($prefixed($student, 'teacher.'))->toBe([])
        ->and($prefixed($student, 'parent.'))->toBe([])
        ->and($prefixed($student, 'admin.'))->toBe([]);

    $teacher = capabilityKeys(capabilityUser('guru'));
    expect($teacher)->toContain('teacher.sessions', 'teacher.journal', 'teacher.assessments', 'teacher.leave_requests', 'profile.change_requests')
        ->and($prefixed($teacher, 'student.'))->toBe([])
        ->and($prefixed($teacher, 'parent.'))->toBe([])
        ->and($prefixed($teacher, 'admin.'))->toBe([]);

    $parent = capabilityKeys(capabilityUser('parent'));
    expect($parent)->toContain('parent.children', 'parent.messages', 'parent.leave_requests', 'profile.change_requests')
        ->and($prefixed($parent, 'student.'))->toBe([])
        ->and($prefixed($parent, 'teacher.'))->toBe([]);

    // Waka Kesiswaan gets escalated leave request review even without regular teaching schedule.
    expect(capabilityKeys(capabilityUser('waka_kesiswaan')))->toContain('teacher.leave_requests', 'profile.change_requests');

    // Admin: school operator plus leadership-shared dashboards (including C3 escalated leave review)
    // — none of the personal classroom student, parent or teacher features.
    $admin = capabilityKeys(capabilityUser('admin'));
    expect($admin)->toContain('admin.dashboard', 'admin.class_sessions', 'profile.change_requests')
        ->and($prefixed($admin, 'student.'))->toBe([])
        ->and($prefixed($admin, 'parent.'))->toBe([])
        ->and($prefixed($admin, 'teacher.'))->toBe(['teacher.leave_requests']);

    expect(capabilityKeys(capabilityUser('kepala_sekolah')))->toContain('admin.dashboard');
});

test('only superadmin has every feature', function () {
    $all = array_keys(MobileCapabilities::registry());

    expect(capabilityKeys(capabilityUser('superadmin')))->toBe($all);
    foreach (array_diff(CAPABILITY_ROLES, ['superadmin']) as $role) {
        expect(count(capabilityKeys(capabilityUser($role))))->toBeLessThan(count($all), "$role has everything");
    }
});

test('fase 5 capabilities p5 reports, sarpras damage reports, and unified approvals inbox follow route middleware', function () {
    foreach (['student', 'parent', 'guru', 'waka_kurikulum', 'admin'] as $memberRole) {
        expect(capabilityKeys(capabilityUser($memberRole)))
            ->toContain('academic.p5_reports', 'sarpras.damage_reports');
    }

    foreach (['alumni', 'merchant'] as $externalRole) {
        expect(capabilityKeys(capabilityUser($externalRole)))
            ->not->toContain('academic.p5_reports')
            ->not->toContain('sarpras.damage_reports')
            ->not->toContain('approvals.inbox');
    }

    foreach (['guru', 'waka_kurikulum', 'waka_kesiswaan', 'staf_tu', 'kepala_sekolah', 'admin'] as $staffRole) {
        expect(capabilityKeys(capabilityUser($staffRole)))->toContain('approvals.inbox');
    }

    foreach (['student', 'siswa', 'parent', 'orang_tua'] as $nonStaffRole) {
        expect(capabilityKeys(capabilityUser($nonStaffRole)))->not->toContain('approvals.inbox');
    }
});

test('every capability group and feature has non-empty id, en, and ar translations', function () {
    $configGroups = array_keys(config('mobile_features.groups', []));
    $configFeatures = array_keys(config('mobile_features.features', []));

    foreach (['id', 'en', 'ar'] as $locale) {
        $file = base_path("lang/{$locale}/mobile_features.php");
        expect(file_exists($file))->toBeTrue("Missing lang/{$locale}/mobile_features.php");
        $translations = require $file;

        expect($translations['list_message'] ?? '')->not->toBeEmpty();
        expect(array_keys($translations['groups'] ?? []))->toEqualCanonicalizing($configGroups);
        expect(array_keys($translations['features'] ?? []))->toEqualCanonicalizing($configFeatures);

        foreach ($translations['groups'] as $key => $label) {
            expect(trim((string) $label))->not->toBeEmpty("Empty group label {$key} in {$locale}");
        }
        foreach ($translations['features'] as $key => $label) {
            expect(trim((string) $label))->not->toBeEmpty("Empty feature label {$key} in {$locale}");
        }
    }
});

test('capabilities endpoint localizes group and feature titles across id, en, and ar with distinct version hashes', function () {
    $student = capabilityUser('student');
    Sanctum::actingAs($student);

    $this->putJson('/api/v1/me/locale', ['locale' => 'id'])->assertOk();
    $idRes = $this->getJson('/api/v1/me/capabilities')->assertOk();

    $this->putJson('/api/v1/me/locale', ['locale' => 'en'])->assertOk();
    $enRes = $this->getJson('/api/v1/me/capabilities')->assertOk();

    $this->putJson('/api/v1/me/locale', ['locale' => 'ar'])->assertOk();
    $arRes = $this->getJson('/api/v1/me/capabilities')->assertOk();

    $findFeature = fn ($res, string $key) => collect($res->json('data.features'))->firstWhere('key', $key);
    $findGroup = fn ($res, string $key) => collect($res->json('data.groups'))->firstWhere('key', $key);

    expect($idRes->json('message'))->toBe('Daftar fitur untuk akun ini.')
        ->and($enRes->json('message'))->toBe('Available features for this account.')
        ->and($arRes->json('message'))->toBe('قائمة الميزات المتاحة لهذا الحساب.')
        ->and($findFeature($idRes, 'academic.p5_reports')['title'])->toBe('Rapor Projek P5')
        ->and($findFeature($enRes, 'academic.p5_reports')['title'])->toBe('P5 Project Report')
        ->and($findFeature($arRes, 'academic.p5_reports')['title'])->toBe('تقرير مشروع P5')
        ->and($findFeature($idRes, 'sarpras.damage_reports')['hardware'])->toBe(['camera'])
        ->and($findGroup($idRes, 'akademik')['title'])->toBe('Akademik')
        ->and($findGroup($enRes, 'akademik')['title'])->toBe('Academics')
        ->and($findGroup($arRes, 'akademik')['title'])->toBe('الأكاديمية')
        ->and($idRes->json('data.version'))->not->toBe($enRes->json('data.version'))
        ->and($enRes->json('data.version'))->not->toBe($arRes->json('data.version'));
});
