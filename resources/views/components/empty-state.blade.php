{{-- Empty State Component (SwiftUI ContentUnavailableView inspired) --}}
@props([
    'icon' => 'box', // box, search, task, document, calendar, lock
    'message' => 'Belum ada data',
    'submessage' => 'Coba sesuaikan filter Anda atau tambahkan item baru.',
    'actionUrl' => null,
    'actionText' => null,
    'actionType' => 'primary', // primary, secondary, outline
])

<div class="flex flex-col items-center justify-center text-center p-10 md:p-14">
    {{-- Icon Wrapper --}}
    <div class="w-14 h-14 bg-[#F2F2F7] dark:bg-[#2C2C2E] text-[#5C5C62] dark:text-[#98989F] rounded-2xl flex items-center justify-center mb-4">
        @if($icon === 'search')
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
            </svg>
        @elseif($icon === 'task')
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"></path>
            </svg>
        @elseif($icon === 'document')
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
            </svg>
        @elseif($icon === 'calendar')
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
            </svg>
        @elseif($icon === 'lock')
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
            </svg>
        @else {{-- box --}}
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.6" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"></path>
            </svg>
        @endif
    </div>

    {{-- Message & Submessage --}}
    <h3 class="text-base font-semibold text-[#0B0B0F] dark:text-white mb-1">
        {{ $message }}
    </h3>

    @if($submessage)
        <p class="text-sm text-[#5C5C62] dark:text-[#98989F] max-w-sm mb-5 leading-relaxed">
            {{ $submessage }}
        </p>
    @endif

    {{-- CTA Button --}}
    @if($actionUrl && $actionText)
        @if($actionType === 'primary')
            <a href="{{ $actionUrl }}"
               class="inline-flex items-center justify-center min-h-[40px] px-5 py-2 bg-[#006B4F] hover:bg-[#00543E] dark:bg-[#30D18D] dark:hover:bg-[#5EE0A7] dark:text-[#00291B] rounded-full font-semibold text-sm text-white transition-colors btn-click">
                {{ $actionText }}
            </a>
        @elseif($actionType === 'secondary')
            <a href="{{ $actionUrl }}"
               class="inline-flex items-center justify-center min-h-[40px] px-5 py-2 bg-[#006B4F]/[0.1] dark:bg-[#30D18D]/[0.14] hover:bg-[#006B4F]/[0.16] dark:hover:bg-[#30D18D]/[0.22] rounded-full font-semibold text-sm text-[#006B4F] dark:text-[#30D18D] transition-colors btn-click">
                {{ $actionText }}
            </a>
        @else {{-- outline --}}
            <a href="{{ $actionUrl }}"
               class="inline-flex items-center justify-center min-h-[40px] px-5 py-2 border border-black/[0.09] dark:border-white/[0.1] rounded-full font-medium text-sm text-[#0B0B0F] dark:text-white bg-white dark:bg-[#2C2C2E] hover:bg-[#F2F2F7] dark:hover:bg-[#3A3A3C] transition-colors btn-click">
                {{ $actionText }}
            </a>
        @endif
    @endif
</div>
