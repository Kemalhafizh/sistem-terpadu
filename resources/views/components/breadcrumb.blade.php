{{-- Breadcrumb Navigation Component --}}
{{-- Usage: <x-breadcrumb :items="[['label' => 'Dashboard', 'url' => route('dashboard')], ['label' => 'Finance']]" /> --}}
@props(['items' => []])

@if(count($items) > 0)
<nav aria-label="Breadcrumb" class="flex items-center text-[13px]">
    <ol class="flex items-center space-x-1.5 flex-wrap">
        {{-- Home icon --}}
        <li class="flex items-center">
            <a href="{{ route('dashboard') }}"
               class="text-[#8E8E93] hover:text-[#006B4F] dark:text-[#6E6E73] dark:hover:text-[#30D18D] transition-colors"
               aria-label="Dashboard">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"></path>
                </svg>
            </a>
        </li>

        @foreach($items as $index => $item)
            {{-- Separator --}}
            <li class="flex items-center" aria-hidden="true">
                <svg class="w-3.5 h-3.5 text-[#C7C7CC] dark:text-[#48484A] rtl:rotate-180" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"></path>
                </svg>
            </li>

            {{-- Breadcrumb item --}}
            <li class="flex items-center">
                @if(isset($item['url']) && !$loop->last)
                    <a href="{{ $item['url'] }}"
                       class="font-medium text-[#5C5C62] hover:text-[#006B4F] dark:text-[#98989F] dark:hover:text-[#30D18D] transition-colors truncate max-w-[200px]">
                        {{ $item['label'] }}
                    </a>
                @else
                    <span class="font-semibold text-[#0B0B0F] dark:text-white truncate max-w-[250px]"
                          aria-current="page">
                        {{ $item['label'] }}
                    </span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
@endif
