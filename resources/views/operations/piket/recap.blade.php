<x-app-layout>
    @php
        $teachersRecap = $recap['teachers'] ?? [];
        $totalJpAll = collect($teachersRecap)->sum('total_jp');
        $completedAll = collect($teachersRecap)->sum('completed_sessions');
        $monthNames = [
            1 => __('Januari'),
            2 => __('Februari'),
            3 => __('Maret'),
            4 => __('April'),
            5 => __('Mei'),
            6 => __('Juni'),
            7 => __('Juli'),
            8 => __('Agustus'),
            9 => __('September'),
            10 => __('Oktober'),
            11 => __('November'),
            12 => __('Desember'),
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                    {{ __('Rekap Guru Pengganti (Inval) Bulanan') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Agregasi sesi dan total Jam Pelajaran (JP) guru pengganti untuk verifikasi kurikulum, TU, dan honorarium HRD.') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors">
                    {{ __('Cetak Rekap') }}
                </button>
                <a href="{{ route('piket.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold hover:bg-slate-800 dark:hover:bg-white transition-colors">
                    {{ __('Kembali ke Papan Piket') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        {{-- Filter Periode --}}
        <form method="GET" action="{{ route('piket.substitutions.recap') }}" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-wrap items-end gap-4 print:hidden">
            <div>
                <label for="recap-month" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Bulan') }}</label>
                <select id="recap-month" name="month" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                    @foreach ($monthNames as $mNum => $mLabel)
                        <option value="{{ $mNum }}" @selected((int) $month === $mNum)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="recap-year" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Tahun') }}</label>
                <input
                    id="recap-year"
                    type="number"
                    name="year"
                    min="2020"
                    max="2100"
                    value="{{ $year }}"
                    class="w-28 rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm tabular-nums"
                >
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                {{ __('Terapkan Filter') }}
            </button>
        </form>

        {{-- Ringkasan KPI --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Periode Rekap') }}</p>
                <p class="text-lg font-bold text-slate-900 dark:text-slate-100 mt-1 tabular-nums">
                    {{ $monthNames[$month] ?? $month }} {{ $year }}
                </p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Total Penugasan Honor') }}</p>
                <p class="text-2xl font-bold text-primary-700 dark:text-primary-300 mt-1 tabular-nums">{{ $recap['total_substitutions'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Sesi Terlaksana') }}</p>
                <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-300 mt-1 tabular-nums">{{ $completedAll }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Total Akumulasi JP') }}</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-slate-100 mt-1 tabular-nums">{{ $totalJpAll }} {{ __('JP') }}</p>
            </div>
        </div>

        {{-- Tabel Rekap per Guru --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Rincian Honorarium Inval per Guru') }}</h2>
                <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ count($teachersRecap) }} {{ __('guru') }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-900/50 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-start">{{ __('Nama Guru Pengganti') }}</th>
                            <th scope="col" class="px-6 py-3 text-end">{{ __('Sesi Selesai') }}</th>
                            <th scope="col" class="px-6 py-3 text-end">{{ __('Sesi Ditugaskan') }}</th>
                            <th scope="col" class="px-6 py-3 text-end">{{ __('Total Sesi') }}</th>
                            <th scope="col" class="px-6 py-3 text-end">{{ __('Total JP') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/70">
                        @forelse ($teachersRecap as $row)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-900/30">
                                <td class="px-6 py-3.5 font-medium text-slate-900 dark:text-slate-100">{{ $row['teacher_name'] }}</td>
                                <td class="px-6 py-3.5 text-end tabular-nums text-emerald-700 dark:text-emerald-300 font-semibold">{{ $row['completed_sessions'] }}</td>
                                <td class="px-6 py-3.5 text-end tabular-nums text-amber-700 dark:text-amber-300">{{ $row['assigned_sessions'] }}</td>
                                <td class="px-6 py-3.5 text-end tabular-nums text-slate-700 dark:text-slate-300 font-medium">{{ $row['total_sessions'] }}</td>
                                <td class="px-6 py-3.5 text-end tabular-nums text-slate-900 dark:text-slate-100 font-bold">{{ $row['total_jp'] }} {{ __('JP') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    {{ __('Belum ada data penugasan inval yang memenuhi syarat honor pada periode ini.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
