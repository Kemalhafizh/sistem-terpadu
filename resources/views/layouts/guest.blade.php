<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $appearance->app_name }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ $appearance->favicon_path ? asset('storage/' . $appearance->favicon_path) : asset('images/logo-kotak.png') }}">

    <!-- Fonts: Plus Jakarta Sans & IBM Plex Sans Arabic -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @php
        $__safe_font = \App\Support\SafeCssSanitizer::cleanFontFamily($appearance->font_family);
        $__safe_primary = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $appearance->primary_color) ? $appearance->primary_color : '#06684C';
        $__safe_secondary = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $appearance->secondary_color) ? $appearance->secondary_color : '#044432';
        $__safe_sidebar = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $appearance->sidebar_color) ? $appearance->sidebar_color : '#0F1D18';
    @endphp
    @if(app()->getLocale() === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&family={{ str_replace(' ', '+', $__safe_font) }}:wght@400;500;600;700&display=swap" rel="stylesheet">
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
<body class="font-sans antialiased min-h-screen bg-[#F6F5F0] dark:bg-[#0E1110] text-[#141815] dark:text-[#ECEEEB] flex flex-col lg:flex-row">
    <!-- Language Switcher (Top End) -->
    <div class="fixed top-4 end-4 z-50" x-data="{ langOpen: false }">
        <div class="relative">
            <button type="button" @click="langOpen = !langOpen" class="h-9 px-3 rounded-lg bg-white dark:bg-[#151917] border border-[#DAD7CC] dark:border-[#2D3531] text-xs font-medium text-[#141815] dark:text-[#ECEEEB] hover:bg-[#EEECE5] dark:hover:bg-[#1F2522] inline-flex items-center gap-1.5 transition-colors">
                <svg class="w-4 h-4 text-[#06684C] dark:text-[#56CF9E]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5c-.006 2.16-.452 4.28-1.313 6.25L9.302 6.83a17.965 17.965 0 002.39-2.203H12.75z"/></svg>
                <span>{{ strtoupper(app()->getLocale()) }}</span>
            </button>
            <div x-show="langOpen" @click.away="langOpen = false" class="absolute end-0 mt-2 w-36 bg-white dark:bg-[#151917] rounded-xl shadow-lg border border-[#DAD7CC] dark:border-[#2D3531] p-1 z-50 space-y-0.5" style="display:none;">
                <form action="{{ route('preferences.locale', 'id') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-start px-3 py-2 rounded-lg text-xs font-medium hover:bg-[#F6F5F0] dark:hover:bg-[#1F2522] flex items-center justify-between {{ app()->getLocale() === 'id' ? 'text-[#06684C] dark:text-[#56CF9E] font-semibold' : 'text-[#4B524D] dark:text-[#A7B0AA]' }}">
                        <span>Indonesia</span>
                        @if(app()->getLocale() === 'id')
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.25" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </button>
                </form>
                <form action="{{ route('preferences.locale', 'en') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-start px-3 py-2 rounded-lg text-xs font-medium hover:bg-[#F6F5F0] dark:hover:bg-[#1F2522] flex items-center justify-between {{ app()->getLocale() === 'en' ? 'text-[#06684C] dark:text-[#56CF9E] font-semibold' : 'text-[#4B524D] dark:text-[#A7B0AA]' }}">
                        <span>English</span>
                        @if(app()->getLocale() === 'en')
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.25" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </button>
                </form>
                <form action="{{ route('preferences.locale', 'ar') }}" method="POST">
                    @csrf
                    <button type="submit" class="w-full text-start px-3 py-2 rounded-lg text-xs font-medium hover:bg-[#F6F5F0] dark:hover:bg-[#1F2522] flex items-center justify-between {{ app()->getLocale() === 'ar' ? 'text-[#06684C] dark:text-[#56CF9E] font-semibold' : 'text-[#4B524D] dark:text-[#A7B0AA]' }}">
                        <span>العربية</span>
                        @if(app()->getLocale() === 'ar')
                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.25" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Desktop Editorial Brand Panel (46% width) -->
    <section class="hidden lg:flex lg:w-[46%] relative overflow-hidden flex-col justify-between p-12 xl:p-16 bg-[#0F1D18] text-white border-e border-[#243D33]">
        <div class="absolute inset-x-0 top-0 h-1 bg-[#C89328]"></div>

        @if($appearance->login_background_path)
            <img src="{{ asset('storage/' . $appearance->login_background_path) }}" class="absolute inset-0 w-full h-full object-cover opacity-20 pointer-events-none" alt="{{ __('Lingkungan Sekolah') }}">
        @else
            <img src="{{ asset('images/login-hero.jpg') }}" class="absolute inset-0 w-full h-full object-cover opacity-20 pointer-events-none" alt="{{ school_short_name() }}">
        @endif
        <div class="absolute inset-0 bg-gradient-to-t from-[#091310] via-[#0F1D18]/85 to-[#0F1D18]/75 pointer-events-none"></div>

        <!-- Institutional Lockup -->
        <div class="relative z-10 flex items-center gap-3.5">
            <div class="w-12 h-12 rounded-xl bg-white p-1.5 flex items-center justify-center shrink-0">
                <img src="{{ $appearance->logo_path ? asset('storage/' . $appearance->logo_path) : asset('images/logo-kotak.png') }}" class="w-full h-full object-contain" alt="Logo {{ school_short_name() }}">
            </div>
            <div>
                <p class="text-base font-semibold text-white leading-tight">Sulaone</p>
                <p class="text-xs text-[#9BB3A8] mt-0.5">{{ school_name() }}</p>
            </div>
        </div>

        <!-- Core Institutional Narrative -->
        <div class="relative z-10 space-y-6 my-auto py-10 max-w-md">
            <div class="space-y-3">
                <p class="text-xs font-medium text-[#E4B95E]">{{ __('Portal Akademik & Layanan Terpadu') }}</p>
                <h1 class="text-3xl xl:text-4xl font-semibold text-white leading-tight tracking-tight">
                    {{ __('Sistem Informasi Sekolah Terpadu') }}
                </h1>
                <p class="text-sm text-[#DCE6E0] leading-relaxed">
                    {{ __('Satu akun untuk layanan akademik, presensi kelas, pembinaan karakter BUSI, pemetaan SNBP, serta dokumen kelulusan resmi.') }}
                </p>
            </div>

            <div class="rounded-xl bg-[#172B23]/90 border border-[#243D33] border-s-2 border-s-[#C89328] p-5 space-y-2.5 text-xs text-[#DCE6E0]">
                <p class="font-semibold text-[#E4B95E]">{{ __('Yayasan Badan Wakaf Sultan Agung Semarang') }}</p>
                <ul class="space-y-2">
                    <li class="flex items-start gap-2.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#56CF9E] mt-1.5 shrink-0"></span>
                        <span>{{ __('Akademik, jadwal pelajaran, e-Rapor, dan presensi harian terpusat') }}</span>
                    </li>
                    <li class="flex items-start gap-2.5">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#56CF9E] mt-1.5 shrink-0"></span>
                        <span>{{ __('Transparansi SPP, pembinaan Mutaba\'ah, dan dokumen SKL ber-QR offline') }}</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Bottom Institutional Meta -->
        <div class="relative z-10 flex items-center justify-between text-xs text-[#9BB3A8] border-t border-[#243D33] pt-5">
            <span>{{ school_short_name() }}</span>
            <span>SISTA</span>
        </div>
    </section>

    <!-- Main Form / Public Verification Surface (100% Mobile/Tablet, 54% Desktop) -->
    <main class="flex-1 flex flex-col justify-between px-4 py-8 sm:px-8 md:px-12 lg:px-16">
        <!-- Compact Brand Header (Mobile & Tablet) -->
        <div class="lg:hidden flex flex-col items-center text-center pt-6 pb-4">
            <div class="w-12 h-12 rounded-xl bg-white dark:bg-[#151917] border border-[#DAD7CC] dark:border-[#2D3531] p-1.5 mb-3 flex items-center justify-center">
                <img src="{{ $appearance->logo_path ? asset('storage/' . $appearance->logo_path) : asset('images/logo-kotak.png') }}" class="w-full h-full object-contain" alt="Logo {{ school_short_name() }}">
            </div>
            <p class="text-lg font-semibold text-[#141815] dark:text-[#ECEEEB]">Sulaone</p>
            <p class="text-xs text-[#4B524D] dark:text-[#A7B0AA] mt-0.5">{{ school_short_name() }}</p>
        </div>

        <!-- Centered Form Card -->
        <div class="my-auto w-full max-w-[440px] mx-auto">
            <div class="bg-white dark:bg-[#151917] border border-[#DAD7CC] dark:border-[#2D3531] rounded-2xl p-6 sm:p-8 sula-card-accent">
                @if(request()->routeIs('login'))
                    <div class="mb-6">
                        <h2 class="text-xl sm:text-2xl font-semibold text-[#141815] dark:text-[#ECEEEB] tracking-tight">{{ __('Masuk Akun') }}</h2>
                        <p class="text-sm text-[#4B524D] dark:text-[#A7B0AA] mt-1">{{ __('Silakan masuk untuk mengakses layanan portal akademik.') }}</p>
                    </div>
                @endif

                {{ $slot }}
            </div>
        </div>

        <!-- Calm Footer -->
        <footer class="pt-6 text-center text-xs text-[#646D67] dark:text-[#88928B]">
            @if(str_contains($appearance->footer_text, '©') || str_contains($appearance->footer_text, '&copy;') || preg_match('/\b\d{4}\b/', $appearance->footer_text))
                {{ $appearance->footer_text }}
            @else
                &copy; {{ date('Y') }} {{ $appearance->footer_text }}
            @endif
        </footer>
    </main>
</body>
</html>
