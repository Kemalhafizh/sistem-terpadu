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

  <!-- Fonts: Newsreader (Editorial Display), Plus Jakarta Sans (UI), IBM Plex Mono, IBM Plex Sans Arabic + Amiri -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  @if(app()->getLocale() === 'ar')
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
  @else
    <link href="https://fonts.googleapis.com/css2?family=Newsreader:opsz,wght@6..72,400;6..72,500&family=Plus+Jakarta+Sans:wght@400;500;600&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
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
      background-color: #F9F9F7;
    }

    .hide-scrollbar::-webkit-scrollbar { display: none; }
    .hide-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
  </style>
</head>
<body class="text-[#141715] antialiased overflow-x-hidden selection:bg-[#06684C] selection:text-white"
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

  <!-- Quiet Editorial Navigation -->
  <nav :class="{'bg-white/95 border-b border-[#E5E5DF]': scrolled || mobileMenuOpen, 'bg-[#F9F9F7]/90 border-b border-[#E5E5DF]/70': !scrolled && !mobileMenuOpen}"
     class="fixed top-0 w-full z-50 backdrop-blur-xs transition-colors duration-150">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 h-16 flex justify-between items-center gap-4">
      <a href="{{ route('home') }}" class="flex items-center gap-3 min-w-0">
        <div class="h-9 w-auto flex items-center justify-center shrink-0">
          <img src="{{ asset('images/logo-lonjong.png') }}" alt="{{ school_short_name() }}" class="h-full object-contain"
             onerror="this.parentElement.innerHTML = '<span class=\'text-[#06684C] font-medium text-sm\'>Sulaone</span>'">
        </div>
        <div class="hidden sm:block min-w-0 border-s border-[#E5E5DF] ps-3">
          <p class="text-[14px] font-medium text-[#141715] leading-tight truncate">Sulaone</p>
          <p class="text-[11px] text-[#6D7470] truncate">{{ school_short_name() }}</p>
        </div>
      </a>

      <div class="flex items-center gap-4 lg:gap-7">
        <div class="hidden lg:flex items-center gap-6">
          <a href="#fitur" class="text-[#4C524E] hover:text-[#141715] text-sm transition-colors">{{ __('public.nav_features') }}</a>
          <!-- Profil Dropdown -->
          <div class="relative" x-data="{ open: false }">
            <button type="button" @click="open = !open" @click.away="open = false" class="text-[#4C524E] hover:text-[#141715] text-sm transition-colors flex items-center gap-1 cursor-pointer">
              <span>{{ __('public.nav_profile') }}</span>
              <svg class="w-3.5 h-3.5 text-[#6D7470]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            <div x-show="open"
               x-transition:enter="transition ease-out duration-150"
               x-transition:enter-start="opacity-0 translate-y-1"
               x-transition:enter-end="opacity-100 translate-y-0"
               x-transition:leave="transition ease-in duration-100"
               x-transition:leave-start="opacity-100"
               x-transition:leave-end="opacity-0"
               class="absolute start-0 mt-2 w-52 bg-white rounded-lg shadow-sm border border-[#E5E5DF] z-50 overflow-hidden py-1"
               style="display: none;">
              <a href="{{ route('public.about') }}" class="block px-3.5 py-2 text-sm text-[#141715] hover:bg-[#F2F2EE] transition-colors">{{ __('public.nav_about') }}</a>
              <a href="{{ route('public.facilities') }}" class="block px-3.5 py-2 text-sm text-[#141715] hover:bg-[#F2F2EE] transition-colors">{{ __('public.nav_facilities') }}</a>
              <a href="{{ route('public.achievements') }}" class="block px-3.5 py-2 text-sm text-[#141715] hover:bg-[#F2F2EE] transition-colors">{{ __('public.nav_achievements') }}</a>
              <a href="{{ route('public.staff-directory') }}" class="block px-3.5 py-2 text-sm text-[#141715] hover:bg-[#F2F2EE] transition-colors">{{ __('public.nav_staff') }}</a>
              <a href="{{ route('public.virtual-tour') }}" class="block px-3.5 py-2 text-sm text-[#141715] hover:bg-[#F2F2EE] transition-colors">{{ __('public.nav_virtual_tour') }}</a>
              <a href="{{ route('public.contact') }}" class="block px-3.5 py-2 text-sm text-[#141715] hover:bg-[#F2F2EE] transition-colors">{{ __('public.nav_contact') }}</a>
            </div>
          </div>
          <a href="#berita" class="text-[#4C524E] hover:text-[#141715] text-sm transition-colors">{{ __('public.nav_news') }}</a>
          <a href="#galeri" class="text-[#4C524E] hover:text-[#141715] text-sm transition-colors">{{ __('public.nav_gallery') }}</a>
          <a href="#spmb" class="text-[#4C524E] hover:text-[#141715] text-sm transition-colors">{{ __('public.nav_spmb') }}</a>
          @if(isset($navPages))
            @foreach($navPages as $navPage)
              <a href="{{ route('public.page', $navPage->slug) }}" class="text-[#4C524E] hover:text-[#141715] text-sm transition-colors">{{ $navPage->title }}</a>
            @endforeach
          @endif
        </div>

        <div class="flex items-center gap-3">
          <!-- Language Selector Dropdown -->
          <div class="relative" x-data="{ open: false }">
            <button type="button" @click="open = !open" class="flex items-center gap-1 h-8 px-2.5 rounded-md border border-[#E5E5DF] bg-white hover:bg-[#F2F2EE] transition-colors text-xs font-medium text-[#4C524E] cursor-pointer">
              <span>{{ app()->getLocale() === 'id' ? 'ID' : (app()->getLocale() === 'en' ? 'EN' : 'AR') }}</span>
              <svg class="w-3 h-3 text-[#6D7470]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            <div x-show="open" @click.away="open = false"
               x-transition:enter="transition ease-out duration-150"
               x-transition:enter-start="opacity-0 translate-y-1"
               x-transition:enter-end="opacity-100 translate-y-0"
               x-transition:leave="transition ease-in duration-100"
               x-transition:leave-start="opacity-100"
               x-transition:leave-end="opacity-0"
               class="absolute end-0 mt-2 w-36 bg-white rounded-lg shadow-sm border border-[#E5E5DF] z-50 overflow-hidden"
               style="display:none">
              <div class="p-1 space-y-0.5">
                <form action="{{ route('preferences.locale', 'id') }}" method="POST" class="block">
                  @csrf
                  <button type="submit" class="w-full text-start px-3 py-1.5 rounded-md text-xs font-medium {{ app()->getLocale() === 'id' ? 'bg-[#E6F4EE] text-[#044432]' : 'text-[#4C524E] hover:bg-[#F2F2EE]' }}">
                    Indonesia
                  </button>
                </form>
                <form action="{{ route('preferences.locale', 'en') }}" method="POST" class="block">
                  @csrf
                  <button type="submit" class="w-full text-start px-3 py-1.5 rounded-md text-xs font-medium {{ app()->getLocale() === 'en' ? 'bg-[#E6F4EE] text-[#044432]' : 'text-[#4C524E] hover:bg-[#F2F2EE]' }}">
                    English
                  </button>
                </form>
                <form action="{{ route('preferences.locale', 'ar') }}" method="POST" class="block">
                  @csrf
                  <button type="submit" class="w-full text-start px-3 py-1.5 rounded-md text-xs font-medium {{ app()->getLocale() === 'ar' ? 'bg-[#E6F4EE] text-[#044432]' : 'text-[#4C524E] hover:bg-[#F2F2EE]' }}">
                    العربية
                  </button>
                </form>
              </div>
            </div>
          </div>

          <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center justify-center h-9 px-4 bg-[#06684C] hover:bg-[#044C37] text-white rounded-lg font-medium text-sm transition-colors btn-click">
            {{ __('public.nav_portal') }}
          </a>
          <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" :aria-expanded="mobileMenuOpen.toString()" aria-label="Menu Navigasi" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg bg-white border border-[#E5E5DF] text-[#141715] transition-colors">
            <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            <svg x-show="mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" style="display: none;" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Mobile Navigation Drawer -->
    <div x-show="mobileMenuOpen" x-transition class="lg:hidden border-t border-[#E5E5DF] bg-white px-4 sm:px-6 py-4 space-y-1 shadow-sm" style="display: none;">
      <a @click="mobileMenuOpen = false" href="#fitur" class="block px-3 py-2.5 rounded-lg text-sm text-[#141715] hover:bg-[#F2F2EE]">{{ __('public.nav_features') }}</a>
      <div class="grid grid-cols-2 gap-1.5 py-1.5">
        <a href="{{ route('public.about') }}" class="px-3 py-2 rounded-lg text-xs text-[#4C524E] bg-[#F9F9F7] hover:bg-[#F2F2EE]">{{ __('public.nav_about') }}</a>
        <a href="{{ route('public.facilities') }}" class="px-3 py-2 rounded-lg text-xs text-[#4C524E] bg-[#F9F9F7] hover:bg-[#F2F2EE]">{{ __('public.nav_facilities') }}</a>
        <a href="{{ route('public.achievements') }}" class="px-3 py-2 rounded-lg text-xs text-[#4C524E] bg-[#F9F9F7] hover:bg-[#F2F2EE]">{{ __('public.nav_achievements') }}</a>
        <a href="{{ route('public.staff-directory') }}" class="px-3 py-2 rounded-lg text-xs text-[#4C524E] bg-[#F9F9F7] hover:bg-[#F2F2EE]">{{ __('public.nav_staff') }}</a>
        <a href="{{ route('public.virtual-tour') }}" class="px-3 py-2 rounded-lg text-xs text-[#4C524E] bg-[#F9F9F7] hover:bg-[#F2F2EE]">{{ __('public.nav_virtual_tour') }}</a>
        <a href="{{ route('public.contact') }}" class="px-3 py-2 rounded-lg text-xs text-[#4C524E] bg-[#F9F9F7] hover:bg-[#F2F2EE]">{{ __('public.nav_contact') }}</a>
      </div>
      <a @click="mobileMenuOpen = false" href="#berita" class="block px-3 py-2.5 rounded-lg text-sm text-[#141715] hover:bg-[#F2F2EE]">{{ __('public.nav_news') }}</a>
      <a @click="mobileMenuOpen = false" href="#galeri" class="block px-3 py-2.5 rounded-lg text-sm text-[#141715] hover:bg-[#F2F2EE]">{{ __('public.nav_gallery') }}</a>
      <a @click="mobileMenuOpen = false" href="#spmb" class="block px-3 py-2.5 rounded-lg text-sm text-[#141715] hover:bg-[#F2F2EE]">{{ __('public.nav_spmb') }}</a>
      @if(isset($navPages))
        @foreach($navPages as $navPage)
          <a @click="mobileMenuOpen = false" href="{{ route('public.page', $navPage->slug) }}" class="block px-3 py-2.5 rounded-lg text-sm text-[#141715] hover:bg-[#F2F2EE]">{{ $navPage->title }}</a>
        @endforeach
      @endif
      <div class="pt-3 border-t border-[#E5E5DF]">
        <a href="{{ route('login') }}" class="flex items-center justify-center w-full h-11 rounded-lg bg-[#06684C] hover:bg-[#044C37] text-white font-medium text-sm transition-colors">
          {{ __('public.nav_portal') }}
        </a>
      </div>
    </div>
  </nav>

  <!-- 1. Editorial Institutional Hero -->
  <section class="pt-28 pb-16 lg:pt-36 lg:pb-24 px-4 sm:px-6 lg:px-8">
    <div class="w-full max-w-[1280px] mx-auto">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">

        <!-- Left Editorial Column -->
        <div class="lg:col-span-6 space-y-6">
          <p class="text-sm text-[#4C524E]">
            {{ __('public.hero_badge') }} &middot; {{ school_name() }}
          </p>

          <h1 class="font-display text-4xl sm:text-5xl lg:text-[58px] font-normal text-[#141715] leading-[1.06] tracking-[-0.02em]">
            {{ __('public.hero_title_1') }} {{ __('public.hero_title_2') }}
          </h1>

          <p class="text-base sm:text-[18px] text-[#4C524E] max-w-xl leading-[1.6]">
            {{ __('public.hero_desc', school_placeholders()) }}
          </p>

          <div class="flex flex-wrap items-center gap-3 pt-2">
            <a href="{{ route('login') }}" class="inline-flex items-center justify-center gap-2 h-11 px-5 bg-[#06684C] hover:bg-[#044C37] text-white rounded-lg font-medium text-sm transition-colors btn-click">
              <span>{{ __('public.cta_login') }}</span>
              <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"></path></svg>
            </a>
            <a href="#spmb" class="inline-flex items-center justify-center h-11 px-5 bg-white hover:bg-[#F2F2EE] text-[#141715] border border-[#E5E5DF] rounded-lg font-medium text-sm transition-colors">
              {{ __('public.cta_spmb') }}
            </a>
          </div>
        </div>

        <!-- Right Architectural Campus Moment -->
        <div class="lg:col-span-6 w-full">
          <figure class="space-y-3">
            <div class="aspect-[4/3] w-full rounded-xl overflow-hidden border border-[#E5E5DF] bg-[#111312]">
              <img src="{{ asset('images/login-hero.jpg') }}" alt="{{ school_name() }}" class="w-full h-full object-cover">
            </div>
            <figcaption class="flex items-center justify-between gap-4 text-xs text-[#6D7470]">
              <span>{{ school_name() }} &middot; Semarang</span>
              <span class="font-mono-tabular">SISTA</span>
            </figcaption>
          </figure>
        </div>
      </div>

      <!-- Quiet Institutional Ledger (Hairline-Divided, No Floating Card Box) -->
      <div class="mt-16 pt-8 border-t border-[#E5E5DF] grid grid-cols-2 md:grid-cols-4 gap-8">
        <div x-data="counterComponent({{ $studentCount ?? 0 }}, '+')" x-intersect.once="start()">
          <p class="text-xs text-[#6D7470] mb-1.5">{{ __('public.stats_students') }}</p>
          <p class="font-mono-tabular text-2xl sm:text-3xl font-medium text-[#141715]">
            <span x-text="current">0</span><span class="text-[#06684C]" x-text="suffix"></span>
          </p>
        </div>

        <div x-data="counterComponent({{ $teacherStaffCount ?? 0 }}, '+')" x-intersect.once="start()">
          <p class="text-xs text-[#6D7470] mb-1.5">{{ __('public.stats_teachers') }}</p>
          <p class="font-mono-tabular text-2xl sm:text-3xl font-medium text-[#141715]">
            <span x-text="current">0</span><span class="text-[#06684C]" x-text="suffix"></span>
          </p>
        </div>

        <div x-data="counterComponent({{ $classroomCount ?? 0 }}, '+')" x-intersect.once="start()">
          <p class="text-xs text-[#6D7470] mb-1.5">{{ __('public.stats_classes') }}</p>
          <p class="font-mono-tabular text-2xl sm:text-3xl font-medium text-[#141715]">
            <span x-text="current">0</span><span class="text-[#06684C]" x-text="suffix"></span>
          </p>
        </div>

        <div>
          <p class="text-xs text-[#6D7470] mb-1.5">{{ __('public.stats_accreditation') }}</p>
          <p class="font-mono-tabular text-2xl sm:text-3xl font-medium text-[#06684C]">
            {{ school_accreditation() ?: 'A' }}
          </p>
        </div>
      </div>
    </div>
  </section>

  <!-- 2. Editorial Numbered Capabilities Index (No Bento Rainbow Cards) -->
  <section id="fitur" class="py-20 lg:py-24 bg-white border-y border-[#E5E5DF]">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12">
        <div class="lg:col-span-4 space-y-3">
          <p class="text-xs font-medium text-[#06684C]">Layanan Sulaone</p>
          <h2 class="font-display text-3xl sm:text-4xl font-normal text-[#141715] leading-[1.15] tracking-tight">
            Satu sistem untuk seluruh kegiatan sekolah
          </h2>
          <p class="text-sm text-[#4C524E] leading-relaxed">
            Menghubungkan data akademik, keuangan, pembinaan ibadah, dan administrasi kelulusan bagi siswa, guru, orang tua, serta pimpinan sekolah.
          </p>
        </div>

        <div class="lg:col-span-8 divide-y divide-[#E5E5DF] border-t border-b border-[#E5E5DF]">
          <div class="py-6 grid grid-cols-1 sm:grid-cols-12 gap-3 sm:gap-6 items-baseline">
            <span class="sm:col-span-2 font-mono-tabular text-xs text-[#6D7470]">01</span>
            <h3 class="sm:col-span-4 text-base font-medium text-[#141715]">Akademik &amp; E-Rapor</h3>
            <p class="sm:col-span-6 text-sm text-[#4C524E] leading-relaxed">Kurikulum, jadwal pelajaran, presensi kelas, pengolahan nilai semester, pemetaan SNBP, dan penerbitan SKL resmi ber-QR.</p>
          </div>

          <div class="py-6 grid grid-cols-1 sm:grid-cols-12 gap-3 sm:gap-6 items-baseline">
            <span class="sm:col-span-2 font-mono-tabular text-xs text-[#6D7470]">02</span>
            <h3 class="sm:col-span-4 text-base font-medium text-[#141715]">Administrasi Keuangan</h3>
            <p class="sm:col-span-6 text-sm text-[#4C524E] leading-relaxed">Tagihan SPP terstruktur, riwayat pembayaran terdokumentasi, dan kwitansi digital yang dapat dipantau langsung oleh wali murid.</p>
          </div>

          <div class="py-6 grid grid-cols-1 sm:grid-cols-12 gap-3 sm:gap-6 items-baseline">
            <span class="sm:col-span-2 font-mono-tabular text-xs text-[#6D7470]">03</span>
            <h3 class="sm:col-span-4 text-base font-medium text-[#141715]">Bina Pribadi Islami</h3>
            <p class="sm:col-span-6 text-sm text-[#4C524E] leading-relaxed">Rekam pembinaan karakter BUSI, setoran hafalan Tahfidz, dan lembar Mutaba'ah ibadah harian terhubung dengan guru pembimbing.</p>
          </div>

          <div class="py-6 grid grid-cols-1 sm:grid-cols-12 gap-3 sm:gap-6 items-baseline">
            <span class="sm:col-span-2 font-mono-tabular text-xs text-[#6D7470]">04</span>
            <h3 class="sm:col-span-4 text-base font-medium text-[#141715]">Kesiswaan &amp; Bimbingan</h3>
            <p class="sm:col-span-6 text-sm text-[#4C524E] leading-relaxed">Catatan prestasi, poin kedisiplinan, pendampingan guru wali, dan komunikasi terjadwal antara wali kelas dan orang tua.</p>
          </div>

          <div class="py-6 grid grid-cols-1 sm:grid-cols-12 gap-3 sm:gap-6 items-baseline">
            <span class="sm:col-span-2 font-mono-tabular text-xs text-[#6D7470]">05</span>
            <h3 class="sm:col-span-4 text-base font-medium text-[#141715]">Perpustakaan Digital</h3>
            <p class="sm:col-span-6 text-sm text-[#4C524E] leading-relaxed">Katalog koleksi perpustakaan, sirkulasi peminjaman buku teks, dan kartu anggota perpustakaan sekolah.</p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- 3. Dynamic News & Announcements Section -->
  <section id="berita" class="py-20 lg:py-24 bg-[#F9F9F7]">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end mb-10 gap-4">
        <div>
          <p class="text-xs font-medium text-[#06684C] mb-2">Warta Sekolah</p>
          <h2 class="font-display text-3xl sm:text-4xl font-normal text-[#141715] tracking-tight">Berita &amp; Kegiatan Terkini</h2>
        </div>
        <a href="{{ route('public.posts') }}" class="text-sm font-medium text-[#141715] hover:text-[#06684C] transition-colors inline-flex items-center gap-1.5">
          <span>Semua berita</span>
          <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
        </a>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        @if(isset($posts) && $posts->count() > 0)
          @foreach($posts as $post)
            <article class="bg-white rounded-xl overflow-hidden border border-[#E5E5DF] hover:border-[#D4D4CC] transition-colors flex flex-col group">
              <div class="relative aspect-[16/10] w-full overflow-hidden bg-[#F2F2EE]">
                @if($post->cover_image)
                  <img src="{{ asset('storage/' . $post->cover_image) }}" alt="{{ $post->title }}" class="w-full h-full object-cover">
                @else
                  <div class="w-full h-full bg-[#111312] flex items-center justify-center text-[#7C837F]">
                    <svg class="w-8 h-8 opacity-60" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                  </div>
                @endif
              </div>
              <div class="p-5 flex-1 flex flex-col justify-between">
                <div>
                  <div class="flex items-center gap-2 text-xs text-[#6D7470] mb-2.5">
                    <span class="text-[#06684C] font-medium">{{ $post->category }}</span>
                    <span>&middot;</span>
                    <span class="font-mono-tabular">{{ $post->published_at ? $post->published_at->format('d M Y') : $post->created_at->format('d M Y') }}</span>
                  </div>
                  <h3 class="text-base font-medium text-[#141715] mb-2 group-hover:text-[#06684C] transition-colors leading-snug">
                    <a href="{{ route('public.post', $post->slug) }}">{{ $post->title }}</a>
                  </h3>
                  <p class="text-[#4C524E] text-sm leading-relaxed mb-5 line-clamp-3">
                    {{ $post->excerpt ?? Str::limit(strip_tags($post->body), 110) }}
                  </p>
                </div>
                <div class="flex items-center justify-between border-t border-[#EEEDE7] pt-3.5 text-xs">
                  <span class="text-[#6D7470] truncate">{{ $post->author->name ?? 'Humas' }}</span>
                  <a href="{{ route('public.post', $post->slug) }}" class="text-[#06684C] hover:underline font-medium inline-flex items-center gap-1 shrink-0">
                    <span>Baca</span>
                    <span class="rtl:rotate-180 inline-block">&rarr;</span>
                  </a>
                </div>
              </div>
            </article>
          @endforeach
        @else
          <div class="col-span-full bg-white rounded-xl p-10 text-center border border-[#E5E5DF]">
            <p class="text-[#4C524E] text-sm">Belum ada berita atau kegiatan yang dipublikasikan.</p>
          </div>
        @endif
      </div>
    </div>
  </section>

  <!-- 4. Dynamic School Gallery Section -->
  <section id="galeri" class="py-20 lg:py-24 bg-white border-y border-[#E5E5DF]">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="flex flex-col sm:flex-row justify-between items-start sm:items-end mb-10 gap-4">
        <div>
          <p class="text-xs font-medium text-[#06684C] mb-2">Dokumentasi</p>
          <h2 class="font-display text-3xl sm:text-4xl font-normal text-[#141715] tracking-tight">Sarana &amp; Kehidupan Sekolah</h2>
        </div>
        <a href="{{ route('public.gallery') }}" class="text-sm font-medium text-[#141715] hover:text-[#06684C] transition-colors inline-flex items-center gap-1.5">
          <span>Lihat seluruh galeri</span>
          <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M14 5l7 7m0 0l-7 7m7-7H3"></path></svg>
        </a>
      </div>

      <div class="grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-5">
        @if(isset($galleries) && $galleries->count() > 0)
          @foreach($galleries->take(8) as $gallery)
            <figure class="group space-y-2">
              <div class="aspect-[4/3] rounded-xl overflow-hidden border border-[#E5E5DF] bg-[#F2F2EE]">
                <img src="{{ asset('storage/' . $gallery->image_path) }}" alt="{{ $gallery->title }}" class="w-full h-full object-cover">
              </div>
              <figcaption class="px-0.5">
                <p class="text-sm font-medium text-[#141715] truncate">{{ $gallery->title }}</p>
                <p class="text-xs text-[#6D7470] truncate">{{ $gallery->category }}</p>
              </figcaption>
            </figure>
          @endforeach
        @else
          <div class="col-span-full bg-[#F9F9F7] rounded-xl p-10 text-center border border-[#E5E5DF]">
            <p class="text-[#4C524E] text-sm">Foto dokumentasi galeri belum tersedia.</p>
          </div>
        @endif
      </div>
    </div>
  </section>

  <!-- 5. SPMB Admissions Section (Phillips Exeter-Inspired Structured Steps) -->
  <section id="spmb" class="py-20 lg:py-24 bg-[#F9F9F7]">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-start">
        <div class="lg:col-span-5 space-y-4">
          <p class="text-xs font-medium text-[#06684C]">Penerimaan Murid Baru</p>
          <h2 class="font-display text-3xl sm:text-4xl font-normal text-[#141715] leading-[1.15] tracking-tight">Alur Pendaftaran SPMB</h2>
          <p class="text-sm sm:text-base text-[#4C524E] leading-relaxed">
            Seluruh tahapan Seleksi Penerimaan Murid Baru (SPMB) dilaksanakan secara daring dan status verifikasi dapat dipantau langsung melalui portal.
          </p>
          <div class="pt-2">
            <a href="{{ route('spmb.create') }}" class="inline-flex items-center justify-center gap-2 h-11 px-5 bg-[#06684C] hover:bg-[#044C37] text-white rounded-lg font-medium text-sm transition-colors btn-click">
              <span>Daftar SPMB</span>
              <span class="rtl:rotate-180 inline-block">&rarr;</span>
            </a>
          </div>
        </div>

        <div class="lg:col-span-7 bg-white rounded-xl border border-[#E5E5DF] divide-y divide-[#E5E5DF]">
          <div class="p-6 flex items-start gap-5">
            <span class="font-mono-tabular text-xs font-medium text-[#06684C] pt-1 shrink-0">01</span>
            <div>
              <h3 class="text-base font-medium text-[#141715] mb-1">Buat Akun Pendaftaran</h3>
              <p class="text-sm text-[#4C524E] leading-relaxed">Mendaftar menggunakan alamat email dan nomor WhatsApp aktif untuk menerima kode seleksi serta pembaruan status.</p>
            </div>
          </div>
          <div class="p-6 flex items-start gap-5">
            <span class="font-mono-tabular text-xs font-medium text-[#06684C] pt-1 shrink-0">02</span>
            <div>
              <h3 class="text-base font-medium text-[#141715] mb-1">Unggah Berkas Persyaratan</h3>
              <p class="text-sm text-[#4C524E] leading-relaxed">Lengkapi pindaian Kartu Keluarga, Akta Kelahiran, dan Surat Keterangan Lulus (SKL) atau rapor SMP.</p>
            </div>
          </div>
          <div class="p-6 flex items-start gap-5">
            <span class="font-mono-tabular text-xs font-medium text-[#06684C] pt-1 shrink-0">03</span>
            <div>
              <h3 class="text-base font-medium text-[#141715] mb-1">Ujian CBT &amp; Wawancara</h3>
              <p class="text-sm text-[#4C524E] leading-relaxed">Mengikuti Computer Based Test (CBT) akademik dan wawancara komitmen keislaman sesuai jadwal gelombang pendaftaran.</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  @if(isset($testimonials) && $testimonials->count() > 0)
  <!-- 6. Dynamic Testimonials Section -->
  <section class="py-20 bg-[#111312] text-[#EDEDEB] overflow-hidden border-t border-[#1E2321]">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 mb-10 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
      <div>
        <p class="text-xs font-medium text-[#3FB984] mb-2">Komunitas Sekolah</p>
        <h2 class="font-display text-3xl font-normal text-white tracking-tight">Suara Alumni &amp; Wali Murid</h2>
      </div>
      <div class="flex items-center gap-2" x-data>
        <button type="button" aria-label="Sebelumnya" onclick="window.dispatchEvent(new CustomEvent('testimonial-prev'))" class="w-9 h-9 bg-[#161817] hover:bg-[#1E2220] rounded-lg flex items-center justify-center border border-[#272B29] text-[#EDEDEB] transition-colors cursor-pointer">
          <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"></path></svg>
        </button>
        <button type="button" aria-label="Selanjutnya" onclick="window.dispatchEvent(new CustomEvent('testimonial-next'))" class="w-9 h-9 bg-[#161817] hover:bg-[#1E2220] rounded-lg flex items-center justify-center border border-[#272B29] text-[#EDEDEB] transition-colors cursor-pointer">
          <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path></svg>
        </button>
      </div>
    </div>

    <div x-data="testimonialCarousel()" @testimonial-prev.window="prev()" @testimonial-next.window="next()" class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div x-ref="container" class="flex overflow-x-auto gap-5 pb-2 snap-x snap-mandatory hide-scrollbar" style="scroll-padding-inline-start: 1.5rem;">
        @foreach($testimonials as $testimonial)
          <div class="min-w-[280px] md:min-w-[360px] bg-[#161817] p-6 rounded-xl snap-start flex flex-col justify-between border border-[#272B29]">
            <p class="text-[#D5DAD7] text-sm mb-6 leading-relaxed">&ldquo;{{ $testimonial->content }}&rdquo;</p>
            <div class="flex items-center gap-3 pt-4 border-t border-[#272B29]">
              @if($testimonial->avatar_path)
                <img src="{{ asset('storage/' . $testimonial->avatar_path) }}" alt="{{ $testimonial->name }}" class="w-8 h-8 rounded-full object-cover">
              @else
                <div class="w-8 h-8 bg-[#1E2321] border border-[#2D3330] rounded-full flex items-center justify-center font-medium text-xs text-[#EDEDEB]">
                  {{ strtoupper(substr($testimonial->name ?? 'A', 0, 2)) }}
                </div>
              @endif
              <div>
                <p class="font-medium text-white text-sm">{{ $testimonial->name }}</p>
                <p class="text-xs text-[#8A918D]">{{ $testimonial->role }}</p>
              </div>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </section>
  @endif

  <!-- 7. Quiet Architectural Footer -->
  <footer class="bg-[#111312] border-t border-[#1E2321] text-[#A7AEA9] pt-14 pb-10">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 lg:gap-8 mb-12">
        <!-- Official School Logo Lockup -->
        <div class="space-y-4">
          <div class="h-11 w-auto inline-flex items-center px-2.5 py-1.5 rounded-lg bg-white">
            <img src="{{ asset('images/logo-lonjong.png') }}" alt="{{ school_short_name() }}" class="h-full object-contain" onerror="this.style.display='none'">
          </div>
          <p class="text-[#8A918D] text-sm leading-relaxed">
            {{ __('public.footer_tagline') }}
          </p>
        </div>

        <!-- Links 1 -->
        <div>
          <h5 class="text-white font-medium mb-4 text-sm">{{ __('public.footer_header_portal') }}</h5>
          <ul class="space-y-2.5 text-sm">
            <li><a href="{{ route('login') }}" class="text-[#8A918D] hover:text-white transition-colors">{{ __('public.nav_portal') }}</a></li>
            <li><a href="{{ route('public.posts') }}" class="text-[#8A918D] hover:text-white transition-colors">{{ __('public.nav_news') }}</a></li>
            <li><a href="{{ route('public.gallery') }}" class="text-[#8A918D] hover:text-white transition-colors">{{ __('public.nav_gallery') }}</a></li>
            <li><a href="{{ route('spmb.welcome') }}" class="text-[#8A918D] hover:text-white transition-colors">{{ __('spmb.spmb_title') }}</a></li>
          </ul>
        </div>

        <!-- Links 2 -->
        <div>
          <h5 class="text-white font-medium mb-4 text-sm">{{ __('public.footer_header_pages') }}</h5>
          <ul class="space-y-2.5 text-sm">
            <li><a href="{{ route('public.about') }}" class="text-[#8A918D] hover:text-white transition-colors">{{ __('public.nav_about') }}</a></li>
            <li><a href="{{ route('public.facilities') }}" class="text-[#8A918D] hover:text-white transition-colors">{{ __('public.nav_facilities') }}</a></li>
            <li><a href="{{ route('public.achievements') }}" class="text-[#8A918D] hover:text-white transition-colors">{{ __('public.nav_achievements') }}</a></li>
            <li><a href="{{ route('public.staff-directory') }}" class="text-[#8A918D] hover:text-white transition-colors">{{ __('public.nav_staff') }}</a></li>
            <li><a href="{{ route('public.virtual-tour') }}" class="text-[#8A918D] hover:text-white transition-colors">{{ __('public.nav_virtual_tour') }}</a></li>
            @if(isset($navPages))
              @foreach($navPages as $navPage)
                <li><a href="{{ route('public.page', $navPage->slug) }}" class="text-[#8A918D] hover:text-white transition-colors">{{ $navPage->title }}</a></li>
              @endforeach
            @endif
          </ul>
        </div>

        <!-- Contact -->
        <div>
          <h5 class="text-white font-medium mb-4 text-sm">{{ __('public.footer_header_contact') }}</h5>
          <ul class="space-y-3 text-sm text-[#8A918D]">
            <li class="leading-relaxed">{{ __('public.footer_address') }}</li>
            <li class="font-mono-tabular text-xs text-[#D5DAD7]">{{ school_email() }}</li>
          </ul>
        </div>
      </div>

      <div class="border-t border-[#1E2321] pt-6 flex flex-col md:flex-row justify-between items-center gap-4 text-xs text-[#7C837F]">
        <p>&copy; {{ date('Y') }} {{ __('public.footer_copyright', school_placeholders()) }}</p>
        <p class="text-[#A7AEA9]">Sulaone &middot; {{ school_short_name() }}</p>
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
