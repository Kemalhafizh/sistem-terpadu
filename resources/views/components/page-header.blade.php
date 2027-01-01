{{-- Page Header Component --}}
@props([
    'title' => null,
    'subtitle' => null,
    'breadcrumbs' => null,
])

<div class="mb-6 flex flex-col md:flex-row md:items-end md:justify-between gap-4 border-b border-black/[0.07] dark:border-white/[0.08] pb-5">
    <div>
        {{-- Breadcrumbs --}}
        @if($breadcrumbs)
            <div class="mb-2">
                <x-breadcrumb :items="$breadcrumbs" />
            </div>
        @endif

        {{-- Title & Subtitle --}}
        <h1 class="text-[24px] md:text-[28px] font-semibold text-[#0B0B0F] dark:text-white tracking-[-0.02em] leading-tight">
            @if($title)
                {{ $title }}
            @else
                {{ $slot }}
            @endif
        </h1>

        @if($subtitle)
            <p class="mt-1 text-sm text-[#5C5C62] dark:text-[#98989F] leading-relaxed">
                {{ $subtitle }}
            </p>
        @endif
    </div>

    {{-- Actions Slot --}}
    @if(isset($actions))
        <div class="flex flex-wrap items-center gap-2.5 shrink-0 self-start md:self-center">
            {{ $actions }}
        </div>
    @endif
</div>
