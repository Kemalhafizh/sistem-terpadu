<aside
    x-init="
        if (window.innerWidth >= 1024 && window.innerWidth < 1440 && localStorage.getItem('sidebarCollapsed') === null) {
            sidebarCollapsed = true;
        }
    "
    :class="[
        sidebarOpen ? 'translate-x-0' : '-translate-x-full rtl:translate-x-full',
        sidebarCollapsed ? 'md:w-[72px]' : 'md:w-60 lg:w-[252px]'
    ]"
    class="fixed inset-y-0 start-0 z-30 bg-[#FBFBFD] dark:bg-[#111113] text-[#1C1C1E] dark:text-[#F2F2F7] flex flex-col border-e border-[#E5E5EA] dark:border-[#242426] transition-[width,transform] duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] md:relative md:translate-x-0 md:rtl:translate-x-0 overflow-x-hidden"
    aria-label="Sidebar Navigation"
>
    <!-- Institutional Logo Lockup -->
    <div class="px-4 py-3.5 border-b border-[#E5E5EA] dark:border-[#242426] flex items-center justify-center min-h-[60px]">
        <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : 'gap-2.5 w-full'">
            <div class="h-9 w-9 bg-white dark:bg-[#1C1C1E] rounded-[11px] border border-black/[0.06] dark:border-white/[0.08] flex items-center justify-center p-1 overflow-hidden shrink-0">
                <img src="{{ $appearance->logo_path ? asset('storage/' . $appearance->logo_path) : asset('images/logo-kotak.png') }}" alt="{{ school_short_name() }} Logo" class="h-full object-contain"
                     onerror="this.parentElement.innerHTML = '<span class=\'text-[#006B4F] dark:text-[#30D18D] font-semibold text-xs text-center\'>SA-1</span>'">
            </div>
            <div x-show="!sidebarCollapsed" class="min-w-0 transition-opacity duration-150">
                @if($appearance->app_name === 'Sistem Terpadu SMA ISA 1')
                    <h1 class="text-[14px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight leading-tight truncate">Sulaone</h1>
                    <p class="text-[11px] text-[#636366] dark:text-[#8E8E93] truncate mt-0.5">{{ school_short_name() }}</p>
                @else
                    <h1 class="text-[14px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight leading-tight truncate max-w-[160px]" title="{{ $appearance->app_name }}">
                        {{ Str::limit($appearance->app_name, 22) }}
                    </h1>
                @endif
            </div>
        </div>
    </div>
    <!-- Menu -->
    <nav
        id="sidebar-nav"
        class="flex-1 overflow-y-auto py-3 px-2.5 space-y-0.5 overflow-x-hidden"
        @scroll.debounce.100ms="sessionStorage.setItem('sidebar-scroll', $el.scrollTop)"
        x-init="setTimeout(() => { $el.scrollTop = sessionStorage.getItem('sidebar-scroll') || 0 }, 100)"
    >
        {{-- Helper component for links --}}
        @php
            $linkClass = "block px-2.5 py-2 rounded-[11px] text-[13px] transition-colors relative group sidebar-item ";
            $activeClass = "bg-[#006B4F]/10 dark:bg-[#30D18D]/15 text-[#006B4F] dark:text-[#30D18D] font-semibold";
            $inactiveClass = "text-[#48484A] dark:text-[#AEAEB2] font-medium hover:bg-black/[0.04] dark:hover:bg-white/[0.06] hover:text-[#0B0B0F] dark:hover:text-white";
            $sidebarUser = auth()->user();
            $sidebarRoles = $sidebarUser->effectiveRoles();
            $isStudentOrParent = array_intersect($sidebarRoles, [...\App\Support\Access\StudentDataAccess::STUDENT_ROLES, ...\App\Support\Access\StudentDataAccess::PARENT_ROLES]) !== [];
        @endphp

        @canVisit('dashboard')
        <a href="{{ route('dashboard') }}" class="{{ $linkClass }} {{ request()->routeIs('dashboard') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.dashboard') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('dashboard') ? 'text-[#006B4F] dark:text-[#30D18D]' : 'text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]' }}" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.dashboard') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2.5 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-150" style="display:none;">{{ __('navigation.dashboard') }}</div>
        </a>
        @endcanVisit

        @canVisit('calendar.index')
        <a href="{{ route('calendar.index') }}" class="{{ $linkClass }} {{ request()->routeIs('calendar.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.calendar') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.calendar') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.calendar') }}</div>
        </a>
        @endcanVisit

        <x-sidebar-link route="profile.change-requests.index" :label="__('navigation.profile_change_requests')" icon="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" active="profile.change-requests.*" />

        @if(! $isStudentOrParent)
        <x-sidebar-link route="workflows.pending" :label="__('navigation.approval_inbox')" icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" active="workflows.*" />
        <x-sidebar-link route="piket.index" :label="__('navigation.piket_board')" icon="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" :active="['piket.index', 'piket.substitutions.*']" />
        <x-sidebar-link route="piket.gate-passes.index" :label="__('navigation.gate_pass')" icon="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" active="piket.gate-passes.*" />
        <x-sidebar-link route="mentor.index" :label="__('navigation.mentor_teacher')" icon="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" active="mentor.*" />
        <x-sidebar-link route="snbp.index" :label="__('navigation.snbp_portal')" icon="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14zm-4 6v-7.5l4-2.222" active="snbp.*" />
        @if(app(\App\Services\Academic\GraduationDocumentService::class)->canViewBoard($sidebarUser))
        <x-sidebar-link route="graduation-documents.index" :label="__('navigation.graduation_documents')" icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" active="graduation-documents.*" />
        @endif
        @canVisit('teaching-journals.index')
        <a href="{{ route('teaching-journals.index') }}" class="{{ $linkClass }} {{ request()->routeIs('teaching-journals.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.journal') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.journal') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.journal') }}</div>
        </a>
        @endcanVisit

        @canVisit('meeting-notes.index')
        <a href="{{ route('meeting-notes.index') }}" class="{{ $linkClass }} {{ request()->routeIs('meeting-notes.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.meeting_notes') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.meeting_notes') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.meeting_notes') }}</div>
        </a>
        @endcanVisit
        @endif

        @if(\App\Http\Middleware\RoleMiddleware::allowsUser($sidebarUser, [...\App\Support\Access\StudentDataAccess::TEACHER_ROLES, 'waka_kurikulum', ...\App\Support\Access\Roles::PRINCIPAL, 'admin', 'superadmin']))
        @canVisit('curriculum.index')
        <a href="{{ route('curriculum.index') }}" class="{{ $linkClass }} {{ request()->routeIs('curriculum.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.curriculum') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.331 0 4.476.884 6.084 2.34M12 6.042A8.967 8.967 0 0118 3.75c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18c-2.331 0-4.476.884-6.084 2.34"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.curriculum') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.curriculum') }}</div>
        </a>
        @endcanVisit
        @endif

        <x-sidebar-link route="academic.cycle.index" :label="__('navigation.academic_cycle')" icon="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" active="academic.cycle.*" />

        <x-sidebar-link route="p5.projects.index" :label="__('navigation.p5_projects')" icon="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" active="p5.projects.*" />

        @if(array_intersect($sidebarRoles, \App\Support\Access\StudentDataAccess::STUDENT_ROLES) !== [] && $sidebarUser->student)
        <x-sidebar-link route="p5.reports.show" :href="route('p5.reports.show', $sidebarUser->student)" :label="__('navigation.p5_report')" icon="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z" active="p5.reports.*" />
        @endif

        @if(array_intersect($sidebarRoles, [...\App\Support\Access\StudentDataAccess::STUDENT_ROLES, 'alumni']) !== [])
        <x-sidebar-link route="student.graduation-documents.show" :label="__('navigation.my_graduation_documents')" icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" active="student.graduation-documents.*" />
        @endif

        
        @canVisit('my-hrd.portal')
        <a href="{{ route('my-hrd.portal') }}" class="{{ $linkClass }} {{ request()->routeIs('my-hrd.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.hrd_portal') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.hrd_portal') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.hrd_portal') }}</div>
        </a>
        @endcanVisit

        <x-sidebar-link route="hc.evaluation.cycles" :label="__('navigation.teacher_evaluation')" icon="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z" active="hc.evaluation.*" />

        @canVisit('helpdesk.tickets.index')
        <a href="{{ route('helpdesk.tickets.index') }}" class="{{ $linkClass }} {{ request()->routeIs('helpdesk.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.helpdesk') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M18.364 5.636l-3.536 3.536m0 5.656l3.536 3.536M9.172 9.172L5.636 5.636m3.536 9.192l-3.536 3.536M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-5 0a4 4 0 11-8 0 4 4 0 018 0z"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.helpdesk') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.helpdesk') }}</div>
        </a>
        @endcanVisit

        {{-- Anyone signed in may report bullying. --}}
        <x-sidebar-link route="crisis.bullying.report" :label="__('navigation.report_bullying')" icon="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9" />

        @if(! $isStudentOrParent)
        @canVisit('assets.loans.index')
        <a href="{{ route('assets.loans.index') }}" class="{{ $linkClass }} {{ request()->routeIs('assets.loans.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.asset_loans') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.asset_loans') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.asset_loans') }}</div>
        </a>
        @endcanVisit
        @endif

        {{-- One announcements menu; the route admits humas, leadership and admin. --}}
        <x-sidebar-link route="announcements.index" :label="__('navigation.announcements')" icon="M11 5.882V19.24a1.76 1.76 0 01-3.417.592l-2.147-6.15M18 13a3 3 0 100-6M5.436 13.683A4.001 4.001 0 017 6h1.832c4.1 0 7.625-1.234 9.168-3v14c-1.543-1.766-5.067-3-9.168-3H7a3.988 3.988 0 01-1.564-.317z" active="announcements.*" />
        
        {{-- Master Data: Hanya Admin & Kepsek --}}
        @if($sidebarUser->isAdmin() || $sidebarUser->hasRole('kepala_sekolah') || $sidebarUser->hasRole('kepsek'))
        <div class="pt-4 pb-2" x-show="!sidebarCollapsed">
            <p class="px-3 text-[11px] font-semibold text-[#8E8E93] dark:text-[#6E6E73] whitespace-nowrap">{{ __('navigation.header_master_data') }}</p>
        </div>
        <div class="pt-4 pb-2 text-center" x-show="sidebarCollapsed" style="display:none;">
            <span class="inline-block w-4 h-px bg-[#E5E5EA] dark:bg-[#2C2C2E]" title="{{ __('navigation.header_master_data') }}" aria-hidden="true"></span>
        </div>
        @endif

        {{-- Keislaman (Tahfidz & Mutaba'ah) --}}
        <div class="pt-4 pb-2" x-show="!sidebarCollapsed">
            <p class="px-3 text-[11px] font-semibold text-[#8E8E93] dark:text-[#6E6E73] whitespace-nowrap">{{ __('navigation.header_islamic') }}</p>
        </div>
        <div class="pt-4 pb-2 text-center" x-show="sidebarCollapsed" style="display:none;">
            <span class="inline-block w-4 h-px bg-[#E5E5EA] dark:bg-[#2C2C2E]" title="{{ __('navigation.header_islamic') }}" aria-hidden="true"></span>
        </div>
        
        {{-- Tahfidz Redirect Logic --}}
        @php
            $tahfidzRoute = '#';
            if(array_intersect($sidebarRoles, \App\Support\Access\StudentDataAccess::STUDENT_ROLES) !== [] && $sidebarUser->student) {
                $tahfidzRoute = route('tahfidz.show', $sidebarUser->student);
            } elseif(array_intersect($sidebarRoles, \App\Support\Access\StudentDataAccess::PARENT_ROLES) !== [] && $sidebarUser->children->first()) {
                $tahfidzRoute = route('tahfidz.show', $sidebarUser->children->first());
            } elseif(\App\Support\Access\RouteAccess::allowsRoute($sidebarUser, 'tahfidz.dashboard')) {
                // Staff get the Tahfidz overview, not an arbitrary "first student".
                $tahfidzRoute = route('tahfidz.dashboard');
            }
        @endphp

        @if($tahfidzRoute !== '#')
        <a href="{{ $tahfidzRoute }}" class="{{ $linkClass }} {{ request()->routeIs('tahfidz.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.tahfidz') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 19 16.5 19c-1.746 0-3.332-.477-4.5-1.253"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.tahfidz') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.tahfidz') }}</div>
        </a>
        @endif

        @canVisit('mutabaah.index')
        <a href="{{ route('mutabaah.index') }}" class="{{ $linkClass }} {{ request()->routeIs('mutabaah.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.mutabaah') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.mutabaah') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.mutabaah') }}</div>
        </a>
        @endcanVisit

        <x-sidebar-link route="tahsin.index" :label="__('navigation.tahsin')" icon="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" active="tahsin.*" />

        @if(! $isStudentOrParent)
        <x-sidebar-link route="busi.index" :label="__('navigation.busi_program')" icon="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" active="busi.*" />
        @endif

        @canVisit('event-attendance.index')
        <a href="{{ route('event-attendance.index') }}" class="{{ $linkClass }} {{ request()->routeIs('event-attendance.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.event_attendance') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.event_attendance') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.event_attendance') }}</div>
        </a>
        @endcanVisit

        @php
            $personnelOpsVisible = \App\Http\Middleware\RoleMiddleware::allowsUser($sidebarUser, ['admin', 'superadmin', 'staf_tu'])
                && collect(['import-export.index', 'admin.scheduled-reports.index', 'admin.integrations.index', 'admin.integrations.dapodik.sync-queue', 'admin.school.branding.index'])
                    ->contains(fn (string $r) => \App\Support\Access\RouteAccess::allowsRoute($sidebarUser, $r));
            $personnelSectionVisible = (($sidebarUser->isAdmin() || $sidebarUser->hasRole('kepala_sekolah') || $sidebarUser->hasRole('kepsek'))
                && collect(['users.index', 'admin.logs', 'admin.settings.index'])->contains(fn (string $r) => \App\Support\Access\RouteAccess::allowsRoute($sidebarUser, $r)))
                || \App\Support\Access\RouteAccess::allowsRoute($sidebarUser, 'student-accounts.index')
                || $personnelOpsVisible;
        @endphp
        @if($personnelSectionVisible)
        <div class="pt-4 pb-2" x-show="!sidebarCollapsed">
            <p class="px-3 text-[11px] font-semibold text-[#8E8E93] dark:text-[#6E6E73] whitespace-nowrap">{{ __('navigation.header_personnel') }}</p>
        </div>
        <div class="pt-4 pb-2 text-center" x-show="sidebarCollapsed" style="display:none;">
            <span class="inline-block w-4 h-px bg-[#E5E5EA] dark:bg-[#2C2C2E]" title="{{ __('navigation.header_personnel') }}" aria-hidden="true"></span>
        </div>
        @endif
        @if($sidebarUser->isAdmin() || $sidebarUser->hasRole('kepala_sekolah') || $sidebarUser->hasRole('kepsek'))
        @canVisit('users.index')
        <a href="{{ route('users.index') }}" class="{{ $linkClass }} {{ request()->routeIs('users.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.users') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.users') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.users') }}</div>
        </a>
        @endcanVisit
        @canVisit('admin.logs')
        <a href="{{ route('admin.logs') }}" class="{{ $linkClass }} {{ request()->routeIs('admin.logs') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.audit_logs') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.audit_logs') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.audit_logs') }}</div>
        </a>
        @endcanVisit
        @canVisit('admin.settings.index')
        <a href="{{ route('admin.settings.index') }}" class="{{ $linkClass }} {{ request()->routeIs('admin.settings.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.system_settings') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.system_settings') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.system_settings') }}</div>
        </a>
        @endcanVisit
        @endif

        <x-sidebar-link route="student-accounts.index" :label="__('navigation.student_accounts')" icon="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" active="student-accounts.*" />

        @if(\App\Http\Middleware\RoleMiddleware::allowsUser($sidebarUser, ['admin', 'superadmin', 'staf_tu']))
        @canVisit('import-export.index')
        <a href="{{ route('import-export.index') }}" class="{{ $linkClass }} {{ request()->routeIs('import-export.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.import_export_hub') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.import_export_hub') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.import_export_hub') }}</div>
        </a>
        @endcanVisit

        @canVisit('admin.scheduled-reports.index')
        <a href="{{ route('admin.scheduled-reports.index') }}" class="{{ $linkClass }} {{ request()->routeIs('admin.scheduled-reports.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.scheduled_reports') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.scheduled_reports') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.scheduled_reports') }}</div>
        </a>
        @endcanVisit

        @canVisit('admin.integrations.index')
        <a href="{{ route('admin.integrations.index') }}" class="{{ $linkClass }} {{ request()->routeIs('admin.integrations.*') && !request()->routeIs('admin.integrations.dapodik.sync-queue*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.gov_integrations') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.gov_integrations') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.gov_integrations') }}</div>
        </a>
        @endcanVisit

        <x-sidebar-link route="admin.integrations.dapodik.sync-queue" :label="__('navigation.dapodik_sync_queue')" icon="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" active="admin.integrations.dapodik.sync-queue*" />

        {{-- School identity (letterhead, NPSN, principal) and appearance are one menu with two tabs . --}}
        <x-sidebar-link route="admin.school.branding.index" :label="__('navigation.school_settings')" icon="M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01" :active="['admin.school.branding.*', 'admin.appearance.*']" />
        @endif
        
        {{-- Modul Akademik: Admin, Kepsek, Waka Kurikulum, Staf TU --}}
        @if((auth()->user()->isAdmin() || auth()->user()->hasRole('staf_tu')) && (auth()->user()->role != 'waka_sarpras' && auth()->user()->role != 'waka_humas' && auth()->user()->role != 'waka_kesiswaan'))
        <div class="pt-4 pb-2" x-show="!sidebarCollapsed">
            <p class="px-3 text-[11px] font-semibold text-[#8E8E93] dark:text-[#6E6E73] whitespace-nowrap">{{ __('navigation.header_academic') }}</p>
        </div>
        <div class="pt-4 pb-2 text-center" x-show="sidebarCollapsed" style="display:none;">
            <span class="inline-block w-4 h-px bg-[#E5E5EA] dark:bg-[#2C2C2E]" title="{{ __('navigation.header_academic') }}" aria-hidden="true"></span>
        </div>
        @canVisit('academic-years.index')
        <a href="{{ route('academic-years.index') }}" class="{{ $linkClass }} {{ request()->routeIs('academic-years.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.academic_years') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2-2v12a2 2 0 002 2z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.academic_years') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.academic_years') }}</div>
        </a>
        @endcanVisit
        @canVisit('subjects.index')
        <a href="{{ route('subjects.index') }}" class="{{ $linkClass }} {{ request()->routeIs('subjects.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.subjects') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5s3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.subjects') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.subjects') }}</div>
        </a>
        @endcanVisit
        @canVisit('classrooms.index')
        <a href="{{ route('classrooms.index') }}" class="{{ $linkClass }} {{ request()->routeIs('classrooms.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.classrooms') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.classrooms') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.classrooms') }}</div>
        </a>
        @endcanVisit
        @canVisit('students.index')
        <a href="{{ route('students.index') }}" class="{{ $linkClass }} {{ request()->routeIs('students.index') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.students') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.students') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.students') }}</div>
        </a>
        @endcanVisit
        @canVisit('mutations.index')
        <a href="{{ route('mutations.index') }}" class="{{ $linkClass }} {{ request()->routeIs('mutations.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.student_mutations') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.student_mutations') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.student_mutations') }}</div>
        </a>
        @endcanVisit
        @canVisit('alumni.index')
        <a href="{{ route('alumni.index') }}" class="{{ $linkClass }} {{ request()->routeIs('alumni.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.alumni') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.alumni') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.alumni') }}</div>
        </a>
        @endcanVisit

        @canVisit('schedules.grid')
        <a href="{{ route('schedules.grid') }}" class="{{ $linkClass }} {{ request()->routeIs('schedules.grid') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.schedule_plotting') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.schedule_plotting') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.schedule_plotting') }}</div>
        </a>
        @endcanVisit

        @canVisit('schedules.presets.index')
        <a href="{{ route('schedules.presets.index') }}" class="{{ $linkClass }} {{ request()->routeIs('schedules.presets.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.schedule_presets') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.schedule_presets') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.schedule_presets') }}</div>
        </a>
        @endcanVisit

        @canVisit('schedules.teacher')
        <a href="{{ route('schedules.teacher') }}" class="{{ $linkClass }} {{ request()->routeIs('schedules.teacher') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.schedule_teacher') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.schedule_teacher') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.schedule_teacher') }}</div>
        </a>
        @endcanVisit

        @canVisit('schedules.room')
        <a href="{{ route('schedules.room') }}" class="{{ $linkClass }} {{ request()->routeIs('schedules.room') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.schedule_room') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.schedule_room') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.schedule_room') }}</div>
        </a>
        @endcanVisit

        @canVisit('schedules.conflicts')
        <a href="{{ route('schedules.conflicts') }}" class="{{ $linkClass }} {{ request()->routeIs('schedules.conflicts') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.schedule_conflicts') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.schedule_conflicts') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.schedule_conflicts') }}</div>
        </a>
        @endcanVisit
        @endif

        {{-- Kesiswaan. counselling, discipline points, bullying reports and
             inclusive education are one "Bimbingan Konseling" menu; OSIS and MPK are one entry. --}}
        @php
            $visible = fn (string $routeName) => \App\Support\Access\RouteAccess::allowsRoute($sidebarUser, $routeName);
            $osisMpkHref = $visible('osis.dashboard') ? route('osis.dashboard')
                : (\App\Http\Middleware\RoleMiddleware::allowsUser($sidebarUser, ['waka_kesiswaan', 'admin', 'superadmin', ...\App\Support\Access\Roles::PRINCIPAL, ...\App\Support\Access\StudentDataAccess::TEACHER_ROLES]) ? route('mpk.index')
                : (array_intersect($sidebarRoles, \App\Support\Access\StudentDataAccess::STUDENT_ROLES) !== [] ? route('mpk.aspirations.index') : null));
            $pointsMenu = $sidebarUser->hasRole('waka_kesiswaan') || $sidebarUser->hasRole('bk') || $sidebarUser->isAdmin();
            $counselingMenu = ($pointsMenu && $visible('points.index')) || collect(['counseling.dashboard', 'crisis.bullying.index', 'iep.index'])->contains($visible);
            $studentAffairsMenu = $osisMpkHref || collect(['uks.dashboard', 'ekskul.manage', 'growth.ptc.sessions', 'parent-portal.leave-requests.index'])->contains($visible);
        @endphp

        @if($counselingMenu)
        <x-sidebar-header :label="__('navigation.header_counseling')" />
        <x-sidebar-link route="counseling.dashboard" :show="$sidebarUser->can('manage', \App\Models\CounselingSession::class)" :label="__('navigation.counseling')" icon="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" active="counseling.*" />
        @if($pointsMenu)
        <x-sidebar-link route="points.index" :label="__('navigation.points')" icon="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" active="points.*" />
        <x-sidebar-link route="point-categories.index" :label="__('navigation.point_categories')" icon="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" active="point-categories.*" />
        @endif
        <x-sidebar-link route="crisis.bullying.index" :label="__('navigation.bullying_reports')" icon="M3 21v-4m0 0V5a2 2 0 012-2h6.5l1 1H21l-3 6 3 6h-8.5l-1-1H5a2 2 0 00-2 2zm9-13.5V9" active="crisis.bullying.index" />
        <x-sidebar-link route="iep.index" :label="__('navigation.inclusive_education')" icon="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" active="iep.*" />
        @endif

        @if($studentAffairsMenu)
        <x-sidebar-header :label="__('navigation.header_student')" />
        <x-sidebar-link route="parent-portal.leave-requests.index" :label="__('navigation.leave_requests_parent')" icon="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" active="parent-portal.leave-requests.*" />
        <x-sidebar-link route="uks.dashboard" :label="__('navigation.uks')" icon="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" active="uks.*" />
        <x-sidebar-link route="ekskul.manage" :label="__('navigation.ekskul')" icon="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" active="ekskul.manage" />
        <x-sidebar-link route="growth.ptc.sessions" :label="__('navigation.ptc')" icon="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" active="growth.ptc.*" />
        @if($osisMpkHref)
        {{-- MPK routes carry no role yet (unguarded debt), so this entry is gated by the role check above. --}}
        <a href="{{ $osisMpkHref }}" class="{{ $linkClass }} {{ request()->routeIs('osis.*', 'mpk.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.osis_mpk') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.osis_mpk') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.osis_mpk') }}</div>
        </a>
        @endif
        @endif

        {{-- Modul Sarpras: Admin, Waka Sarpras, Kepala Sekolah --}}
        @if($sidebarUser->hasRole('waka_sarpras') || $sidebarUser->isAdmin() || $sidebarUser->hasRole('kepala_sekolah') || $sidebarUser->hasRole('kepsek'))
        <div class="pt-4 pb-2" x-show="!sidebarCollapsed">
            <p class="px-3 text-[11px] font-semibold text-[#8E8E93] dark:text-[#6E6E73] whitespace-nowrap">{{ __('navigation.header_sarpras') }}</p>
        </div>
        <div class="pt-4 pb-2 text-center" x-show="sidebarCollapsed" style="display:none;">
            <span class="inline-block w-4 h-px bg-[#E5E5EA] dark:bg-[#2C2C2E]" title="{{ __('navigation.header_sarpras') }}" aria-hidden="true"></span>
        </div>
        @if($sidebarUser->hasRole('waka_sarpras') || $sidebarUser->isAdmin())
        @canVisit('assets.index')
        <a href="{{ route('assets.index') }}" class="{{ $linkClass }} {{ request()->routeIs('assets.index') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.inventaris_assets') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.inventaris_assets') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.inventaris_assets') }}</div>
        </a>
        @endcanVisit
        @endif
        @canVisit('assets.maintenances.index')
        <a href="{{ route('assets.maintenances.index') }}" class="{{ $linkClass }} {{ request()->routeIs('assets.maintenances.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.assets_maintenance') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path>
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.assets_maintenance') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.assets_maintenance') }}</div>
        </a>
        @endcanVisit
        @canVisit('assets.depreciation')
        <a href="{{ route('assets.depreciation') }}" class="{{ $linkClass }} {{ request()->routeIs('assets.depreciation') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.assets_depreciation') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.assets_depreciation') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.assets_depreciation') }}</div>
        </a>
        @endcanVisit
        @endif

        {{-- Keuangan: student bills, bank accounts and reconciliation, petty cash,
             vendor payments, scholarships and reports in one menu. --}}
        @php
            $financeStaff = collect(['finance.billings.index', 'treasury.accounts.index', 'finance.reports.executive', 'financial.budget.dashboard'])->contains($visible);
        @endphp
        @if($financeStaff || $visible('finance.student.index') || array_intersect($sidebarRoles, \App\Support\Access\StudentDataAccess::PARENT_ROLES) !== [])
        <x-sidebar-header :label="__('navigation.header_finance')" />
        <x-sidebar-link route="finance.student.index" :label="__('navigation.my_billings')" icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" active="finance.student.*" />
        <x-sidebar-link route="finance.billings.index" :label="__('navigation.finance_administration')" icon="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" active="finance.billings.*" />
        <x-sidebar-link route="treasury.accounts.index" :label="__('navigation.treasury_accounts')" icon="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z" active="treasury.accounts.*" />
        <x-sidebar-link route="treasury.reconciliation.index" :label="__('navigation.reconciliation')" icon="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" active="treasury.reconciliation.*" />
        <x-sidebar-link route="treasury.petty-cash.index" :label="__('navigation.petty_cash')" icon="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" active="treasury.petty-cash.*" />
        <x-sidebar-link route="treasury.vendor.index" :label="__('navigation.vendor_payments')" icon="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" active="treasury.vendor.*" />
        <x-sidebar-link route="financial.budget.dashboard" :label="__('navigation.budget')" icon="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" active="financial.budget.*" />
        <x-sidebar-link route="financial.scholarships.programs" :label="__('navigation.scholarships')" icon="M12 14l9-5-9-5-9 5 9 5zm0 0l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z" active="financial.scholarships.*" />
        <x-sidebar-link route="admin.finance.charity.index" :label="__('navigation.charity_admin')" icon="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" active="admin.finance.charity.*" />
        <x-sidebar-link route="portal.charity.portal" :label="__('navigation.charity')" icon="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z" active="portal.charity.*" />
        <x-sidebar-link route="finance.reports.executive" :label="__('navigation.finance_analysis')" icon="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" active="finance.reports.*" />
        @endif

        {{-- Modul Administrasi: Admin, Staf TU --}}
        @if($sidebarUser->hasRole('staf_tu') || $sidebarUser->isAdmin())
        <div class="pt-4 pb-2" x-show="!sidebarCollapsed">
            <p class="px-3 text-[11px] font-semibold text-[#8E8E93] dark:text-[#6E6E73] whitespace-nowrap">{{ __('navigation.header_administration') }}</p>
        </div>
        <div class="pt-4 pb-2 text-center" x-show="sidebarCollapsed" style="display:none;">
            <span class="inline-block w-4 h-px bg-[#E5E5EA] dark:bg-[#2C2C2E]" title="{{ __('navigation.header_administration') }}" aria-hidden="true"></span>
        </div>
        @if(\App\Http\Middleware\RoleMiddleware::allowsUser($sidebarUser, [...\App\Support\Access\Roles::PRINCIPAL, 'admin', 'superadmin']))
        @canVisit('analytics.index')
        <a href="{{ route('analytics.index') }}" class="{{ $linkClass }} {{ request()->routeIs('analytics.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.school_analytics') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 8v8m-4-5v5m-4-2v2m-2 4h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.school_analytics') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.school_analytics') }}</div>
        </a>
        @endcanVisit
        @endif

        <x-sidebar-link route="hrd.fingerprint-import.index" :label="__('navigation.fingerprint_import')" icon="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 008 4.07M3 15.364c.64-1.319 1-2.8 1-4.364 0-1.457.39-2.823 1.07-4" active="hrd.fingerprint-import.*" />

        @if(\App\Http\Middleware\RoleMiddleware::allowsUser($sidebarUser, ['superadmin', 'admin', 'staf_tu', ...\App\Support\Access\Roles::PRINCIPAL]))
        @canVisit('letters.index')
        <a href="{{ route('letters.index') }}" class="{{ $linkClass }} {{ request()->routeIs('letters.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.digital_letters') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 19v-8.93a2 2 0 01.89-1.664l8-5.333a2 2 0 012.22 0l8 5.333A2 2 0 0121 10.07V19M3 19a2 2 0 002 2h14a2 2 0 002-2M3 19l6.75-4.5M21 19l-6.75-4.5M3 10l6.75 4.5M21 10l-6.75 4.5m0 0l-2.25-1.5a2 2 0 00-2.22 0l-2.25 1.5"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.digital_letters') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.digital_letters') }}</div>
        </a>
        @endcanVisit
        @endif
        <x-sidebar-link route="incoming-letters.index" :label="__('navigation.incoming_letters')" icon="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" active="incoming-letters.*" />
        <x-sidebar-link route="admin.profile-change-requests.index" :label="__('navigation.admin_profile_changes')" icon="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" active="admin.profile-change-requests.*" />
        @endif

        {{-- Modul HRD: Admin, Superadmin, Kepala Sekolah --}}
        @if($sidebarUser->isAdmin() || $sidebarUser->hasRole('kepala_sekolah') || $sidebarUser->hasRole('kepsek'))
        <div class="pt-4 pb-2" x-show="!sidebarCollapsed">
            <p class="px-3 text-[11px] font-semibold text-[#8E8E93] dark:text-[#6E6E73] whitespace-nowrap">{{ __('navigation.header_staff') }}</p>
        </div>
        <div class="pt-4 pb-2 text-center" x-show="sidebarCollapsed" style="display:none;">
            <span class="inline-block w-4 h-px bg-[#E5E5EA] dark:bg-[#2C2C2E]" title="{{ __('navigation.header_staff') }}" aria-hidden="true"></span>
        </div>
        @canVisit('hrd.employees.index')
        <a href="{{ route('hrd.employees.index') }}" class="{{ $linkClass }} {{ request()->routeIs('hrd.employees.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.employee_directory') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.employee_directory') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.employee_directory') }}</div>
        </a>
        @endcanVisit
        @endif

        {{-- Modul Guru: Guru, Admin --}}
        @if(\App\Http\Middleware\RoleMiddleware::allowsUser($sidebarUser, [...\App\Support\Access\StudentDataAccess::TEACHER_ROLES, 'wali_kelas']) || $sidebarUser->isAdmin())
        <div class="pt-4 pb-2" x-show="!sidebarCollapsed">
            <p class="px-3 text-[11px] font-semibold text-[#8E8E93] dark:text-[#6E6E73] whitespace-nowrap">{{ __('navigation.header_teacher') }}</p>
        </div>
        <div class="pt-4 pb-2 text-center" x-show="sidebarCollapsed" style="display:none;">
            <span class="inline-block w-4 h-px bg-[#E5E5EA] dark:bg-[#2C2C2E]" title="{{ __('navigation.header_teacher') }}" aria-hidden="true"></span>
        </div>
        @canVisit('attendances.create')
        <a href="{{ route('attendances.create') }}" class="{{ $linkClass }} {{ request()->routeIs('attendances.create') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.student_attendance') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.student_attendance') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.student_attendance') }}</div>
        </a>
        @endcanVisit
        @canVisit('attendances.index')
        <a href="{{ route('attendances.index') }}" class="{{ $linkClass }} {{ request()->routeIs('attendances.index') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.attendance_recap') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.attendance_recap') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.attendance_recap') }}</div>
        </a>
        @endcanVisit
        <x-sidebar-link route="teacher.leave-requests.index" :label="__('navigation.leave_requests_teacher')" icon="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" active="teacher.leave-requests.*" />
        @canVisit('grades.create')
        <a href="{{ route('grades.create') }}" class="{{ $linkClass }} {{ request()->routeIs('grades.create') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.grade_input') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.grade_input') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.grade_input') }}</div>
        </a>
        @endcanVisit
        @canVisit('grades.index')
        <a href="{{ route('grades.index') }}" class="{{ $linkClass }} {{ request()->routeIs('grades.index') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.grade_recap') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.grade_recap') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.grade_recap') }}</div>
        </a>
        @endcanVisit
        @canVisit('daily-assessments.index')
        <a href="{{ route('daily-assessments.index') }}" class="{{ $linkClass }} {{ request()->routeIs('daily-assessments.*') && !request()->routeIs('daily-assessments.remedial') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.daily_assessments') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.daily_assessments') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.daily_assessments') }}</div>
        </a>
        @endcanVisit
        @canVisit('daily-assessments.remedial')
        <a href="{{ route('daily-assessments.remedial') }}" class="{{ $linkClass }} {{ request()->routeIs('daily-assessments.remedial') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.remedial_list') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.remedial_list') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.remedial_list') }}</div>
        </a>
        @endcanVisit
        @canVisit('report-cards.index')
        <a href="{{ route('report-cards.index') }}" class="{{ $linkClass }} {{ request()->routeIs('report-cards.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.ledger_report') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 19 7.5 19s3.332-.477 4.5-1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 19 16.5 19c-1.746 0-3.332-.477-4.5-1.253"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.ledger_report') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.ledger_report') }}</div>
        </a>
        @endcanVisit
        @endif

        {{-- Ekstrakurikuler --}}
        @canVisit('ekskul.index')
        <a href="{{ route('ekskul.index') }}" class="{{ $linkClass }} {{ request()->routeIs('ekskul.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.ekskul') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.ekskul') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.ekskul') }}</div>
        </a>
        @endcanVisit

        {{-- Smart Library --}}
        <div class="mt-8 mb-2 px-3" x-show="!sidebarCollapsed">
            <p class="px-2.5 text-[11px] font-semibold text-[#8E8E93] dark:text-[#6E6E73] whitespace-nowrap">{{ __('navigation.header_learning_resources') }}</p>
        </div>
        <div class="mt-8 mb-2 text-center" x-show="sidebarCollapsed" style="display:none;">
            <span class="inline-block w-4 h-px bg-[#E5E5EA] dark:bg-[#2C2C2E]" title="{{ __('navigation.header_learning_resources') }}" aria-hidden="true"></span>
        </div>
        @canVisit('library.index')
        <a href="{{ route('library.index') }}" class="{{ $linkClass }} {{ request()->routeIs('library.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.library') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5s3.332.477 4.5 1.253v13C19.832 18.477 18.246 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.library') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.library') }}</div>
        </a>
        @endcanVisit

        {{-- E-Learning Ringan --}}
        @canVisit('elearning.index')
        <a href="{{ route('elearning.index') }}" class="{{ $linkClass }} {{ request()->routeIs('elearning.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.e_learning') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 14l9-5-9-5-9 5 9 5z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 14l6.16-3.422a12.083 12.083 0 01.665 6.479A11.952 11.952 0 0012 20.055a11.952 11.952 0 00-6.824-2.998 12.078 12.078 0 01.665-6.479L12 14z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.e_learning') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.e_learning') }}</div>
        </a>
        @endcanVisit

        {{-- Ujian Online CBT --}}
        @canVisit('cbt.exams.index')
        <a href="{{ route('cbt.exams.index') }}" class="{{ $linkClass }} {{ request()->routeIs('cbt.exams.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.cbt') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.cbt') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.cbt') }}</div>
        </a>
        @endcanVisit


        {{-- Survei Digital --}}
        @canVisit('surveys.index')
        <a href="{{ route('surveys.index') }}" class="{{ $linkClass }} {{ request()->routeIs('surveys.*') ? $activeClass : $inactiveClass }}" title="{{ __('navigation.surveys') }}">
            <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
                <svg class="w-4 h-4 shrink-0 text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path>
                </svg>
                <span x-show="!sidebarCollapsed" class="whitespace-nowrap">{{ __('navigation.surveys') }}</span>
            </div>
            <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-200" style="display:none;">{{ __('navigation.surveys') }}</div>
        </a>
        @endcanVisit

    </nav>
</aside>
