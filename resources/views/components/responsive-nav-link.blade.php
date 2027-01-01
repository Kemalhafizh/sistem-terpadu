@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 rounded-xl text-start text-sm font-semibold text-[#006B4F] dark:text-[#30D18D] bg-[#006B4F]/10 dark:bg-[#30D18D]/15 focus:outline-none transition-colors duration-150'
            : 'block w-full ps-3 pe-4 py-2 rounded-xl text-start text-sm font-medium text-[#5C5C62] dark:text-[#98989F] hover:text-[#0B0B0F] dark:hover:text-white hover:bg-black/[0.04] dark:hover:bg-white/[0.06] focus:outline-none transition-colors duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
