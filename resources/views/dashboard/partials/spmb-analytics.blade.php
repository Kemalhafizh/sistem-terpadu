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
        <h3 class="text-base font-medium text-[#141715] dark:text-[#EDEDEB]">
            {{ __('dashboard.spmb_command_center') }}
        </h3>
        @canVisit('spmb.admin.index')
        <a href="{{ route('spmb.admin.index') }}" class="text-xs font-medium text-[#06684C] dark:text-[#3FB984] hover:underline">{{ __('dashboard.manage_registration_complete') }}</a>
        @endcanVisit
    </div>

    <!-- Quiet Hairline Metric Strip -->
    <div class="bg-white dark:bg-[#161817] border border-[#E5E5DF] dark:border-[#272B29] rounded-xl overflow-hidden">
        <div class="grid grid-cols-2 xl:grid-cols-4 divide-y xl:divide-y-0 divide-x rtl:divide-x-reverse divide-[#E5E5DF] dark:divide-[#272B29]">
            <div class="p-5">
                <p class="text-xs text-[#4C524E] dark:text-[#A1A6A3] mb-2">{{ __('dashboard.total_registrants') }}</p>
                <p class="font-mono-tabular text-[28px] font-medium text-[#141715] dark:text-[#EDEDEB] leading-none">
                    {{ array_sum($spmb_stats) }}
                </p>
            </div>

            <div class="p-5">
                <div class="flex items-center gap-2 mb-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#8C5D08] dark:bg-[#D9AE57]" aria-hidden="true"></span>
                    <p class="text-xs text-[#4C524E] dark:text-[#A1A6A3]">{{ __('dashboard.waiting_verification') }}</p>
                </div>
                <p class="font-mono-tabular text-[28px] font-medium text-[#141715] dark:text-[#EDEDEB] leading-none">{{ $spmb_stats['pending'] ?? 0 }}</p>
            </div>

            <div class="p-5">
                <div class="flex items-center gap-2 mb-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#0F6B43] dark:bg-[#4CC38A]" aria-hidden="true"></span>
                    <p class="text-xs text-[#4C524E] dark:text-[#A1A6A3]">{{ __('dashboard.accepted_new_student') }}</p>
                </div>
                <p class="font-mono-tabular text-[28px] font-medium text-[#141715] dark:text-[#EDEDEB] leading-none">{{ $spmb_stats['accepted'] ?? 0 }}</p>
            </div>

            <div class="p-5">
                <div class="flex items-center gap-2 mb-2">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#B81D24] dark:bg-[#E5484D]" aria-hidden="true"></span>
                    <p class="text-xs text-[#4C524E] dark:text-[#A1A6A3]">{{ __('dashboard.rejected_failed') }}</p>
                </div>
                <p class="font-mono-tabular text-[28px] font-medium text-[#141715] dark:text-[#EDEDEB] leading-none">{{ $spmb_stats['rejected'] ?? 0 }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
        <!-- Main Trend Chart (2/3 width) -->
        <div class="xl:col-span-2 bg-white dark:bg-[#161817] rounded-xl p-6 border border-[#E5E5DF] dark:border-[#272B29]">
            <h4 class="text-sm font-medium text-[#141715] dark:text-[#EDEDEB] mb-5">{{ __('dashboard.registration_trend_7_days') }}</h4>
            <div class="h-64">
                <canvas id="spmbTrendChart"
                        data-series="{{ json_encode(isset($spmb_trend) ? $spmb_trend->pluck('total')->toArray() : []) }}"
                        data-series-name="{{ __('dashboard.new_applicants') }}"
                        data-has-data="{{ isset($spmb_trend) ? 'true' : 'false' }}">
                </canvas>
            </div>
        </div>

        <!-- Recent Activity List (1/3 width) -->
        <div class="bg-white dark:bg-[#161817] rounded-xl p-6 border border-[#E5E5DF] dark:border-[#272B29]">
            <h4 class="text-sm font-medium text-[#141715] dark:text-[#EDEDEB] mb-5">{{ __('dashboard.recent_activity') }}</h4>
            <div class="divide-y divide-[#EEEDE7] dark:divide-[#1F2321]">
                @forelse($recent_registrations ?? [] as $reg)
                    <div class="py-3 first:pt-0 last:pb-0 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-full bg-[#F2F2EE] dark:bg-[#1C1F1D] border border-[#E5E5DF] dark:border-[#272B29] flex items-center justify-center font-medium text-xs text-[#4C524E] dark:text-[#A1A6A3] shrink-0">
                                {{ substr($reg->full_name, 0, 1) }}
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-medium text-[#141715] dark:text-[#EDEDEB] truncate">{{ $reg->full_name }}</p>
                                <p class="text-[11px] text-[#6D7470] dark:text-[#787E7A]">{{ $reg->created_at?->diffForHumans() }}</p>
                            </div>
                        </div>
                        <span class="px-2 py-0.5 rounded-md text-[11px] font-medium shrink-0 {{ $reg->status == 'pending' ? 'bg-[#FAF3E3] text-[#8C5D08] dark:bg-[#2E230D] dark:text-[#D9AE57]' : ($reg->status == 'accepted' ? 'bg-[#E6F4EE] text-[#044432] dark:bg-[#0C2E22] dark:text-[#4CC38A]' : 'bg-[#F2F2EE] text-[#4C524E] dark:bg-[#1C1F1D] dark:text-[#A1A6A3]') }}">
                            {{ $reg->status }}
                        </span>
                    </div>
                @empty
                    <p class="text-center py-8 text-xs text-[#6D7470] dark:text-[#787E7A]">@lang('dashboard.no_activities')</p>
                @endforelse
            </div>
        </div>
    </div>
</div>
