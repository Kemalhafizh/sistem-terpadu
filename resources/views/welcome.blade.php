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
  <meta name="theme-color" content="#06684C">

  <!-- Fonts: Plus Jakarta Sans (Latin) & IBM Plex Sans Arabic + Amiri (Arabic RTL) -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  @if(app()->getLocale() === 'ar')
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
  @else
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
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
      font-family: {{ app()->getLocale() === 'ar' ? "'IBM Plex Sans Arabic', 'Amiri', ui-sans-serif, sans-serif" : "'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif" }};
      background-color: #F6F5F0;
    }

    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
  </style>
</head>
<body class="text-[#141815] antialiased overflow-x-hidden selection:bg-[#06684C] selection:text-white"
  x-data="{
    scrolled: false,
    mobileMenuOpen: false,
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

  <!-- Navigation -->
  <nav :class="{'bg-white/95 border-b border-[#DAD7CC]': scrolled || mobileMenuOpen, 'bg-[#F6F5F0]/90 border-b border-[#E6E3D8]': !scrolled && !mobileMenuOpen}"
     class="fixed top-0 w-full z-50 backdrop-blur-sm transition-colors duration-200">
    <div class="h-0.5 w-full bg-[#06684C]"></div>
    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 h-16 flex justify-between items-center gap-4">
      <a href="{{ route('home') }}" class="flex items-center gap-3 min-w-0">
        <div class="h-10 w-auto flex items-center justify-center p-1.5 rounded-xl bg-white border border-[#DAD7CC] shrink-0">
          <img src="{{ asset('images/logo-lonjong.png') }}" alt="{{ school_short_name() }}" class="h-full object-contain"
             onerror="this.parentElement.innerHTML = '<span class=\'text-[#06684C] font-semibold text-sm px-2\'>Sulaone</span>'">
        </div>
        <div class="hidden sm:block min-w-0">
          <p class="text-sm font-semibold text-[#141815] leading-tight truncate">Sulaone</p>
          <p class="text-[11px] font-medium text-[#4B524D] truncate">SISTA &bull; {{ school_short_name() }}</p>
        </div>
      </a>

      <div class="flex items-center gap-3 md:gap-6">
        <div class="hidden lg:flex items-center gap-5">
          <a href="#fitur" class="text-[#4B524D] hover:text-[#06684C] font-medium text-sm transition-colors">{{ __('public.nav_features') }}</a>
          <!-- Profil Dropdown -->
          <div class="relative" x-data="{ open: false }">
            <button type="button" @click="open = !open" @click.away="open = false" class="text-[#4B524D] hover:text-[#06684C] font-medium text-sm transition-colors flex items-center gap-1 cursor-pointer">
              <span>{{ __('public.nav_profile') }}</span>
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            <div x-show="open"
               x-transition:enter="transition ease-out duration-150"
               x-transition:enter-start="opacity-0 scale-95"
               x-transition:enter-end="opacity-100 scale-100"
               x-transition:leave="transition ease-in duration-100"
               x-transition:leave-start="opacity-100 scale-100"
               x-transition:leave-end="opacity-0 scale-95"
               class="absolute start-0 mt-2 w-52 bg-white rounded-xl shadow-lg border border-[#DAD7CC] z-50 overflow-hidden py-1"
               style="display: none;">
              <a href="{{ route('public.about') }}" class="block px-4 py-2 text-sm font-medium text-[#141815] hover:bg-[#F6F5F0] hover:text-[#06684C] transition-colors">{{ __('public.nav_about') }}</a>
              <a href="{{ route('public.facilities') }}" class="block px-4 py-2 text-sm font-medium text-[#141815] hover:bg-[#F6F5F0] hover:text-[#06684C] transition-colors">{{ __('public.nav_facilities') }}</a>
              <a href="{{ route('public.achievements') }}" class="block px-4 py-2 text-sm font-medium text-[#141815] hover:bg-[#F6F5F0] hover:text-[#06684C] transition-colors">{{ __('public.nav_achievements') }}</a>
              <a href="{{ route('public.staff-directory') }}" class="block px-4 py-2 text-sm font-medium text-[#141815] hover:bg-[#F6F5F0] hover:text-[#06684C] transition-colors">{{ __('public.nav_staff') }}</a>
              <a href="{{ route('public.virtual-tour') }}" class="block px-4 py-2 text-sm font-medium text-[#141815] hover:bg-[#F6F5F0] hover:text-[#06684C] transition-colors">{{ __('public.nav_virtual_tour') }}</a>
              <a href="{{ route('public.contact') }}" class="block px-4 py-2 text-sm font-medium text-[#141815] hover:bg-[#F6F5F0] hover:text-[#06684C] transition-colors">{{ __('public.nav_contact') }}</a>
            </div>
          </div>
          <a href="#berita" class="text-[#4B524D] hover:text-[#06684C] font-medium text-sm transition-colors">{{ __('public.nav_news') }}</a>
          <a href="#galeri" class="text-[#4B524D] hover:text-[#06684C] font-medium text-sm transition-colors">{{ __('public.nav_gallery') }}</a>
          <a href="#spmb" class="text-[#4B524D] hover:text-[#06684C] font-medium text-sm transition-colors">{{ __('public.nav_spmb') }}</a>
          @if(isset($navPages))
            @foreach($navPages as $navPage)
              <a href="{{ route('public.page', $navPage->slug) }}" class="text-[#4B524D] hover:text-[#06684C] font-medium text-sm transition-colors">{{ $navPage->title }}</a>
            @endforeach
          @endif
        </div>

        <div class="flex items-center gap-2.5">
          <!-- Language Selector Dropdown -->
          <div class="relative" x-data="{ open: false }">
            <button type="button" @click="open = !open" class="flex items-center gap-1.5 h-9 px-3 rounded-lg bg-white border border-[#DAD7CC] hover:bg-[#EEECE5] transition-colors text-xs font-medium text-[#141815] cursor-pointer">
              <span>{{ app()->getLocale() === 'id' ? 'ID' : (app()->getLocale() === 'en' ? 'EN' : 'AR') }}</span>
              <svg class="w-3.5 h-3.5 text-[#646D67]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            <div x-show="open" @click.away="open = false"
               x-transition:enter="transition ease-out duration-150"
               x-transition:enter-start="opacity-0 scale-95"
               x-transition:enter-end="opacity-100 scale-100"
               x-transition:leave="transition ease-in duration-100"
               x-transition:leave-start="opacity-100 scale-100"
               x-transition:leave-end="opacity-0 scale-95"
               class="absolute end-0 mt-2 w-36 bg-white rounded-xl shadow-lg border border-[#DAD7CC] z-50 overflow-hidden"
               style="display:none">
              <div class="p-1 space-y-0.5">
                <form action="{{ route('preferences.locale', 'id') }}" method="POST" class="block">
                  @csrf
                  <button type="submit" class="w-full text-start px-3 py-2 rounded-lg text-xs font-medium flex items-center justify-between {{ app()->getLocale() === 'id' ? 'bg-[#DCF2E9] text-[#044432] font-semibold' : 'text-[#4B524D] hover:bg-[#F6F5F0]' }}">
                    <span>Indonesia</span>
                  </button>
                </form>
                <form action="{{ route('preferences.locale', 'en') }}" method="POST" class="block">
                  @csrf
                  <button type="submit" class="w-full text-start px-3 py-2 rounded-lg text-xs font-medium flex items-center justify-between {{ app()->getLocale() === 'en' ? 'bg-[#DCF2E9] text-[#044432] font-semibold' : 'text-[#4B524D] hover:bg-[#F6F5F0]' }}">
                    <span>English</span>
                  </button>
                </form>
                <form action="{{ route('preferences.locale', 'ar') }}" method="POST" class="block">
                  @csrf
                  <button type="submit" class="w-full text-start px-3 py-2 rounded-lg text-xs font-medium flex items-center justify-between {{ app()->getLocale() === 'ar' ? 'bg-[#DCF2E9] text-[#044432] font-semibold' : 'text-[#4B524D] hover:bg-[#F6F5F0]' }}">
                    <span>العربية</span>
                  </button>
                </form>
              </div>
            </div>
          </div>

          <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center px-3 py-2 text-[#4B524D] hover:text-[#06684C] font-medium text-sm transition-colors">{{ __('public.nav_signin') }}</a>
          <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center justify-center h-10 px-4 bg-[#06684C] hover:bg-[#044432] text-white rounded-xl font-semibold text-sm transition-colors btn-click">
            {{ __('public.nav_portal') }}
          </a>
          <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" :aria-expanded="mobileMenuOpen.toString()" aria-label="Menu Navigasi" class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-xl bg-white border border-[#DAD7CC] text-[#141815] hover:text-[#06684C] transition-colors">
            <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            <svg x-show="mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" style="display: none;" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Mobile Navigation Drawer -->
    <div x-show="mobileMenuOpen" x-transition class="lg:hidden border-t border-[#DAD7CC] bg-white px-4 sm:px-6 py-4 space-y-1.5 shadow-lg" style="display: none;">
      <a @click="mobileMenuOpen = false" href="#fitur" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-[#141815] hover:bg-[#F6F5F0] hover:text-[#06684C]">{{ __('public.nav_features') }}</a>
      <div class="grid grid-cols-2 gap-1.5 py-1">
        <a href="{{ route('public.about') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#4B524D] bg-[#F6F5F0] hover:text-[#06684C]">{{ __('public.nav_about') }}</a>
        <a href="{{ route('public.facilities') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#4B524D] bg-[#F6F5F0] hover:text-[#06684C]">{{ __('public.nav_facilities') }}</a>
        <a href="{{ route('public.achievements') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#4B524D] bg-[#F6F5F0] hover:text-[#06684C]">{{ __('public.nav_achievements') }}</a>
        <a href="{{ route('public.staff-directory') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#4B524D] bg-[#F6F5F0] hover:text-[#06684C]">{{ __('public.nav_staff') }}</a>
        <a href="{{ route('public.virtual-tour') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#4B524D] bg-[#F6F5F0] hover:text-[#06684C]">{{ __('public.nav_virtual_tour') }}</a>
        <a href="{{ route('public.contact') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#4B524D] bg-[#F6F5F0] hover:text-[#06684C]">{{ __('public.nav_contact') }}</a>
      </div>
      <a @click="mobileMenuOpen = false" href="#berita" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-[#141815] hover:bg-[#F6F5F0] hover:text-[#06684C]">{{ __('public.nav_news') }}</a>
      <a @click="mobileMenuOpen = false" href="#galeri" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-[#141815] hover:bg-[#F6F5F0] hover:text-[#06684C]">{{ __('public.nav_gallery') }}</a>
      <a @click="mobileMenuOpen = false" href="#spmb" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-[#141815] hover:bg-[#F6F5F0] hover:text-[#06684C]">{{ __('public.nav_spmb') }}</a>
      @if(isset($navPages))
        @foreach($navPages as $navPage)
          <a @click="mobileMenuOpen = false" href="{{ route('public.page', $navPage->slug) }}" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-[#141815] hover:bg-[#F6F5F0] hover:text-[#06684C]">{{ $navPage->title }}</a>
        @endforeach
      @endif
      <div class="pt-3 border-t border-[#E6E3D8]">
        <a href="{{ route('login') }}" class="flex items-center justify-center w-full h-11 rounded-xl bg-[#06684C] hover:bg-[#044432] text-white font-semibold text-sm transition-colors">
          {{ __('public.nav_portal') }}
        </a>
      </div>
    </div>
  </nav>

  <!-- 1. Editorial Asymmetric Hero Section -->
  <section class="relative pt-28 pb-16 lg:pt-36 lg:pb-24 px-4 sm:px-6 overflow-hidden">
    <div class="w-full max-w-7xl mx-auto grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">

      <!-- Left Editorial Narrative (7 cols) -->
      <div class="lg:col-span-7 space-y-6">
        <div class="inline-flex items-center gap-2 px-3 py-1.5 bg-white rounded-full border border-[#DAD7CC]">
          <span class="w-2 h-2 rounded-full bg-[#06684C]"></span>
          <span class="text-xs font-medium text-[#4B524D]">{{ __('public.hero_badge') }}</span>
        </div>

        <h1 class="text-3xl sm:text-5xl lg:text-[54px] font-semibold text-[#141815] leading-[1.12] tracking-tight">
          {{ __('public.hero_title_1') }} <br>
          <span class="text-[#06684C]">{{ __('public.hero_title_2') }}</span>
        </h1>

        <p class="text-base sm:text-lg text-[#4B524D] max-w-xl leading-relaxed">
          {{ __('public.hero_desc', school_placeholders()) }}
        </p>

        <div class="flex flex-col sm:flex-row gap-3 pt-2">
          <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 h-12 px-6 bg-[#06684C] hover:bg-[#044432] text-white rounded-xl font-semibold text-sm transition-colors btn-click">
            <span>{{ __('public.cta_login') }}</span>
            <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
          </a>
          <a href="#spmb" class="inline-flex items-center justify-center h-12 px-6 bg-white hover:bg-[#EEECE5] text-[#141815] border border-[#DAD7CC] rounded-xl font-medium text-sm transition-colors text-center">
            {{ __('public.cta_spmb') }}
          </a>
        </div>
      </div>

      <!-- Right Institutional Visual Showcase (5 cols) -->
      <div class="lg:col-span-5 w-full">
        <div class="bg-white rounded-2xl overflow-hidden border border-[#DAD7CC] border-t-2 border-t-[#C89328]">
          <div class="relative aspect-[4/3] bg-[#0F1D18]">
            <img src="{{ asset('images/login-hero.jpg') }}" alt="{{ school_short_name() }}" class="w-full h-full object-cover">
            <div class="absolute inset-0 bg-gradient-to-t from-[#091310]/90 via-[#0F1D18]/25 to-transparent flex flex-col justify-end p-5 sm:p-6">
              <span class="text-xs font-medium text-[#E4B95E] mb-1">Sulaone &bull; SISTA</span>
              <p class="text-white text-lg sm:text-xl font-semibold tracking-tight">{{ school_name() }}</p>
            </div>
          </div>
          <div class="grid grid-cols-3 divide-x rtl:divide-x-reverse divide-[#E6E3D8] bg-[#F6F5F0] text-center py-3.5 px-2">
            <div class="px-2">
              <p class="text-xs font-semibold text-[#141815]">Akademik</p>
              <p class="text-[11px] text-[#646D67] mt-0.5">Nilai & E-Rapor</p>
            </div>
            <div class="px-2">
              <p class="text-xs font-semibold text-[#141815]">Keuangan</p>
              <p class="text-[11px] text-[#646D67] mt-0.5">SPP & Kwitansi</p>
            </div>
            <div class="px-2">
              <p class="text-xs font-semibold text-[#141815]">Mutaba'ah</p>
              <p class="text-[11px] text-[#646D67] mt-0.5">Tahfidz & BUSI</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. Institutional Key Figures Strip -->
  <section class="w-full max-w-7xl mx-auto px-4 sm:px-6 pb-16">
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-[#DAD7CC] border-t-2 border-t-[#06684C]">
      <div class="grid grid-cols-2 md:grid-cols-4 gap-6 text-center md:divide-x rtl:md:divide-x-reverse md:divide-[#E6E3D8]">

        <div x-data="counterComponent({{ $studentCount ?? 0 }}, '+')" x-intersect.once="start()" class="px-2">
          <p class="text-3xl sm:text-4xl font-semibold text-[#141815] tabular-nums mb-1">
            <span x-text="current">0</span><span class="text-[#06684C]" x-text="suffix"></span>
          </p>
          <p class="text-xs font-medium text-[#4B524D]">{{ __('public.stats_students') }}</p>
        </div>

        <div x-data="counterComponent({{ $teacherStaffCount ?? 0 }}, '+')" x-intersect.once="start()" class="px-2">
          <p class="text-3xl sm:text-4xl font-semibold text-[#141815] tabular-nums mb-1">
            <span x-text="current">0</span><span class="text-[#06684C]" x-text="suffix"></span>
          </p>
          <p class="text-xs font-medium text-[#4B524D]">{{ __('public.stats_teachers') }}</p>
        </div>

        <div x-data="counterComponent({{ $classroomCount ?? 0 }}, '+')" x-intersect.once="start()" class="px-2">
          <p class="text-3xl sm:text-4xl font-semibold text-[#141815] tabular-nums mb-1">
            <span x-text="current">0</span><span class="text-[#06684C]" x-text="suffix"></span>
          </p>
          <p class="text-xs font-medium text-[#4B524D]">{{ __('public.stats_classes') }}</p>
        </div>

        <div class="px-2">
          <p class="text-3xl sm:text-4xl font-semibold text-[#8C5D08] tabular-nums mb-1">
            {{ school_accreditation() ?: 'A' }}
          </p>
          <p class="text-xs font-medium text-[#4B524D]">{{ __('public.stats_accreditation') }}</p>
        </div>

      </div>
    </div>
  </section>

  <!-- 3. Platform Features -->
  <section id="fitur" class="py-20 bg-white border-y border-[#E6E3D8]">
    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6">
      <div class="max-w-2xl mb-12">
        <p class="text-xs font-semibold text-[#06684C] mb-2">Platform Terpadu</p>
        <h2 class="text-2xl sm:text-4xl font-semibold text-[#141815] mb-3 tracking-tight">Solusi Digital Terintegrasi</h2>
        <p class="text-[#4B524D] text-base leading-relaxed">Sistem manajemen pendidikan terpusat yang menghubungkan siswa, guru, orang tua, dan pimpinan sekolah dalam satu portal aman.</p>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">

        <!-- Feature 1: Akademik -->
        <div class="lg:col-span-2 bg-[#F6F5F0] rounded-2xl p-7 border border-[#DAD7CC] border-t-2 border-t-[#06684C]">
          <div class="w-11 h-11 bg-[#DCF2E9] rounded-xl flex items-center justify-center text-[#06684C] mb-5">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5s3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
          </div>
          <h3 class="text-xl font-semibold text-[#141815] mb-2 tracking-tight">Akademik & E-Rapor</h3>
          <p class="text-[#4B524D] leading-relaxed text-sm max-w-xl">Manajemen kurikulum, jadwal pelajaran, presensi kelas, pengolahan nilai presisi, serta pemetaan SNBP dan dokumen kelulusan resmi.</p>
        </div>

        <!-- Feature 2: Keuangan -->
        <div class="bg-[#0F1D18] rounded-2xl p-7 text-white border border-[#243D33] border-t-2 border-t-[#C89328]">
          <div class="w-11 h-11 bg-[#172B23] rounded-xl flex items-center justify-center mb-5 border border-[#243D33]">
            <svg class="w-5 h-5 text-[#E4B95E]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
          </div>
          <h3 class="text-lg font-semibold mb-2 tracking-tight">Administrasi Keuangan</h3>
          <p class="text-[#CFE0D7] text-sm leading-relaxed">Pemantauan tagihan SPP, riwayat transaksi, dan pencetakan kwitansi resmi sekolah secara transparan dan akuntabel.</p>
        </div>

        <!-- Feature 3: BPI -->
        <div class="bg-[#06684C] rounded-2xl p-7 text-white border border-[#044432]">
          <div class="w-11 h-11 bg-white/15 rounded-xl flex items-center justify-center mb-5">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M11 4a2 2 0 114 0v1a1 1 0 001 1h3a1 1 0 011 1v3a1 1 0 01-1 1h-1a2 2 0 100 4h1a1 1 0 011 1v3a1 1 0 01-1 1h-3a1 1 0 01-1-1v-1a2 2 0 10-4 0v1a1 1 0 01-1 1H7a1 1 0 01-1-1v-3a1 1 0 00-1-1H4a2 2 0 110-4h1a1 1 0 001-1V7a1 1 0 011-1h3a1 1 0 001-1V4z"></path></svg>
          </div>
          <h3 class="text-lg font-semibold mb-2 tracking-tight">Bina Pribadi Islami</h3>
          <p class="text-[#DCEEE6] text-sm leading-relaxed">Pantau perkembangan karakter BUSI, setoran hafalan Tahfidz, dan Mutaba'ah ibadah harian siswa secara komprehensif.</p>
        </div>

        <!-- Feature 4: BK -->
        <div class="bg-white rounded-2xl p-7 border border-[#DAD7CC]">
          <div class="w-11 h-11 bg-[#F8EFE0] text-[#8C5D08] rounded-xl flex items-center justify-center mb-5">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
          </div>
          <h3 class="text-lg font-semibold text-[#141815] mb-2 tracking-tight">Poin Kedisiplinan</h3>
          <p class="text-[#4B524D] text-sm leading-relaxed">Catatan prestasi dan kedisiplinan siswa yang dapat diakses orang tua untuk kolaborasi pembinaan berkelanjutan.</p>
        </div>

        <!-- Feature 5: Library -->
        <div class="bg-white rounded-2xl p-7 border border-[#DAD7CC]">
          <div class="w-11 h-11 bg-[#E5F0FB] text-[#1458A6] rounded-xl flex items-center justify-center mb-5">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5s3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
          </div>
          <h3 class="text-lg font-semibold text-[#141815] mb-2 tracking-tight">E-Library Portal</h3>
          <p class="text-[#4B524D] text-sm leading-relaxed">Akses ke koleksi literatur digital, katalog perpustakaan, dan buku teks sekolah untuk menunjang pembelajaran.</p>
        </div>

      </div>
    </div>
  </section>

  <!-- 4. Dynamic News & Announcements Section -->
  <section id="berita" class="py-20 bg-[#F6F5F0]">
    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6">
      <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-10 gap-4">
        <div>
          <p class="text-xs font-semibold text-[#06684C] mb-2">Warta Sekolah</p>
          <h2 class="text-2xl sm:text-3xl font-semibold text-[#141815] tracking-tight">Berita & Kegiatan Terkini</h2>
        </div>
        <a href="{{ route('public.posts') }}" class="px-4 py-2.5 bg-white hover:bg-[#EEECE5] text-[#141815] font-medium text-sm rounded-xl border border-[#DAD7CC] transition-colors inline-flex items-center gap-2">
          <span>Semua Berita</span>
          <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
        </a>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @if(isset($posts) && $posts->count() > 0)
          @foreach($posts as $post)
            <article class="bg-white rounded-2xl overflow-hidden border border-[#DAD7CC] card-hover flex flex-col group">
              <div class="relative h-48 w-full overflow-hidden bg-[#EEECE5]">
                @if($post->cover_image)
                  <img src="{{ asset('storage/' . $post->cover_image) }}" alt="{{ $post->title }}" class="w-full h-full object-cover">
                @else
                  <div class="w-full h-full bg-[#0F1D18] flex items-center justify-center text-[#56CF9E]">
                    <svg class="w-10 h-10 opacity-60" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                  </div>
                @endif
                <div class="absolute top-3 start-3">
                  <span class="px-2.5 py-1 bg-white/95 rounded-full text-xs font-medium text-[#06684C] border border-[#DAD7CC]">{{ $post->category }}</span>
                </div>
              </div>
              <div class="p-5 flex-1 flex flex-col justify-between">
                <div>
                  <div class="flex items-center gap-2 text-xs text-[#646D67] mb-2 tabular-nums">
                    <span>{{ $post->published_at ? $post->published_at->format('d M Y') : $post->created_at->format('d M Y') }}</span>
                    <span>&bull;</span>
                    <span>{{ $post->view_count }} Views</span>
                  </div>
                  <h3 class="text-base font-semibold text-[#141815] mb-2 group-hover:text-[#06684C] transition-colors leading-snug">
                    <a href="{{ route('public.post', $post->slug) }}">{{ $post->title }}</a>
                  </h3>
                  <p class="text-[#4B524D] text-sm leading-relaxed mb-5 line-clamp-3">
                    {{ $post->excerpt ?? Str::limit(strip_tags($post->body), 110) }}
                  </p>
                </div>
                <div class="flex items-center justify-between border-t border-[#E6E3D8] pt-4">
                  <div class="flex items-center gap-2 min-w-0">
                    <div class="w-7 h-7 rounded-full bg-[#DCF2E9] flex items-center justify-center font-semibold text-[11px] text-[#044432] shrink-0">
                      {{ strtoupper(substr($post->author->name ?? 'A', 0, 2)) }}
                    </div>
                    <span class="text-xs font-medium text-[#4B524D] truncate">{{ $post->author->name ?? 'Humas' }}</span>
                  </div>
                  <a href="{{ route('public.post', $post->slug) }}" class="text-[#06684C] hover:underline font-semibold text-xs inline-flex items-center gap-1 shrink-0">
                    <span>Selengkapnya</span>
                    <span class="rtl:rotate-180 inline-block">&rarr;</span>
                  </a>
                </div>
              </div>
            </article>
          @endforeach
        @else
          <div class="col-span-full bg-white rounded-2xl p-10 text-center border border-[#DAD7CC]">
            <p class="text-[#4B524D] text-sm">Belum ada berita atau kegiatan yang dipublikasikan.</p>
          </div>
        @endif
      </div>
    </div>
  </section>

  <!-- 5. Dynamic School Gallery Section -->
  <section id="galeri" class="py-20 bg-white border-y border-[#E6E3D8]">
    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6">
      <div class="flex flex-col md:flex-row justify-between items-start md:items-end mb-10 gap-4">
        <div>
          <p class="text-xs font-semibold text-[#06684C] mb-2">Galeri Dokumentasi</p>
          <h2 class="text-2xl sm:text-3xl font-semibold text-[#141815] tracking-tight">Potret Sarana & Kegiatan</h2>
        </div>
        <a href="{{ route('public.gallery') }}" class="px-4 py-2.5 bg-[#F6F5F0] hover:bg-[#EEECE5] text-[#141815] font-medium text-sm rounded-xl border border-[#DAD7CC] transition-colors inline-flex items-center gap-2">
          <span>Lihat Seluruh Galeri</span>
          <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
        </a>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-5">
        @if(isset($galleries) && $galleries->count() > 0)
          @foreach($galleries->take(8) as $gallery)
            <div class="group relative h-56 sm:h-60 rounded-2xl overflow-hidden border border-[#DAD7CC]">
              <img src="{{ asset('storage/' . $gallery->image_path) }}" alt="{{ $gallery->title }}" class="w-full h-full object-cover">
              <div class="absolute inset-0 bg-gradient-to-t from-[#091310]/85 via-[#091310]/20 to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-200 p-4 flex flex-col justify-end">
                <span class="text-[11px] font-medium text-[#E4B95E] mb-0.5">{{ $gallery->category }}</span>
                <h3 class="text-white font-semibold text-sm leading-snug">{{ $gallery->title }}</h3>
                @if($gallery->caption)
                  <p class="text-[#CFE0D7] text-xs line-clamp-2 mt-0.5">{{ $gallery->caption }}</p>
                @endif
              </div>
            </div>
          @endforeach
        @else
          <div class="col-span-full bg-[#F6F5F0] rounded-2xl p-10 text-center border border-[#DAD7CC]">
            <p class="text-[#4B524D] text-sm">Foto dokumentasi galeri belum tersedia.</p>
          </div>
        @endif
      </div>
    </div>
  </section>

  <!-- 6. SPMB Flow Section -->
  <section id="spmb" class="py-20 bg-[#F6F5F0]">
    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
        <!-- Left: Info -->
        <div class="lg:col-span-5 space-y-5">
          <div class="inline-flex items-center px-3 py-1 bg-[#F8EFE0] text-[#8C5D08] border border-[#8C5D08]/20 rounded-full text-xs font-medium">
            Penerimaan Siswa Baru
          </div>
          <h2 class="text-2xl sm:text-4xl font-semibold text-[#141815] tracking-tight">Bergabunglah Bersama Kami</h2>
          <p class="text-[#4B524D] text-base leading-relaxed">
            Proses pendaftaran Seleksi Penerimaan Murid Baru (SPMB) dilakukan secara daring, transparan, dan dapat dipantau dari rumah.
          </p>
          <div class="pt-1">
            <a href="{{ route('spmb.create') }}" class="inline-flex items-center justify-center gap-2 h-12 px-6 bg-[#06684C] hover:bg-[#044432] text-white rounded-xl font-semibold text-sm transition-colors btn-click">
              <span>Daftar SPMB</span>
              <span class="rtl:rotate-180 inline-block">&rarr;</span>
            </a>
          </div>
        </div>

        <!-- Right: Flow Steps -->
        <div class="lg:col-span-7 space-y-4">
          <div class="flex items-start gap-4 bg-white p-5 rounded-2xl border border-[#DAD7CC]">
            <div class="w-11 h-11 bg-[#DCF2E9] text-[#06684C] rounded-xl flex items-center justify-center shrink-0 text-base font-semibold tabular-nums">1</div>
            <div>
              <h3 class="text-base font-semibold text-[#141815] mb-1">Buat Akun Portal</h3>
              <p class="text-sm text-[#4B524D] leading-relaxed">Mendaftar menggunakan Email dan Nomor WhatsApp aktif untuk memantau status seleksi.</p>
            </div>
          </div>
          <div class="flex items-start gap-4 bg-white p-5 rounded-2xl border border-[#DAD7CC]">
            <div class="w-11 h-11 bg-[#DCF2E9] text-[#06684C] rounded-xl flex items-center justify-center shrink-0 text-base font-semibold tabular-nums">2</div>
            <div>
              <h3 class="text-base font-semibold text-[#141815] mb-1">Lengkapi Berkas Digital</h3>
              <p class="text-sm text-[#4B524D] leading-relaxed">Unggah pindaian KK, Akta Kelahiran, dan Surat Keterangan Lulus (SKL) / Rapor SMP.</p>
            </div>
          </div>
          <div class="flex items-start gap-4 bg-white p-5 rounded-2xl border border-[#DAD7CC]">
            <div class="w-11 h-11 bg-[#DCF2E9] text-[#06684C] rounded-xl flex items-center justify-center shrink-0 text-base font-semibold tabular-nums">3</div>
            <div>
              <h3 class="text-base font-semibold text-[#141815] mb-1">CBT & Wawancara</h3>
              <p class="text-sm text-[#4B524D] leading-relaxed">Mengikuti Computer Based Test (CBT) dan wawancara komitmen keislaman sesuai jadwal seleksi.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  @if(isset($testimonials) && $testimonials->count() > 0)
  <!-- 7. Dynamic Testimonial Slider -->
  <section class="py-20 bg-[#0F1D18] text-white overflow-hidden border-t border-[#243D33]">
    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6 text-center mb-10">
      <h2 class="text-2xl sm:text-3xl font-semibold mb-2 tracking-tight">Apa Kata Mereka?</h2>
      <p class="text-sm text-[#9BB3A8]">Suara dari alumni, guru, dan wali murid tentang {{ school_short_name() }}.</p>
    </div>

    <div x-data="testimonialCarousel()" class="relative w-full max-w-7xl mx-auto px-4 sm:px-6">
      <div x-ref="container" class="flex overflow-x-auto gap-5 pb-6 snap-x snap-mandatory hide-scrollbar max-w-5xl mx-auto" style="scroll-padding-inline-start: 1.5rem;">
        @foreach($testimonials as $testimonial)
          <div class="min-w-[280px] md:min-w-[360px] bg-[#172B23] p-6 rounded-2xl snap-start flex flex-col justify-between border border-[#243D33] border-t-2 border-t-[#C89328]">
            <div>
              <div class="flex text-[#E4B95E] mb-3.5 gap-0.5">
                @for($i = 0; $i < 5; $i++)
                  <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 20 20" aria-hidden="true"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path></svg>
                @endfor
              </div>
              <p class="text-[#DCE6E0] text-sm mb-5 leading-relaxed">"{{ $testimonial->content }}"</p>
            </div>
            <div class="flex items-center gap-3 pt-4 border-t border-[#243D33]">
              @if($testimonial->avatar_path)
                <img src="{{ asset('storage/' . $testimonial->avatar_path) }}" alt="{{ $testimonial->name }}" class="w-9 h-9 rounded-full border border-[#56CF9E]/40 object-cover">
              @else
                <div class="w-9 h-9 bg-[#06684C] rounded-full flex items-center justify-center font-semibold text-xs text-white">
                  {{ strtoupper(substr($testimonial->name ?? 'A', 0, 2)) }}
                </div>
              @endif
              <div>
                <p class="font-semibold text-white text-sm">{{ $testimonial->name }}</p>
                <p class="text-xs text-[#9BB3A8]">{{ $testimonial->role }}</p>
              </div>
            </div>
          </div>
        @endforeach
      </div>

      <div class="flex justify-center gap-3 mt-4">
        <button type="button" aria-label="Sebelumnya" @click="prev()" class="w-10 h-10 bg-[#172B23] hover:bg-[#1F372D] rounded-xl flex items-center justify-center border border-[#243D33] text-white transition-colors cursor-pointer">
          <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path></svg>
        </button>
        <button type="button" aria-label="Selanjutnya" @click="next()" class="w-10 h-10 bg-[#172B23] hover:bg-[#1F372D] rounded-xl flex items-center justify-center border border-[#243D33] text-white transition-colors cursor-pointer">
          <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>
        </button>
      </div>
    </div>
  </section>
  @endif

  <!-- 8. Footer -->
  <footer class="bg-[#0A1310] border-t-2 border-t-[#C89328] text-[#CFE0D7] pt-16 pb-10">
    <div class="w-full max-w-7xl mx-auto px-4 sm:px-6">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 lg:gap-8 mb-14">
        <!-- Branding -->
        <div class="space-y-5">
          <div class="h-12 w-auto inline-flex items-center justify-center p-1.5 rounded-xl bg-white">
            <img src="{{ asset('images/logo-lonjong.png') }}" alt="{{ school_short_name() }}" class="h-full object-contain" onerror="this.style.display='none'">
            <span class="ms-2.5 font-semibold text-[#141815] text-sm">{{ school_short_name() }}</span>
          </div>
          <p class="text-[#9BB3A8] text-sm leading-relaxed">
            {{ __('public.footer_tagline') }}
          </p>
        </div>

        <!-- Links 1 -->
        <div class="lg:ps-6">
          <h5 class="text-white font-semibold mb-4 text-sm flex items-center gap-2.5">
            <span class="w-4 h-0.5 bg-[#C89328]"></span>
            <span>{{ __('public.footer_header_portal') }}</span>
          </h5>
          <ul class="space-y-2.5">
            <li><a href="{{ route('login') }}" class="text-[#9BB3A8] hover:text-white transition-colors text-sm">{{ __('public.nav_portal') }}</a></li>
            <li><a href="{{ route('public.posts') }}" class="text-[#9BB3A8] hover:text-white transition-colors text-sm">{{ __('public.nav_news') }}</a></li>
            <li><a href="{{ route('public.gallery') }}" class="text-[#9BB3A8] hover:text-white transition-colors text-sm">{{ __('public.nav_gallery') }}</a></li>
            <li><a href="{{ route('spmb.welcome') }}" class="text-[#9BB3A8] hover:text-white transition-colors text-sm">{{ __('spmb.spmb_title') }}</a></li>
          </ul>
        </div>

        <!-- Links 2 -->
        <div class="lg:ps-6">
          <h5 class="text-white font-semibold mb-4 text-sm flex items-center gap-2.5">
            <span class="w-4 h-0.5 bg-[#C89328]"></span>
            <span>{{ __('public.footer_header_pages') }}</span>
          </h5>
          <ul class="space-y-2.5">
            <li><a href="{{ route('public.about') }}" class="text-[#9BB3A8] hover:text-white transition-colors text-sm">{{ __('public.nav_about') }}</a></li>
            <li><a href="{{ route('public.facilities') }}" class="text-[#9BB3A8] hover:text-white transition-colors text-sm">{{ __('public.nav_facilities') }}</a></li>
            <li><a href="{{ route('public.achievements') }}" class="text-[#9BB3A8] hover:text-white transition-colors text-sm">{{ __('public.nav_achievements') }}</a></li>
            <li><a href="{{ route('public.staff-directory') }}" class="text-[#9BB3A8] hover:text-white transition-colors text-sm">{{ __('public.nav_staff') }}</a></li>
            <li><a href="{{ route('public.virtual-tour') }}" class="text-[#9BB3A8] hover:text-white transition-colors text-sm">{{ __('public.nav_virtual_tour') }}</a></li>
            @if(isset($navPages))
              @foreach($navPages as $navPage)
                <li><a href="{{ route('public.page', $navPage->slug) }}" class="text-[#9BB3A8] hover:text-white transition-colors text-sm">{{ $navPage->title }}</a></li>
              @endforeach
            @endif
          </ul>
        </div>

        <!-- Contact -->
        <div class="lg:ps-6">
          <h5 class="text-white font-semibold mb-4 text-sm flex items-center gap-2.5">
            <span class="w-4 h-0.5 bg-[#C89328]"></span>
            <span>{{ __('public.footer_header_contact') }}</span>
          </h5>
          <ul class="space-y-4">
            <li class="flex items-start gap-3">
              <div class="w-9 h-9 rounded-lg bg-[#172B23] flex items-center justify-center shrink-0 border border-[#243D33]">
                <svg class="w-4 h-4 text-[#56CF9E]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path></svg>
              </div>
              <span class="text-[#9BB3A8] text-sm leading-relaxed">{{ __('public.footer_address') }}</span>
            </li>
            <li class="flex items-center gap-3">
              <div class="w-9 h-9 rounded-lg bg-[#172B23] flex items-center justify-center shrink-0 border border-[#243D33]">
                <svg class="w-4 h-4 text-[#56CF9E]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8"></path></svg>
              </div>
              <span class="text-[#9BB3A8] text-sm">{{ school_email() }}</span>
            </li>
          </ul>
        </div>
      </div>

      <div class="border-t border-[#1E332A] pt-8 flex flex-col md:flex-row justify-between items-center gap-4 text-xs text-[#9BB3A8]">
        <p>&copy; {{ date('Y') }} {{ __('public.footer_copyright', school_placeholders()) }}</p>
        <p class="font-medium text-[#DCE6E0]">Sulaone &bull; SISTA {{ school_short_name() }}</p>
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
          const duration = 900;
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
        timer: null,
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
        },
        init() {
          if (this.total > 1) {
            this.timer = setInterval(() => this.next(), 6000);
          }
        },
        destroy() {
          if (this.timer) clearInterval(this.timer);
        }
      }));
      @endif
    });
  </script>
  @include('partials.pwa-feedback')
</body>
</html>
