<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Cache::flush();
    Notification::fake();
});

test('unified SULAONE design tokens and FigCraft Code Connect manifest are present and valid', function () {
    $css = file_get_contents(resource_path('css/app.css')) ?: '';

    expect($css)
        ->toContain('--sula-primary: #06684c')
        ->toContain('--sula-paper: #f6f5f0')
        ->toContain('--sula-accent-gold: #8c5d08')
        ->toContain('--sula-canvas: #0e1110')
        ->toContain('Plus Jakarta Sans')
        ->toContain('IBM Plex Sans Arabic')
        ->toContain('.sula-card-accent')
        ->toContain('letter-spacing: 0 !important');

    $figcraftFile = base_path('design/sulaone-design-system.figcraft');
    $connectManifest = base_path('design/figcraft.connect.json');

    expect(is_file($figcraftFile))->toBeTrue()
        ->and(is_file($connectManifest))->toBeTrue();

    $decoded = json_decode((string) file_get_contents($connectManifest), true);
    expect($decoded)->toBeArray()
        ->and($decoded['components'] ?? [])->toHaveCount(7);
});

test('public welcome landing page and login portal render with SULAONE Manuscript Paper and Heritage Emerald system', function () {
    $welcomeHtml = $this->get(route('home'))
        ->assertOk()
        ->getContent();

    expect($welcomeHtml)
        ->toContain('Plus Jakarta Sans')
        ->toContain('#06684C')
        ->toContain('#F6F5F0')
        ->toContain('Sulaone');

    $loginHtml = $this->get(route('login'))
        ->assertOk()
        ->getContent();

    expect($loginHtml)
        ->toContain('sula-card-accent')
        ->toContain('#0F1D18')
        ->toContain('#06684C')
        ->toContain('name="_token"')
        ->toContain('name="email"')
        ->toContain('name="password"');
});

test('authenticated dashboard renders Obsidian Emerald sidebar, responsive mobile bottom navigation, and Arabic RTL mode', function () {
    $admin = User::factory()->create([
        'role' => 'admin',
        'must_change_password' => false,
    ])->fresh();

    $html = $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('bg-[#0F1D18]')
        ->toContain('pb-mobile-nav')
        ->toContain('md:hidden fixed bottom-0')
        ->toContain('border-t-[#C89328]');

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
