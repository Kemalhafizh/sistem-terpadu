{{-- Empty State Component --}}
@props([
    'icon' => 'box', // box, search, task, document, calendar, lock
    'message' => 'Belum ada data',
    'submessage' => 'Coba sesuaikan filter Anda atau tambahkan item baru.',
    'actionUrl' => null,
    'actionText' => null,
    'actionType' => 'primary', // primary, secondary, outline
])

<div class="flex flex-col items-center justify-center text-center p-8 md:p-12">
    {{-- Icon Wrapper --}}
    <div class="w-14 h-14 bg-[#F6F5F0] dark:bg-[#1A1F1D] text-[#4B524D] dark:text-[#A7B0AA] rounded-2xl flex items-center justify-center mb-4 border border-[#DAD7CC] dark:border-[#2D3531]">
        @if($icon === 'search')
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
        @elseif($icon === 'task')
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
            </svg>
        @elseif($icon === 'document')
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
        @elseif($icon === 'calendar')
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
        @elseif($icon === 'lock')
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
            </svg>
        @else {{-- box --}}
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
            </svg>
        @endif
    </div>

    {{-- Message & Submessage --}}
    <h3 class="text-base font-semibold text-[#141815] dark:text-[#ECEEEB] mb-1">
        {{ $message }}
    </h3>

    @if($submessage)
        <p class="text-sm text-[#4B524D] dark:text-[#A7B0AA] max-w-sm mb-5 leading-relaxed">
            {{ $submessage }}
        </p>
    @endif

    {{-- CTA Button --}}
    @if($actionUrl && $actionText)
        @if($actionType === 'primary')
            <a href="{{ $actionUrl }}"
               class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 bg-[#06684C] hover:bg-[#044432] dark:bg-[#56CF9E] dark:hover:bg-[#72DAB0] dark:text-[#023424] rounded-xl font-semibold text-sm text-white transition-colors btn-click">
                {{ $actionText }}
            </a>
        @elseif($actionType === 'secondary')
            <a href="{{ $actionUrl }}"
               class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 bg-[#141815] dark:bg-[#1F2522] hover:bg-[#232A25] rounded-xl font-semibold text-sm text-white transition-colors btn-click">
                {{ $actionText }}
            </a>
        @else {{-- outline --}}
            <a href="{{ $actionUrl }}"
               class="inline-flex items-center justify-center min-h-[40px] px-4 py-2 border border-[#DAD7CC] dark:border-[#2D3531] rounded-xl font-medium text-sm text-[#141815] dark:text-[#ECEEEB] bg-white dark:bg-[#1A1F1D] hover:bg-[#F6F5F0] dark:hover:bg-[#1F2522] transition-colors btn-click">
                {{ $actionText }}
            </a>
        @endif
    @endif
</div>
