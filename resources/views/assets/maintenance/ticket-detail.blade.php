<x-app-layout>
    @php
        $priorityLabels = [
            'low' => __('Rendah'),
            'medium' => __('Sedang'),
            'high' => __('Tinggi'),
            'critical' => __('Darurat'),
        ];
        $statusLabels = [
            'pending' => __('Menunggu'),
            'investigating' => __('Investigasi'),
            'repairing' => __('Dalam Perbaikan'),
            'resolved' => __('Selesai'),
            'scrapped' => __('Afkir'),
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
            <div>
                <h2 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                    {{ __('Detail Laporan Tiket Perbaikan') }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Rincian laporan kerusakan sarana prasarana dan tindak lanjut teknisi') }}
                </p>
            </div>
            <a href="{{ route('assets.maintenances.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-xs font-medium text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                <svg class="w-4 h-4 shrink-0 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                </svg>
                <span>{{ __('Kembali ke Perawatan & Laporan Kerusakan') }}</span>
            </a>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if(session('success'))
            <div class="p-4 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 rounded-xl flex items-center gap-3 text-sm font-medium">
                <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                </svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800 rounded-xl flex items-center gap-3 text-sm font-medium">
                <svg class="w-5 h-5 text-rose-600 dark:text-rose-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            {{-- Rincian Tiket & Bukti Foto --}}
            <div class="lg:col-span-2 space-y-6">
                <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 space-y-6">
                    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4 border-b border-slate-100 dark:border-slate-700 pb-4">
                        <div>
                            <span class="text-xs font-semibold text-primary-600 dark:text-primary-400 block">{{ __('Detail Tiket Perbaikan') }}</span>
                            <h3 class="text-lg font-semibold text-slate-900 dark:text-white leading-tight tabular-nums">{{ __('Tiket') }} #{{ $ticket->id }}</h3>
                        </div>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="inline-flex px-2.5 py-1 rounded-md text-xs font-semibold {{ $ticket->priority_color }}">
                                {{ $priorityLabels[$ticket->priority] ?? ucfirst($ticket->priority) }}
                            </span>
                            <span class="inline-flex px-2.5 py-1 rounded-md text-xs font-semibold {{ $ticket->status_color }}">
                                {{ $statusLabels[$ticket->status] ?? ucfirst($ticket->status) }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <span class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-2">{{ __('Informasi Aset') }}</span>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 bg-slate-50 dark:bg-slate-900/50 p-4 rounded-lg border border-slate-200 dark:border-slate-700">
                            <div>
                                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Nama Aset') }}</span>
                                <span class="text-sm font-semibold text-slate-900 dark:text-white">{{ $ticket->asset->name }}</span>
                            </div>
                            <div>
                                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Kode Aset') }}</span>
                                <span class="text-sm font-mono font-semibold text-primary-700 dark:text-primary-400 tabular-nums">{{ $ticket->asset->asset_code }}</span>
                            </div>
                            <div>
                                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Lokasi Ruangan') }}</span>
                                <span class="text-sm font-semibold text-slate-900 dark:text-white">{{ $ticket->asset->room->name ?? '-' }}</span>
                                @if($ticket->asset->room && $ticket->asset->room->location)
                                    <span class="block text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $ticket->asset->room->location }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <span class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">{{ __('Pelapor') }}</span>
                            <div class="flex items-center gap-2.5">
                                <div class="w-8 h-8 rounded-full bg-primary-50 dark:bg-primary-950/40 border border-primary-200 dark:border-primary-800 text-primary-700 dark:text-primary-300 font-semibold flex items-center justify-center text-xs uppercase shrink-0">
                                    {{ substr($ticket->reporter->name ?? 'A', 0, 1) }}
                                </div>
                                <div>
                                    <div class="text-sm font-semibold text-slate-800 dark:text-slate-200">{{ $ticket->reporter->name ?? '-' }}</div>
                                    <div class="text-xs text-slate-500 dark:text-slate-400">{{ $ticket->reporter->email ?? '' }}</div>
                                </div>
                            </div>
                        </div>
                        <div>
                            <span class="block text-xs font-semibold text-slate-500 dark:text-slate-400 mb-1.5">{{ __('Tanggal Laporan') }}</span>
                            <div class="flex items-center gap-1.5 text-sm font-medium text-slate-800 dark:text-slate-200 mt-1 tabular-nums">
                                <svg class="w-4 h-4 text-slate-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                </svg>
                                <span>{{ $ticket->created_at->format('d M Y H:i') }}</span>
                                <span class="text-xs text-slate-500 dark:text-slate-400">({{ $ticket->created_at->diffForHumans() }})</span>
                            </div>
                        </div>
                    </div>

                    <div class="space-y-1.5">
                        <span class="block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Deskripsi Kerusakan') }}</span>
                        <div class="bg-slate-50 dark:bg-slate-900/40 p-4 rounded-lg border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 leading-relaxed text-sm">
                            {{ $ticket->issue_description }}
                        </div>
                    </div>
                </div>

                {{-- Foto Bukti Kerusakan --}}
                <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 space-y-3">
                    <span class="block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Foto Bukti Kerusakan') }}</span>
                    @if($ticket->photo_url)
                        <div class="overflow-hidden rounded-lg border border-slate-200 dark:border-slate-700">
                            <img src="{{ $ticket->photo_url }}" alt="{{ __('Foto Bukti Kerusakan') }}" class="w-full max-h-[450px] object-contain mx-auto bg-slate-50 dark:bg-slate-950">
                        </div>
                    @else
                        <div class="flex flex-col items-center justify-center p-10 border-2 border-dashed border-slate-200 dark:border-slate-700 rounded-lg text-slate-400 dark:text-slate-500 bg-slate-50 dark:bg-slate-900/20">
                            <svg class="w-10 h-10 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                            </svg>
                            <p class="text-sm font-medium">{{ __('Tidak ada bukti foto yang dilampirkan oleh pelapor.') }}</p>
                        </div>
                    @endif
                </div>
            </div>

            {{-- Panel Resolusi & Status --}}
            <div class="space-y-6">
                <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 p-6 space-y-5">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-white leading-tight">{{ __('Resolusi & Status') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Tindak lanjut perbaikan dan sinkronisasi kondisi inventaris') }}</p>
                    </div>

                    <div class="bg-sky-50 dark:bg-sky-950/30 p-4 rounded-lg text-xs leading-relaxed text-sky-800 dark:text-sky-300 border border-sky-200 dark:border-sky-800">
                        <div class="font-semibold mb-1">{{ __('Sinkronisasi Kondisi Aset') }}</div>
                        <ul class="list-disc ps-4 space-y-0.5">
                            <li><strong>{{ __('Selesai') }}</strong>: {{ __('Kondisi aset kembali Baik & status Tersedia, otomatis masuk buku perawatan.') }}</li>
                            <li><strong>{{ __('Afkir') }}</strong>: {{ __('Kondisi aset diubah menjadi Rusak Berat & status Nonaktif.') }}</li>
                            <li><strong>{{ __('Status Lainnya') }}</strong>: {{ __('Status aset otomatis ditetapkan ke Dalam Perbaikan.') }}</li>
                        </ul>
                    </div>

                    @canVisit('assets.maintenances.tickets.status')
                        <form action="{{ route('assets.maintenances.tickets.status', $ticket) }}" method="POST" class="space-y-4">
                            @csrf

                            <div>
                                <label for="ticket-status" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1.5">{{ __('Status Tiket') }}</label>
                                <select id="ticket-status" name="status" class="w-full rounded-lg border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-sm font-medium focus:border-primary-500 focus:ring-primary-500 text-slate-800 dark:text-slate-100">
                                    <option value="pending" @selected($ticket->status === 'pending')>{{ __('Menunggu') }}</option>
                                    <option value="investigating" @selected($ticket->status === 'investigating')>{{ __('Investigasi') }}</option>
                                    <option value="repairing" @selected($ticket->status === 'repairing')>{{ __('Dalam Perbaikan') }}</option>
                                    <option value="resolved" @selected($ticket->status === 'resolved')>{{ __('Selesai') }}</option>
                                    <option value="scrapped" @selected($ticket->status === 'scrapped')>{{ __('Afkir') }}</option>
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="ticket-cost" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Biaya Perbaikan (Rp)') }}</label>
                                    <input type="number" id="ticket-cost" name="cost" min="0" value="{{ old('cost', $ticket->cost) }}"
                                        class="w-full rounded-lg border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100 tabular-nums"
                                        placeholder="0">
                                </div>
                                <div>
                                    <label for="ticket-vendor" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Teknisi / Vendor') }}</label>
                                    <input type="text" id="ticket-vendor" name="vendor" value="{{ old('vendor', $ticket->vendor) }}"
                                        class="w-full rounded-lg border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-sm text-slate-800 dark:text-slate-100"
                                        placeholder="{{ __('Nama teknisi atau vendor') }}">
                                </div>
                            </div>

                            <div>
                                <label for="resolution_notes" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
                                    {{ __('Catatan Resolusi') }} <span id="notes-required-indicator" class="text-rose-500 hidden">*</span>
                                </label>
                                <textarea id="resolution_notes" name="resolution_notes" rows="4"
                                    class="w-full rounded-lg border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 text-sm focus:border-primary-500 focus:ring-primary-500 text-slate-800 dark:text-slate-100 placeholder-slate-400"
                                    placeholder="{{ __('Jelaskan tindakan perbaikan yang diambil, suku cadang yang diganti, atau rincian aset yang diafkir...') }}">{{ old('resolution_notes', $ticket->resolution_notes) }}</textarea>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ __('Wajib diisi jika status diubah menjadi Selesai atau Afkir.') }}</p>
                                @error('resolution_notes')
                                    <span class="text-xs text-rose-600 dark:text-rose-400 font-medium mt-1 block">{{ $message }}</span>
                                @enderror
                            </div>

                            <button type="submit" class="w-full py-2.5 bg-primary-600 hover:bg-primary-700 text-white rounded-lg font-semibold text-sm transition-colors">
                                {{ __('Simpan Perubahan Status') }}
                            </button>
                        </form>
                    @endcanVisit

                    @if($ticket->resolved_by)
                        <div class="border-t border-slate-200 dark:border-slate-700 pt-4 space-y-2">
                            <span class="block text-xs font-semibold text-slate-500 dark:text-slate-400">{{ __('Riwayat Resolusi Tiket') }}</span>
                            <div class="grid grid-cols-1 gap-2 bg-slate-50 dark:bg-slate-900/50 p-3.5 rounded-lg border border-slate-200 dark:border-slate-700 text-xs">
                                <div>
                                    <span class="block text-slate-500 dark:text-slate-400">{{ __('Diselesaikan Oleh') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $ticket->resolver->name ?? __('Sistem') }}</span>
                                </div>
                                <div>
                                    <span class="block text-slate-500 dark:text-slate-400">{{ __('Waktu Resolusi') }}</span>
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 tabular-nums">
                                        {{ $ticket->resolved_at ? $ticket->resolved_at->format('d M Y H:i') : '-' }}
                                        @if($ticket->resolved_at)
                                            <span class="text-slate-500 dark:text-slate-400 font-normal">({{ $ticket->resolved_at->diffForHumans() }})</span>
                                        @endif
                                    </span>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const statusSelect = document.getElementById('ticket-status');
            const notesTextarea = document.getElementById('resolution_notes');
            const notesRequiredIndicator = document.getElementById('notes-required-indicator');
            if (!statusSelect || !notesTextarea) {
                return;
            }

            function toggleNotesRequired() {
                const val = statusSelect.value;
                if (val === 'resolved' || val === 'scrapped') {
                    notesTextarea.setAttribute('required', 'required');
                    if (notesRequiredIndicator) notesRequiredIndicator.classList.remove('hidden');
                } else {
                    notesTextarea.removeAttribute('required');
                    if (notesRequiredIndicator) notesRequiredIndicator.classList.add('hidden');
                }
            }

            statusSelect.addEventListener('change', toggleNotesRequired);
            toggleNotesRequired();
        });
    </script>
</x-app-layout>
