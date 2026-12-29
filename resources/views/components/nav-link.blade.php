@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-[#006B4F] dark:border-[#30D18D] text-sm font-semibold leading-5 text-[#0B0B0F] dark:text-white focus:outline-none transition-colors duration-150'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-[#5C5C62] dark:text-[#98989F] hover:text-[#0B0B0F] dark:hover:text-white hover:border-black/[0.15] dark:hover:border-white/[0.2] focus:outline-none transition-colors duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
