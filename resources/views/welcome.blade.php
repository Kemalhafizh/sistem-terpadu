<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <title>Sulaone — Portal Sekolah {{ school_name() }}</title>

  <!-- SEO Meta Tags -->
  <meta name="description" content="Sulaone — Sistem Informasi Sekolah Terpadu (SISTA) {{ school_name() }}. Portal layanan informasi akademik, keuangan, keagamaan, dan pendaftaran siswa baru secara online.">
  <meta name="keywords" content="sulaone, sista, {{ mb_strtolower(school_name()) }}, sekolah islam, portal sekolah, spmb online">
  <meta name="author" content="{{ school_name() }}">

  <!-- Open Graph / Facebook -->
  <meta property="og:type" content="website">
  <meta property="og:url" content="{{ url()->current() }}">
  <meta property="og:site_name" content="Sulaone — SISTA {{ school_short_name() }}">
  <meta property="og:title" content="Sulaone — Portal Sekolah {{ school_name() }}">
  <meta property="og:description" content="Portal layanan informasi akademik, keuangan, keagamaan, dan pendaftaran siswa baru secara online di {{ school_name() }}.">
  <meta property="og:image" content="{{ asset('images/logo-kotak.png') }}">

  <!-- Twitter -->
  <meta property="twitter:card" content="summary_large_image">
  <meta property="twitter:url" content="{{ url()->current() }}">
  <meta property="twitter:title" content="Sulaone — Portal Sekolah {{ school_name() }}">
  <meta property="twitter:description" content="Portal layanan informasi akademik, keuangan, keagamaan, dan pendaftaran siswa baru secara online di {{ school_name() }}.">
  <meta property="twitter:image" content="{{ asset('images/logo-kotak.png') }}">

  <!-- PWA & Favicon Set -->
  <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/logo-kotak.png') }}">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logo-kotak.png') }}">
  <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/logo-kotak.png') }}">
  <link rel="manifest" href="/manifest.json">
  <meta name="theme-color" content="#006B4F">

  <!-- Fonts: Instrument Serif + Newsreader (Editorial Display), Plus Jakarta Sans (UI), IBM Plex Mono, IBM Plex Sans Arabic + Amiri -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  @if(app()->getLocale() === 'ar')
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
  @else
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Newsreader:opsz,wght@6..72,400;6..72,500&family=Plus+Jakarta+Sans:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
  @endif

  <!-- Vite -->
  @vite(['resources/css/app.css', 'resources/js/app.js'])

  <!-- Register Service Worker -->
  <script>
    if ('serviceWorker' in navigator) {
      window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js')
          .catch(err => console.warn('ServiceWorker registration failed:', err));
      });
    }
  </script>
  <script src="/offline-queue.js" defer></script>

  <!-- Structured Data (JSON-LD) -->
  <script type="application/ld+json">
  @verbatim
  {
   "@context": "https://schema.org",
   "@type": "School",
   @endverbatim
   "name": @json(school_name()),
  @verbatim
   "address": {
    "@type": "PostalAddress",
    "streetAddress": "Jl. Mataram No.657, Wonodri",
    "addressLocality": "Semarang",
    "addressRegion": "Jawa Tengah",
    "postalCode": "50242",
    "addressCountry": "ID"
   },
   @endverbatim
   "telephone": @json(school_phone()),
   "email": @json(school_email())
  }
  </script>

  <style>
    body {
      font-family: {{ app()->getLocale() === 'ar' ? "'IBM Plex Sans Arabic', 'Amiri', ui-sans-serif, sans-serif" : "'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, ui-sans-serif, system-ui, sans-serif" }};
      background-color: #FAF9F6;
    }

    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
  </style>
</head>
<body class="bg-[#FAF9F6] text-[#0B0B0F] antialiased overflow-x-hidden selection:bg-[#006B4F] selection:text-white"
  x-data="{
    scrolled: false,
    mobileMenuOpen: false,
    activeFeature: 0,
    isOnline: navigator.onLine,
    showOfflineToast: !navigator.onLine,
    showOnlineBackToast: false,
    pwaDeferredPrompt: null,
    showPwaBanner: false
  }"
  @scroll.window="scrolled = (window.pageYOffset > 16)"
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
>

  <!-- Floating Liquid Glass Editorial Navigation -->
  <header class="fixed top-0 inset-x-0 z-50 transition-all duration-200"
          :class="scrolled ? 'pt-2.5 px-3 sm:px-6' : 'pt-0 px-0'">
    <nav :class="scrolled || mobileMenuOpen
            ? 'sula-glass-nav max-w-[1240px] mx-auto rounded-2xl border shadow-[0_6px_24px_rgba(0,0,0,0.06)]'
            : 'bg-[#FAF9F6]/85 border-b border-black/[0.06] backdrop-blur-md'"
         class="transition-all duration-200">
      <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 h-16 flex justify-between items-center gap-4">
        <a href="{{ route('home') }}" class="flex items-center gap-3 min-w-0">
          <div class="h-9 w-auto flex items-center justify-center shrink-0">
            <img src="{{ asset('images/logo-lonjong.png') }}" alt="{{ school_short_name() }}" class="h-full object-contain"
               onerror="this.parentElement.innerHTML = '<span class=\'text-[#006B4F] font-semibold text-sm\'>Sulaone</span>'">
          </div>
          <div class="hidden sm:block min-w-0 border-s border-black/[0.09] ps-3">
            <p class="text-[14px] font-semibold text-[#0B0B0F] tracking-tight leading-tight truncate">Sulaone</p>
            <p class="text-[11px] text-[#636366] truncate">{{ school_short_name() }}</p>
          </div>
        </a>

        <div class="flex items-center gap-4 lg:gap-7">
          <div class="hidden lg:flex items-center gap-6">
            <a href="#fitur" class="text-[#48484A] hover:text-[#0B0B0F] text-[13.5px] font-medium transition-colors">{{ __('public.nav_features') }}</a>
            <!-- Profil Dropdown -->
            <div class="relative" x-data="{ open: false }">
              <button type="button" @click="open = !open" @click.away="open = false" class="text-[#48484A] hover:text-[#0B0B0F] text-[13.5px] font-medium transition-colors flex items-center gap-1 cursor-pointer">
                <span>{{ __('public.nav_profile') }}</span>
                <svg class="w-3.5 h-3.5 text-[#8E8E93]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
              </button>
              <div x-show="open"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="absolute start-0 mt-2.5 w-56 bg-white rounded-2xl shadow-[0_12px_32px_rgba(0,0,0,0.08)] border border-black/[0.07] z-50 overflow-hidden p-1.5"
                 style="display: none;">
                <a href="{{ route('public.about') }}" class="block px-3 py-2 rounded-xl text-[13.5px] text-[#0B0B0F] hover:bg-[#F2F2F7] transition-colors">{{ __('public.nav_about') }}</a>
                <a href="{{ route('public.facilities') }}" class="block px-3 py-2 rounded-xl text-[13.5px] text-[#0B0B0F] hover:bg-[#F2F2F7] transition-colors">{{ __('public.nav_facilities') }}</a>
                <a href="{{ route('public.achievements') }}" class="block px-3 py-2 rounded-xl text-[13.5px] text-[#0B0B0F] hover:bg-[#F2F2F7] transition-colors">{{ __('public.nav_achievements') }}</a>
                <a href="{{ route('public.staff-directory') }}" class="block px-3 py-2 rounded-xl text-[13.5px] text-[#0B0B0F] hover:bg-[#F2F2F7] transition-colors">{{ __('public.nav_staff') }}</a>
                <a href="{{ route('public.virtual-tour') }}" class="block px-3 py-2 rounded-xl text-[13.5px] text-[#0B0B0F] hover:bg-[#F2F2F7] transition-colors">{{ __('public.nav_virtual_tour') }}</a>
                <a href="{{ route('public.contact') }}" class="block px-3 py-2 rounded-xl text-[13.5px] text-[#0B0B0F] hover:bg-[#F2F2F7] transition-colors">{{ __('public.nav_contact') }}</a>
              </div>
            </div>
            <a href="#berita" class="text-[#48484A] hover:text-[#0B0B0F] text-[13.5px] font-medium transition-colors">{{ __('public.nav_news') }}</a>
            <a href="#galeri" class="text-[#48484A] hover:text-[#0B0B0F] text-[13.5px] font-medium transition-colors">{{ __('public.nav_gallery') }}</a>
            <a href="#spmb" class="text-[#48484A] hover:text-[#0B0B0F] text-[13.5px] font-medium transition-colors">{{ __('public.nav_spmb') }}</a>
            @if(isset($navPages))
              @foreach($navPages as $navPage)
                <a href="{{ route('public.page', $navPage->slug) }}" class="text-[#48484A] hover:text-[#0B0B0F] text-[13.5px] font-medium transition-colors">{{ $navPage->title }}</a>
              @endforeach
            @endif
          </div>

          <div class="flex items-center gap-2.5">
            <!-- Language Selector Capsule -->
            <div class="relative" x-data="{ open: false }">
              <button type="button" @click="open = !open" class="flex items-center gap-1.5 h-9 px-3 rounded-full border border-black/[0.08] bg-white/90 hover:bg-[#F2F2F7] transition-colors text-xs font-medium text-[#3A3A3C] cursor-pointer">
                <span>{{ app()->getLocale() === 'id' ? 'ID' : (app()->getLocale() === 'en' ? 'EN' : 'AR') }}</span>
                <svg class="w-3 h-3 text-[#8E8E93]" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
              </button>
              <div x-show="open" @click.away="open = false"
                 x-transition:enter="transition ease-out duration-150"
                 x-transition:enter-start="opacity-0 translate-y-1"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-transition:leave="transition ease-in duration-100"
                 x-transition:leave-start="opacity-100"
                 x-transition:leave-end="opacity-0"
                 class="absolute end-0 mt-2 w-36 bg-white rounded-2xl shadow-[0_12px_32px_rgba(0,0,0,0.08)] border border-black/[0.07] z-50 overflow-hidden p-1"
                 style="display:none">
                <form action="{{ route('preferences.locale', 'id') }}" method="POST" class="block">
                  @csrf
                  <button type="submit" class="w-full text-start px-3 py-1.5 rounded-xl text-xs font-medium {{ app()->getLocale() === 'id' ? 'bg-[#E3F4EE] text-[#004431]' : 'text-[#3A3A3C] hover:bg-[#F2F2F7]' }}">
                    Indonesia
                  </button>
                </form>
                <form action="{{ route('preferences.locale', 'en') }}" method="POST" class="block">
                  @csrf
                  <button type="submit" class="w-full text-start px-3 py-1.5 rounded-xl text-xs font-medium {{ app()->getLocale() === 'en' ? 'bg-[#E3F4EE] text-[#004431]' : 'text-[#3A3A3C] hover:bg-[#F2F2F7]' }}">
                    English
                  </button>
                </form>
                <form action="{{ route('preferences.locale', 'ar') }}" method="POST" class="block">
                  @csrf
                  <button type="submit" class="w-full text-start px-3 py-1.5 rounded-xl text-xs font-medium {{ app()->getLocale() === 'ar' ? 'bg-[#E3F4EE] text-[#004431]' : 'text-[#3A3A3C] hover:bg-[#F2F2F7]' }}">
                    العربية
                  </button>
                </form>
              </div>
            </div>

            <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center justify-center h-9 px-4 bg-[#006B4F] hover:bg-[#00543E] text-white rounded-full font-medium text-[13.5px] transition-colors btn-click">
              {{ __('public.nav_portal') }}
            </a>
            <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" :aria-expanded="mobileMenuOpen.toString()" aria-label="Menu Navigasi" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-full bg-white/90 border border-black/[0.08] text-[#0B0B0F] transition-colors">
              <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
              <svg x-show="mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" style="display: none;" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
            </button>
          </div>
        </div>
      </div>

      <!-- Mobile Navigation Sheet -->
      <div x-show="mobileMenuOpen" x-transition class="lg:hidden border-t border-black/[0.06] bg-white/95 rounded-b-2xl px-4 sm:px-6 py-4 space-y-1.5" style="display: none;">
        <a @click="mobileMenuOpen = false" href="#fitur" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7]">{{ __('public.nav_features') }}</a>
        <div class="grid grid-cols-2 gap-1.5 py-1">
          <a href="{{ route('public.about') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#48484A] bg-[#F2F2F7]/80 hover:bg-[#E5E5EA]">{{ __('public.nav_about') }}</a>
          <a href="{{ route('public.facilities') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#48484A] bg-[#F2F2F7]/80 hover:bg-[#E5E5EA]">{{ __('public.nav_facilities') }}</a>
          <a href="{{ route('public.achievements') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#48484A] bg-[#F2F2F7]/80 hover:bg-[#E5E5EA]">{{ __('public.nav_achievements') }}</a>
          <a href="{{ route('public.staff-directory') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#48484A] bg-[#F2F2F7]/80 hover:bg-[#E5E5EA]">{{ __('public.nav_staff') }}</a>
          <a href="{{ route('public.virtual-tour') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#48484A] bg-[#F2F2F7]/80 hover:bg-[#E5E5EA]">{{ __('public.nav_virtual_tour') }}</a>
          <a href="{{ route('public.contact') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#48484A] bg-[#F2F2F7]/80 hover:bg-[#E5E5EA]">{{ __('public.nav_contact') }}</a>
        </div>
        <a @click="mobileMenuOpen = false" href="#berita" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7]">{{ __('public.nav_news') }}</a>
        <a @click="mobileMenuOpen = false" href="#galeri" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7]">{{ __('public.nav_gallery') }}</a>
        <a @click="mobileMenuOpen = false" href="#spmb" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7]">{{ __('public.nav_spmb') }}</a>
        @if(isset($navPages))
          @foreach($navPages as $navPage)
            <a @click="mobileMenuOpen = false" href="{{ route('public.page', $navPage->slug) }}" class="block px-3.5 py-2.5 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7]">{{ $navPage->title }}</a>
          @endforeach
        @endif
        <div class="pt-3 border-t border-black/[0.06]">
          <a href="{{ route('login') }}" class="flex items-center justify-center w-full h-11 rounded-full bg-[#006B4F] hover:bg-[#00543E] text-white font-medium text-sm transition-colors">
            {{ __('public.nav_portal') }}
          </a>
        </div>
      </div>
    </nav>
  </header>

  <!-- 1. Asymmetric 2026 Handcrafted Editorial Hero -->
  <section class="pt-28 pb-16 lg:pt-36 lg:pb-24 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-[1280px] mx-auto">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">

        <!-- Left Editorial Masthead -->
        <div class="lg:col-span-7 space-y-7">
          <div class="inline-flex items-center gap-2.5 pe-3.5 ps-1.5 py-1.5 rounded-full bg-white border border-black/[0.07]">
            <span class="h-6 w-6 rounded-full bg-[#F2F2F7] flex items-center justify-center p-0.5 overflow-hidden shrink-0">
              <img src="{{ asset('images/logo-kotak.png') }}" alt="{{ school_short_name() }}" class="h-full object-contain">
            </span>
            <span class="text-[12.5px] font-medium text-[#3A3A3C]">
              {{ __('public.hero_badge') }} &middot; {{ school_name() }}
            </span>
          </div>

          <h1 class="font-display text-[44px] sm:text-[58px] lg:text-[72px] font-normal text-[#0B0B0F] leading-[1.01] tracking-[-0.025em]">
            {{ __('public.hero_title_1') }} <span class="italic text-[#006B4F]">{{ __('public.hero_title_2') }}</span>
          </h1>

          <p class="text-[16px] sm:text-[18px] text-[#48484A] max-w-[54ch] leading-[1.65]">
            {{ __('public.hero_desc', school_placeholders()) }}
          </p>

          <div class="flex flex-wrap items-center gap-3 pt-1">
            <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 h-12 px-6 bg-[#006B4F] hover:bg-[#00543E] text-white rounded-full font-medium text-[14.5px] transition-colors btn-click">
              <span>{{ __('public.cta_login') }}</span>
              <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
            </a>
            <a href="#spmb" class="inline-flex items-center justify-center h-12 px-6 bg-white hover:bg-[#F2F2F7] text-[#0B0B0F] border border-black/[0.09] rounded-full font-medium text-[14.5px] transition-colors">
              {{ __('public.cta_spmb') }}
            </a>
          </div>

          <!-- Organic Architectural Institutional Ledger (Zero Boxed KPI Grid) -->
          <div class="pt-8 mt-4 border-t border-black/[0.08] grid grid-cols-2 sm:grid-cols-4 gap-x-8 gap-y-5">
            <div x-data="counterComponent({{ $studentCount ?? 0 }}, '+')" x-intersect.once="start()">
              <p class="font-display text-[32px] sm:text-[36px] text-[#0B0B0F] leading-none tabular-nums">
                <span x-text="current">0</span><span class="text-[#006B4F]" x-text="suffix"></span>
              </p>
              <p class="text-[12.5px] text-[#636366] mt-2">{{ __('public.stats_students') }}</p>
            </div>

            <div x-data="counterComponent({{ $teacherStaffCount ?? 0 }}, '+')" x-intersect.once="start()">
              <p class="font-display text-[32px] sm:text-[36px] text-[#0B0B0F] leading-none tabular-nums">
                <span x-text="current">0</span><span class="text-[#006B4F]" x-text="suffix"></span>
              </p>
              <p class="text-[12.5px] text-[#636366] mt-2">{{ __('public.stats_teachers') }}</p>
            </div>

            <div x-data="counterComponent({{ $classroomCount ?? 0 }}, '+')" x-intersect.once="start()">
              <p class="font-display text-[32px] sm:text-[36px] text-[#0B0B0F] leading-none tabular-nums">
                <span x-text="current">0</span><span class="text-[#006B4F]" x-text="suffix"></span>
              </p>
              <p class="text-[12.5px] text-[#636366] mt-2">{{ __('public.stats_classes') }}</p>
            </div>

            <div>
              <p class="font-display text-[32px] sm:text-[36px] text-[#006B4F] leading-none">
                {{ school_accreditation() ?: 'A' }}
              </p>
              <p class="text-[12.5px] text-[#636366] mt-2">{{ __('public.stats_accreditation') }}</p>
            </div>
          </div>
        </div>

        <!-- Right Tall Architectural Campus Plate + Liquid Glass Ecosystem Preview Chip -->
        <div class="lg:col-span-5 w-full">
          <figure class="relative">
            <div class="aspect-[4/5] w-full rounded-2xl overflow-hidden border border-black/[0.08] bg-[#1C1C1E] shadow-[0_20px_50px_rgba(11,11,15,0.08)]">
              <img src="{{ asset('images/login-hero.jpg') }}" alt="{{ school_name() }}" class="w-full h-full object-cover">
            </div>

            <!-- Floating Liquid Glass Companion Surface -->
            <div class="sula-glass-dock absolute bottom-4 inset-x-4 rounded-2xl px-4 py-3.5 flex items-center justify-between gap-3">
              <div class="flex items-center gap-3 min-w-0">
                <div class="h-10 w-10 rounded-[12px] bg-white border border-black/[0.06] flex items-center justify-center p-1.5 shrink-0">
                  <img src="{{ asset('images/logo-kotak.png') }}" alt="{{ school_short_name() }}" class="h-full object-contain">
                </div>
                <div class="min-w-0">
                  <p class="text-[13px] font-semibold text-[#0B0B0F] leading-tight truncate">{{ school_short_name() }}</p>
                  <p class="text-[11.5px] text-[#5C5C62] truncate mt-0.5">Web, Android &amp; iOS Ready</p>
                </div>
              </div>
              <span class="font-mono-tabular text-[11px] font-medium px-2.5 py-1 rounded-full bg-[#E3F4EE] text-[#004431] shrink-0">
                SISTA
              </span>
            </div>
          </figure>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. Interactive Ecosystem Showcase (Grouped Apple Surface + Live Window Preview) -->
  <section id="fitur" class="py-20 lg:py-24 bg-[#F2F2F7] border-y border-[#E5E5EA]">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="max-w-2xl mb-12 space-y-3">
        <p class="text-[13px] font-semibold text-[#006B4F]">Ekosistem Sulaone</p>
        <h2 class="font-display text-[36px] sm:text-[46px] font-normal text-[#0B0B0F] leading-[1.08] tracking-[-0.02em]">
          Satu ruang kerja terpadu untuk seluruh warga sekolah
        </h2>
        <p class="text-[15.5px] text-[#48484A] leading-relaxed">
          Menghubungkan data akademik, administrasi keuangan, pembinaan keislaman, dan pendampingan siswa secara langsung bagi guru, wali murid, serta pimpinan.
        </p>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
        <!-- Left Interactive Index (01 - 05) -->
        <div class="lg:col-span-7 space-y-2">
          @php
            $capabilities = [
              ['num' => '01', 'title' => 'Akademik & E-Rapor', 'desc' => 'Kurikulum, jadwal pelajaran, presensi kelas, pengolahan nilai semester, pemetaan SNBP, dan penerbitan SKL resmi ber-QR.'],
              ['num' => '02', 'title' => 'Administrasi Keuangan', 'desc' => 'Tagihan SPP terstruktur, riwayat pembayaran terdokumentasi, rekonsiliasi kas, dan kwitansi digital bagi orang tua.'],
              ['num' => '03', 'title' => 'Bina Pribadi Islami', 'desc' => 'Rekam pembinaan karakter BUSI, setoran hafalan Tahfidz, dan lembar Mutaba\'ah ibadah harian terhubung dengan guru pembimbing.'],
              ['num' => '04', 'title' => 'Kesiswaan & Bimbingan', 'desc' => 'Catatan prestasi, poin kedisiplinan, pendampingan guru wali, konseling BK, serta komunikasi terjadwal bersama wali murid.'],
              ['num' => '05', 'title' => 'Perpustakaan & CBT Digital', 'desc' => 'Katalog koleksi perpustakaan, sirkulasi peminjaman buku teks, dan pelaksanaan ujian Computer Based Test yang terverifikasi.'],
            ];
          @endphp

          @foreach($capabilities as $idx => $cap)
            <button type="button"
                    @click="activeFeature = {{ $idx }}"
                    @mouseenter="activeFeature = {{ $idx }}"
                    :class="activeFeature === {{ $idx }}
                      ? 'bg-white border-black/[0.08] shadow-[0_2px_10px_rgba(0,0,0,0.03)]'
                      : 'bg-transparent border-transparent hover:bg-white/60'"
                    class="w-full text-start p-5 rounded-[18px] border transition-all duration-150 cursor-pointer">
              <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 sm:gap-4 items-baseline">
                <span class="sm:col-span-2 font-mono-tabular text-xs font-medium"
                      :class="activeFeature === {{ $idx }} ? 'text-[#006B4F]' : 'text-[#8E8E93]'">{{ $cap['num'] }}</span>
                <div class="sm:col-span-10 space-y-1.5">
                  <h3 class="text-[15.5px] font-semibold text-[#0B0B0F]">{{ $cap['title'] }}</h3>
                  <p class="text-[13.5px] text-[#5C5C62] leading-relaxed">{{ $cap['desc'] }}</p>
                </div>
              </div>
            </button>
          @endforeach
        </div>

        <!-- Right Crafted Live Workspace Preview Card -->
        <div class="lg:col-span-5 lg:sticky lg:top-24">
          <div class="bg-white rounded-[20px] border border-black/[0.07] shadow-[0_12px_36px_rgba(11,11,15,0.05)] overflow-hidden">
            <!-- Quiet macOS Window Header -->
            <div class="px-5 py-3.5 bg-[#FBFBFD] border-b border-[#E5E5EA] flex items-center justify-between">
              <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-[#E5E5EA]"></span>
                <span class="w-2.5 h-2.5 rounded-full bg-[#E5E5EA]"></span>
                <span class="w-2.5 h-2.5 rounded-full bg-[#E5E5EA]"></span>
              </div>
              <span class="font-mono-tabular text-[11px] text-[#636366]">sulaone.sch.id</span>
              <span class="w-6"></span>
            </div>

            <div class="p-6 space-y-5">
              <!-- Module 01 Preview -->
              <div x-show="activeFeature === 0" class="space-y-4">
                <div class="flex items-center justify-between">
                  <div>
                    <p class="text-[12px] font-medium text-[#006B4F]">Modul 01 &middot; Akademik</p>
                    <h4 class="font-display text-[26px] text-[#0B0B0F] leading-tight mt-0.5">Presensi &amp; E-Rapor</h4>
                  </div>
                  <span class="px-2.5 py-1 rounded-full bg-[#E3F4EE] text-[#004431] text-xs font-medium">Semester Aktif</span>
                </div>
                <div class="rounded-2xl bg-[#F2F2F7] p-4 space-y-2.5">
                  <div class="bg-white rounded-xl p-3.5 border border-black/[0.05] flex items-center justify-between">
                    <div>
                      <p class="text-[13px] font-semibold text-[#0B0B0F]">Jadwal &amp; Jurnal Mengajar</p>
                      <p class="text-[11.5px] text-[#636366]">Terhubung ke presensi siswa per jam pelajaran</p>
                    </div>
                    <span class="font-mono-tabular text-xs font-medium text-[#006B4F]">Sinkron</span>
                  </div>
                  <div class="bg-white rounded-xl p-3.5 border border-black/[0.05] flex items-center justify-between">
                    <div>
                      <p class="text-[13px] font-semibold text-[#0B0B0F]">Pemetaan SNBP &amp; SKL</p>
                      <p class="text-[11.5px] text-[#636366]">Verifikasi tanda tangan QR resmi sekolah</p>
                    </div>
                    <span class="font-mono-tabular text-xs font-medium text-[#006B4F]">Tervalidasi</span>
                  </div>
                </div>
              </div>

              <!-- Module 02 Preview -->
              <div x-show="activeFeature === 1" style="display:none;" class="space-y-4">
                <div class="flex items-center justify-between">
                  <div>
                    <p class="text-[12px] font-medium text-[#006B4F]">Modul 02 &middot; Keuangan</p>
                    <h4 class="font-display text-[26px] text-[#0B0B0F] leading-tight mt-0.5">Tagihan &amp; Kwitansi Digital</h4>
                  </div>
                  <span class="px-2.5 py-1 rounded-full bg-[#E3F4EE] text-[#004431] text-xs font-medium">Transparan</span>
                </div>
                <div class="rounded-2xl bg-[#F2F2F7] p-4 space-y-2.5">
                  <div class="bg-white rounded-xl p-3.5 border border-black/[0.05] flex items-center justify-between">
                    <div>
                      <p class="text-[13px] font-semibold text-[#0B0B0F]">Rekap SPP Bulanan</p>
                      <p class="text-[11.5px] text-[#636366]">Status lunas &amp; tunggakan langsung di portal wali</p>
                    </div>
                    <span class="font-mono-tabular text-xs font-medium text-[#006B4F]">Otomatis</span>
                  </div>
                  <div class="bg-white rounded-xl p-3.5 border border-black/[0.05] flex items-center justify-between">
                    <div>
                      <p class="text-[13px] font-semibold text-[#0B0B0F]">Arsip Kwitansi &amp; Kas</p>
                      <p class="text-[11.5px] text-[#636366]">Rekonsiliasi bank dan laporan pimpinan</p>
                    </div>
                    <span class="font-mono-tabular text-xs font-medium text-[#9A5B00]">Tercatat</span>
                  </div>
                </div>
              </div>

              <!-- Module 03 Preview -->
              <div x-show="activeFeature === 2" style="display:none;" class="space-y-4">
                <div class="flex items-center justify-between">
                  <div>
                    <p class="text-[12px] font-medium text-[#006B4F]">Modul 03 &middot; Keislaman</p>
                    <h4 class="font-display text-[26px] text-[#0B0B0F] leading-tight mt-0.5">Tahfidz &amp; Mutaba'ah</h4>
                  </div>
                  <span class="px-2.5 py-1 rounded-full bg-[#FDF3DF] text-[#9A5B00] text-xs font-medium">Pembinaan</span>
                </div>
                <div class="rounded-2xl bg-[#F2F2F7] p-4 space-y-2.5">
                  <div class="bg-white rounded-xl p-3.5 border border-black/[0.05] flex items-center justify-between">
                    <div>
                      <p class="text-[13px] font-semibold text-[#0B0B0F]">Setoran Hafalan Juz</p>
                      <p class="text-[11.5px] text-[#636366]">Riwayat ziyadah, muraja'ah, dan penilaian tahsin</p>
                    </div>
                    <span class="font-mono-tabular text-xs font-medium text-[#006B4F]">Harian</span>
                  </div>
                  <div class="bg-white rounded-xl p-3.5 border border-black/[0.05] flex items-center justify-between">
                    <div>
                      <p class="text-[13px] font-semibold text-[#0B0B0F]">Lembar Mutaba'ah &amp; BUSI</p>
                      <p class="text-[11.5px] text-[#636366]">Pantauan adab dan ibadah bersama orang tua</p>
                    </div>
                    <span class="font-mono-tabular text-xs font-medium text-[#006B4F]">Terhubung</span>
                  </div>
                </div>
              </div>

              <!-- Module 04 Preview -->
              <div x-show="activeFeature === 3" style="display:none;" class="space-y-4">
                <div class="flex items-center justify-between">
                  <div>
                    <p class="text-[12px] font-medium text-[#006B4F]">Modul 04 &middot; Kesiswaan</p>
                    <h4 class="font-display text-[26px] text-[#0B0B0F] leading-tight mt-0.5">Guru Wali &amp; Konseling</h4>
                  </div>
                  <span class="px-2.5 py-1 rounded-full bg-[#E3F4EE] text-[#004431] text-xs font-medium">Pendampingan</span>
                </div>
                <div class="rounded-2xl bg-[#F2F2F7] p-4 space-y-2.5">
                  <div class="bg-white rounded-xl p-3.5 border border-black/[0.05] flex items-center justify-between">
                    <div>
                      <p class="text-[13px] font-semibold text-[#0B0B0F]">Poin Prestasi &amp; Disiplin</p>
                      <p class="text-[11.5px] text-[#636366]">Rekam pembinaan terstruktur lintas semester</p>
                    </div>
                    <span class="font-mono-tabular text-xs font-medium text-[#006B4F]">Akurat</span>
                  </div>
                  <div class="bg-white rounded-xl p-3.5 border border-black/[0.05] flex items-center justify-between">
                    <div>
                      <p class="text-[13px] font-semibold text-[#0B0B0F]">Kanal Konseling &amp; Izin</p>
                      <p class="text-[11.5px] text-[#636366]">Permohonan izin orang tua dan sesi konseling BK</p>
                    </div>
                    <span class="font-mono-tabular text-xs font-medium text-[#006B4F]">Privat</span>
                  </div>
                </div>
              </div>

              <!-- Module 05 Preview -->
              <div x-show="activeFeature === 4" style="display:none;" class="space-y-4">
                <div class="flex items-center justify-between">
                  <div>
                    <p class="text-[12px] font-medium text-[#006B4F]">Modul 05 &middot; Pembelajaran</p>
                    <h4 class="font-display text-[26px] text-[#0B0B0F] leading-tight mt-0.5">Perpustakaan &amp; CBT</h4>
                  </div>
                  <span class="px-2.5 py-1 rounded-full bg-[#E3F4EE] text-[#004431] text-xs font-medium">Terintegrasi</span>
                </div>
                <div class="rounded-2xl bg-[#F2F2F7] p-4 space-y-2.5">
                  <div class="bg-white rounded-xl p-3.5 border border-black/[0.05] flex items-center justify-between">
                    <div>
                      <p class="text-[13px] font-semibold text-[#0B0B0F]">Katalog &amp; Sirkulasi Buku</p>
                      <p class="text-[11.5px] text-[#636366]">Peminjaman koleksi digital dan kartu anggota</p>
                    </div>
                    <span class="font-mono-tabular text-xs font-medium text-[#006B4F]">Aktif</span>
                  </div>
                  <div class="bg-white rounded-xl p-3.5 border border-black/[0.05] flex items-center justify-between">
                    <div>
                      <p class="text-[13px] font-semibold text-[#0B0B0F]">Ujian CBT Terproteksi</p>
                      <p class="text-[11.5px] text-[#636366]">Kompatibel dengan Web dan aplikasi seluler</p>
                    </div>
                    <span class="font-mono-tabular text-xs font-medium text-[#006B4F]">Aman</span>
                  </div>
                </div>
              </div>

              <div class="pt-3 border-t border-[#E5E5EA] flex items-center justify-between text-xs text-[#636366]">
                <span>Tersedia di Web, Android &amp; iOS</span>
                <a href="{{ route('login') }}" class="font-semibold text-[#006B4F] hover:underline inline-flex items-center gap-1">
                  <span>Buka Portal</span>
                  <span class="rtl:rotate-180 inline-block">&rarr;</span>
                </a>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. Editorial Magazine-Lead News & Announcements -->
  <section id="berita" class="py-20 lg:py-24 bg-[#FAF9F6]">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end mb-12 gap-4">
        <div>
          <p class="text-[13px] font-semibold text-[#006B4F] mb-2">Warta Sekolah</p>
          <h2 class="font-display text-[36px] sm:text-[46px] font-normal text-[#0B0B0F] leading-[1.08] tracking-[-0.02em]">Berita &amp; Kegiatan Terkini</h2>
        </div>
        <a href="{{ route('public.posts') }}" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-full bg-white border border-black/[0.08] text-[13.5px] font-medium text-[#0B0B0F] hover:bg-[#F2F2F7] transition-colors">
          <span>Semua berita</span>
          <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
        </a>
      </div>

      @if(isset($posts) && $posts->count() > 0)
        @php
          $leadPost = $posts->first();
          $otherPosts = $posts->slice(1);
        @endphp

        <!-- Magazine Lead Story -->
        <article class="bg-white rounded-[20px] overflow-hidden border border-black/[0.07] hover:border-black/[0.14] transition-colors grid grid-cols-1 lg:grid-cols-12 group mb-6">
          <div class="lg:col-span-7 relative aspect-[16/10] lg:aspect-auto lg:min-h-[340px] overflow-hidden bg-[#F2F2F7]">
            @if($leadPost->cover_image)
              <img src="{{ asset('storage/' . $leadPost->cover_image) }}" alt="{{ $leadPost->title }}" class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-500">
            @else
              <div class="w-full h-full bg-[#1C1C1E] flex items-center justify-center text-[#8E8E93]">
                <svg class="w-10 h-10 opacity-50" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
              </div>
            @endif
          </div>
          <div class="lg:col-span-5 p-6 sm:p-8 lg:p-10 flex flex-col justify-between">
            <div>
              <div class="flex items-center gap-2 text-xs text-[#636366] mb-3.5">
                <span class="px-2.5 py-0.5 rounded-full bg-[#E3F4EE] text-[#004431] font-medium">{{ $leadPost->category }}</span>
                <span>&middot;</span>
                <span class="font-mono-tabular">{{ $leadPost->published_at ? $leadPost->published_at->format('d M Y') : $leadPost->created_at->format('d M Y') }}</span>
              </div>
              <h3 class="font-display text-[28px] sm:text-[34px] font-normal text-[#0B0B0F] mb-3 group-hover:text-[#006B4F] transition-colors leading-[1.15]">
                <a href="{{ route('public.post', $leadPost->slug) }}">{{ $leadPost->title }}</a>
              </h3>
              <p class="text-[#48484A] text-[15px] leading-relaxed mb-6 line-clamp-4">
                {{ $leadPost->excerpt ?? Str::limit(strip_tags($leadPost->body), 180) }}
              </p>
            </div>
            <div class="flex items-center justify-between border-t border-[#E5E5EA] pt-4 text-xs">
              <span class="text-[#636366] truncate">{{ $leadPost->author->name ?? 'Humas' }}</span>
              <a href="{{ route('public.post', $leadPost->slug) }}" class="text-[#006B4F] hover:underline font-semibold inline-flex items-center gap-1 shrink-0">
                <span>Baca selengkapnya</span>
                <span class="rtl:rotate-180 inline-block">&rarr;</span>
              </a>
            </div>
          </div>
        </article>

        @if($otherPosts->count() > 0)
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @foreach($otherPosts as $post)
              <article class="bg-white rounded-[20px] overflow-hidden border border-black/[0.07] hover:border-black/[0.14] transition-colors flex flex-col group">
                <div class="relative aspect-[16/10] w-full overflow-hidden bg-[#F2F2F7]">
                  @if($post->cover_image)
                    <img src="{{ asset('storage/' . $post->cover_image) }}" alt="{{ $post->title }}" class="w-full h-full object-cover group-hover:scale-[1.02] transition-transform duration-500">
                  @else
                    <div class="w-full h-full bg-[#1C1C1E] flex items-center justify-center text-[#8E8E93]">
                      <svg class="w-8 h-8 opacity-50" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    </div>
                  @endif
                </div>
                <div class="p-6 flex-1 flex flex-col justify-between">
                  <div>
                    <div class="flex items-center gap-2 text-xs text-[#636366] mb-2.5">
                      <span class="text-[#006B4F] font-semibold">{{ $post->category }}</span>
                      <span>&middot;</span>
                      <span class="font-mono-tabular">{{ $post->published_at ? $post->published_at->format('d M Y') : $post->created_at->format('d M Y') }}</span>
                    </div>
                    <h3 class="text-[16.5px] font-semibold text-[#0B0B0F] mb-2 group-hover:text-[#006B4F] transition-colors leading-snug">
                      <a href="{{ route('public.post', $post->slug) }}">{{ $post->title }}</a>
                    </h3>
                    <p class="text-[#5C5C62] text-sm leading-relaxed mb-5 line-clamp-3">
                      {{ $post->excerpt ?? Str::limit(strip_tags($post->body), 110) }}
                    </p>
                  </div>
                  <div class="flex items-center justify-between border-t border-[#E5E5EA] pt-3.5 text-xs">
                    <span class="text-[#636366] truncate">{{ $post->author->name ?? 'Humas' }}</span>
                    <a href="{{ route('public.post', $post->slug) }}" class="text-[#006B4F] hover:underline font-semibold inline-flex items-center gap-1 shrink-0">
                      <span>Baca</span>
                      <span class="rtl:rotate-180 inline-block">&rarr;</span>
                    </a>
                  </div>
                </div>
              </article>
            @endforeach
          </div>
        @endif
      @else
        <div class="bg-white rounded-[20px] p-12 text-center border border-black/[0.07]">
          <p class="text-[#5C5C62] text-sm">Belum ada berita atau kegiatan yang dipublikasikan.</p>
        </div>
      @endif
    </div>
  </section>

  <!-- 4. Architectural Campus Gallery Plates -->
  <section id="galeri" class="py-20 lg:py-24 bg-white border-y border-[#E5E5EA]">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end mb-12 gap-4">
        <div>
          <p class="text-[13px] font-semibold text-[#006B4F] mb-2">Dokumentasi</p>
          <h2 class="font-display text-[36px] sm:text-[46px] font-normal text-[#0B0B0F] leading-[1.08] tracking-[-0.02em]">Sarana &amp; Kehidupan Sekolah</h2>
        </div>
        <a href="{{ route('public.gallery') }}" class="inline-flex items-center gap-1.5 h-10 px-4 rounded-full bg-[#F2F2F7] text-[13.5px] font-medium text-[#0B0B0F] hover:bg-[#E5E5EA] transition-colors">
          <span>Lihat seluruh galeri</span>
          <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
        </a>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">
        @if(isset($galleries) && $galleries->count() > 0)
          @foreach($galleries->take(8) as $gallery)
            <figure class="group space-y-2.5">
              <div class="aspect-[4/3] rounded-[18px] overflow-hidden border border-black/[0.06] bg-[#F2F2F7]">
                <img src="{{ asset('storage/' . $gallery->image_path) }}" alt="{{ $gallery->title }}" class="w-full h-full object-cover group-hover:scale-[1.03] transition-transform duration-500">
              </div>
              <figcaption class="px-0.5">
                <p class="text-[14px] font-semibold text-[#0B0B0F] truncate">{{ $gallery->title }}</p>
                <p class="text-xs text-[#636366] truncate mt-0.5">{{ $gallery->category }}</p>
              </figcaption>
            </figure>
          @endforeach
        @else
          <div class="col-span-full bg-[#F2F2F7] rounded-[20px] p-12 text-center border border-black/[0.06]">
            <p class="text-[#5C5C62] text-sm">Foto dokumentasi galeri belum tersedia.</p>
          </div>
        @endif
      </div>
    </div>
  </section>

  <!-- 5. SPMB Admissions Monograph (iOS 26 Inset Grouped Steps) -->
  <section id="spmb" class="py-20 lg:py-24 bg-[#F2F2F7]">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">
        <div class="lg:col-span-5 space-y-4">
          <p class="text-[13px] font-semibold text-[#006B4F]">Penerimaan Murid Baru</p>
          <h2 class="font-display text-[36px] sm:text-[46px] font-normal text-[#0B0B0F] leading-[1.08] tracking-[-0.02em]">Alur Pendaftaran SPMB</h2>
          <p class="text-[15.5px] text-[#48484A] leading-relaxed">
            Seluruh tahapan Seleksi Penerimaan Murid Baru (SPMB) dilaksanakan secara daring dan status verifikasi dapat dipantau langsung melalui portal.
          </p>
          <div class="pt-3">
            <a href="{{ route('spmb.create') }}" class="inline-flex items-center justify-center gap-2 h-12 px-6 bg-[#006B4F] hover:bg-[#00543E] text-white rounded-full font-medium text-[14.5px] transition-colors btn-click">
              <span>Daftar SPMB</span>
              <span class="rtl:rotate-180 inline-block">&rarr;</span>
            </a>
          </div>
        </div>

        <div class="lg:col-span-7 bg-white rounded-[20px] border border-black/[0.07] divide-y divide-[#E5E5EA] overflow-hidden">
          <div class="p-6 sm:p-7 flex items-start gap-5">
            <span class="w-9 h-9 rounded-full bg-[#E3F4EE] text-[#006B4F] font-mono-tabular text-xs font-semibold flex items-center justify-center shrink-0">01</span>
            <div>
              <h3 class="text-[16px] font-semibold text-[#0B0B0F] mb-1">Buat Akun Pendaftaran</h3>
              <p class="text-sm text-[#5C5C62] leading-relaxed">Mendaftar menggunakan alamat email dan nomor WhatsApp aktif untuk menerima kode seleksi serta pembaruan status.</p>
            </div>
          </div>
          <div class="p-6 sm:p-7 flex items-start gap-5">
            <span class="w-9 h-9 rounded-full bg-[#E3F4EE] text-[#006B4F] font-mono-tabular text-xs font-semibold flex items-center justify-center shrink-0">02</span>
            <div>
              <h3 class="text-[16px] font-semibold text-[#0B0B0F] mb-1">Unggah Berkas Persyaratan</h3>
              <p class="text-sm text-[#5C5C62] leading-relaxed">Lengkapi pindaian Kartu Keluarga, Akta Kelahiran, dan Surat Keterangan Lulus (SKL) atau rapor SMP.</p>
            </div>
          </div>
          <div class="p-6 sm:p-7 flex items-start gap-5">
            <span class="w-9 h-9 rounded-full bg-[#E3F4EE] text-[#006B4F] font-mono-tabular text-xs font-semibold flex items-center justify-center shrink-0">03</span>
            <div>
              <h3 class="text-[16px] font-semibold text-[#0B0B0F] mb-1">Ujian CBT &amp; Wawancara</h3>
              <p class="text-sm text-[#5C5C62] leading-relaxed">Mengikuti Computer Based Test (CBT) akademik dan wawancara komitmen keislaman sesuai jadwal gelombang pendaftaran.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  @if(isset($testimonials) && $testimonials->count() > 0)
  <!-- 6. Community Voices (True OLED Obsidian Showcase) -->
  <section class="py-20 lg:py-24 bg-[#0B0B0F] text-[#F2F2F7] overflow-hidden border-t border-white/[0.08]">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 mb-10 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <p class="text-[13px] font-semibold text-[#30D18D] mb-2">Komunitas Sekolah</p>
        <h2 class="font-display text-[34px] sm:text-[42px] font-normal text-white leading-[1.1] tracking-[-0.02em]">Suara Alumni &amp; Wali Murid</h2>
      </div>
      <div class="flex items-center gap-2" x-data>
        <button type="button" aria-label="Sebelumnya" onclick="window.dispatchEvent(new CustomEvent('testimonial-prev'))" class="w-10 h-10 bg-[#1C1C1E] hover:bg-[#2C2C2E] rounded-full flex items-center justify-center border border-white/[0.1] text-white transition-colors cursor-pointer">
          <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path></svg>
        </button>
        <button type="button" aria-label="Selanjutnya" onclick="window.dispatchEvent(new CustomEvent('testimonial-next'))" class="w-10 h-10 bg-[#1C1C1E] hover:bg-[#2C2C2E] rounded-full flex items-center justify-center border border-white/[0.1] text-white transition-colors cursor-pointer">
          <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>
        </button>
      </div>
    </div>

    <div x-data="testimonialCarousel()" @testimonial-prev.window="prev()" @testimonial-next.window="next()" class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div x-ref="container" class="flex overflow-x-auto gap-5 pb-2 snap-x snap-mandatory hide-scrollbar" style="scroll-padding-inline-start: 1.5rem;">
        @foreach($testimonials as $testimonial)
          <div class="min-w-[290px] md:min-w-[380px] bg-[#1C1C1E] p-7 rounded-[20px] snap-start flex flex-col justify-between border border-white/[0.08]">
            <p class="text-[#E5E5EA] text-[15px] mb-6 leading-relaxed">&ldquo;{{ $testimonial->content }}&rdquo;</p>
            <div class="flex items-center gap-3 pt-4 border-t border-white/[0.08]">
              @if($testimonial->avatar_path)
                <img src="{{ asset('storage/' . $testimonial->avatar_path) }}" alt="{{ $testimonial->name }}" class="w-9 h-9 rounded-full object-cover">
              @else
                <div class="w-9 h-9 bg-[#2C2C2E] border border-white/[0.1] rounded-full flex items-center justify-center font-semibold text-xs text-white">
                  {{ strtoupper(substr($testimonial->name ?? 'A', 0, 2)) }}
                </div>
              @endif
              <div>
                <p class="font-semibold text-white text-sm">{{ $testimonial->name }}</p>
                <p class="text-xs text-[#98989F]">{{ $testimonial->role }}</p>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </section>
  @endif

  <!-- 7. Architectural Colophon Footer -->
  <footer class="bg-black border-t border-white/[0.08] text-[#98989F] pt-16 pb-10">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 lg:gap-8 mb-12">
        <!-- Official School Logo Lockup -->
        <div class="space-y-4">
          <div class="h-11 w-auto inline-flex items-center px-3 py-1.5 rounded-xl bg-white">
            <img src="{{ asset('images/logo-lonjong.png') }}" alt="{{ school_short_name() }}" class="h-full object-contain" onerror="this.style.display='none'">
          </div>
          <p class="text-[#8E8E93] text-sm leading-relaxed">
            {{ __('public.footer_tagline') }}
          </p>
        </div>

        <!-- Links 1 -->
        <div>
          <h5 class="text-white font-semibold mb-4 text-sm">{{ __('public.footer_header_portal') }}</h5>
          <ul class="space-y-2.5 text-sm">
            <li><a href="{{ route('login') }}" class="text-[#8E8E93] hover:text-white transition-colors">{{ __('public.nav_portal') }}</a></li>
            <li><a href="{{ route('public.posts') }}" class="text-[#8E8E93] hover:text-white transition-colors">{{ __('public.nav_news') }}</a></li>
            <li><a href="{{ route('public.gallery') }}" class="text-[#8E8E93] hover:text-white transition-colors">{{ __('public.nav_gallery') }}</a></li>
            <li><a href="{{ route('spmb.welcome') }}" class="text-[#8E8E93] hover:text-white transition-colors">{{ __('spmb.spmb_title') }}</a></li>
          </ul>
        </div>

        <!-- Links 2 -->
        <div>
          <h5 class="text-white font-semibold mb-4 text-sm">{{ __('public.footer_header_pages') }}</h5>
          <ul class="space-y-2.5 text-sm">
            <li><a href="{{ route('public.about') }}" class="text-[#8E8E93] hover:text-white transition-colors">{{ __('public.nav_about') }}</a></li>
            <li><a href="{{ route('public.facilities') }}" class="text-[#8E8E93] hover:text-white transition-colors">{{ __('public.nav_facilities') }}</a></li>
            <li><a href="{{ route('public.achievements') }}" class="text-[#8E8E93] hover:text-white transition-colors">{{ __('public.nav_achievements') }}</a></li>
            <li><a href="{{ route('public.staff-directory') }}" class="text-[#8E8E93] hover:text-white transition-colors">{{ __('public.nav_staff') }}</a></li>
            <li><a href="{{ route('public.virtual-tour') }}" class="text-[#8E8E93] hover:text-white transition-colors">{{ __('public.nav_virtual_tour') }}</a></li>
            @if(isset($navPages))
              @foreach($navPages as $navPage)
                <li><a href="{{ route('public.page', $navPage->slug) }}" class="text-[#8E8E93] hover:text-white transition-colors">{{ $navPage->title }}</a></li>
              @endforeach
            @endif
          </ul>
        </div>

        <!-- Contact -->
        <div>
          <h5 class="text-white font-semibold mb-4 text-sm">{{ __('public.footer_header_contact') }}</h5>
          <ul class="space-y-3 text-sm text-[#8E8E93]">
            <li class="leading-relaxed">{{ __('public.footer_address') }}</li>
            <li class="font-mono-tabular text-xs text-[#E5E5EA]">{{ school_email() }}</li>
          </ul>
        </div>
      </div>

      <div class="border-t border-white/[0.08] pt-6 flex flex-col md:flex-row justify-between items-center gap-4 text-xs text-[#6E6E73]">
        <p>&copy; {{ date('Y') }} {{ __('public.footer_copyright', school_placeholders()) }}</p>
        <p class="text-[#98989F]">Sulaone &middot; {{ school_short_name() }}</p>
      </div>
    </div>
  </footer>

  <!-- Alpine.js Logic for Counter & Carousel -->
  <script>
    document.addEventListener('alpine:init', () => {
      Alpine.data('counterComponent', (target, suffix) => ({
        current: 0,
        target: target,
        suffix: suffix,
        started: false,
        start() {
          if (this.started) return;
          this.started = true;
          const duration = 700;
          let startTime = null;
          const easeOutQuart = (t) => 1 - Math.pow(1 - t, 4);

          const step = (timestamp) => {
            if (!startTime) startTime = timestamp;
            const progress = Math.min((timestamp - startTime) / duration, 1);
            this.current = Math.floor(easeOutQuart(progress) * this.target);
            if (progress < 1) {
              window.requestAnimationFrame(step);
            } else {
              this.current = this.target;
            }
          };
          window.requestAnimationFrame(step);
        }
      }));

      @if(isset($testimonials) && $testimonials->count() > 0)
      Alpine.data('testimonialCarousel', () => ({
        active: 0,
        total: {{ $testimonials->count() }},
        next() {
          this.active = (this.active + 1) % this.total;
          this.scrollToActive();
        },
        prev() {
          this.active = (this.active - 1 + this.total) % this.total;
          this.scrollToActive();
        },
        scrollToActive() {
          const container = this.$refs.container;
          if (container && container.children[this.active]) {
            const child = container.children[this.active];
            const isRtl = document.documentElement.dir === 'rtl';
            const delta = isRtl
              ? child.getBoundingClientRect().right - container.getBoundingClientRect().right
              : child.getBoundingClientRect().left - container.getBoundingClientRect().left;
            container.scrollBy({
              left: delta,
              behavior: 'smooth'
            });
          }
        }
      }));
      @endif
    });
  </script>
  @include('partials.pwa-feedback')
</body>
</html>
