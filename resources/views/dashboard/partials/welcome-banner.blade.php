<div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-5 border-b border-[#E5E5DF] dark:border-[#272B29]">
    <div class="space-y-1 max-w-2xl">
        <p class="font-mono-tabular text-xs text-[#6D7470] dark:text-[#787E7A]">
            {{ now()->translatedFormat('l, d F Y') }} &middot; {{ school_short_name() }}
        </p>
        <h3 class="text-xl sm:text-2xl font-medium text-[#141715] dark:text-[#EDEDEB] leading-snug tracking-tight">
            {{ Auth::user()->name }}
        </h3>
        <p class="text-sm text-[#4C524E] dark:text-[#A1A6A3] leading-relaxed">
            @switch(Auth::user()->role)
                @case('kepala_sekolah')
                    {{ __('dashboard.welcome_desc_kepala_sekolah', school_placeholders()) }}
                    @break
                @case('waka_kurikulum')
                    {{ __('dashboard.welcome_desc_waka_kurikulum') }}
                    @break
                @case('waka_kesiswaan')
                    {{ __('dashboard.welcome_desc_waka_kesiswaan') }}
                    @break
                @default
                    {{ __('dashboard.welcome_desc_default', school_placeholders()) }}
            @endswitch
        </p>
    </div>
    <div class="flex items-center gap-2 text-xs text-[#6D7470] dark:text-[#787E7A] shrink-0">
        <span class="w-1.5 h-1.5 rounded-full bg-[#06684C] dark:bg-[#3FB984]"></span>
        <span>{{ __('dashboard.system_info') }}</span>
    </div>
</div>
