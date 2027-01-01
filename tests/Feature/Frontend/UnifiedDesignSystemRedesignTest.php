<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Cache::flush();
    Notification::fake();
});

test('unified SULAONE 2026 Apple HIG iOS 27 & macOS 27 Golden Gate design tokens and FigCraft Code Connect manifest are present and valid', function () {
    $css = file_get_contents(resource_path('css/app.css')) ?: '';

    expect($css)
        ->toContain('--sula-primary: #006b4f')
        ->toContain('--sula-bg: #f2f2f7')
        ->toContain('--sula-bg: #000000')
        ->toContain('--sula-surface: #1c1c1e')
        ->toContain('rgba(50, 50, 54, 0.94)')
        ->toContain('border-radius: 18px')
        ->toContain('--font-display:')
        ->toContain('Instrument Serif')
        ->toContain('Plus Jakarta Sans')
        ->toContain('IBM Plex Mono')
        ->toContain('IBM Plex Sans Arabic')
        ->toContain('.sula-card')
        ->toContain('.sula-glass-nav')
        ->toContain('.sula-glass-dock')
        ->toContain('--sula-spring:')
        ->toContain('@view-transition')
        ->toContain('prefers-reduced-motion')
        ->toContain('prefers-reduced-transparency')
        ->toContain('letter-spacing: 0 !important');

    $figcraftFile = base_path('design/sulaone-design-system.figcraft');
    $connectManifest = base_path('design/figcraft.connect.json');

    expect(is_file($figcraftFile))->toBeTrue()
        ->and(is_file($connectManifest))->toBeTrue();

    $decoded = json_decode((string) file_get_contents($connectManifest), true);
    expect($decoded)->toBeArray()
        ->and($decoded['links'] ?? [])->toHaveCount(7);
});

test('public welcome landing page and login portal use 2026 handcrafted editorial design with official school logos and zero AI-slop tokens', function () {
    $welcomeHtml = $this->get(route('home'))
        ->assertOk()
        ->getContent();

    expect($welcomeHtml)
        ->toContain('Instrument+Serif')
        ->toContain('Plus+Jakarta+Sans')
        ->toContain('#006B4F')
        ->toContain('#FAF9F6')
        ->toContain('sula-glass-nav')
        ->toContain('sula-glass-dock')
        ->toContain('Sulaone')
        ->toContain('images/logo-lonjong.png')
        ->toContain('images/logo-kotak.png')
        ->toContain('images/login-hero.jpg')
        ->not->toContain('bg-indigo-')
        ->not->toContain('font-black')
        ->not->toContain('uppercase tracking-widest');

    $loginHtml = $this->get(route('login'))
        ->assertOk()
        ->getContent();

    expect($loginHtml)
        ->toContain('sula-card')
        ->toContain('Instrument+Serif')
        ->toContain('#006B4F')
        ->toContain('#F2F2F7')
        ->toContain('images/logo-kotak.png')
        ->toContain('name="_token"')
        ->toContain('name="email"')
        ->toContain('name="password"')
        ->not->toContain('font-black');
});

test('authenticated dashboard renders adaptive macOS 27 Golden Gate sidebar with accent icons, official school logo, iOS 27 floating capsule mobile dock, and Arabic RTL mode without AI slop', function () {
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
        ->toContain('bg-[#FBFBFD]')
        ->toContain('text-[#006B4F]/70')
        ->toContain('dark:bg-[#0D3828]')
        ->toContain('images/logo-kotak.png')
        ->toContain('pb-mobile-nav')
        ->toContain('sula-glass-dock')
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
