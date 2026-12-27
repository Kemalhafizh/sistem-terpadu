<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $appearance->app_name }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ $appearance->favicon_path ? asset('storage/' . $appearance->favicon_path) : asset('images/logo-kotak.png') }}">

    <!-- Fonts: Newsreader (Editorial Display), Plus Jakarta Sans (UI), IBM Plex Mono, IBM Plex Sans Arabic + Amiri -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @php
        $__safe_font = \App\Support\SafeCssSanitizer::cleanFontFamily($appearance->font_family);
        $__safe_primary = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $appearance->primary_color) ? $appearance->primary_color : '#06684C';
        $__safe_secondary = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $appearance->secondary_color) ? $appearance->secondary_color : '#044C37';
        $__safe_sidebar = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $appearance->sidebar_color) ? $appearance->sidebar_color : '#111312';
    @endphp
    @if(app()->getLocale() === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,500&family=Plus+Jakarta+Sans:wght@400;500;600&family={{ str_replace(' ', '+', $__safe_font) }}:wght@400;500;600&display=swap" rel="stylesheet">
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
            --font-sans: {{ app()->getLocale() === 'ar' ? "'IBM Plex Sans Arabic', 'Amiri', ui-sans-serif, sans-serif" : "'Plus Jakarta Sans', '{$__safe_font}', ui-sans-serif, sans-serif" }};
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
<body class="font-sans antialiased min-h-screen bg-[#F9F9F7] dark:bg-[#111211] text-[#141715] dark:text-[#EDEDEB] flex flex-col lg:flex-row">
    <!-- Language Switcher (Top End) -->
    <div class="fixed top-4 end-4 z-50" x-data="{ langOpen: false }">
        <div class="relative">
            <button type="button" @click="langOpen = !langOpen" class="h-9 px-3 rounded-lg bg-white dark:bg-[#161817] border border-[#E5E5DF] dark:border-[#272B29] text-xs font-medium text-[#141715] dark:text-[#EDEDEB] hover:bg-[#F2F2EE] dark:hover:bg-[#1C1F1D] inline-flex items-center gap-1.5 transition-colors cursor-pointer">
                <svg class="w-4 h-4 text-[#6D7470] dark:text-[#787E7A]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5c-.006 2.16-.452 4.28-1.313 6.25L9.302 6.83a17.965 17.965 0 002.39-2.203H12.75z"/></svg>
                <span>{{ strtoupper(app()->getLocale()) }}</span>
            </button>
            <div x-show="langOpen" @click.away="langOpen = false" class="absolute end-0 mt-2 w-36 bg-white dark:bg-[#161817] rounded-lg shadow-sm border border-[#E5E5DF] dark:border-[#272B29] p-1 z-50 space-y-0.5" style="display:none;">
                <form action="{{ route('preferences.locale', 'id') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-start px-3 py-2 rounded-md text-xs font-medium hover:bg-[#F2F2EE] dark:hover:bg-[#1C1F1D] flex items-center justify-between {{ app()->getLocale() === 'id' ? 'text-[#06684C] dark:text-[#3FB984]' : 'text-[#4C524E] dark:text-[#A1A6A3]' }}">
                        <span>Indonesia</span>
                        @if(app()->getLocale() === 'id')
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </button>
                </form>
                <form action="{{ route('preferences.locale', 'en') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-start px-3 py-2 rounded-md text-xs font-medium hover:bg-[#F2F2EE] dark:hover:bg-[#1C1F1D] flex items-center justify-between {{ app()->getLocale() === 'en' ? 'text-[#06684C] dark:text-[#3FB984]' : 'text-[#4C524E] dark:text-[#A1A6A3]' }}">
                        <span>English</span>
                        @if(app()->getLocale() === 'en')
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </button>
                </form>
                <form action="{{ route('preferences.locale', 'ar') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-start px-3 py-2 rounded-md text-xs font-medium hover:bg-[#F2F2EE] dark:hover:bg-[#1C1F1D] flex items-center justify-between {{ app()->getLocale() === 'ar' ? 'text-[#06684C] dark:text-[#3FB984]' : 'text-[#4C524E] dark:text-[#A1A6A3]' }}">
                        <span>العربية</span>
                        @if(app()->getLocale() === 'ar')
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Desktop Editorial Campus Photography Panel (50% width) -->
    <section class="hidden lg:flex lg:w-1/2 relative overflow-hidden flex-col justify-between p-12 xl:p-16 bg-[#111312] text-white border-e border-[#1E2321]">
        @if($appearance->login_background_path)
            <img src="{{ asset('storage/' . $appearance->login_background_path) }}" class="absolute inset-0 w-full h-full object-cover opacity-55 pointer-events-none" alt="{{ __('Lingkungan Sekolah') }}">
        @else
            <img src="{{ asset('images/login-hero.jpg') }}" class="absolute inset-0 w-full h-full object-cover opacity-55 pointer-events-none" alt="{{ school_short_name() }}">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-[#0D0F0E] via-[#0D0F0E]/55 to-[#0D0F0E]/35 pointer-events-none"></div>

        <!-- Official School Crest Lockup -->
        <div class="relative z-10 flex items-center gap-3">
            <div class="w-11 h-11 rounded-lg bg-white p-1.5 flex items-center justify-center shrink-0">
                <img src="{{ $appearance->logo_path ? asset('storage/' . $appearance->logo_path) : asset('images/logo-kotak.png') }}" class="w-full h-full object-contain" alt="Logo {{ school_short_name() }}">
            </div>
            <div>
                <p class="text-sm font-medium text-white leading-tight">Sulaone</p>
                <p class="text-xs text-[#D5DAD7] mt-0.5">{{ school_name() }}</p>
            </div>
        </div>

        <!-- Quiet Editorial Statement Sitting in Calm Lower Space -->
        <div class="relative z-10 max-w-md space-y-4">
            <h1 class="font-display text-4xl xl:text-[44px] font-normal text-white leading-[1.12] tracking-tight">
                {{ __('Sistem Informasi Sekolah Terpadu') }}
            </h1>
            <p class="text-sm text-[#D5DAD7] leading-relaxed">
                {{ __('Satu akun untuk layanan akademik, presensi kelas, pembinaan karakter BUSI, pemetaan SNBP, serta dokumen kelulusan resmi.') }}
            </p>
            <div class="pt-4 border-t border-white/15 flex items-center justify-between text-xs text-[#A7AEA9]">
                <span>{{ school_foundation_name() }}</span>
                <span>{{ school_short_name() }}</span>
            </div>
        </div>
    </section>

    <!-- Main Form / Public Verification Surface (100% Mobile/Tablet, 50% Desktop) -->
    <main class="flex-1 flex flex-col justify-between px-4 py-8 sm:px-8 md:px-12 lg:px-16">
        <!-- Compact Brand Header (Mobile & Tablet) -->
        <div class="lg:hidden flex flex-col items-center text-center pt-6 pb-4">
            <div class="w-12 h-12 rounded-lg bg-white dark:bg-[#161817] border border-[#E5E5DF] dark:border-[#272B29] p-1.5 mb-3 flex items-center justify-center">
                <img src="{{ $appearance->logo_path ? asset('storage/' . $appearance->logo_path) : asset('images/logo-kotak.png') }}" class="w-full h-full object-contain" alt="Logo {{ school_short_name() }}">
            </div>
            <p class="text-base font-medium text-[#141715] dark:text-[#EDEDEB]">Sulaone</p>
            <p class="text-xs text-[#6D7470] dark:text-[#787E7A] mt-0.5">{{ school_short_name() }}</p>
        </div>

        <!-- Centered Form Container -->
        <div class="my-auto w-full max-w-[420px] mx-auto">
            <div class="bg-white dark:bg-[#161817] border border-[#E5E5DF] dark:border-[#272B29] rounded-xl p-6 sm:p-8 sula-card">
                @if(request()->routeIs('login'))
                    <div class="mb-6">
                        <h2 class="text-xl font-medium text-[#141715] dark:text-[#EDEDEB] tracking-tight">{{ __('Masuk Akun') }}</h2>
                        <p class="text-sm text-[#4C524E] dark:text-[#A1A6A3] mt-1">{{ __('Silakan masuk untuk mengakses layanan portal akademik.') }}</p>
                    </div>
                @endif

                {{ $slot }}
            </div>
        </div>

        <!-- Calm Footer -->
        <footer class="pt-6 text-center text-xs text-[#6D7470] dark:text-[#787E7A]">
            @if(str_contains($appearance->footer_text, '©') || str_contains($appearance->footer_text, '&copy;') || preg_match('/\b\d{4}\b/', $appearance->footer_text))
                {{ $appearance->footer_text }}
            @else
                &copy; {{ date('Y') }} {{ $appearance->footer_text }}
            @endif
        </footer>
    </main>
</body>
</html>
