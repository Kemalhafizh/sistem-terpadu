@props(['title' => null])
<div {{ $attributes->class(['sula-card p-6']) }}>
    @if ($title)
        <h2 class="text-[15px] font-semibold text-[#0B0B0F] dark:text-white mb-4 tracking-tight">{{ $title }}</h2>
    @endif
    {{ $slot }}
</div>
