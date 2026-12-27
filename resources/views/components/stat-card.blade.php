{{-- Dashboard Stat Card Component: Quiet Numbers-First Utility --}}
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
        'primary' => 'bg-[#06684C] dark:bg-[#3FB984]',
        'success' => 'bg-[#16804A] dark:bg-[#4CC38A]',
        'danger' => 'bg-[#C62828] dark:bg-[#E5484D]',
        'warning' => 'bg-[#8C5D08] dark:bg-[#D9AE57]',
        'info' => 'bg-[#1458A6] dark:bg-[#7FB2F0]',
        'secondary' => 'bg-[#6D7470] dark:bg-[#787E7A]',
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

<div class="bg-white dark:bg-[#161817] border border-[#E5E5DF] dark:border-[#272B29] rounded-xl p-5 transition-colors hover:border-[#D4D4CC] dark:hover:border-[#343A37]">
    <div class="flex items-center justify-between gap-2">
        <div class="flex items-center gap-2 min-w-0">
            <span class="w-1.5 h-1.5 rounded-full shrink-0 {{ $dotClass }}" aria-hidden="true"></span>
            <h3 class="text-xs font-normal text-[#4C524E] dark:text-[#A1A6A3] truncate">
                {{ $title }}
            </h3>
        </div>

        @if(isset($icon) || $slot->isNotEmpty())
            <div class="w-4 h-4 flex items-center justify-center shrink-0 text-[#6D7470] dark:text-[#787E7A]">
                @if(isset($icon))
                    {!! $icon !!}
                @else
                    {{ $slot }}
                @endif
            </div>
        @endif
    </div>

    <div class="mt-3 flex items-baseline flex-wrap gap-x-2 gap-y-1">
        <span class="text-[28px] font-medium text-[#141715] dark:text-[#EDEDEB] tracking-tight tabular-nums leading-none"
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
                <span class="font-mono-tabular font-medium {{ $trendDirection === 'up' ? 'text-[#0F6B43] dark:text-[#4CC38A]' : 'text-[#B81D24] dark:text-[#E5484D]' }}">
                    <bdi dir="ltr">{{ $trendValue }}</bdi>
                </span>
            @endif
            @if($trendText)
                <span class="text-[#6D7470] dark:text-[#787E7A] truncate">
                    {{ $trendText }}
                </span>
            @endif
        </div>
    @endif
</div>
