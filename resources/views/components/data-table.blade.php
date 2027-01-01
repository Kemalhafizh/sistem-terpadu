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

<div class="sula-card overflow-hidden">
    {{-- Header Actions Slot (e.g. Filters, Search) --}}
    @if(isset($search) || isset($actions))
        <div class="p-4 sm:p-5 border-b border-black/[0.06] dark:border-white/[0.08] flex flex-col md:flex-row md:items-center md:justify-between gap-3 bg-[#FBFBFD] dark:bg-[#161618]">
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
                    <tr class="bg-[#F2F2F7]/70 dark:bg-[#242426] border-b border-black/[0.06] dark:border-white/[0.08]">
                        @foreach($headers as $header)
                            @php
                                $alignClass = isset($header['align']) && $header['align'] === 'right' ? 'text-end' : (isset($header['align']) && $header['align'] === 'center' ? 'text-center' : 'text-start');
                                $widthClass = isset($header['width']) ? $header['width'] : '';
                            @endphp
                            <th scope="col" class="py-3.5 px-5 font-semibold text-xs text-[#5C5C62] dark:text-[#98989F] {{ $alignClass }} {{ $widthClass }}">
                                {{ $header['label'] ?? $header }}
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-black/[0.05] dark:divide-white/[0.06] bg-white dark:bg-[#1C1C1E]">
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
        <div class="p-4 sm:p-5 border-t border-black/[0.06] dark:border-white/[0.08] bg-[#FBFBFD] dark:bg-[#161618]">
            {{ $items->links() }}
        </div>
    @endif
</div>
