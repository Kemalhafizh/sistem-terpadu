{{-- Reusable Confirmation Modal Component --}}
@props([
    'name', // Unique modal name used for Alpine trigger
    'title' => 'Konfirmasi Tindakan',
    'type' => 'danger', // danger, success, warning, info
    'action' => '', // Form action route/url
    'method' => 'POST', // POST, DELETE, PUT, PATCH
    'submitText' => 'Ya, Lanjutkan',
    'cancelText' => 'Batal',
])

<x-modal :name="$name" maxWidth="md" focusable>
    <form method="POST" action="{{ $action }}" class="p-6">
        @csrf
        @if(in_array(strtoupper($method), ['DELETE', 'PUT', 'PATCH']))
            @method($method)
        @endif

        {{-- Icon & Content --}}
        <div class="flex items-start gap-4">
            {{-- Modal Type Icon --}}
            <div class="shrink-0">
                @if($type === 'danger')
                    <div class="w-11 h-11 rounded-[14px] bg-[#FCE8E8] dark:bg-[#3F1215] text-[#D70015] dark:text-[#FF6961] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path>
                        </svg>
                    </div>
                @elseif($type === 'success')
                    <div class="w-11 h-11 rounded-[14px] bg-[#E6F5EA] dark:bg-[#0F3319] text-[#1E7E34] dark:text-[#32D74B] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                @elseif($type === 'warning')
                    <div class="w-11 h-11 rounded-[14px] bg-[#FDF3DF] dark:bg-[#3B2606] text-[#9A5B00] dark:text-[#FFB340] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                        </svg>
                    </div>
                @else {{-- info --}}
                    <div class="w-11 h-11 rounded-[14px] bg-[#E5F0FF] dark:bg-[#0D2847] text-[#0066D6] dark:text-[#409CFF] flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.75" viewBox="0 0 24 24" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                @endif
            </div>

            {{-- Text Content --}}
            <div class="grow">
                <h2 class="text-[17px] font-semibold text-[#0B0B0F] dark:text-white leading-tight tracking-tight">
                    {{ $title }}
                </h2>
                <div class="mt-2 text-sm text-[#5C5C62] dark:text-[#98989F] leading-relaxed">
                    {{ $slot }}
                </div>
            </div>
        </div>

        {{-- Footer Actions --}}
        <div class="mt-6 flex justify-end gap-2.5 border-t border-black/[0.06] dark:border-white/[0.08] pt-4">
            <button type="button"
                    x-on:click="$dispatch('close-modal', '{{ $name }}')"
                    class="px-4 py-2 rounded-full text-sm font-medium text-[#3A3A3C] dark:text-[#D1D1D6] bg-[#EFEFF4] dark:bg-[#2C2C2E] hover:bg-[#E5E5EA] dark:hover:bg-[#3A3A3C] focus:outline-none transition-colors cursor-pointer">
                {{ $cancelText }}
            </button>
            <button type="submit"
                    class="px-5 py-2 rounded-full text-sm font-semibold text-white transition-colors cursor-pointer btn-click
                        {{ $type === 'danger' ? 'bg-[#D70015] hover:bg-[#B50012] dark:bg-[#FF6961] dark:text-[#3B0004]' : '' }}
                        {{ $type === 'success' ? 'bg-[#006B4F] hover:bg-[#00543E] dark:bg-[#30D18D] dark:text-[#00291B]' : '' }}
                        {{ $type === 'warning' ? 'bg-[#9A5B00] hover:bg-[#7A4800] dark:bg-[#FFB340] dark:text-[#2B1B02]' : '' }}
                        {{ $type === 'info' ? 'bg-[#0066D6] hover:bg-[#0052AD] dark:bg-[#409CFF] dark:text-[#001D3D]' : '' }}">
                {{ $submitText }}
            </button>
        </div>
    </form>
</x-modal>
