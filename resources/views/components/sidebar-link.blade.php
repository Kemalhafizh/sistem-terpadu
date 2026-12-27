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
<a href="{{ $href ?? route($route) }}" class="block px-3 py-2 rounded-lg text-[13px] font-medium transition-colors relative group sidebar-item {{ $isActive ? 'bg-[#172B23] dark:bg-[#14231C] text-white font-semibold border-s-2 border-s-[#C89328]' : 'text-[#CFE0D7] hover:bg-[#172B23]/70 hover:text-white' }}" title="{{ $label }}">
    <div class="flex items-center" :class="sidebarCollapsed ? 'justify-center' : ''">
        <svg class="w-[18px] h-[18px] shrink-0 {{ $isActive ? 'text-[#56CF9E]' : 'text-[#9BB3A8] group-hover:text-[#E6EEE9]' }}" :class="!sidebarCollapsed ? 'me-3' : ''" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $icon }}"></path></svg>
        <span x-show="!sidebarCollapsed" class="whitespace-nowrap truncate">{{ $label }}</span>
    </div>
    <div x-show="sidebarCollapsed" class="absolute start-14 top-1/2 -translate-y-1/2 ms-2 px-2.5 py-1 bg-[#141815] border border-[#243D33] text-white text-xs rounded-md opacity-0 group-hover:opacity-100 pointer-events-none z-50 whitespace-nowrap transition-opacity duration-150" style="display:none;">{{ $label }}</div>
</a>
@endif
