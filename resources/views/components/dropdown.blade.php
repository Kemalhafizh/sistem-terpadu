@props(['align' => 'right', 'width' => '48', 'contentClasses' => 'p-1.5 bg-white dark:bg-[#1C1C1E]'])

@php
$alignmentClasses = match ($align) {
    'left' => 'ltr:origin-top-left rtl:origin-top-right start-0',
    'top' => 'origin-top',
    default => 'ltr:origin-top-right rtl:origin-top-left end-0',
};

$width = match ($width) {
    '48' => 'w-48',
    default => $width,
};
@endphp

<div class="relative" x-data="{ open: false }" @click.outside="open = false" @close.stop="open = false">
    <div @click="open = ! open">
        {{ $trigger }}
    </div>

    <div x-show="open"
            x-transition:enter="transition ease-[cubic-bezier(0.32,0.72,0,1)] duration-200"
            x-transition:enter-start="opacity-0 scale-[0.96] -translate-y-1"
            x-transition:enter-end="opacity-100 scale-100 translate-y-0"
            x-transition:leave="transition ease-[cubic-bezier(0.32,0.72,0,1)] duration-150"
            x-transition:leave-start="opacity-100 scale-100 translate-y-0"
            x-transition:leave-end="opacity-0 scale-[0.96] -translate-y-1"
            class="absolute z-50 mt-2 {{ $width }} rounded-2xl shadow-[0_12px_32px_rgba(0,0,0,0.1)] dark:shadow-[0_12px_36px_rgba(0,0,0,0.45)] {{ $alignmentClasses }}"
            style="display: none;"
            @click="open = false">
        <div class="rounded-2xl border border-black/[0.07] dark:border-white/[0.1] overflow-hidden {{ $contentClasses }}">
            {{ $content }}
        </div>
    </div>
</div>
