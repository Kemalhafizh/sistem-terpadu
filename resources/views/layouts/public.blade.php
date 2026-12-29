<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ app()->getLocale() === 'ar' ? 'rtl' : 'ltr' }}" class="scroll-smooth">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">

  @yield('seo_meta')

  <!-- SEO Meta Tags & Open Graph -->
  <meta name="keywords" content="sulaone, sista, {{ mb_strtolower(school_name()) }}, sekolah islam, portal sekolah, spmb online">
  <meta name="author" content="{{ school_name() }}">
  <meta property="og:type" content="website">
  <meta property="og:url" content="{{ url()->current() }}">
  <meta property="og:site_name" content="Sulaone — SISTA {{ school_short_name() }}">
  <meta property="og:image" content="{{ asset('images/logo-kotak.png') }}">
  <meta property="twitter:card" content="summary">
  <meta property="twitter:image" content="{{ asset('images/logo-kotak.png') }}">

  <!-- PWA & Favicon Set -->
  <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('images/logo-kotak.png') }}">
  <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logo-kotak.png') }}">
  <link rel="icon" type="image/png" sizes="16x16" href="{{ asset('images/logo-kotak.png') }}">
  <link rel="manifest" href="/manifest.json">
  <meta name="theme-color" content="#006B4F">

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

  <!-- Fonts: Instrument Serif + Newsreader (Editorial Display), Plus Jakarta Sans (UI), IBM Plex Mono, IBM Plex Sans Arabic + Amiri -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  @if(app()->getLocale() === 'ar')
    <link href="https://fonts.googleapis.com/css2?family=IBM+Plex+Sans+Arabic:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&family=Amiri:wght@400;700&display=swap" rel="stylesheet">
  @else
    <link href="https://fonts.googleapis.com/css2?family=Instrument+Serif:ital@0;1&family=Newsreader:opsz,wght@6..72,400;6..72,500&family=Plus+Jakarta+Sans:wght@400;500;600;700&family=IBM+Plex+Mono:wght@400;500&display=swap" rel="stylesheet">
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

  <style>
    body {
      font-family: {{ app()->getLocale() === 'ar' ? "'IBM Plex Sans Arabic', 'Amiri', ui-sans-serif, sans-serif" : "'Plus Jakarta Sans', -apple-system, BlinkMacSystemFont, ui-sans-serif, system-ui, sans-serif" }};
      background-color: #FAF9F6;
    }

    @@keyframes fade-in-up {
      from { opacity: 0; transform: translateY(8px); }
      to { opacity: 1; transform: translateY(0); }
    }
    .animate-fade-in-up { animation: fade-in-up 0.28s cubic-bezier(0.22, 1, 0.36, 1) forwards; }
  </style>
</head>
<body class="text-[#0B0B0F] antialiased overflow-x-hidden selection:bg-[#006B4F] selection:text-white"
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

  <!-- Liquid Glass Editorial Navigation -->
  <nav :class="{'shadow-[0_1px_12px_rgba(0,0,0,0.05)]': scrolled || mobileMenuOpen}"
     class="fixed top-0 w-full z-50 sula-glass-nav border-b border-black/[0.06] transition-shadow duration-200">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8 h-16 flex justify-between items-center gap-4">
      <a href="{{ route('home') }}" class="flex items-center gap-3 min-w-0">
        <div class="h-9 w-auto flex items-center justify-center shrink-0">
          <img src="{{ asset('images/logo-lonjong.png') }}" alt="{{ school_short_name() }}" class="h-full object-contain"
             onerror="this.parentElement.innerHTML = '<span class=\'text-[#006B4F] font-semibold text-sm\'>Sulaone</span>'">
        </div>
        <div class="hidden sm:block min-w-0 border-s border-black/[0.08] ps-3">
          <p class="text-[14px] font-semibold text-[#0B0B0F] leading-tight truncate">Sulaone</p>
          <p class="text-[11px] text-[#5C5C62] truncate">{{ school_short_name() }}</p>
        </div>
      </a>

      <div class="flex items-center gap-3 md:gap-6">
        <div class="hidden lg:flex items-center gap-6">
          <a href="{{ route('home') }}#fitur" class="text-[#5C5C62] hover:text-[#0B0B0F] font-medium text-sm transition-colors">{{ __('public.nav_features') }}</a>
          <!-- Profil Dropdown -->
          <div class="relative" x-data="{ open: false }">
            <button type="button" @click="open = !open" @click.away="open = false" class="text-[#5C5C62] hover:text-[#0B0B0F] font-medium text-sm transition-colors flex items-center gap-1 cursor-pointer">
              <span>{{ __('public.nav_profile') }}</span>
              <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            <div x-show="open"
               x-transition:enter="transition ease-out duration-150"
               x-transition:enter-start="opacity-0 translate-y-1"
               x-transition:enter-end="opacity-100 translate-y-0"
               x-transition:leave="transition ease-in duration-100"
               x-transition:leave-start="opacity-100"
               x-transition:leave-end="opacity-0"
               class="absolute start-0 mt-2 w-52 bg-white rounded-2xl shadow-[0_12px_32px_rgba(0,0,0,0.1)] border border-black/[0.08] z-50 overflow-hidden p-1.5"
               style="display: none;">
              <a href="{{ route('public.about') }}" class="block px-3.5 py-2 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7] hover:text-[#006B4F] transition-colors">{{ __('public.nav_about') }}</a>
              <a href="{{ route('public.facilities') }}" class="block px-3.5 py-2 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7] hover:text-[#006B4F] transition-colors">{{ __('public.nav_facilities') }}</a>
              <a href="{{ route('public.achievements') }}" class="block px-3.5 py-2 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7] hover:text-[#006B4F] transition-colors">{{ __('public.nav_achievements') }}</a>
              <a href="{{ route('public.staff-directory') }}" class="block px-3.5 py-2 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7] hover:text-[#006B4F] transition-colors">{{ __('public.nav_staff') }}</a>
              <a href="{{ route('public.virtual-tour') }}" class="block px-3.5 py-2 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7] hover:text-[#006B4F] transition-colors">{{ __('public.nav_virtual_tour') }}</a>
              <a href="{{ route('public.contact') }}" class="block px-3.5 py-2 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7] hover:text-[#006B4F] transition-colors">{{ __('public.nav_contact') }}</a>
            </div>
          </div>
          <a href="{{ route('public.posts') }}" class="text-[#5C5C62] hover:text-[#0B0B0F] font-medium text-sm transition-colors">{{ __('public.nav_news') }}</a>
          <a href="{{ route('public.gallery') }}" class="text-[#5C5C62] hover:text-[#0B0B0F] font-medium text-sm transition-colors">{{ __('public.nav_gallery') }}</a>
          <a href="{{ route('home') }}#spmb" class="text-[#5C5C62] hover:text-[#0B0B0F] font-medium text-sm transition-colors">{{ __('public.nav_spmb') }}</a>
          @if(isset($navPages))
            @foreach($navPages as $navPage)
              <a href="{{ route('public.page', $navPage->slug) }}" class="text-[#5C5C62] hover:text-[#0B0B0F] font-medium text-sm transition-colors">{{ $navPage->title }}</a>
            @endforeach
          @endif
        </div>

        <div class="flex items-center gap-2.5">
          <!-- Language Selector -->
          <div class="relative" x-data="{ open: false }">
            <button type="button" @click="open = !open" class="flex items-center gap-1.5 h-9 px-3 rounded-full bg-white/90 border border-black/[0.08] hover:bg-white transition-colors text-xs font-semibold text-[#0B0B0F] cursor-pointer">
              <span>{{ app()->getLocale() === 'id' ? 'ID' : (app()->getLocale() === 'en' ? 'EN' : 'AR') }}</span>
              <svg class="w-3 h-3 text-[#8E8E93]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"></path></svg>
            </button>
            <div x-show="open" @click.away="open = false"
               x-transition:enter="transition ease-out duration-150"
               x-transition:enter-start="opacity-0 translate-y-1"
               x-transition:enter-end="opacity-100 translate-y-0"
               x-transition:leave="transition ease-in duration-100"
               x-transition:leave-start="opacity-100"
               x-transition:leave-end="opacity-0"
               class="absolute end-0 mt-2 w-36 bg-white rounded-2xl shadow-[0_12px_32px_rgba(0,0,0,0.1)] border border-black/[0.08] z-50 overflow-hidden p-1.5 space-y-0.5"
               style="display:none">
              <form action="{{ route('preferences.locale', 'id') }}" method="POST" class="block">
                @csrf
                <button type="submit" class="w-full text-start px-3 py-2 rounded-xl text-xs font-medium {{ app()->getLocale() === 'id' ? 'bg-[#006B4F]/10 text-[#006B4F] font-semibold' : 'text-[#5C5C62] hover:bg-[#F2F2F7]' }}">
                  Indonesia
                </button>
              </form>
              <form action="{{ route('preferences.locale', 'en') }}" method="POST" class="block">
                @csrf
                <button type="submit" class="w-full text-start px-3 py-2 rounded-xl text-xs font-medium {{ app()->getLocale() === 'en' ? 'bg-[#006B4F]/10 text-[#006B4F] font-semibold' : 'text-[#5C5C62] hover:bg-[#F2F2F7]' }}">
                  English
                </button>
              </form>
              <form action="{{ route('preferences.locale', 'ar') }}" method="POST" class="block">
                @csrf
                <button type="submit" class="w-full text-start px-3 py-2 rounded-xl text-xs font-medium {{ app()->getLocale() === 'ar' ? 'bg-[#006B4F]/10 text-[#006B4F] font-semibold' : 'text-[#5C5C62] hover:bg-[#F2F2F7]' }}">
                  العربية
                </button>
              </form>
            </div>
          </div>

          <a href="{{ route('login') }}" class="hidden sm:inline-flex items-center justify-center h-9 px-4 bg-[#006B4F] hover:bg-[#00543E] text-white rounded-full font-medium text-sm transition-colors btn-click">
            {{ __('public.nav_portal') }}
          </a>
          <button type="button" @click="mobileMenuOpen = !mobileMenuOpen" :aria-expanded="mobileMenuOpen.toString()" aria-label="Menu Navigasi" class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-full bg-white/90 border border-black/[0.08] text-[#0B0B0F] transition-colors">
            <svg x-show="!mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"></path></svg>
            <svg x-show="mobileMenuOpen" class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" style="display: none;" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path></svg>
          </button>
        </div>
      </div>
    </div>

    <!-- Mobile Navigation Drawer -->
    <div x-show="mobileMenuOpen" x-transition class="lg:hidden border-t border-black/[0.06] bg-white px-4 sm:px-6 py-4 space-y-1.5 shadow-sm" style="display: none;">
      <a @click="mobileMenuOpen = false" href="{{ route('home') }}#fitur" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7]">{{ __('public.nav_features') }}</a>
      <div class="grid grid-cols-2 gap-1.5 py-1">
        <a href="{{ route('public.about') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#5C5C62] bg-[#F2F2F7] hover:text-[#006B4F]">{{ __('public.nav_about') }}</a>
        <a href="{{ route('public.facilities') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#5C5C62] bg-[#F2F2F7] hover:text-[#006B4F]">{{ __('public.nav_facilities') }}</a>
        <a href="{{ route('public.achievements') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#5C5C62] bg-[#F2F2F7] hover:text-[#006B4F]">{{ __('public.nav_achievements') }}</a>
        <a href="{{ route('public.staff-directory') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#5C5C62] bg-[#F2F2F7] hover:text-[#006B4F]">{{ __('public.nav_staff') }}</a>
        <a href="{{ route('public.virtual-tour') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#5C5C62] bg-[#F2F2F7] hover:text-[#006B4F]">{{ __('public.nav_virtual_tour') }}</a>
        <a href="{{ route('public.contact') }}" class="px-3 py-2 rounded-xl text-xs font-medium text-[#5C5C62] bg-[#F2F2F7] hover:text-[#006B4F]">{{ __('public.nav_contact') }}</a>
      </div>
      <a @click="mobileMenuOpen = false" href="{{ route('public.posts') }}" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7]">{{ __('public.nav_news') }}</a>
      <a @click="mobileMenuOpen = false" href="{{ route('public.gallery') }}" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7]">{{ __('public.nav_gallery') }}</a>
      <a @click="mobileMenuOpen = false" href="{{ route('spmb.welcome') }}" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7]">{{ __('public.nav_spmb') }}</a>
      @if(isset($navPages))
        @foreach($navPages as $navPage)
          <a @click="mobileMenuOpen = false" href="{{ route('public.page', $navPage->slug) }}" class="block px-3 py-2.5 rounded-xl text-sm font-medium text-[#0B0B0F] hover:bg-[#F2F2F7]">{{ $navPage->title }}</a>
        @endforeach
      @endif
      <div class="pt-3 border-t border-black/[0.06]">
        <a href="{{ route('login') }}" class="flex items-center justify-center w-full h-11 rounded-full bg-[#006B4F] hover:bg-[#00543E] text-white font-medium text-sm transition-colors">
          {{ __('public.nav_portal') }}
        </a>
      </div>
    </div>
  </nav>

  <!-- Page Content -->
  <main class="min-h-screen pt-24 pb-20">
    @yield('content')
  </main>

  <!-- Footer -->
  <footer class="bg-[#0B0D0C] border-t border-white/[0.08] text-[#98989F] pt-14 pb-10">
    <div class="w-full max-w-[1280px] mx-auto px-4 sm:px-6 lg:px-8">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-10 lg:gap-8 mb-12">
        <!-- Branding -->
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
  @include('partials.pwa-feedback')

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
</body>
</html>
