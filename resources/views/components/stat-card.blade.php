{{-- Dashboard Stat Card Component --}}
@props([
    'title',
    'value',
    'icon' => null,
    'color' => 'primary', // primary, success, danger, warning, info, secondary
    'trendValue' => null,
    'trendDirection' => 'up', // up, down
    'trendText' => null,
])

@php
    $colorMap = [
        'primary' => [
            'accent' => 'border-t-2 border-t-[#06684C] dark:border-t-[#56CF9E]',
            'iconBg' => 'bg-[#DCF2E9] dark:bg-[#0A3D2C]',
            'iconText' => 'text-[#06684C] dark:text-[#56CF9E]'
        ],
        'success' => [
            'accent' => 'border-t-2 border-t-[#0F6B43] dark:border-t-[#4DD096]',
            'iconBg' => 'bg-[#E3F4EC] dark:bg-[#0E3A28]',
            'iconText' => 'text-[#0F6B43] dark:text-[#4DD096]'
        ],
        'danger' => [
            'accent' => 'border-t-2 border-t-[#B81D24] dark:border-t-[#F46B6A]',
            'iconBg' => 'bg-[#FCEDEC] dark:bg-[#491518]',
            'iconText' => 'text-[#B81D24] dark:text-[#F46B6A]'
        ],
        'warning' => [
            'accent' => 'border-t-2 border-t-[#8C5D08] dark:border-t-[#E4B95E]',
            'iconBg' => 'bg-[#F8EFE0] dark:bg-[#3A2B0A]',
            'iconText' => 'text-[#8C5D08] dark:text-[#E4B95E]'
        ],
        'info' => [
            'accent' => 'border-t-2 border-t-[#1458A6] dark:border-t-[#7FB2F0]',
            'iconBg' => 'bg-[#E5F0FB] dark:bg-[#102B4A]',
            'iconText' => 'text-[#1458A6] dark:text-[#7FB2F0]'
        ],
        'secondary' => [
            'accent' => 'border-t-2 border-t-[#8E8C82] dark:border-t-[#5A635E]',
            'iconBg' => 'bg-[#EEECE5] dark:bg-[#1F2522]',
            'iconText' => 'text-[#4B524D] dark:text-[#A7B0AA]'
        ]
    ];

    $style = $colorMap[$color] ?? $colorMap['primary'];

    // Clean and parse strictly numeric/currency/percent values for Alpine.js count-up animation
    $numericValue = 0;
    $isNumericOnly = false;
    $rawValue = trim((string) $value);
    $hasPrefix = str_starts_with($rawValue, 'Rp');
    $hasPercent = str_ends_with($rawValue, '%');

    if (preg_match('/^(?:Rp\s*)?([0-9]+(?:[.,][0-9]+)*)(?:\s*%)?$/u', $rawValue, $matches)) {
        $clean = $matches[1];
        if (substr_count($clean, '.') > 1 || (substr_count($clean, '.') === 1 && strlen(substr($clean, strpos($clean, '.') + 1)) > 2)) {
            $clean = str_replace('.', '', $clean);
        }
        if (substr_count($clean, ',') > 1) {
            $clean = str_replace(',', '', $clean);
        }
        $clean = str_replace(',', '.', $clean);
        if (is_numeric($clean)) {
            $numericValue = (float) $clean;
            $isNumericOnly = true;
        }
    }
@endphp

<div class="bg-white dark:bg-[#151917] border border-[#DAD7CC] dark:border-[#2D3531] {{ $style['accent'] }} rounded-2xl p-5 card-hover">
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <h3 class="text-xs font-medium text-[#4B524D] dark:text-[#A7B0AA] truncate">
                {{ $title }}
            </h3>
            <div class="flex items-baseline flex-wrap mt-2 gap-x-2 gap-y-1">
                <span class="text-2xl md:text-[28px] font-semibold text-[#141815] dark:text-[#ECEEEB] tracking-tight tabular-nums leading-none"
                      @if($isNumericOnly)
                      x-data="{ count: 0, target: {{ $numericValue }} }"
                      x-init="
                        let duration = 650;
                        let startTimestamp = null;
                        const step = (timestamp) => {
                            if (!startTimestamp) startTimestamp = timestamp;
                            const progress = Math.min((timestamp - startTimestamp) / duration, 1);
                            count = progress * target;
                            if (progress < 1) {
                                window.requestAnimationFrame(step);
                            } else {
                                count = target;
                            }
                        };
                        window.requestAnimationFrame(step);
                      "
                      x-text="
                        let display = count;
                        @if($hasPrefix)
                            display = 'Rp ' + Math.floor(display).toLocaleString('id-ID');
                        @elseif($hasPercent)
                            display = (Number.isInteger(display) ? display : display.toFixed(1)) + '%';
                        @else
                            display = Math.floor(display).toLocaleString('id-ID');
                        @endif
                        return display;
                      "
                      @endif
                >
                    {{ $value }}
                </span>
            </div>
        </div>

        {{-- Icon --}}
        @if(isset($icon) || $slot->isNotEmpty())
            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 {{ $style['iconBg'] }} {{ $style['iconText'] }}">
                @if(isset($icon))
                    {!! $icon !!}
                @else
                    {{ $slot }}
                @endif
            </div>
        @endif
    </div>

    {{-- Trend / Subtext --}}
    @if($trendValue || $trendText)
        <div class="mt-3.5 pt-3 border-t border-[#E6E3D8] dark:border-[#242B27] flex items-center justify-between gap-2">
            @if($trendValue)
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[11px] font-medium tabular-nums {{ $trendDirection === 'up' ? 'bg-[#E3F4EC] dark:bg-[#0E3A28] text-[#0F6B43] dark:text-[#4DD096]' : 'bg-[#FCEDEC] dark:bg-[#491518] text-[#B81D24] dark:text-[#F46B6A]' }}">
                    @if($trendDirection === 'up')
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 10l7-7m0 0l7 7m-7-7v18"></path>
                        </svg>
                    @else
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 14l-7 7m0 0l-7-7m7 7V3"></path>
                        </svg>
                    @endif
                    <span>{{ $trendValue }}</span>
                </span>
            @endif
            @if($trendText)
                <span class="text-xs text-[#646D67] dark:text-[#88928B] truncate">
                    {{ $trendText }}
                </span>
            @endif
        </div>
    @endif
</div>
