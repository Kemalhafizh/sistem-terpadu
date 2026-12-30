<nav x-data="{ open: false }" class="sula-glass-nav border-b border-black/[0.09] dark:border-white/[0.12] shrink-0 sticky top-0 z-20">
  <!-- Primary Top Bar (56px height, iOS 27 / macOS 27 uniform scroll-edge chrome) -->
  <div class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center h-14">
      <div class="flex items-center gap-2">
        <!-- Mobile Sidebar Trigger -->
        <button type="button" @click="sidebarOpen = !sidebarOpen" class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded-full bg-white/95 dark:bg-[#323236]/95 border border-black/[0.10] dark:border-white/[0.15] text-[#1C1C1E] dark:text-[#F2F2F7] hover:bg-white dark:hover:bg-[#3A3A3E] focus:outline-none focus:ring-2 focus:ring-[#006B4F] transition-colors" aria-label="Buka Sidebar Mobile">
          <svg class="w-4 h-4" stroke="currentColor" stroke-width="1.65" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
        </button>

        <!-- Desktop & Tablet Sidebar Collapse Toggle -->
        <button type="button" @click="toggleSidebarCollapse()" class="hidden md:inline-flex items-center justify-center w-8 h-8 rounded-full text-[#5C5C62] dark:text-[#98989F] hover:text-[#0B0B0F] dark:hover:text-white hover:bg-black/[0.05] dark:hover:bg-white/[0.08] focus:outline-none focus:ring-2 focus:ring-[#006B4F] transition-colors cursor-pointer" aria-label="Toggle Lebar Sidebar">
          <svg class="w-[18px] h-[18px] icon-directional" stroke="currentColor" stroke-width="1.65" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11 6h9M11 12h9M11 18h9" />
            <path class="transition-transform duration-150" :class="sidebarCollapsed ? 'rotate-180' : ''" style="transform-box: fill-box; transform-origin: center;" stroke-linecap="round" stroke-linejoin="round" d="M7 7l-5 5 5 5" />
          </svg>
        </button>

        <!-- Brand Mark (Mobile Only) -->
        <div class="shrink-0 flex items-center gap-2 md:hidden">
          @canVisit('dashboard')
          <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
            <x-application-logo class="block h-8 w-auto" />
            <span class="text-sm font-semibold text-[#0B0B0F] dark:text-white tracking-tight">Sulaone</span>
          </a>
          @endcanVisit
        </div>

        <!-- Primary Context Link (Desktop/Tablet) -->
        <div class="hidden sm:flex items-center gap-1 ms-1">
          @canVisit('dashboard')
          <a href="{{ route('dashboard') }}" class="px-3 py-1.5 rounded-full text-sm transition-colors {{ request()->routeIs('dashboard') ? 'text-[#0B0B0F] dark:text-white font-semibold' : 'text-[#5C5C62] dark:text-[#98989F] hover:text-[#0B0B0F] dark:hover:text-white' }}">
            {{ __('navigation.dashboard') }}
          </a>
          @endcanVisit
        </div>
      </div>

      <!-- Right Controls: Circular Translucent Apple HIG Controls -->
      <div class="flex items-center gap-1.5">
        <!-- Notification Bell -->
        <div class="relative" x-data="{
          open: false,
          unreadCount: {{ auth()->user()->unreadNotifications->count() }},
          notifications: {{ json_encode(auth()->user()->unreadNotifications->take(5)->map(fn($n) => ['id' => $n->id, 'message' => $n->data['message'] ?? 'Notifikasi baru', 'time' => $n->created_at->diffForHumans()])) }},
          init() {
            if (window.Echo) {
              window.Echo.private('user.{{ auth()->id() }}')
                .listen('.new-notification', (e) => {
                  this.unreadCount++;
                  this.notifications.unshift({
                    id: e.notification.id || Math.random(),
                    message: e.notification.message,
                    time: 'Baru saja'
                  });
                  window.dispatchEvent(new CustomEvent('toast', {
                    detail: {
                      title: 'Notifikasi Baru',
                      message: e.notification.message,
                      type: 'info'
                    }
                  }));
                });
            }
          }
        }">
          <button type="button" @click="open = !open" class="w-9 h-9 rounded-full bg-white/95 dark:bg-[#323236]/95 border border-black/[0.10] dark:border-white/[0.15] text-[#1C1C1E] dark:text-[#F2F2F7] hover:bg-white dark:hover:bg-[#2C2C2E] focus:outline-none focus:ring-2 focus:ring-[#006B4F] transition-colors relative inline-flex items-center justify-center cursor-pointer" aria-label="Buka Notifikasi">
            <svg class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
            </svg>
            <span x-show="unreadCount > 0" class="absolute top-1.5 end-1.5 block h-2 w-2 rounded-full bg-[#D70015] dark:bg-[#FF453A] ring-2 ring-white dark:ring-[#1C1C1E]" style="display: none;"></span>
          </button>

          <!-- Notification Popover -->
          <div x-show="open" @click.away="open = false"
             x-transition:enter="transition ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
             x-transition:enter-start="opacity-0 scale-[0.96] -translate-y-1"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-[cubic-bezier(0.32,0.72,0,1)] duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-[0.96] -translate-y-1"
             class="absolute end-0 mt-2 w-80 bg-white dark:bg-[#1C1C1E] rounded-2xl shadow-[0_12px_36px_rgba(0,0,0,0.12)] border border-black/[0.08] dark:border-white/[0.1] z-50 overflow-hidden origin-top-right" style="display:none">
            <div class="px-4 py-3 border-b border-black/[0.06] dark:border-white/[0.08] flex justify-between items-center">
              <h3 class="font-semibold text-[#0B0B0F] dark:text-white text-sm">{{ __('navigation.notifications') }}</h3>
              <a href="#" x-show="unreadCount > 0" onclick="event.preventDefault(); document.getElementById('mark-all-read-form').submit();" class="text-xs font-medium text-[#006B4F] dark:text-[#30D18D] hover:underline" style="display: none;">{{ __('navigation.mark_all_read') }}</a>
              <form id="mark-all-read-form" action="{{ route('notifications.markAllRead') }}" method="POST" style="display: none;">
                @csrf
              </form>
            </div>
            <div class="max-h-96 overflow-y-auto divide-y divide-black/[0.05] dark:divide-white/[0.06]">
              <template x-for="notification in notifications" :key="notification.id">
                <a :href="'/notifications/read/' + notification.id" class="block px-4 py-3 hover:bg-[#F2F2F7] dark:hover:bg-[#2C2C2E] transition-colors">
                  <p class="text-xs text-[#0B0B0F] dark:text-white font-medium leading-relaxed" x-text="notification.message"></p>
                  <p class="text-[11px] text-[#5C5C62] dark:text-[#98989F] mt-1" x-text="notification.time"></p>
                </a>
              </template>
              <div x-show="notifications.length === 0" class="px-4 py-8 text-center">
                <p class="text-xs text-[#5C5C62] dark:text-[#98989F]">{{ __('navigation.no_notifications') }}</p>
              </div>
            </div>
            @canVisit('notifications.index')
            <a href="{{ route('notifications.index') }}" class="block py-2.5 text-center text-xs font-semibold text-[#006B4F] dark:text-[#30D18D] border-t border-black/[0.06] dark:border-white/[0.08] hover:bg-[#F2F2F7] dark:hover:bg-[#2C2C2E] transition-colors">{{ __('navigation.view_all') }}</a>
            @endcanVisit
          </div>
        </div>

        <!-- Language Switcher -->
        <div class="relative" x-data="{ open: false }">
          <button type="button" @click="open = !open"
              class="h-9 px-3 rounded-full bg-white/95 dark:bg-[#323236]/95 border border-black/[0.10] dark:border-white/[0.15] text-[#1C1C1E] dark:text-[#F2F2F7] hover:bg-white dark:hover:bg-[#2C2C2E] focus:outline-none focus:ring-2 focus:ring-[#006B4F] transition-colors inline-flex items-center gap-1.5 text-xs font-semibold cursor-pointer btn-click"
              title="{{ __('navigation.language') }}"
              aria-label="{{ __('navigation.language') }}">
            <svg class="w-4 h-4 text-[#5C5C62] dark:text-[#98989F]" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5c-.006 2.16-.452 4.28-1.313 6.25L9.302 6.83a17.965 17.965 0 002.39-2.203H12.75z"></path>
            </svg>
            <span class="hidden md:inline-block">{{ strtoupper(app()->getLocale()) }}</span>
          </button>
          <div x-show="open" @click.away="open = false"
             x-transition:enter="transition ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
             x-transition:enter-start="opacity-0 scale-[0.96] -translate-y-1"
             x-transition:enter-end="opacity-100 scale-100 translate-y-0"
             x-transition:leave="transition ease-[cubic-bezier(0.32,0.72,0,1)] duration-150"
             x-transition:leave-start="opacity-100 scale-100 translate-y-0"
             x-transition:leave-end="opacity-0 scale-[0.96] -translate-y-1"
             class="absolute end-0 mt-2 w-40 bg-white dark:bg-[#1C1C1E] rounded-2xl shadow-[0_12px_32px_rgba(0,0,0,0.12)] border border-black/[0.08] dark:border-white/[0.1] z-50 overflow-hidden p-1.5 space-y-0.5 origin-top-right"
             style="display:none">
            <form action="{{ route('preferences.locale', 'id') }}" method="POST" class="block">
              @csrf
              <button type="submit" class="w-full text-start px-3 py-1.5 rounded-xl text-xs font-medium flex items-center justify-between {{ app()->getLocale() === 'id' ? 'bg-[#006B4F]/10 dark:bg-[#30D18D]/14 text-[#006B4F] dark:text-[#30D18D] font-semibold' : 'text-[#5C5C62] dark:text-[#98989F] hover:bg-[#F2F2F7] dark:hover:bg-[#2C2C2E]' }}">
                <span>Indonesia</span>
                @if(app()->getLocale() === 'id')
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                @endif
              </button>
            </form>
            <form action="{{ route('preferences.locale', 'en') }}" method="POST" class="block">
              @csrf
              <button type="submit" class="w-full text-start px-3 py-1.5 rounded-xl text-xs font-medium flex items-center justify-between {{ app()->getLocale() === 'en' ? 'bg-[#006B4F]/10 dark:bg-[#30D18D]/14 text-[#006B4F] dark:text-[#30D18D] font-semibold' : 'text-[#5C5C62] dark:text-[#98989F] hover:bg-[#F2F2F7] dark:hover:bg-[#2C2C2E]' }}">
                <span>English</span>
                @if(app()->getLocale() === 'en')
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                @endif
              </button>
            </form>
            <form action="{{ route('preferences.locale', 'ar') }}" method="POST" class="block">
              @csrf
              <button type="submit" class="w-full text-start px-3 py-1.5 rounded-xl text-xs font-medium flex items-center justify-between {{ app()->getLocale() === 'ar' ? 'bg-[#006B4F]/10 dark:bg-[#30D18D]/14 text-[#006B4F] dark:text-[#30D18D] font-semibold' : 'text-[#5C5C62] dark:text-[#98989F] hover:bg-[#F2F2F7] dark:hover:bg-[#2C2C2E]' }}">
                <span>العربية</span>
                @if(app()->getLocale() === 'ar')
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                @endif
              </button>
            </form>
          </div>
        </div>

        <!-- Theme Toggle -->
        <button
          type="button"
          onclick="toggleTheme()"
          x-data="{ isDark: document.documentElement.classList.contains('dark') }"
          @theme-changed.window="isDark = $event.detail"
          class="w-9 h-9 rounded-full bg-white/95 dark:bg-[#323236]/95 border border-black/[0.10] dark:border-white/[0.15] text-[#1C1C1E] dark:text-[#F2F2F7] hover:bg-white dark:hover:bg-[#2C2C2E] focus:outline-none focus:ring-2 focus:ring-[#006B4F] transition-colors inline-flex items-center justify-center cursor-pointer"
          title="{{ __('navigation.theme') }}"
          aria-label="{{ __('navigation.theme') }}"
        >
          <svg x-show="isDark" class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" style="display:none" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M16.243 16.243l.707.707M7.757 7.757l.707.707M12 8a4 4 0 100 8 4 4 0 000-8z"></path>
          </svg>
          <svg x-show="!isDark" class="w-[17px] h-[17px]" fill="none" stroke="currentColor" stroke-width="1.65" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
          </svg>
        </button>

        <!-- Account Capsule Dropdown -->
        <x-dropdown align="right" width="48">
          <x-slot name="trigger">
            <button type="button" class="inline-flex items-center gap-2 ps-1.5 pe-3 py-1 rounded-full border border-black/[0.10] dark:border-white/[0.15] bg-white/95 dark:bg-[#323236]/95 hover:bg-white dark:hover:bg-[#3A3A3E] text-sm font-medium text-[#0B0B0F] dark:text-white focus:outline-none focus:ring-2 focus:ring-[#006B4F] transition-colors cursor-pointer">
              <span class="w-7 h-7 rounded-full bg-[#006B4F]/12 dark:bg-[#30D18D]/16 text-[#006B4F] dark:text-[#30D18D] text-xs font-semibold inline-flex items-center justify-center shrink-0">
                {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
              </span>
              <span class="hidden sm:block max-w-[140px] truncate text-xs font-semibold">{{ Auth::user()->name }}</span>
              <svg class="hidden sm:block w-3.5 h-3.5 text-[#8E8E93]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
          </x-slot>

          <x-slot name="content">
            <x-dropdown-link :href="route('profile.edit')">
              {{ __('navigation.profile') }}
            </x-dropdown-link>
            @canVisit('profile.change-requests.index')
            <x-dropdown-link :href="route('profile.change-requests.index')">
              {{ __('navigation.profile_change_requests') }}
            </x-dropdown-link>
            @endcanVisit

            <form method="POST" action="{{ route('logout') }}">
              @csrf
              <x-dropdown-link :href="route('logout')"
                  onclick="event.preventDefault(); this.closest('form').submit();">
                {{ __('navigation.logout') }}
              </x-dropdown-link>
            </form>
          </x-slot>
        </x-dropdown>
      </div>
    </div>
  </div>
</nav>
