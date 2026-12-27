@props(['title' => null])
<div {{ $attributes->class(['bg-white dark:bg-[#191C1A] rounded-xl border border-[#E5E5DF] dark:border-[#272B29] p-6']) }}>
    @if ($title)
        <h2 class="text-sm font-semibold text-[#141715] dark:text-[#EDEDEB] mb-4">{{ $title }}</h2>
    @endif
    {{ $slot }}
</div>
