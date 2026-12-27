@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-[#06684C] dark:border-[#3FB984] text-sm font-medium leading-5 text-[#141715] dark:text-[#EDEDEB] focus:outline-none transition-colors duration-150'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-sm font-medium leading-5 text-[#646966] dark:text-[#9FA5A1] hover:text-[#141715] dark:hover:text-[#EDEDEB] hover:border-[#D4D4CC] dark:hover:border-[#343A37] focus:outline-none transition-colors duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
