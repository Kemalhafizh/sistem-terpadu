{{-- Dashboard Stat Card Component: Apple Health Inspired Quiet Metric Tile --}}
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
    $dotMap = [
        'primary' => 'bg-[#006B4F] dark:bg-[#30D18D]',
        'success' => 'bg-[#1E7E34] dark:bg-[#32D74B]',
        'danger' => 'bg-[#D70015] dark:bg-[#FF6961]',
        'warning' => 'bg-[#9A5B00] dark:bg-[#FFB340]',
        'info' => 'bg-[#0066D6] dark:bg-[#409CFF]',
        'secondary' => 'bg-[#8E8E93] dark:bg-[#636366]',
    ];

    $dotClass = $dotMap[$color] ?? $dotMap['primary'];

    // Clean and parse strictly numeric/currency/percent values for subtle count-up animation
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

<div class="sula-card p-5">
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-2 h-2 rounded-full shrink-0 {{ $dotClass }}" aria-hidden="true"></span>
            <h3 class="text-[12.5px] font-medium text-[#5C5C62] dark:text-[#98989F] truncate">
                {{ $title }}
            </h3>
        </div>

        @if(isset($icon) || $slot->isNotEmpty())
            <div class="w-4 h-4 flex items-center justify-center shrink-0 text-[#8E8E93] dark:text-[#636366]">
                @if(isset($icon))
                    {!! $icon !!}
                @else
                    {{ $slot }}
                @endif
            </div>
        @endif
    </div>

    <div class="mt-3.5 flex items-baseline flex-wrap gap-x-2 gap-y-1">
        <span class="text-[28px] font-semibold text-[#0B0B0F] dark:text-white tracking-[-0.02em] tabular-nums leading-none"
              @if($isNumericOnly)
              x-data="{ count: 0, target: {{ $numericValue }} }"
              x-init="
                let duration = 450;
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

    @if($trendValue || $trendText)
        <div class="mt-3 flex items-center gap-2 text-xs">
            @if($trendValue)
                <span class="font-mono-tabular font-semibold {{ $trendDirection === 'up' ? 'text-[#1E7E34] dark:text-[#32D74B]' : 'text-[#D70015] dark:text-[#FF6961]' }}">
                    <bdi dir="ltr">{{ $trendValue }}</bdi>
                </span>
            @endif
            @if($trendText)
                <span class="text-[#8E8E93] dark:text-[#8E8E93] truncate">
                    {{ $trendText }}
                </span>
            @endif
        </div>
    @endif
</div>
