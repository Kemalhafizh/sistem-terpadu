{{-- School identity and appearance share one menu with two tabs (Cupertino Segmented Control). --}}
<nav class="inline-flex p-1 rounded-[12px] bg-[#E5E5EA] dark:bg-[#242426] mb-6" aria-label="{{ __('navigation.school_settings') }}">
    @foreach (['admin.school.branding.index' => __('navigation.school_identity'), 'admin.appearance.index' => __('navigation.school_appearance')] as $tabRoute => $tabLabel)
        <a href="{{ route($tabRoute) }}"
           class="px-4 py-1.5 rounded-[9px] text-sm font-medium transition-all {{ request()->routeIs($tabRoute) ? 'bg-white dark:bg-[#3A3A3C] text-[#0B0B0F] dark:text-white font-semibold shadow-[0_1px_3px_rgba(0,0,0,0.08)]' : 'text-[#5C5C62] dark:text-[#98989F] hover:text-[#0B0B0F] dark:hover:text-white' }}"
           @if(request()->routeIs($tabRoute)) aria-current="page" @endif>{{ $tabLabel }}</a>
    @endforeach
</nav>
