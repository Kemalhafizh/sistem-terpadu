<div class="bg-[#0F1D18] dark:bg-[#12201B] border border-[#243D33] border-t-2 border-t-[#C89328] rounded-2xl p-5 sm:p-7 text-white relative overflow-hidden">
    <div class="relative z-10 flex flex-col md:flex-row md:items-end md:justify-between gap-4">
        <div class="space-y-2 max-w-2xl">
            <div class="inline-flex items-center gap-2 px-2.5 py-1 bg-[#172B23] border border-[#243D33] rounded-full text-xs font-medium text-[#E4B95E]">
                <span class="w-1.5 h-1.5 rounded-full bg-[#56CF9E]"></span>
                <span>{{ __('dashboard.system_info') }} &bull; {{ now()->format('d F Y') }}</span>
            </div>
            <h3 class="text-xl sm:text-2xl font-semibold text-white leading-snug tracking-tight">
                {{ __('dashboard.welcome') }}, {{ Auth::user()->name }}
            </h3>
            <p class="text-sm text-[#DCE6E0] leading-relaxed">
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
        <div class="hidden sm:flex flex-col items-end text-end shrink-0 text-xs text-[#9BB3A8]">
            <span class="font-medium text-white">{{ school_short_name() }}</span>
            <span class="mt-0.5 tabular-nums">{{ now()->translatedFormat('l') }}</span>
        </div>
    </div>
</div>
