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
<a href="{{ $href ?? route($route) }}" class="block px-2.5 py-2 rounded-lg text-[13px] transition-colors relative group sidebar-item {{ $isActive ? 'bg-[#1C211F] text-white font-medium shadow-[inset_0_1px_0_rgba(255,255,255,0.06)]' : 'text-[#A7AEA9] font-normal hover:bg-[#191D1B] hover:text-[#ECEEEB]' }}" title="{{ $label }}">
    <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
        <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-[#3FB984]' : 'text-[#7C837F] group-hover:text-[#D5DAD7]' }}" :class="!sidebarCollapsed ? 'me-2.5' : ''" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"></path></svg>
        <span x-show="!sidebarCollapsed" class="whitespace-nowrap truncate">{{ $label }}</span>
    </div>
    <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2.5 py-1 bg-[#161817] border border-[#272B29] text-white text-xs rounded-md opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-150" style="display:none;">{{ $label }}</div>
</a>
@endif
