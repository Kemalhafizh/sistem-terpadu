<nav x-data="{ open: false }" class="bg-white dark:bg-[#161817] border-b border-[#E5E5DF] dark:border-[#272B29] shrink-0">
  <!-- Primary Top Bar (56px height) -->
  <div class="w-full max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8">
    <div class="flex justify-between items-center h-14">
      <div class="flex items-center gap-2">
        <!-- Mobile Sidebar Trigger -->
        <button @click="sidebarOpen = !sidebarOpen" class="md:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg text-[#4C524E] dark:text-[#A1A6A3] hover:bg-[#F2F2EE] dark:hover:bg-[#1C1F1D] focus:outline-none focus:ring-2 focus:ring-[#06684C] transition-colors" aria-label="Buka Sidebar Mobile">
          <svg class="w-5 h-5" stroke="currentColor" stroke-width="1.5" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" />
          </svg>
        </button>

        <!-- Desktop & Tablet Sidebar Collapse Toggle -->
        <button @click="toggleSidebarCollapse()" class="hidden md:inline-flex items-center justify-center w-8 h-8 rounded-lg text-[#6D7470] dark:text-[#787E7A] hover:text-[#141715] dark:hover:text-[#EDEDEB] hover:bg-[#F2F2EE] dark:hover:bg-[#1C1F1D] focus:outline-none focus:ring-2 focus:ring-[#06684C] transition-colors cursor-pointer" aria-label="Toggle Lebar Sidebar">
          <svg class="w-[18px] h-[18px] icon-directional" stroke="currentColor" stroke-width="1.5" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M11 6h9M11 12h9M11 18h9" />
            <path class="transition-transform duration-150" :class="sidebarCollapsed ? 'rotate-180' : ''" style="transform-box: fill-box; transform-origin: center;" stroke-linecap="round" stroke-linejoin="round" d="M7 7l-5 5 5 5" />
          </svg>
        </button>

        <!-- Brand Mark (Mobile Only) -->
        <div class="shrink-0 flex items-center gap-2 md:hidden">
          @canVisit('dashboard')
          <a href="{{ route('dashboard') }}" class="flex items-center gap-2">
            <x-application-logo class="block h-8 w-auto" />
            <span class="text-sm font-medium text-[#141715] dark:text-[#EDEDEB]">Sulaone</span>
          </a>
          @endcanVisit
        </div>

        <!-- Primary Context Link (Desktop/Tablet) -->
        <div class="hidden sm:flex items-center gap-1 ms-1">
          @canVisit('dashboard')
          <a href="{{ route('dashboard') }}" class="px-2.5 py-1.5 rounded-md text-sm transition-colors {{ request()->routeIs('dashboard') ? 'text-[#141715] dark:text-[#EDEDEB] font-medium' : 'text-[#6D7470] dark:text-[#787E7A] hover:text-[#141715] dark:hover:text-[#EDEDEB]' }}">
            {{ __('navigation.dashboard') }}
          </a>
          @endcanVisit
        </div>
      </div>

      <!-- Right Controls: Notifications, Language, Theme, Account -->
      <div class="flex items-center gap-1 sm:gap-1.5">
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
          <button @click="open = !open" class="w-8 h-8 rounded-lg text-[#6D7470] dark:text-[#787E7A] hover:text-[#141715] dark:hover:text-[#EDEDEB] hover:bg-[#F2F2EE] dark:hover:bg-[#1C1F1D] focus:outline-none focus:ring-2 focus:ring-[#06684C] transition-colors relative inline-flex items-center justify-center cursor-pointer" aria-label="Buka Notifikasi">
            <svg class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"></path>
            </svg>
            <span x-show="unreadCount > 0" class="absolute top-1.5 end-1.5 block h-2 w-2 rounded-full bg-[#B81D24] ring-2 ring-white dark:ring-[#161817]" style="display: none;"></span>
          </button>

          <!-- Notification Dropdown -->
          <div x-show="open" @click.away="open = false" class="absolute end-0 mt-2 w-80 bg-white dark:bg-[#161817] rounded-lg shadow-sm border border-[#E5E5DF] dark:border-[#272B29] z-50 overflow-hidden" style="display:none">
            <div class="px-4 py-3 border-b border-[#E5E5DF] dark:border-[#272B29] flex justify-between items-center">
              <h3 class="font-medium text-[#141715] dark:text-[#EDEDEB] text-sm">{{ __('navigation.notifications') }}</h3>
              <a href="#" x-show="unreadCount > 0" onclick="event.preventDefault(); document.getElementById('mark-all-read-form').submit();" class="text-xs font-medium text-[#06684C] dark:text-[#3FB984] hover:underline" style="display: none;">{{ __('navigation.mark_all_read') }}</a>
              <form id="mark-all-read-form" action="{{ route('notifications.markAllRead') }}" method="POST" style="display: none;">
                @csrf
              </form>
            </div>
            <div class="max-h-96 overflow-y-auto divide-y divide-[#EEEDE7] dark:divide-[#1F2321]">
              <template x-for="notification in notifications" :key="notification.id">
                <a :href="'/notifications/read/' + notification.id" class="block px-4 py-3 hover:bg-[#F9F9F7] dark:hover:bg-[#1C1F1D] transition-colors">
                  <p class="text-xs text-[#141715] dark:text-[#EDEDEB] font-medium leading-relaxed" x-text="notification.message"></p>
                  <p class="text-[11px] text-[#6D7470] dark:text-[#787E7A] mt-1" x-text="notification.time"></p>
                </a>
              </template>
              <div x-show="notifications.length === 0" class="px-4 py-8 text-center">
                <p class="text-xs text-[#6D7470] dark:text-[#787E7A]">{{ __('navigation.no_notifications') }}</p>
              </div>
            </div>
            @canVisit('notifications.index')
            <a href="{{ route('notifications.index') }}" class="block py-2.5 text-center text-xs font-medium text-[#06684C] dark:text-[#3FB984] border-t border-[#E5E5DF] dark:border-[#272B29] hover:bg-[#F9F9F7] dark:hover:bg-[#1C1F1D] transition-colors">{{ __('navigation.view_all') }}</a>
            @endcanVisit
          </div>
        </div>

        <!-- Language Switcher Dropdown -->
        <div class="relative" x-data="{ open: false }">
          <button @click="open = !open"
              class="h-8 px-2 rounded-lg text-[#6D7470] dark:text-[#787E7A] hover:text-[#141715] dark:hover:text-[#EDEDEB] hover:bg-[#F2F2EE] dark:hover:bg-[#1C1F1D] focus:outline-none focus:ring-2 focus:ring-[#06684C] transition-colors inline-flex items-center gap-1.5 text-xs font-medium cursor-pointer"
              title="{{ __('navigation.language') }}"
              aria-label="{{ __('navigation.language') }}">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
              <path stroke-linecap="round" stroke-linejoin="round" d="M3 5h12M9 3v2m1.048 9.5A18.022 18.022 0 016.412 9m6.088 9h7M11 21l5-10 5 10M12.751 5c-.006 2.16-.452 4.28-1.313 6.25L9.302 6.83a17.965 17.965 0 002.39-2.203H12.75z"></path>
            </svg>
            <span class="hidden md:inline-block">{{ strtoupper(app()->getLocale()) }}</span>
          </button>
          <div x-show="open" @click.away="open = false"
             x-transition:enter="transition ease-out duration-150"
             x-transition:enter-start="opacity-0 translate-y-1"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-100"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="absolute end-0 mt-2 w-40 bg-white dark:bg-[#161817] rounded-lg shadow-sm border border-[#E5E5DF] dark:border-[#272B29] z-50 overflow-hidden p-1 space-y-0.5"
             style="display:none">
            <form action="{{ route('preferences.locale', 'id') }}" method="POST" class="block">
              @csrf
              <button type="submit" class="w-full text-start px-3 py-1.5 rounded-md text-xs font-medium flex items-center justify-between {{ app()->getLocale() === 'id' ? 'bg-[#E6F4EE] dark:bg-[#0C2E22] text-[#044432] dark:text-[#3FB984]' : 'text-[#4C524E] dark:text-[#A1A6A3] hover:bg-[#F2F2EE] dark:hover:bg-[#1C1F1D]' }}">
                <span>Indonesia</span>
                @if(app()->getLocale() === 'id')
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                @endif
              </button>
            </form>
            <form action="{{ route('preferences.locale', 'en') }}" method="POST" class="block">
              @csrf
              <button type="submit" class="w-full text-start px-3 py-1.5 rounded-md text-xs font-medium flex items-center justify-between {{ app()->getLocale() === 'en' ? 'bg-[#E6F4EE] dark:bg-[#0C2E22] text-[#044432] dark:text-[#3FB984]' : 'text-[#4C524E] dark:text-[#A1A6A3] hover:bg-[#F2F2EE] dark:hover:bg-[#1C1F1D]' }}">
                <span>English</span>
                @if(app()->getLocale() === 'en')
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                @endif
              </button>
            </form>
            <form action="{{ route('preferences.locale', 'ar') }}" method="POST" class="block">
              @csrf
              <button type="submit" class="w-full text-start px-3 py-1.5 rounded-md text-xs font-medium flex items-center justify-between {{ app()->getLocale() === 'ar' ? 'bg-[#E6F4EE] dark:bg-[#0C2E22] text-[#044432] dark:text-[#3FB984]' : 'text-[#4C524E] dark:text-[#A1A6A3] hover:bg-[#F2F2EE] dark:hover:bg-[#1C1F1D]' }}">
                <span>العربية</span>
                @if(app()->getLocale() === 'ar')
                  <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path></svg>
                @endif
              </button>
            </form>
          </div>
        </div>

        <!-- Theme Toggle -->
        <button
          onclick="toggleTheme()"
          x-data="{ isDark: document.documentElement.classList.contains('dark') }"
          @theme-changed.window="isDark = $event.detail"
          class="w-8 h-8 rounded-lg text-[#6D7470] dark:text-[#787E7A] hover:text-[#141715] dark:hover:text-[#EDEDEB] hover:bg-[#F2F2EE] dark:hover:bg-[#1C1F1D] focus:outline-none focus:ring-2 focus:ring-[#06684C] transition-colors inline-flex items-center justify-center cursor-pointer"
          title="{{ __('navigation.theme') }}"
          aria-label="{{ __('navigation.theme') }}"
        >
          <svg x-show="isDark" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" style="display:none" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364-6.364l-.707.707M6.343 17.657l-.707.707M16.243 16.243l.707.707M7.757 7.757l.707.707M12 8a4 4 0 100 8 4 4 0 000-8z"></path>
          </svg>
          <svg x-show="!isDark" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"></path>
          </svg>
        </button>

        <!-- Account Dropdown -->
        <x-dropdown align="right" width="48">
          <x-slot name="trigger">
            <button class="inline-flex items-center gap-2 px-2.5 py-1.5 rounded-lg border border-[#DAD7CC] dark:border-[#2D3531] bg-[#F6F5F0] dark:bg-[#1A1F1D] hover:bg-[#EEECE5] dark:hover:bg-[#1F2522] text-sm font-medium text-[#141815] dark:text-[#ECEEEB] focus:outline-none focus:ring-2 focus:ring-[#06684C] transition-colors">
              <span class="w-6 h-6 rounded-md bg-[#06684C] dark:bg-[#0A3D2C] text-white dark:text-[#56CF9E] text-xs font-semibold inline-flex items-center justify-center shrink-0">
                {{ mb_strtoupper(mb_substr(Auth::user()->name, 0, 1)) }}
              </span>
              <span class="hidden sm:block max-w-[140px] truncate text-xs font-medium">{{ Auth::user()->name }}</span>
              <svg class="hidden sm:block w-3.5 h-3.5 text-[#646D67] dark:text-[#88928B]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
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
