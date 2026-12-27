@props(['active'])

@php
$classes = ($active ?? false)
            ? 'block w-full ps-3 pe-4 py-2 border-s-2 border-[#06684C] dark:border-[#3FB984] text-start text-sm font-medium text-[#06684C] dark:text-[#3FB984] bg-[#06684C]/6 dark:bg-[#3FB984]/10 focus:outline-none transition-colors duration-150'
            : 'block w-full ps-3 pe-4 py-2 border-s-2 border-transparent text-start text-sm font-medium text-[#646966] dark:text-[#9FA5A1] hover:text-[#141715] dark:hover:text-[#EDEDEB] hover:bg-[#F3F3EF] dark:hover:bg-[#1E2220] hover:border-[#D4D4CC] dark:hover:border-[#343A37] focus:outline-none transition-colors duration-150';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
