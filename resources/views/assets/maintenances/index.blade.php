<x-app-layout>
    @php
        $viewer = auth()->user();
        $canManageMaintenance = $viewer->hasRole('admin')
            || $viewer->hasRole('superadmin')
            || $viewer->hasRole('waka_sarpras')
            || $viewer->hasRole('staf_tu')
            || $viewer->hasRole('kepala_sekolah');

        $priorityBadges = [
            'low' => 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200',
            'medium' => 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300',
            'high' => 'bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300',
            'critical' => 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300',
        ];
        $priorityLabels = [
            'low' => __('Rendah'),
            'medium' => __('Sedang'),
            'high' => __('Tinggi'),
            'critical' => __('Darurat'),
        ];
        $ticketStatusLabels = [
            'pending' => __('Menunggu'),
            'investigating' => __('Investigasi'),
            'repairing' => __('Dalam Perbaikan'),
            'resolved' => __('Selesai'),
            'scrapped' => __('Afkir'),
        ];
        $maintenanceTypeLabels = [
            'preventif' => __('Preventif'),
            'korektif' => __('Korektif'),
            'corrective' => __('Korektif'),
            'upgrade' => __('Upgrade'),
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4">
            <div>
                <h2 class="font-semibold text-xl text-slate-900 dark:text-white leading-tight">
                    {{ __('Perawatan & Servis Berkala Aset') }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Pemeliharaan preventif, korektif, dan penanganan tiket kerusakan QR sarana sekolah') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('assets.loans.index') }}" class="px-3.5 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-lg font-medium text-xs transition-colors inline-flex items-center gap-1.5">
                    <svg class="w-4 h-4 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path></svg>
                    <span>{{ __('Peminjaman Aset') }}</span>
                </a>
                @canVisit('assets.maintenances.qr-labels')
                    <a href="{{ route('assets.maintenances.qr-labels') }}" class="px-3.5 py-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-lg font-medium text-xs transition-colors inline-flex items-center gap-1.5">
                        <span>{{ __('Cetak Stiker QR Aset') }}</span>
                    </a>
                @endcanVisit
                @if($canManageMaintenance)
                    <button type="button" onclick="toggleModal('addMaintenanceModal')" class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg font-semibold text-xs shadow-sm transition-colors inline-flex items-center gap-1.5">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path></svg>
                        <span>{{ __('Jadwalkan Perawatan') }}</span>
                    </button>
                @endif
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
            @if(session('success'))
                <div class="p-4 bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 rounded-xl flex items-center gap-2.5 text-sm font-medium">
                    <svg class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    <span>{{ session('success') }}</span>
                </div>
            @endif

            {{-- Ringkasan Perawatan & Laporan Kerusakan --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-800 p-5 rounded-xl border border-slate-200 dark:border-slate-700 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-primary-50 dark:bg-primary-950/40 rounded-lg text-primary-600 dark:text-primary-400 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path></svg>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Total Servis') }}</div>
                        <div class="text-2xl font-semibold text-slate-900 dark:text-white mt-0.5 tabular-nums">{{ $maintenances->total() }}</div>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-800 p-5 rounded-xl border border-slate-200 dark:border-slate-700 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-amber-50 dark:bg-amber-950/40 rounded-lg text-amber-600 dark:text-amber-400 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Tiket Kerusakan Aktif') }}</div>
                        <div class="text-2xl font-semibold text-slate-900 dark:text-white mt-0.5 tabular-nums">{{ $ticketStats['open_count'] ?? 0 }}</div>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-800 p-5 rounded-xl border border-slate-200 dark:border-slate-700 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-emerald-50 dark:bg-emerald-950/40 rounded-lg text-emerald-600 dark:text-emerald-400 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Selesai Servis') }}</div>
                        <div class="text-2xl font-semibold text-slate-900 dark:text-white mt-0.5 tabular-nums">{{ $maintenances->where('status', 'completed')->count() }}</div>
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-800 p-5 rounded-xl border border-slate-200 dark:border-slate-700 shadow-sm flex items-center gap-4">
                    <div class="p-3 bg-sky-50 dark:bg-sky-950/40 rounded-lg text-sky-600 dark:text-sky-400 shrink-0">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M12 16V7"></path></svg>
                    </div>
                    <div>
                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ __('Biaya Total') }}</div>
                        <div class="text-lg font-semibold text-slate-900 dark:text-white mt-0.5 tabular-nums">
                            Rp {{ number_format($maintenances->sum('cost'), 0, ',', '.') }}
                        </div>
                    </div>
                </div>
            </div>

            {{-- Antrean Laporan Kerusakan Aset (Scan QR Warga Sekolah) --}}
            <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Laporan Kerusakan Aset (Scan QR)') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Alur penanganan: Menunggu -> Investigasi -> Dalam Perbaikan -> Selesai / Afkir') }}</p>
                    </div>
                    @canVisit('assets.maintenances.qr-labels')
                        <a href="{{ route('assets.maintenances.qr-labels') }}" class="text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline">
                            {{ __('Cetak Stiker QR Aset') }}
                        </a>
                    @endcanVisit
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-start border-collapse">
                        <thead class="bg-slate-50 dark:bg-slate-900/60 border-b border-slate-200 dark:border-slate-700">
                            <tr>
                                <th class="px-6 py-3 text-xs font-semibold text-slate-500 dark:text-slate-400 text-start">{{ __('Aset & Ruangan') }}</th>
                                <th class="px-6 py-3 text-xs font-semibold text-slate-500 dark:text-slate-400 text-start">{{ __('Pelapor & Keluhan') }}</th>
                                <th class="px-6 py-3 text-xs font-semibold text-slate-500 dark:text-slate-400 text-start">{{ __('Prioritas') }}</th>
                                <th class="px-6 py-3 text-xs font-semibold text-slate-500 dark:text-slate-400 text-start">{{ __('Status') }}</th>
                                <th class="px-6 py-3 text-xs font-semibold text-slate-500 dark:text-slate-400 text-end">{{ __('Rincian') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/80 text-xs">
                            @forelse ($allTickets ?? [] as $ticket)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-700/30 transition-colors">
                                    <td class="px-6 py-3.5">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ $ticket->asset?->name ?? '-' }}</div>
                                        <div class="text-slate-500 dark:text-slate-400 tabular-nums">{{ $ticket->asset?->asset_code }} &middot; {{ $ticket->asset?->room?->name ?? '-' }}</div>
                                    </td>
                                    <td class="px-6 py-3.5 max-w-sm">
                                        <div class="font-medium text-slate-800 dark:text-slate-200">{{ $ticket->issue_description }}</div>
                                        <div class="text-slate-500 dark:text-slate-400">{{ __('Oleh') }} {{ $ticket->reporter?->name ?? '-' }}</div>
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <span class="inline-flex px-2 py-0.5 rounded-md font-semibold {{ $priorityBadges[$ticket->priority] ?? $priorityBadges['medium'] }}">
                                            {{ $priorityLabels[$ticket->priority] ?? ucfirst($ticket->priority) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3.5">
                                        <span class="font-medium text-slate-700 dark:text-slate-300">
                                            {{ $ticketStatusLabels[$ticket->status] ?? ucfirst($ticket->status) }}
                                        </span>
                                    </td>
                                    <td class="px-6 py-3.5 text-end whitespace-nowrap">
                                        <a href="{{ route('assets.maintenances.tickets.show', $ticket) }}" class="font-semibold text-primary-600 dark:text-primary-400 hover:underline">
                                            {{ __('Tindak Lanjuti') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-6 py-8 text-center text-slate-500 dark:text-slate-400">{{ __('Belum ada laporan kerusakan aset.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Buku Jadwal & Riwayat Perawatan Aset --}}
            <div class="bg-white dark:bg-slate-800 rounded-xl shadow-sm border border-slate-200 dark:border-slate-700 overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-white">{{ __('Buku Riwayat & Jadwal Perawatan') }}</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-start border-collapse">
                        <thead class="bg-slate-50 dark:bg-slate-900/60 border-b border-slate-200 dark:border-slate-700">
                            <tr>
                                <th class="px-6 py-3 text-xs font-semibold text-slate-500 dark:text-slate-400 text-start">{{ __('Aset / Kode') }}</th>
                                <th class="px-6 py-3 text-xs font-semibold text-slate-500 dark:text-slate-400 text-start">{{ __('Jenis & Jadwal') }}</th>
                                <th class="px-6 py-3 text-xs font-semibold text-slate-500 dark:text-slate-400 text-start">{{ __('Deskripsi Servis') }}</th>
                                <th class="px-6 py-3 text-xs font-semibold text-slate-500 dark:text-slate-400 text-start">{{ __('Biaya / Vendor') }}</th>
                                <th class="px-6 py-3 text-xs font-semibold text-slate-500 dark:text-slate-400 text-start">{{ __('Petugas / Status') }}</th>
                                @if($canManageMaintenance)
                                    <th class="px-6 py-3 text-xs font-semibold text-slate-500 dark:text-slate-400 text-end">{{ __('Aksi') }}</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/80 text-xs">
                            @forelse($maintenances as $m)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-700/30 transition-colors">
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ $m->asset->name }}</div>
                                        <div class="text-xs text-primary-600 dark:text-primary-400 font-mono tabular-nums">{{ $m->asset->asset_code }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <span class="px-2 py-0.5 bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800 rounded-md font-medium">
                                            {{ $maintenanceTypeLabels[$m->type] ?? ucfirst($m->type) }}
                                        </span>
                                        <div class="font-medium text-slate-700 dark:text-slate-300 mt-1 tabular-nums">{{ $m->maintenance_date->format('d M Y') }}</div>
                                    </td>
                                    <td class="px-6 py-4 max-w-xs">
                                        <div class="text-slate-700 dark:text-slate-300 line-clamp-2">{{ $m->description }}</div>
                                        @if($m->next_maintenance_date)
                                            <div class="text-primary-600 dark:text-primary-400 font-medium mt-1 tabular-nums">{{ __('Servis Berikutnya') }}: {{ $m->next_maintenance_date->format('d M Y') }}</div>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-semibold text-slate-900 dark:text-white tabular-nums">Rp {{ number_format($m->cost, 0, ',', '.') }}</div>
                                        <div class="text-slate-500 dark:text-slate-400">{{ $m->vendor ?? '-' }}</div>
                                    </td>
                                    <td class="px-6 py-4">
                                        <div class="font-medium text-slate-700 dark:text-slate-300">{{ $m->handler->name ?? '-' }}</div>
                                        <div class="mt-1">
                                            @if($m->status === 'scheduled')
                                                <span class="px-2 py-0.5 bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800 rounded-md font-medium">{{ __('Dijadwalkan') }}</span>
                                            @elseif($m->status === 'in_progress')
                                                <span class="px-2 py-0.5 bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 border border-sky-200 dark:border-sky-800 rounded-md font-medium">{{ __('Sedang Diproses') }}</span>
                                            @elseif($m->status === 'completed')
                                                <span class="px-2 py-0.5 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 rounded-md font-medium">{{ __('Selesai') }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    @if($canManageMaintenance)
                                        <td class="px-6 py-4 text-end">
                                            <button type="button" onclick="openEditModal({{ json_encode($m) }})" class="px-3 py-1.5 bg-slate-100 dark:bg-slate-700 hover:bg-primary-50 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 hover:text-primary-700 rounded-lg font-semibold transition-colors">
                                                {{ __('Perbarui Status') }}
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ $canManageMaintenance ? 6 : 5 }}" class="px-6 py-10 text-center text-slate-500 dark:text-slate-400 text-sm">{{ __('Belum ada riwayat pemeliharaan aset.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if($maintenances->hasPages())
                    <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-700">
                        {{ $maintenances->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal Tambah Perawatan --}}
    <div id="addMaintenanceModal" class="fixed inset-0 z-50 overflow-y-auto hidden">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-slate-900/60" onclick="toggleModal('addMaintenanceModal')"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white dark:bg-slate-800 rounded-xl text-start overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full border border-slate-200 dark:border-slate-700">
                <div class="p-6">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-3">{{ __('Jadwalkan Perawatan Baru') }}</h3>

                    <form action="{{ route('assets.maintenances.store') }}" method="POST" class="mt-4 space-y-4">
                        @csrf

                        <div>
                            <label for="asset_id" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Aset Inventaris') }}</label>
                            <select name="asset_id" id="asset_id" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 text-sm focus:border-primary-500 focus:ring-primary-500 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                                <option value="">{{ __('-- Pilih Aset --') }}</option>
                                @foreach($assets as $asset)
                                    <option value="{{ $asset->id }}">{{ $asset->name }} ({{ $asset->asset_code }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="maintenance_date" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Tanggal Perawatan') }}</label>
                                <input type="date" name="maintenance_date" id="maintenance_date" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 text-sm focus:border-primary-500 focus:ring-primary-500 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                            </div>
                            <div>
                                <label for="next_maintenance_date" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Servis Berikutnya (Opsional)') }}</label>
                                <input type="date" name="next_maintenance_date" id="next_maintenance_date" class="w-full rounded-lg border-slate-300 dark:border-slate-600 text-sm focus:border-primary-500 focus:ring-primary-500 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="type" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Jenis Perawatan') }}</label>
                                <select name="type" id="type" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 text-sm focus:border-primary-500 focus:ring-primary-500 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                                    <option value="preventif">{{ __('Preventif (Pencegahan)') }}</option>
                                    <option value="korektif">{{ __('Korektif (Perbaikan Rusak)') }}</option>
                                    <option value="upgrade">{{ __('Upgrade Kapasitas') }}</option>
                                </select>
                            </div>
                            <div>
                                <label for="status" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Status Perawatan') }}</label>
                                <select name="status" id="status" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 text-sm focus:border-primary-500 focus:ring-primary-500 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                                    <option value="scheduled">{{ __('Dijadwalkan') }}</option>
                                    <option value="in_progress">{{ __('Sedang Diproses') }}</option>
                                    <option value="completed">{{ __('Selesai') }}</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="cost" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Biaya Perawatan (Rupiah)') }}</label>
                                <input type="number" name="cost" id="cost" required min="0" value="0" class="w-full rounded-lg border-slate-300 dark:border-slate-600 text-sm focus:border-primary-500 focus:ring-primary-500 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 tabular-nums">
                            </div>
                            <div>
                                <label for="vendor" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Teknisi / Vendor') }}</label>
                                <input type="text" name="vendor" id="vendor" placeholder="{{ __('Nama teknisi atau vendor') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-600 text-sm focus:border-primary-500 focus:ring-primary-500 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                            </div>
                        </div>

                        <div>
                            <label for="description" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Deskripsi & Keluhan') }}</label>
                            <textarea name="description" id="description" required rows="3" placeholder="{{ __('Tuliskan keluhan atau rincian pemeliharaan...') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-600 text-sm focus:border-primary-500 focus:ring-primary-500 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100"></textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-4 border-t border-slate-200 dark:border-slate-700">
                            <button type="button" onclick="toggleModal('addMaintenanceModal')" class="px-4 py-2 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 rounded-lg text-xs font-semibold transition-colors">{{ __('Batal') }}</button>
                            <button type="submit" class="px-5 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-xs font-semibold transition-colors">{{ __('Simpan Jadwal') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal Perbarui Status Perawatan --}}
    <div id="editMaintenanceModal" class="fixed inset-0 z-50 overflow-y-auto hidden">
        <div class="flex items-center justify-center min-h-screen px-4 pt-4 pb-20 text-center sm:block sm:p-0">
            <div class="fixed inset-0 transition-opacity bg-slate-900/60" onclick="toggleModal('editMaintenanceModal')"></div>
            <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
            <div class="inline-block align-bottom bg-white dark:bg-slate-800 rounded-xl text-start overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-xl sm:w-full border border-slate-200 dark:border-slate-700">
                <div class="p-6">
                    <h3 class="text-base font-semibold text-slate-900 dark:text-white border-b border-slate-200 dark:border-slate-700 pb-3">{{ __('Perbarui Status Perawatan') }}</h3>

                    <form id="editForm" method="POST" class="mt-4 space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Aset Terpilih') }}</label>
                            <input type="text" id="edit_asset_name" disabled class="w-full rounded-lg border-slate-200 dark:border-slate-700 text-sm bg-slate-100 dark:bg-slate-900/60 font-medium text-slate-600 dark:text-slate-300">
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="edit_status" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Status Perawatan') }}</label>
                                <select name="status" id="edit_status" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 text-sm focus:border-primary-500 focus:ring-primary-500 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                                    <option value="scheduled">{{ __('Dijadwalkan') }}</option>
                                    <option value="in_progress">{{ __('Sedang Diproses') }}</option>
                                    <option value="completed">{{ __('Selesai') }}</option>
                                </select>
                            </div>
                            <div>
                                <label for="edit_next_maintenance_date" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Servis Berikutnya (Opsional)') }}</label>
                                <input type="date" name="next_maintenance_date" id="edit_next_maintenance_date" class="w-full rounded-lg border-slate-300 dark:border-slate-600 text-sm focus:border-primary-500 focus:ring-primary-500 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100">
                            </div>
                        </div>

                        <div>
                            <label for="edit_cost" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Biaya Perawatan (Rupiah)') }}</label>
                            <input type="number" name="cost" id="edit_cost" required min="0" class="w-full rounded-lg border-slate-300 dark:border-slate-600 text-sm focus:border-primary-500 focus:ring-primary-500 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100 tabular-nums">
                        </div>

                        <div>
                            <label for="edit_description" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Deskripsi & Keluhan') }}</label>
                            <textarea name="description" id="edit_description" required rows="3" class="w-full rounded-lg border-slate-300 dark:border-slate-600 text-sm focus:border-primary-500 focus:ring-primary-500 bg-white dark:bg-slate-900 text-slate-900 dark:text-slate-100"></textarea>
                        </div>

                        <div class="flex justify-end gap-2 pt-4 border-t border-slate-200 dark:border-slate-700">
                            <button type="button" onclick="toggleModal('editMaintenanceModal')" class="px-4 py-2 bg-slate-100 dark:bg-slate-700 hover:bg-slate-200 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 rounded-lg text-xs font-semibold transition-colors">{{ __('Batal') }}</button>
                            <button type="submit" class="px-5 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-xs font-semibold transition-colors">{{ __('Simpan Perubahan') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        function toggleModal(id) {
            const el = document.getElementById(id);
            if (!el) return;
            el.classList.toggle('hidden');
        }

        function openEditModal(maintenance) {
            document.getElementById('edit_asset_name').value = maintenance.asset.name + ' (' + maintenance.asset.asset_code + ')';
            document.getElementById('edit_status').value = maintenance.status;
            document.getElementById('edit_cost').value = parseInt(maintenance.cost || 0, 10);
            document.getElementById('edit_description').value = maintenance.description || '';

            if (maintenance.next_maintenance_date) {
                const d = new Date(maintenance.next_maintenance_date);
                const day = ("0" + d.getDate()).slice(-2);
                const month = ("0" + (d.getMonth() + 1)).slice(-2);
                document.getElementById('edit_next_maintenance_date').value = d.getFullYear() + "-" + month + "-" + day;
            } else {
                document.getElementById('edit_next_maintenance_date').value = '';
            }

            const actionUrl = "{{ route('assets.maintenances.index') }}/" + maintenance.id;
            document.getElementById('editForm').setAttribute('action', actionUrl);

            toggleModal('editMaintenanceModal');
        }
    </script>
</x-app-layout>
