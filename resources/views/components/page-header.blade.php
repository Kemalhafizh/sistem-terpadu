{{-- Page Header Component --}}
@props([
    'title' => null,
    'subtitle' => null,
    'breadcrumbs' => null,
])

<div class="mb-6 flex flex-col md:flex-row md:items-center md:justify-between gap-4 border-b border-[#DAD7CC] dark:border-[#2D3531] pb-5">
    <div>
        {{-- Breadcrumbs --}}
        @if($breadcrumbs)
            <div class="mb-2">
                <x-breadcrumb :items="$breadcrumbs" />
            </div>
        @endif

        {{-- Title & Subtitle --}}
        <h1 class="text-xl md:text-2xl font-semibold text-[#141815] dark:text-[#ECEEEB] tracking-tight">
            @if($title)
                {{ $title }}
            @else
                {{ $slot }}
            @endif
        </h1>

        @if($subtitle)
            <p class="mt-1 text-sm text-[#4B524D] dark:text-[#A7B0AA] leading-relaxed">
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
