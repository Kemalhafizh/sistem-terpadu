<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="user-theme" content="{{ auth()->check() ? auth()->user()->preferred_theme : 'system' }}">
    <meta name="user-authenticated" content="{{ auth()->check() ? 'true' : 'false' }}">
    <meta name="current-user-id" content="{{ auth()->check() ? auth()->id() : '' }}">

    <title>{{ isset($title) ? $title . ' — ' : '' }}{{ $appearance->app_name }}</title>

    <!-- Favicon -->
    <link class="favicon" rel="icon" type="image/png" href="{{ $appearance->favicon_path ? asset('storage/' . $appearance->favicon_path) : asset('images/logo-kotak.png') }}">

    <!-- Fonts: Plus Jakarta Sans (Latin) & IBM Plex Sans Arabic + Amiri (Arabic RTL) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @php
        $__safe_font = \App\Support\SafeCssSanitizer::cleanFontFamily($appearance->font_family);
        $__safe_primary = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $appearance->primary_color) ? $appearance->primary_color : '#006B4F';
        $__safe_secondary = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $appearance->secondary_color) ? $appearance->secondary_color : '#004431';
        $__safe_sidebar = preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', (string) $appearance->sidebar_color) ? $appearance->sidebar_color : '#111113';
    @endphp
    @if(app()->getLocale() === 'ar')
        <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&family=Cairo:wght@400;500;600&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Newsreader:opsz,wght@6..72,400;6..72,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&family={{ str_replace(' ', '+', $__safe_font) }}:wght@400;500;600&display=swap" rel="stylesheet">
    @endif

    <!-- Dynamic Appearance Branding Styles -->
    <style>
        :root {
            --color-primary-500: {{ $__safe_primary }};
            --color-primary-600: {{ $__safe_primary }};
            --color-primary-700: {{ $__safe_secondary }};
            --color-primary-800: {{ $__safe_sidebar }};
            --color-primary-900: {{ $__safe_sidebar }};
            --color-primary-950: {{ $__safe_sidebar }};
            --sula-primary: {{ $__safe_primary }};
            --sula-primary-hover: {{ $__safe_secondary }};

            @if(app()->getLocale() === 'ar')
                --font-sans: 'IBM Plex Sans Arabic', 'Cairo', 'Amiri', ui-sans-serif, system-ui, sans-serif;
            @else
                --font-sans: 'Plus Jakarta Sans', '{{ $__safe_font }}', -apple-system, BlinkMacSystemFont, ui-sans-serif, system-ui, sans-serif;
            @endif
        }

        .dark {
            --sula-primary: #30d18d;
            --sula-primary-hover: #5ee0a7;
        }

        body {
            font-family: var(--font-sans);
        }

        [dir="rtl"] .dropdown-menu-end {
            right: auto !important;
            left: 0 !important;
        }

        [dir="rtl"] select {
            background-position: left 0.5rem center !important;
            padding-left: 2rem !important;
            padding-right: 0.75rem !important;
        }
    </style>

    @if($appearance->custom_css)
        @php
            $__custom_css = \App\Support\SafeCssSanitizer::clean($appearance->custom_css);
        @endphp
        @if($__custom_css !== '')
            <style>{!! $__custom_css !!}</style>
        @endif
    @endif

    <!-- Theme Manager -->
    <script>
        const dbTheme = document.querySelector('meta[name="user-theme"]')?.getAttribute('content') || 'system';
        if (dbTheme !== 'system') {
            localStorage.setItem('theme', dbTheme);
        }

        function applyTheme() {
            if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                document.documentElement.classList.add('dark');
            } else {
                document.documentElement.classList.remove('dark');
            }
        }

        function toggleTheme() {
            const isDark = document.documentElement.classList.toggle('dark');
            const themeValue = isDark ? 'dark' : 'light';
            localStorage.setItem('theme', themeValue);

            const isAuthenticated = document.querySelector('meta[name="user-authenticated"]')?.getAttribute('content') === 'true';
            if (isAuthenticated) {
                fetch('/preferences/theme/' + themeValue, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json'
                    }
                });
            }

            window.dispatchEvent(new CustomEvent('theme-changed', { detail: isDark }));
        }

        applyTheme();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <!-- PWA Manifest & Meta -->
    <link rel="manifest" href="/manifest.json">
    <meta name="theme-color" content="#0d9488">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <link rel="apple-touch-icon" href="/images/logo-kotak.png">

    <!-- Register Service Worker -->
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('/sw.js')
                    .catch(err => console.warn('ServiceWorker registration failed:', err));
            });
        }
    </script>

    <!-- Offline Queue & Sync Manager -->
    <script src="/offline-queue.js" defer></script>

    {{-- Page-level assets: <x-slot name="styles"> and @push('styles') --}}
    {{ $styles ?? '' }}
    @stack('styles')
</head>
<body class="font-sans antialiased text-[#0B0B0F] dark:text-white bg-[#F2F2F7] dark:bg-black flex h-screen overflow-hidden flex-col"
    x-data="{
        sidebarOpen: false,
        sidebarCollapsed: localStorage.getItem('sidebarCollapsed') === 'true',
        loading: false,
        isOnline: navigator.onLine,
        showOfflineToast: !navigator.onLine,
        showOnlineBackToast: false,
        pwaDeferredPrompt: null,
        showPwaBanner: false,
        toggleSidebarCollapse() {
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('sidebarCollapsed', this.sidebarCollapsed);
        }
    }"
    x-init="
        window.addEventListener('online', () => {
            isOnline = true;
            showOfflineToast = false;
            showOnlineBackToast = true;
            setTimeout(() => { showOnlineBackToast = false; }, 3000);
        });
        window.addEventListener('offline', () => {
            isOnline = false;
            showOfflineToast = true;
            showOnlineBackToast = false;
        });
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            pwaDeferredPrompt = e;
            if (localStorage.getItem('pwa_dismissed') !== 'true') {
                showPwaBanner = true;
            }
        });
        window.addEventListener('appinstalled', () => {
            pwaDeferredPrompt = null;
            showPwaBanner = false;
            localStorage.setItem('pwa_dismissed', 'true');
        });
    "
    @submit.window="if (!$event.defaultPrevented && $event.target.tagName === 'FORM' && $event.target.target !== '_blank' && !$event.target.hasAttribute('data-no-loader') && !($event.target.dataset.offlineSync === 'true' && !navigator.onLine)) loading = true"
    @pageshow.window="loading = false"
>
    @include('partials.pwa-feedback')

    <!-- Skip Navigation Link (Accessibility) -->
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:top-4 focus:start-4 focus:z-300 focus:px-4 focus:py-2 focus:bg-[#006B4F] focus:text-white focus:rounded-full focus:text-sm focus:font-medium focus:outline-none"
    >
        {{ __('Langsung ke konten utama') }}
    </a>

    <!-- Global Loading Overlay -->
    <div x-show="loading" class="fixed inset-0 z-100 flex items-center justify-center bg-[#F2F2F7]/70 dark:bg-black/75 backdrop-blur-sm transition-opacity" x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100" style="display:none">
        <div class="w-8 h-8 border-2 border-[#DCDCE2] dark:border-[#303034] rounded-full animate-spin border-t-[#006B4F] dark:border-t-[#30D18D]"></div>
    </div>

    <!-- Toast Notifications -->
    <x-toast />

    {{-- Impersonation Banner --}}
    @if(session()->has('impersonate_by'))
        <div class="bg-[#D70015] text-white px-4 py-2 text-center text-xs font-medium z-50 flex flex-wrap items-center justify-center gap-3">
            <span>{{ __('Mode Pratinjau Peran: Anda sedang masuk sebagai') }} {{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('admin.impersonate.leave') }}" class="inline">
                @csrf
                <button type="submit" class="px-3 py-1 bg-white text-[#D70015] rounded-full hover:bg-[#FFECEE] transition-colors font-medium text-xs">{{ __('Kembali ke Admin') }}</button>
            </form>
        </div>
    @endif

    <div class="flex flex-1 overflow-hidden">
        <!-- Mobile Sidebar Backdrop -->
        <div x-show="sidebarOpen" class="fixed inset-0 z-20 bg-black/40 backdrop-blur-[2px] md:hidden" @click="sidebarOpen = false" x-transition.opacity style="display:none"></div>

        <!-- Adaptive macOS 27 Golden Gate / iPadOS 27 Sidebar -->
        <x-sidebar />

        <!-- Main Workspace Column -->
        <div class="flex-1 flex flex-col overflow-hidden align-top relative min-w-0 bg-[#F2F2F7] dark:bg-black">
            <!-- iOS 27 Uniform Scroll-Edge Liquid Glass Top Navigation -->
            @include('layouts.navigation')

            <!-- Page Heading with Breadcrumb -->
            @isset($header)
                <header class="bg-[#F2F2F7] dark:bg-black border-b border-black/[0.06] dark:border-white/[0.08] z-10 relative">
                    <div class="w-full max-w-[1440px] mx-auto py-3.5 px-4 sm:px-6 lg:px-8 text-[#0B0B0F] dark:text-white">
                        @isset($breadcrumbs)
                            <div class="mb-1.5">
                                {{ $breadcrumbs }}
                            </div>
                        @endisset
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main id="main-content" class="flex-1 overflow-y-auto bg-[#F2F2F7] dark:bg-black px-4 py-5 md:px-6 md:py-6 lg:px-8 lg:py-7 pb-mobile-nav page-enter">
                <div class="w-full max-w-[1440px] mx-auto">
                    {{ $slot ?? '' }}
                    @yield('content')
                </div>
            </main>

            <!-- iOS 27 Floating Liquid Glass Capsule Mobile Bottom Dock (< 768px, 1:1 visual twin of Android/iOS Hanyakra) -->
            <div role="navigation" aria-label="{{ __('Navigasi Cepat Mobile') }}" class="md:hidden fixed bottom-0 inset-x-0 z-20 px-4 pb-[calc(0.625rem+env(safe-area-inset-bottom,0px))] pt-1 pointer-events-none no-print">
                <div class="pointer-events-auto sula-glass-dock rounded-full p-1.5 grid grid-cols-4 gap-1 max-w-md mx-auto">
                    @canVisit('dashboard')
                        <a href="{{ route('dashboard') }}" class="sula-dock-item flex flex-col items-center justify-center gap-0.5 py-2 rounded-full text-[11px] font-medium {{ request()->routeIs('dashboard') ? 'bg-[#E3F4EE] dark:bg-[#0D3828] text-[#006B4F] dark:text-[#30D18D] font-semibold' : 'text-[#5C5C62] dark:text-[#AEAEB2]' }}">
                            <svg class="w-[19px] h-[19px]" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            <span class="truncate max-w-full">{{ __('navigation.dashboard') }}</span>
                        </a>
                    @else
                        <button type="button" @click="sidebarOpen = true" class="sula-dock-item flex flex-col items-center justify-center gap-0.5 py-2 rounded-full text-[11px] font-medium text-[#5C5C62] dark:text-[#AEAEB2]">
                            <svg class="w-[19px] h-[19px]" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3"/></svg>
                            <span class="truncate max-w-full">{{ __('navigation.dashboard') }}</span>
                        </button>
                    @endcanVisit

                    @canVisit('calendar.index')
                        <a href="{{ route('calendar.index') }}" class="sula-dock-item flex flex-col items-center justify-center gap-0.5 py-2 rounded-full text-[11px] font-medium {{ request()->routeIs('calendar.*') ? 'bg-[#E3F4EE] dark:bg-[#0D3828] text-[#006B4F] dark:text-[#30D18D] font-semibold' : 'text-[#5C5C62] dark:text-[#AEAEB2]' }}">
                            <svg class="w-[19px] h-[19px]" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span class="truncate max-w-full">{{ __('navigation.calendar') }}</span>
                        </a>
                    @else
                        <button type="button" @click="sidebarOpen = true" class="sula-dock-item flex flex-col items-center justify-center gap-0.5 py-2 rounded-full text-[11px] font-medium text-[#5C5C62] dark:text-[#AEAEB2]">
                            <svg class="w-[19px] h-[19px]" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <span class="truncate max-w-full">{{ __('navigation.calendar') }}</span>
                        </button>
                    @endcanVisit

                    <button type="button" @click="sidebarOpen = !sidebarOpen" class="sula-dock-item flex flex-col items-center justify-center gap-0.5 py-2 rounded-full text-[11px] font-medium" :class="sidebarOpen ? 'bg-[#E3F4EE] dark:bg-[#0D3828] text-[#006B4F] dark:text-[#30D18D] font-semibold' : 'text-[#5C5C62] dark:text-[#AEAEB2]'">
                        <svg class="w-[19px] h-[19px]" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zM14 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zM14 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                        <span class="truncate max-w-full">{{ __('Menu') }}</span>
                    </button>

                    <a href="{{ route('profile.edit') }}" class="sula-dock-item flex flex-col items-center justify-center gap-0.5 py-2 rounded-full text-[11px] font-medium {{ request()->routeIs('profile.*') ? 'bg-[#E3F4EE] dark:bg-[#0D3828] text-[#006B4F] dark:text-[#30D18D] font-semibold' : 'text-[#5C5C62] dark:text-[#AEAEB2]' }}">
                        <svg class="w-[19px] h-[19px]" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        <span class="truncate max-w-full">{{ __('navigation.profile') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- KaTeX LaTeX Math & Chemical Equation Renderer for Saintek -->
    <x-vendor.style lib="katex" />
    <x-vendor.script lib="katex" defer />
    <x-vendor.script lib="katex-mhchem" defer />
    <x-vendor.script lib="katex-auto-render" defer onload="renderSistaLatex()" />
    <script>
        function renderSistaLatex(element = document.body) {
            if (typeof renderMathInElement === 'function') {
                try {
                    renderMathInElement(element, {
                        delimiters: [
                            {left: '$$', right: '$$', display: true},
                            {left: '\\[', right: '\\]', display: true},
                            {left: '$', right: '$', display: false},
                            {left: '\\(', right: '\\)', display: false}
                        ],
                        throwOnError: false
                    });
                } catch (e) {
                    console.error("KaTeX Auto-render Error:", e);
                }
            }
        }
        document.addEventListener('DOMContentLoaded', function() {
            renderSistaLatex();
        });
        window.addEventListener('render-latex', function() {
            renderSistaLatex();
        });
    </script>

    {{-- Page-level scripts: <x-slot name="scripts"> and @push('scripts') --}}
    {{ $scripts ?? '' }}
    @stack('scripts')
</body>
</html>
