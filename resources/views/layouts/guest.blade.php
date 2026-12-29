<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $appearance->app_name }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ $appearance->favicon_path ? asset('storage/' . $appearance->favicon_path) : asset('images/logo-kotak.png') }}">

    <!-- Fonts: Instrument Serif + Newsreader (Editorial Display), Plus Jakarta Sans (UI), IBM Plex Mono, IBM Plex Sans Arabic + Amiri -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @php
        $__safe_font = \App\Support\SafeCssSanitizer::cleanFontFamily($appearance->font_family);
        $__safe_primary = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $appearance->primary_color) ? $appearance->primary_color : '#006B4F';
        $__safe_secondary = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $appearance->secondary_color) ? $appearance->secondary_color : '#00543E';
        $__safe_sidebar = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $appearance->sidebar_color) ? $appearance->sidebar_color : '#111113';
    @endphp
    @if(app()->getLocale() === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Newsreader:opsz,wght@6..72,400;6..72,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        :root {
            --color-primary-500: {{ $__safe_primary }};
            --color-primary-600: {{ $__safe_primary }};
            --color-primary-700: {{ $__safe_secondary }};
            --color-primary-800: {{ $__safe_sidebar }};
            --color-primary-900: {{ $__safe_sidebar }};
            --color-primary-950: {{ $__safe_sidebar }};
            --font-sans: {{ app()->getLocale() === 'ar' ? "'IBM Plex Sans Arabic', 'Amiri', ui-sans-serif, sans-serif" : "'Plus Jakarta Sans', '{$__safe_font}', -apple-system, BlinkMacSystemFont, ui-sans-serif, sans-serif" }};
        }
        body { font-family: var(--font-sans); }
    </style>

    @if($appearance->custom_css)
        @php
            $__custom_css = \App\Support\SafeCssSanitizer::clean($appearance->custom_css);
        @endphp
        @if($__custom_css !== '')
            <style>{!! $__custom_css !!}</style>
        @endif
    @endif
</head>
<body class="font-sans antialiased min-h-screen bg-[#F2F2F7] dark:bg-black text-[#0B0B0F] dark:text-white flex flex-col lg:flex-row">
    <!-- Language Switcher (Floating Capsule Top End) -->
    <div class="fixed top-4 end-4 z-50" x-data="{ langOpen: false }">
        <div class="relative">
            <button type="button" @click="langOpen = !langOpen" class="h-9 px-3.5 rounded-full bg-white/90 dark:bg-[#1C1C1E]/90 backdrop-blur-xl border border-black/[0.08] dark:border-white/[0.1] text-xs font-semibold text-[#0B0B0F] dark:text-white hover:bg-white dark:hover:bg-[#2C2C2E] inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <svg class="w-4 h-4 text-[#5C5C62] dark:text-[#98989F]" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5c-.006 2.16-.452 4.28-1.313 6.25L9.302 6.83a17.965 17.965 0 002.39-2.203H12.75z"/></svg>
                <span>{{ strtoupper(app()->getLocale()) }}</span>
            </button>
            <div x-show="langOpen" @click.away="langOpen = false" class="absolute end-0 mt-2 w-36 bg-white dark:bg-[#1C1C1E] rounded-2xl shadow-[0_12px_32px_rgba(0,0,0,0.12)] border border-black/[0.08] dark:border-white/[0.1] p-1.5 z-50 space-y-0.5" style="display:none;">
                <form action="{{ route('preferences.locale', 'id') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-start px-3 py-2 rounded-xl text-xs font-medium hover:bg-[#F2F2F7] dark:hover:bg-[#2C2C2E] flex items-center justify-between {{ app()->getLocale() === 'id' ? 'text-[#006B4F] dark:text-[#30D18D] font-semibold' : 'text-[#5C5C62] dark:text-[#98989F]' }}">
                        <span>Indonesia</span>
                        @if(app()->getLocale() === 'id')
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </button>
                </form>
                <form action="{{ route('preferences.locale', 'en') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-start px-3 py-2 rounded-xl text-xs font-medium hover:bg-[#F2F2F7] dark:hover:bg-[#2C2C2E] flex items-center justify-between {{ app()->getLocale() === 'en' ? 'text-[#006B4F] dark:text-[#30D18D] font-semibold' : 'text-[#5C5C62] dark:text-[#98989F]' }}">
                        <span>English</span>
                        @if(app()->getLocale() === 'en')
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </button>
                </form>
                <form action="{{ route('preferences.locale', 'ar') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-start px-3 py-2 rounded-xl text-xs font-medium hover:bg-[#F2F2F7] dark:hover:bg-[#2C2C2E] flex items-center justify-between {{ app()->getLocale() === 'ar' ? 'text-[#006B4F] dark:text-[#30D18D] font-semibold' : 'text-[#5C5C62] dark:text-[#98989F]' }}">
                        <span>العربية</span>
                        @if(app()->getLocale() === 'ar')
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Desktop Editorial Courtyard Photography Panel (52% width) -->
    <section class="hidden lg:flex lg:w-[52%] relative overflow-hidden flex-col justify-between p-12 xl:p-16 bg-[#0B0D0C] text-white">
        @if($appearance->login_background_path)
            <img src="{{ asset('storage/' . $appearance->login_background_path) }}" class="absolute inset-0 w-full h-full object-cover opacity-70 pointer-events-none" alt="{{ __('Lingkungan Sekolah') }}">
        @else
            <img src="{{ asset('images/login-hero.jpg') }}" class="absolute inset-0 w-full h-full object-cover opacity-70 pointer-events-none" alt="{{ school_short_name() }}">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-[#090B0A] via-[#090B0A]/40 to-[#090B0A]/25 pointer-events-none"></div>

        <!-- Floating Liquid Glass Official School Crest -->
        <div class="relative z-10 inline-flex items-center gap-3 self-start px-3.5 py-2.5 rounded-2xl bg-black/35 backdrop-blur-xl border border-white/15">
            <div class="w-10 h-10 rounded-xl bg-white p-1.5 flex items-center justify-center shrink-0">
                <img src="{{ $appearance->logo_path ? asset('storage/' . $appearance->logo_path) : asset('images/logo-kotak.png') }}" class="w-full h-full object-contain" alt="Logo {{ school_short_name() }}">
            </div>
            <div class="pe-1">
                <p class="text-sm font-semibold text-white leading-tight">Sulaone</p>
                <p class="text-xs text-white/80 mt-0.5">{{ school_name() }}</p>
            </div>
        </div>

        <!-- Editorial Monograph Statement -->
        <div class="relative z-10 max-w-lg space-y-5">
            <h1 class="font-display text-5xl xl:text-[56px] font-normal text-white leading-[1.03] tracking-[-0.02em]">
                {{ __('Sistem Informasi Sekolah Terpadu') }}
            </h1>
            <p class="text-[15px] text-white/80 leading-relaxed max-w-md">
                {{ __('Satu akun untuk layanan akademik, presensi kelas, pembinaan karakter BUSI, pemetaan SNBP, serta dokumen kelulusan resmi.') }}
            </p>
            <div class="pt-5 border-t border-white/15 flex items-center justify-between text-xs text-white/65">
                <span>{{ school_foundation_name() }}</span>
                <span class="font-mono-tabular">{{ school_short_name() }}</span>
            </div>
        </div>
    </section>

    <!-- Main Sign-In / Verification Surface (100% Mobile/Tablet, 48% Desktop) -->
    <main class="flex-1 flex flex-col justify-between px-4 py-8 sm:px-8 md:px-12 lg:px-16">
        <!-- Compact Brand Header (Mobile & Tablet) -->
        <div class="lg:hidden flex flex-col items-center text-center pt-6 pb-4">
            <div class="w-14 h-14 rounded-2xl bg-white dark:bg-[#1C1C1E] border border-black/[0.06] dark:border-white/[0.08] p-2 mb-3 flex items-center justify-center shadow-[0_2px_8px_rgba(0,0,0,0.04)]">
                <img src="{{ $appearance->logo_path ? asset('storage/' . $appearance->logo_path) : asset('images/logo-kotak.png') }}" class="w-full h-full object-contain" alt="Logo {{ school_short_name() }}">
            </div>
            <p class="text-base font-semibold text-[#0B0B0F] dark:text-white tracking-tight">Sulaone</p>
            <p class="text-xs text-[#5C5C62] dark:text-[#98989F] mt-0.5">{{ school_short_name() }}</p>
        </div>

        <!-- Centered Cupertino Grouped Card -->
        <div class="my-auto w-full max-w-[420px] mx-auto">
            <div class="sula-card p-6 sm:p-8">
                @if(request()->routeIs('login'))
                    <div class="mb-6">
                        <h2 class="text-2xl font-semibold text-[#0B0B0F] dark:text-white tracking-tight">{{ __('Masuk Akun') }}</h2>
                        <p class="text-sm text-[#5C5C62] dark:text-[#98989F] mt-1">{{ __('Silakan masuk untuk mengakses layanan portal akademik.') }}</p>
                    </div>
                @endif

                {{ $slot }}
            </div>
        </div>

        <!-- Calm Footer -->
        <footer class="pt-6 text-center text-xs text-[#8E8E93]">
            @if(str_contains($appearance->footer_text, '©') || str_contains($appearance->footer_text, '&copy;') || preg_match('/\b\d{4}\b/', $appearance->footer_text))
                {{ $appearance->footer_text }}
            @else
                &copy; {{ date('Y') }} {{ $appearance->footer_text }}
            @endif
        </footer>
    </main>
</body>
</html>
