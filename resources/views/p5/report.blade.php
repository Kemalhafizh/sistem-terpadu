<x-app-layout>
    @php
        $predicateBadges = [
            'SAB' => 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800',
            'BSH' => 'bg-primary-50 dark:bg-primary-950/40 text-primary-700 dark:text-primary-300 border-primary-200 dark:border-primary-800',
            'SB' => 'bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 border-sky-200 dark:border-sky-800',
            'MB' => 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border-amber-200 dark:border-amber-800',
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                    {{ __('Rapor Projek Penguatan Profil Pelajar Pancasila (P5)') }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                    {{ $student->user?->name ?? '-' }} &middot; {{ __('NIS') }} {{ $student->nis ?? '-' }} &middot; {{ $report['classroom']?->name ?? '-' }} ({{ __('Fase') }} {{ $report['phase'] ?? '-' }})
                </p>
            </div>
            <a href="{{ route('p5.reports.pdf', $student) }}" target="_blank" class="inline-flex items-center px-4 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                {{ __('Unduh PDF Rapor P5') }}
            </a>
        </div>
    </x-slot>

    <div class="py-6 max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 grid grid-cols-2 sm:grid-cols-4 gap-4 text-sm shadow-sm">
            <div>
                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Nama Peserta Didik') }}</span>
                <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $student->user?->name ?? '-' }}</span>
            </div>
            <div>
                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('NIS / NISN') }}</span>
                <span class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">{{ $student->nis ?? '-' }} / {{ $student->nisn ?? '-' }}</span>
            </div>
            <div>
                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Kelas / Fase') }}</span>
                <span class="font-semibold text-slate-900 dark:text-slate-100">{{ $report['classroom']?->name ?? '-' }} / {{ __('Fase') }} {{ $report['phase'] ?? '-' }}</span>
            </div>
            <div>
                <span class="block text-xs text-slate-500 dark:text-slate-400">{{ __('Tahun Ajaran') }}</span>
                <span class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">{{ $report['school_year']?->name ?? '-' }}</span>
            </div>
        </div>

        {{-- Keterangan Skala Predikat Resmi --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
            <span class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-2">{{ __('Keterangan Predikat Capaian') }}</span>
            <div class="flex flex-wrap gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-md border {{ $predicateBadges['MB'] }}"><strong>MB</strong> &middot; {{ __('Mulai Berkembang') }}</span>
                <span class="px-2.5 py-1 rounded-md border {{ $predicateBadges['SB'] }}"><strong>SB</strong> &middot; {{ __('Sedang Berkembang') }}</span>
                <span class="px-2.5 py-1 rounded-md border {{ $predicateBadges['BSH'] }}"><strong>BSH</strong> &middot; {{ __('Berkembang Sesuai Harapan') }}</span>
                <span class="px-2.5 py-1 rounded-md border {{ $predicateBadges['SAB'] }}"><strong>SAB</strong> &middot; {{ __('Sangat Berkembang') }}</span>
            </div>
        </div>

        @forelse ($report['projects'] as $proj)
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 space-y-4 shadow-sm">
                <div>
                    <span class="text-xs font-semibold text-primary-600 dark:text-primary-400">{{ $proj['theme_label'] }}</span>
                    <h3 class="text-lg font-semibold text-slate-900 dark:text-slate-100">{{ $proj['title'] }}</h3>
                    @if ($proj['description'])
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-1">{{ $proj['description'] }}</p>
                    @endif
                </div>

                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-sm">
                        <thead>
                            <tr class="text-start text-xs font-semibold text-slate-500 dark:text-slate-400">
                                <th class="py-2.5 pe-4 text-start">{{ __('Dimensi & Elemen') }}</th>
                                <th class="py-2.5 px-4 text-start">{{ __('Capaian Akhir Fase') }}</th>
                                <th class="py-2.5 ps-4 text-end">{{ __('Predikat') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/80">
                            @foreach ($proj['dimensions'] as $dim)
                                <tr>
                                    <td class="py-3 pe-4">
                                        <div class="font-medium text-slate-900 dark:text-slate-100">{{ $dim['dimension_name'] }}</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400">{{ $dim['element'] }}{{ $dim['sub_element'] ? ' — '.$dim['sub_element'] : '' }}</div>
                                    </td>
                                    <td class="py-3 px-4 text-xs text-slate-600 dark:text-slate-400">
                                        {{ $dim['target_achievement'] }}
                                    </td>
                                    <td class="py-3 ps-4 text-end whitespace-nowrap">
                                        @if ($dim['predicate'])
                                            <span class="px-2.5 py-1 rounded-md border text-xs font-semibold {{ $predicateBadges[$dim['predicate']] ?? $predicateBadges['BSH'] }}">
                                                {{ $dim['predicate'] }} — {{ $dim['predicate_label'] }}
                                            </span>
                                        @else
                                            <span class="inline-flex px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-700 text-slate-500 dark:text-slate-300 text-xs">{{ __('Belum dinilai') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 rounded-lg p-4">
                    <span class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1">{{ __('Catatan Proses') }}</span>
                    <p class="text-sm text-slate-700 dark:text-slate-300">
                        {{ $proj['process_notes'] ?? __('Belum ada catatan proses projek.') }}
                    </p>
                </div>
            </div>
        @empty
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-8 text-center text-sm text-slate-500 dark:text-slate-400 shadow-sm">
                {{ __('Belum ada data Projek P5 untuk peserta didik ini pada tahun ajaran terkait.') }}
            </div>
        @endforelse
    </div>
</x-app-layout>
