<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Cache::flush();
    Notification::fake();
});

test('unified SULAONE Ghost-Mode design tokens and FigCraft Code Connect manifest are present and valid', function () {
    $css = file_get_contents(resource_path('css/app.css')) ?: '';

    expect($css)
        ->toContain('--sula-primary: #06684c')
        ->toContain('--sula-bg: #f9f9f7')
        ->toContain('--sula-bg: #111211')
        ->toContain('--font-display:')
        ->toContain('Newsreader')
        ->toContain('Plus Jakarta Sans')
        ->toContain('IBM Plex Mono')
        ->toContain('IBM Plex Sans Arabic')
        ->toContain('.sula-card')
        ->toContain('letter-spacing: 0 !important');

    $figcraftFile = base_path('design/sulaone-design-system.figcraft');
    $connectManifest = base_path('design/figcraft.connect.json');

    expect(is_file($figcraftFile))->toBeTrue()
        ->and(is_file($connectManifest))->toBeTrue();

    $decoded = json_decode((string) file_get_contents($connectManifest), true);
    expect($decoded)->toBeArray()
        ->and($decoded['links'] ?? [])->toHaveCount(7);
});

test('public welcome landing page and login portal use calm editorial design with official school logos and zero AI-slop pills', function () {
    $welcomeHtml = $this->get(route('home'))
        ->assertOk()
        ->getContent();

    expect($welcomeHtml)
        ->toContain('Newsreader')
        ->toContain('Plus Jakarta Sans')
        ->toContain('#06684C')
        ->toContain('#F9F9F7')
        ->toContain('Sulaone')
        ->toContain('images/logo-lonjong.png')
        ->toContain('images/logo-kotak.png')
        ->toContain('images/login-hero.jpg')
        ->not->toContain('bg-indigo-')
        ->not->toContain('font-black');

    $loginHtml = $this->get(route('login'))
        ->assertOk()
        ->getContent();

    expect($loginHtml)
        ->toContain('sula-card')
        ->toContain('Newsreader')
        ->toContain('#06684C')
        ->toContain('images/logo-kotak.png')
        ->toContain('name="_token"')
        ->toContain('name="email"')
        ->toContain('name="password"')
        ->not->toContain('font-black');
});

test('authenticated dashboard renders quiet graphite sidebar, official school logo, responsive mobile bottom navigation, and Arabic RTL mode without AI slop', function () {
    expect(is_file(public_path('images/logo-kotak.png')))->toBeTrue()
        ->and(is_file(public_path('images/logo-lonjong.png')))->toBeTrue();

    $admin = User::factory()->create([
        'role' => 'admin',
        'must_change_password' => false,
    ])->fresh();

    $html = $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('bg-[#111312]')
        ->toContain('images/logo-kotak.png')
        ->toContain('pb-mobile-nav')
        ->toContain('md:hidden fixed bottom-0')
        ->not->toContain('bg-indigo-')
        ->not->toContain('font-black')
        ->not->toContain('uppercase tracking-widest');

    $admin->update(['preferred_locale' => 'ar']);

    $rtlHtml = $this->actingAs($admin->fresh())
        ->withSession(['locale' => 'ar'])
        ->get(route('dashboard'))
        ->assertOk()
        ->getContent();

    expect($rtlHtml)
        ->toContain('dir="rtl"')
        ->toContain('IBM Plex Sans Arabic');
});
