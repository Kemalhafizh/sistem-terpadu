@php
    // Normalisasi $spmb_stats secara defensif untuk mencegah TypeError atau Cannot use object of type __PHP_Incomplete_Class as array
    if (isset($spmb_stats)) {
        if (is_object($spmb_stats) && get_class($spmb_stats) === '__PHP_Incomplete_Class') {
            $spmb_stats = [];
        } elseif ($spmb_stats instanceof \Illuminate\Support\Collection) {
            $spmb_stats = $spmb_stats->toArray();
        } elseif (!is_array($spmb_stats)) {
            $spmb_stats = [];
        }

        $spmb_stats = array_map(function($val) {
            return is_numeric($val) ? (int)$val : 0;
        }, (array) $spmb_stats);
    } else {
        $spmb_stats = [];
    }
@endphp
<div class="space-y-6 mt-6">
    <div class="flex items-center justify-between gap-4">
        <h3 class="text-[16px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight">
            {{ __('dashboard.spmb_command_center') }}
        </h3>
        @canVisit('spmb.admin.index')
        <a href="{{ route('spmb.admin.index') }}" class="text-xs font-semibold text-[#006B4F] dark:text-[#30D18D] hover:underline">{{ __('dashboard.manage_registration_complete') }}</a>
        @endcanVisit
    </div>

    <!-- Inset Grouped Metric Strip -->
    <div class="sula-card overflow-hidden">
        <div class="grid grid-cols-2 xl:grid-cols-4 divide-y xl:divide-y-0 divide-x rtl:divide-x-reverse divide-black/[0.06] dark:divide-white/[0.08]">
            <div class="p-5">
                <p class="text-xs font-medium text-[#5C5C62] dark:text-[#98989F] mb-2.5">{{ __('dashboard.total_registrants') }}</p>
                <p class="font-mono-tabular text-[28px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight leading-none">
                    {{ array_sum($spmb_stats) }}
                </p>
            </div>

            <div class="p-5">
                <div class="flex items-center gap-2 mb-2.5">
                    <span class="w-2 h-2 rounded-full bg-[#9A5B00] dark:bg-[#FFB340]" aria-hidden="true"></span>
                    <p class="text-xs font-medium text-[#5C5C62] dark:text-[#98989F]">{{ __('dashboard.waiting_verification') }}</p>
                </div>
                <p class="font-mono-tabular text-[28px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight leading-none">{{ $spmb_stats['pending'] ?? 0 }}</p>
            </div>

            <div class="p-5">
                <div class="flex items-center gap-2 mb-2.5">
                    <span class="w-2 h-2 rounded-full bg-[#1E7E34] dark:bg-[#32D74B]" aria-hidden="true"></span>
                    <p class="text-xs font-medium text-[#5C5C62] dark:text-[#98989F]">{{ __('dashboard.accepted_new_student') }}</p>
                </div>
                <p class="font-mono-tabular text-[28px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight leading-none">{{ $spmb_stats['accepted'] ?? 0 }}</p>
            </div>

            <div class="p-5">
                <div class="flex items-center gap-2 mb-2.5">
                    <span class="w-2 h-2 rounded-full bg-[#D70015] dark:bg-[#FF6961]" aria-hidden="true"></span>
                    <p class="text-xs font-medium text-[#5C5C62] dark:text-[#98989F]">{{ __('dashboard.rejected_failed') }}</p>
                </div>
                <p class="font-mono-tabular text-[28px] font-semibold text-[#0B0B0F] dark:text-white tracking-tight leading-none">{{ $spmb_stats['rejected'] ?? 0 }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Main Trend Chart (2/3 width) -->
        <div class="xl:col-span-2 sula-card p-6">
            <h4 class="text-sm font-semibold text-[#0B0B0F] dark:text-white mb-5">{{ __('dashboard.registration_trend_7_days') }}</h4>
            <div class="h-64">
                <canvas id="spmbTrendChart"
                        data-series="{{ json_encode(isset($spmb_trend) ? $spmb_trend->pluck('total')->toArray() : []) }}"
                        data-series-name="{{ __('dashboard.new_applicants') }}"
                        data-has-data="{{ isset($spmb_trend) ? 'true' : 'false' }}">
                </canvas>
            </div>
        </div>

        <!-- Recent Activity List (1/3 width) -->
        <div class="sula-card p-6">
            <h4 class="text-sm font-semibold text-[#0B0B0F] dark:text-white mb-5">{{ __('dashboard.recent_activity') }}</h4>
            <div class="divide-y divide-black/[0.05] dark:divide-white/[0.07]">
                @forelse($recent_registrations ?? [] as $reg)
                    <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-full bg-[#F2F2F7] dark:bg-[#2C2C2E] flex items-center justify-center font-semibold text-xs text-[#3A3A3C] dark:text-[#D1D1D6] shrink-0">
                                {{ substr($reg->full_name, 0, 1) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-semibold text-[#0B0B0F] dark:text-white truncate">{{ $reg->full_name }}</p>
                                <p class="text-[11px] text-[#8E8E93]">{{ $reg->created_at?->diffForHumans() }}</p>
                            </div>
                        </div>
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold shrink-0 {{ $reg->status == 'pending' ? 'bg-[#FDF3DF] text-[#9A5B00] dark:bg-[#3B2606] dark:text-[#FFB340]' : ($reg->status == 'accepted' ? 'bg-[#E6F5EA] text-[#1E7E34] dark:bg-[#0F3319] dark:text-[#32D74B]' : 'bg-[#EFEFF4] text-[#5C5C62] dark:bg-[#2C2C2E] dark:text-[#AEAEB2]') }}">
                            {{ $reg->status }}
                        </span>
                    </div>
                @empty
                    <p class="text-center py-8 text-xs text-[#8E8E93]">@lang('dashboard.no_activities')</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
