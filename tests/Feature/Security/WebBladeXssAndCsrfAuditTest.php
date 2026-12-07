<?php

declare(strict_types=1);

use App\Models\AppearanceSetting;
use App\Models\Classroom;
use App\Models\LetterTemplate;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Cache::flush();
    Notification::fake();
});

test('all non-vendor Blade views sanitize raw {!! ... !!} output with SafeHtmlSanitizer or approved safe expressions', function () {
    $viewsRoot = resource_path('views');
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsRoot));
    $violations = [];

    foreach ($iterator as $file) {
        if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($viewsRoot) + 1));
        if (str_starts_with($relative, 'vendor/') || str_starts_with($relative, 'scribe/')) {
            continue;
        }

        $content = file_get_contents($file->getPathname()) ?: '';
        if (! preg_match_all('/\{!!(.*?)!!\}/s', $content, $matches, PREG_OFFSET_CAPTURE)) {
            continue;
        }

        foreach ($matches[1] as [$rawExpr, $offset]) {
            $expr = trim($rawExpr);
            $isApproved = str_contains($expr, 'SafeHtmlSanitizer::clean(')
                || preg_match('/^nl2br\(\s*e\(/', $expr) === 1
                || str_starts_with($expr, 'json_encode(')
                || $expr === "app()->getLocale() === 'ar' ? 'dir=\"rtl\"' : 'dir=\"ltr\"'"
                || ($relative === 'layouts/app.blade.php' && $expr === '$__custom_css')
                || ($relative === 'layouts/guest.blade.php' && in_array($expr, ['$__custom_css', "'<' . 'style>' . \$brandingStyles . '</' . 'style>'"], true))
                || ($relative === 'components/stat-card.blade.php' && $expr === '$icon')
                || ($relative === 'parent-portal/dashboard.blade.php' && $expr === "\$item['icon']");

            if (! $isApproved) {
                $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                $violations[] = "{$relative}:{$line} -> {!! {$expr} !!}";
            }
        }
    }

    expect($violations)->toBe([], 'Ditemukan raw Blade output tanpa sanitasi: '.implode('; ', $violations));
});

test('all non-GET Blade forms include @csrf protection and no GET link triggers impersonation or reset_all', function () {
    $viewsRoot = resource_path('views');
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsRoot));
    $missingCsrf = [];
    $unsafeGetActions = [];

    foreach ($iterator as $file) {
        if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
            continue;
        }

        $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($viewsRoot) + 1));
        if (str_starts_with($relative, 'vendor/') || str_starts_with($relative, 'scribe/')) {
            continue;
        }

        $content = file_get_contents($file->getPathname()) ?: '';

        if (preg_match_all('/<form\b([^>]*)>(.*?)<\/form>/is', $content, $forms, PREG_SET_ORDER | PREG_OFFSET_CAPTURE)) {
            foreach ($forms as $form) {
                $attrs = $form[1][0];
                $body = $form[2][0];
                $offset = $form[0][1];

                $method = 'GET';
                if (preg_match('/\bmethod\s*=\s*["\']?([a-zA-Z]+)/i', $attrs, $m)) {
                    $method = strtoupper($m[1]);
                }

                if ($method === 'GET') {
                    continue;
                }

                $hasCsrf = str_contains($body, '@csrf')
                    || str_contains($body, 'csrf_field()')
                    || str_contains($body, '_token');

                if (! $hasCsrf && preg_match_all("/@include\(\s*'([^']+)'/", $body, $includes)) {
                    foreach ($includes[1] as $partialName) {
                        $partialPath = $viewsRoot.'/'.str_replace('.', '/', $partialName).'.blade.php';
                        if (is_file($partialPath)) {
                            $partialContent = file_get_contents($partialPath) ?: '';
                            if (str_contains($partialContent, '@csrf') || str_contains($partialContent, 'csrf_field()')) {
                                $hasCsrf = true;
                                break;
                            }
                        }
                    }
                }

                if (! $hasCsrf) {
                    $line = substr_count(substr($content, 0, $offset), "\n") + 1;
                    $missingCsrf[] = "{$relative}:{$line} (method={$method})";
                }
            }
        }

        if (preg_match('/<a\b[^>]*href[^>]*impersonate\.(?:take|leave)/i', $content)) {
            $unsafeGetActions[] = "{$relative}: GET link to impersonate route";
        }
        if (preg_match('/credentials-pdf\?[^"\']*reset_all/i', $content)) {
            $unsafeGetActions[] = "{$relative}: GET link with reset_all query";
        }
    }

    expect($missingCsrf)->toBe([], 'Form POST tanpa @csrf: '.implode('; ', $missingCsrf))
        ->and($unsafeGetActions)->toBe([], 'Tindakan sensitif memakai GET: '.implode('; ', $unsafeGetActions));
});

test('letters.create sanitizes template header/body HTML and escapes Alpine live-preview substitutions', function () {
    $tu = User::factory()->create(['role' => 'staf_tu', 'must_change_password' => false])->fresh();
    $template = LetterTemplate::create([
        'name' => 'Surat Keterangan Aktif',
        'code' => 'SKA-XSS',
        'body_template' => '<p>Menerangkan bahwa {{keperluan}}</p><script>window.__letterBodyXss=1</script>',
        'header_html' => '<div class="kop">KOP RESMI</div><img src="x" onerror="window.__headerXss=1">',
        'required_fields' => ['keperluan'],
        'is_active' => true,
    ]);

    $html = $this->actingAs($tu)
        ->get(route('letters.create', ['template_id' => $template->id]))
        ->assertOk()
        ->getContent();

    expect($html)
        ->toContain('KOP RESMI')
        ->not->toContain('window.__letterBodyXss')
        ->not->toContain('window.__headerXss')
        ->not->toContain('<img src="x"')
        ->toContain('escapeHtml(value)')
        ->toContain('this.escapeHtml(val)');
});

test('layouts/guest and layouts/app neutralize style-tag breakout in custom_css while preserving valid CSS', function () {
    $setting = AppearanceSetting::query()->first() ?? AppearanceSetting::create([
        'app_name' => 'Sulaone',
        'primary_color' => '#059669',
        'secondary_color' => '#047857',
        'sidebar_color' => '#064e3b',
        'font_family' => 'Inter',
    ]);
    $setting->update([
        'custom_css' => '.brand-card > .title { color: #059669; }</style><script>window.__cssBreakout=1</script>',
    ]);
    Cache::flush();

    $guestHtml = $this->get(route('login'))->assertOk()->getContent();
    expect($guestHtml)
        ->toContain('.brand-card > .title { color: #059669; }')
        ->not->toContain('<script>window.__cssBreakout')
        ->not->toContain('</style><script>');

    $user = User::factory()->create(['role' => 'staf_tu', 'must_change_password' => false])->fresh();
    $appHtml = $this->actingAs($user)->get('/dashboard')->assertOk()->getContent();
    expect($appHtml)
        ->toContain('.brand-card > .title { color: #059669; }')
        ->not->toContain('<script>window.__cssBreakout')
        ->not->toContain('</style><script>');
});

test('admin audit logs, library circulation, latex toolbar, and classroom credential reset forms follow anti-XSS and POST CSRF rules', function () {
    $logsSource = file_get_contents(resource_path('views/admin/logs/index.blade.php')) ?: '';
    expect($logsSource)
        ->toContain('function escapeLogHtml(value)')
        ->toContain('${escapeLogHtml(oldDisplay)}')
        ->toContain('${escapeLogHtml(newDisplay)}');

    $circulationSource = file_get_contents(resource_path('views/library/circulation.blade.php')) ?: '';
    expect($circulationSource)
        ->toContain('titleEl.textContent = String(loan.title ?? \'\')')
        ->not->toContain("onclick=\"confirmReturn('\${loan.id}'");

    $latexSource = file_get_contents(resource_path('views/components/latex-toolbar.blade.php')) ?: '';
    expect($latexSource)
        ->toContain('x-text="latexPreview"')
        ->not->toContain('x-html="latexPreview"');

    $admin = User::factory()->create(['role' => 'admin', 'must_change_password' => false])->fresh();
    $classroom = Classroom::factory()->create(['name' => 'X-1', 'academic_year' => '2026/2027']);
    $studentUser = User::factory()->create(['role' => 'siswa', 'must_change_password' => false])->fresh();
    Student::factory()->create(['user_id' => $studentUser->id, 'classroom_id' => $classroom->id, 'status' => 'active']);

    $studentAccountsHtml = $this->actingAs($admin)
        ->get(route('student-accounts.index', ['classroom_id' => $classroom->id]))
        ->assertOk()
        ->getContent();
    expect($studentAccountsHtml)
        ->toContain('action="'.route('classrooms.credentials-pdf.reset-all', $classroom->id).'"')
        ->toContain('name="_token"');

    $usersIndexHtml = $this->actingAs($admin)
        ->get(route('users.index'))
        ->assertOk()
        ->getContent();
    expect($usersIndexHtml)
        ->toContain('/credentials-pdf/reset-all')
        ->toContain('action="'.route('admin.impersonate.take', $studentUser).'"');
});
