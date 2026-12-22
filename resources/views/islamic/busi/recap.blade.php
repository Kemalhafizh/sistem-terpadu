<x-app-layout>
    @php
        $classroomsRecap = $recap['classrooms'] ?? [];
        $depositedAll = collect($classroomsRecap)->sum('deposited_amount');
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
                    {{ __('Rekap Bulanan Sedekah Pagi Kolektif') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Rekapitulasi kolektif sukarela per kelas yang telah diverifikasi dan disetorkan ke kas ZIS sekolah.') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <button type="button" onclick="window.print()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors">
                    {{ __('Cetak Rekap') }}
                </button>
                <a href="{{ route('busi.index', ['tab' => 'charity']) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold hover:bg-slate-800 dark:hover:bg-white transition-colors">
                    {{ __('Kembali ke Program BUSI') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        {{-- Filter Periode --}}
        <form method="GET" action="{{ route('busi.morning-charity.recap') }}" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-wrap items-end gap-4 print:hidden">
            <div>
                <label for="charity-recap-month" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Bulan') }}</label>
                <select id="charity-recap-month" name="month" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                    @foreach ($monthNames as $mNum => $mLabel)
                        <option value="{{ $mNum }}" @selected((int) $month === $mNum)>{{ $mLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="charity-recap-year" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Tahun') }}</label>
                <input
                    id="charity-recap-year"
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
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Total Setoran Terverifikasi') }}</p>
                <p class="text-2xl font-bold text-primary-700 dark:text-primary-300 mt-1 tabular-nums">{{ $recap['total_collections'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Total Nominal Terkumpul') }}</p>
                <p class="text-xl font-bold text-emerald-700 dark:text-emerald-300 mt-1 tabular-nums">
                    Rp {{ number_format((float) ($recap['grand_total_amount'] ?? 0), 0, ',', '.') }}
                </p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Disetor ke Kampanye ZIS') }}</p>
                <p class="text-xl font-bold text-slate-900 dark:text-slate-100 mt-1 tabular-nums">
                    Rp {{ number_format((float) $depositedAll, 0, ',', '.') }}
                </p>
            </div>
        </div>

        {{-- Tabel Rekap per Kelas --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Rincian Sedekah Pagi Kolektif per Kelas') }}</h2>
                <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ count($classroomsRecap) }} {{ __('kelas') }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-sm">
                    <thead class="bg-slate-50 dark:bg-slate-900/50 text-xs font-semibold text-slate-600 dark:text-slate-300">
                        <tr>
                            <th scope="col" class="px-6 py-3 text-start">{{ __('Kelas') }}</th>
                            <th scope="col" class="px-6 py-3 text-end">{{ __('Jumlah Setoran') }}</th>
                            <th scope="col" class="px-6 py-3 text-end">{{ __('Total Terkumpul') }}</th>
                            <th scope="col" class="px-6 py-3 text-end">{{ __('Disetor ke Kampanye ZIS') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 dark:divide-slate-700/70">
                        @forelse ($classroomsRecap as $row)
                            <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-900/30">
                                <td class="px-6 py-3.5 font-medium text-slate-900 dark:text-slate-100">{{ $row['classroom_name'] }}</td>
                                <td class="px-6 py-3.5 text-end tabular-nums text-slate-700 dark:text-slate-300">{{ $row['collections_count'] }}</td>
                                <td class="px-6 py-3.5 text-end tabular-nums font-semibold text-emerald-700 dark:text-emerald-300">
                                    Rp {{ number_format((float) $row['total_amount'], 0, ',', '.') }}
                                </td>
                                <td class="px-6 py-3.5 text-end tabular-nums font-semibold text-slate-900 dark:text-slate-100">
                                    Rp {{ number_format((float) $row['deposited_amount'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-6 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                    {{ __('Belum ada setoran Sedekah Pagi kolektif terverifikasi pada periode ini.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-app-layout>
