{{-- DataTable Wrapper Component --}}
@props([
    'headers' => [],
    'items' => null, // Paginated items collection for pagination links and empty state checks
    'emptyIcon' => 'box',
    'emptyMessage' => 'Belum ada data yang tersedia.',
    'emptySubMessage' => 'Coba sesuaikan filter Anda atau tambahkan item baru.',
    'emptyActionUrl' => null,
    'emptyActionText' => null,
])

<div class="bg-white dark:bg-[#151917] rounded-2xl border border-[#DAD7CC] dark:border-[#2D3531] overflow-hidden">
    {{-- Header Actions Slot (e.g. Filters, Search) --}}
    @if(isset($search) || isset($actions))
        <div class="p-4 sm:p-5 border-b border-[#E6E3D8] dark:border-[#242B27] flex flex-col md:flex-row md:items-center md:justify-between gap-3 bg-[#F6F5F0]/60 dark:bg-[#1A1F1D]/60">
            @if(isset($search))
                <div class="w-full md:w-auto">
                    {{ $search }}
                </div>
            @endif
            @if(isset($actions))
                <div class="flex flex-wrap items-center gap-2 w-full md:w-auto md:justify-end">
                    {{ $actions }}
                </div>
            @endif
        </div>
    @endif

    {{-- Responsive Table --}}
    <div class="overflow-x-auto">
        @if(($items && $items->isNotEmpty()) || (!$items && strlen(trim($slot)) > 0))
            <table class="w-full text-start border-collapse">
                <thead>
                    <tr class="bg-[#F6F5F0] dark:bg-[#1A1F1D] border-b border-[#DAD7CC] dark:border-[#2D3531]">
                        @foreach($headers as $header)
                            @php
                                $alignClass = isset($header['align']) && $header['align'] === 'right' ? 'text-end' : (isset($header['align']) && $header['align'] === 'center' ? 'text-center' : 'text-start');
                                $widthClass = isset($header['width']) ? $header['width'] : '';
                            @endphp
                            <th scope="col" class="py-3.5 px-5 font-medium text-xs text-[#4B524D] dark:text-[#A7B0AA] {{ $alignClass }} {{ $widthClass }}">
                                {{ $header['label'] ?? $header }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#E6E3D8] dark:divide-[#242B27] bg-white dark:bg-[#151917]">
                    {{ $slot }}
                </tbody>
            </table>
        @else
            {{-- Empty State integrated --}}
            <x-empty-state
                :icon="$emptyIcon"
                :message="$emptyMessage"
                :submessage="$emptySubMessage"
                :actionUrl="$emptyActionUrl"
                :actionText="$emptyActionText"
            />
        @endif
    </div>

    {{-- Pagination Footer --}}
    @if($items && method_exists($items, 'links') && $items->hasPages())
        <div class="p-4 sm:p-5 border-t border-[#E6E3D8] dark:border-[#242B27] bg-[#F6F5F0]/40 dark:bg-[#1A1F1D]/40">
            {{ $items->links() }}
        </div>
    @endif
</div>
