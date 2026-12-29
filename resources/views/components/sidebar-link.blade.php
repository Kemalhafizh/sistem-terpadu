{{--
    One sidebar entry, shown only to users the route itself admits (RouteAccess,
    the same rule as @canVisit). `active` takes the route-name patterns that
    highlight it; `href` overrides the link when the entry picks its page;
    `show` adds a check the controller makes itself (a policy), so the menu
    never offers a page that answers 403.
--}}
@props(['route', 'label', 'icon', 'active' => null, 'href' => null, 'show' => true])
@if($show && \App\Support\Access\RouteAccess::allowsRoute(auth()->user(), $route))
@php($isActive = request()->routeIs(...(array) ($active ?? $route)))
<a href="{{ $href ?? route($route) }}" class="block px-2.5 py-2 rounded-[11px] text-[13px] transition-colors relative group sidebar-item {{ $isActive ? 'bg-[#006B4F]/10 dark:bg-[#30D18D]/15 text-[#006B4F] dark:text-[#30D18D] font-semibold' : 'text-[#48484A] dark:text-[#AEAEB2] font-medium hover:bg-black/[0.04] dark:hover:bg-white/[0.06] hover:text-[#0B0B0F] dark:hover:text-white' }}" title="{{ $label }}">
    <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
        <svg class="w-4 h-4 shrink-0 transition-colors {{ $isActive ? 'text-[#006B4F] dark:text-[#30D18D]' : 'text-[#006B4F]/70 dark:text-[#30D18D]/70 group-hover:text-[#006B4F] dark:group-hover:text-[#30D18D]' }}" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"></path></svg>
        <span x-show="!sidebarCollapsed" class="whitespace-nowrap truncate">{{ $label }}</span>
    </div>
    <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2.5 py-1 bg-[#1C1C1E] dark:bg-[#2C2C2E] border border-white/10 text-white text-xs rounded-lg shadow-sm opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-150" style="display:none;">{{ $label }}</div>
</a>
@endif
