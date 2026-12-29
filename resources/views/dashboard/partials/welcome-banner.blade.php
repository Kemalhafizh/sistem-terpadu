<div class="flex flex-col md:flex-row md:items-end justify-between gap-4 pb-5 border-b border-black/[0.07] dark:border-white/[0.08]">
    <div class="space-y-1 max-w-2xl">
        <p class="font-mono-tabular text-xs text-[#636366] dark:text-[#8E8E93]">
            {{ now()->translatedFormat('l, d F Y') }} &middot; {{ school_short_name() }}
        </p>
        <h3 class="text-[24px] sm:text-[28px] font-semibold text-[#0B0B0F] dark:text-white leading-tight tracking-[-0.02em]">
            {{ Auth::user()->name }}
        </h3>
        <p class="text-sm text-[#5C5C62] dark:text-[#98989F] leading-relaxed">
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
    <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white dark:bg-[#1C1C1E] border border-black/[0.06] dark:border-white/[0.08] text-xs font-medium text-[#5C5C62] dark:text-[#98989F] shrink-0">
        <span class="w-2 h-2 rounded-full bg-[#006B4F] dark:bg-[#30D18D]"></span>
        <span>{{ __('dashboard.system_info') }}</span>
    </div>
</div>
