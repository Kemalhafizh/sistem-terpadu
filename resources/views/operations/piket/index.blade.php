<x-app-layout>
    @php
        $summary = $board['summary'] ?? [];
        $dutyTeachers = $board['duty_teachers'] ?? collect();
        $teachersOnLeave = $board['teachers_on_leave'] ?? collect();
        $unassignedSlots = $board['unassigned_slots'] ?? [];
        $overdueSessions = $board['overdue_sessions'] ?? collect();
        $substitutions = $board['substitutions'] ?? collect();
        $dailyLog = $board['daily_log'] ?? null;
        $currentUserId = (int) auth()->id();

        $modeLabels = [
            'inval_teacher' => __('Guru Pengganti (Inval)'),
            'independent_task' => __('Tugas Mandiri'),
            'merged_class' => __('Penggabungan Kelas'),
        ];
        $subStatusLabels = [
            'pending' => __('Menunggu'),
            'assigned' => __('Ditugaskan'),
            'completed' => __('Selesai'),
            'cancelled' => __('Dibatalkan'),
        ];
        $subStatusStyles = [
            'pending' => 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300',
            'assigned' => 'bg-primary-50 dark:bg-primary-950/40 text-primary-700 dark:text-primary-300',
            'completed' => 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300',
            'cancelled' => 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400',
        ];
        $logStatusLabels = [
            'draft' => __('Draf'),
            'submitted' => __('Diajukan'),
            'reviewed' => __('Ditinjau Pimpinan'),
        ];
        $logStatusStyles = [
            'draft' => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300',
            'submitted' => 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300',
            'reviewed' => 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300',
        ];

        $initialTab = 'slots';
        if ($errors->hasAny(['day_of_week', 'user_id', 'role_type'])) {
            $initialTab = 'roster';
        } elseif ($errors->hasAny(['summary_notes', 'incidents_notes', 'guest_count', 'empty_class_count', 'review_notes'])) {
            $initialTab = 'log';
        } elseif (request()->query('tab') && in_array(request()->query('tab'), ['slots', 'substitutions', 'log', 'roster'], true)) {
            $initialTab = (string) request()->query('tab');
        }
    @endphp

    <x-slot name="header">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <h1 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                        {{ __('Papan Operasional Piket Harian') }}
                    </h1>
                    @if ($canManageDuty)
                        <span class="px-2.5 py-0.5 rounded-md bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 text-xs font-semibold">
                            {{ __('Akses Kelola Piket Aktif') }}
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-md bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 text-xs font-medium">
                            {{ __('Mode Pantau') }}
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    {{ __('Koordinasi guru piket harian, penugasan guru pengganti (inval), pemantauan kelas kosong, dan buku piket terverifikasi.') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('piket.gate-passes.index', ['date' => $selectedDate]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z"></path></svg>
                    <span>{{ __('Gate Pass & Gerbang') }}</span>
                </a>
                <a href="{{ route('piket.substitutions.recap') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors">
                    <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                    <span>{{ __('Rekap Inval Bulanan') }}</span>
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6" x-data="{ activeTab: @js($initialTab) }">
        @if (session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm" role="alert">
                <p class="font-semibold mb-1">{{ __('Periksa kembali input berikut:') }}</p>
                <ul class="list-disc ps-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Filter Tanggal & Guru Piket Bertugas --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <form method="GET" action="{{ route('piket.index') }}" class="flex flex-wrap items-end gap-3">
                <div>
                    <label for="piket-date" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
                        {{ __('Tanggal Operasional') }} ({{ $board['day_name'] ?? '-' }})
                    </label>
                    <input
                        id="piket-date"
                        type="date"
                        name="date"
                        value="{{ $selectedDate }}"
                        class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"
                    >
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 dark:bg-slate-100 hover:bg-slate-800 dark:hover:bg-white text-white dark:text-slate-900 text-xs font-semibold transition-colors">
                    {{ __('Tampilkan Papan') }}
                </button>
            </form>

            <div class="flex flex-wrap items-center gap-2">
                <span class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Guru Piket Aktif:') }}</span>
                @forelse ($dutyTeachers as $dt)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-medium {{ $dt->role_type === 'koordinator' ? 'bg-primary-50 dark:bg-primary-950/40 border-primary-200 dark:border-primary-800 text-primary-800 dark:text-primary-200' : 'bg-slate-50 dark:bg-slate-900 border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200' }}">
                        <span>{{ $dt->user?->name ?? __('Guru') }}</span>
                        @if ($dt->role_type === 'koordinator')
                            <span class="text-[10px] font-semibold uppercase tracking-wide opacity-80">({{ __('Koordinator') }})</span>
                        @endif
                    </span>
                @empty
                    <span class="text-xs text-slate-400 dark:text-slate-500">{{ __('Belum ada guru piket terjadwal pada hari ini.') }}</span>
                @endforelse
            </div>
        </div>

        {{-- Ringkasan 8 Metrik Operasional --}}
        @php
            $metricCards = [
                ['label' => __('Guru Piket'), 'value' => $summary['duty_teacher_count'] ?? 0, 'tone' => 'text-slate-900 dark:text-slate-100'],
                ['label' => __('Guru Izin / Cuti'), 'value' => $summary['teachers_on_leave_count'] ?? 0, 'tone' => 'text-amber-700 dark:text-amber-300'],
                ['label' => __('Slot Belum Diinval'), 'value' => $summary['unassigned_slots_count'] ?? 0, 'tone' => ($summary['unassigned_slots_count'] ?? 0) > 0 ? 'text-rose-700 dark:text-rose-300' : 'text-emerald-700 dark:text-emerald-300'],
                ['label' => __('Penugasan Inval'), 'value' => $summary['substitutions_count'] ?? 0, 'tone' => 'text-primary-700 dark:text-primary-300'],
                ['label' => __('Peringatan Kelas Kosong'), 'value' => $summary['empty_class_count'] ?? 0, 'tone' => ($summary['empty_class_count'] ?? 0) > 0 ? 'text-rose-700 dark:text-rose-300' : 'text-slate-900 dark:text-slate-100'],
                ['label' => __('Gate Pass Aktif'), 'value' => $summary['active_gate_passes_count'] ?? 0, 'tone' => 'text-slate-900 dark:text-slate-100'],
                ['label' => __('Sedang Di Luar Gerbang'), 'value' => $summary['checked_out_count'] ?? 0, 'tone' => 'text-amber-700 dark:text-amber-300'],
                ['label' => __('Terlambat Pagi'), 'value' => $summary['tardy_count'] ?? 0, 'tone' => 'text-slate-900 dark:text-slate-100'],
            ];
        @endphp
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
            @foreach ($metricCards as $card)
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                    <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400 leading-snug">{{ $card['label'] }}</p>
                    <p class="text-2xl font-bold tabular-nums mt-1.5 {{ $card['tone'] }}">{{ $card['value'] }}</p>
                </div>
            @endforeach
        </div>

        {{-- Navigasi Tab Operasional --}}
        <div class="border-b border-slate-200 dark:border-slate-700 flex flex-wrap gap-2" role="tablist">
            <button
                type="button"
                role="tab"
                @click="activeTab = 'slots'"
                :class="activeTab === 'slots' ? 'border-primary-600 text-primary-700 dark:text-primary-300 bg-primary-50/50 dark:bg-primary-950/30' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'"
                class="px-4 py-2.5 text-xs font-semibold border-b-2 rounded-t-lg transition-colors"
            >
                {{ __('Guru Izin & Slot Kosong') }} ({{ count($unassignedSlots) }})
            </button>
            <button
                type="button"
                role="tab"
                @click="activeTab = 'substitutions'"
                :class="activeTab === 'substitutions' ? 'border-primary-600 text-primary-700 dark:text-primary-300 bg-primary-50/50 dark:bg-primary-950/30' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'"
                class="px-4 py-2.5 text-xs font-semibold border-b-2 rounded-t-lg transition-colors"
            >
                {{ __('Penugasan Inval Hari Ini') }} ({{ $substitutions->count() }})
            </button>
            <button
                type="button"
                role="tab"
                @click="activeTab = 'log'"
                :class="activeTab === 'log' ? 'border-primary-600 text-primary-700 dark:text-primary-300 bg-primary-50/50 dark:bg-primary-950/30' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'"
                class="px-4 py-2.5 text-xs font-semibold border-b-2 rounded-t-lg transition-colors"
            >
                {{ __('Buku Piket Harian') }}
            </button>
            <button
                type="button"
                role="tab"
                @click="activeTab = 'roster'"
                :class="activeTab === 'roster' ? 'border-primary-600 text-primary-700 dark:text-primary-300 bg-primary-50/50 dark:bg-primary-950/30' : 'border-transparent text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'"
                class="px-4 py-2.5 text-xs font-semibold border-b-2 rounded-t-lg transition-colors"
            >
                {{ __('Roster Mingguan') }} ({{ $schedules->count() }})
            </button>
        </div>

        {{-- TAB 1: Guru Izin, Slot Kosong & Peringatan Sesi Terlambat --}}
        <section x-show="activeTab === 'slots'" class="space-y-6">
            {{-- Slot Pelajaran Belum Terisi Inval --}}
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm space-y-4">
                <div class="flex items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Slot Jam Pelajaran Membutuhkan Pengganti') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Daftar kelas dari guru yang izin/cuti hari ini dan belum ditetapkan penugasan inval.') }}</p>
                    </div>
                    <span class="text-xs font-semibold tabular-nums text-slate-500 dark:text-slate-400">{{ count($unassignedSlots) }} {{ __('slot') }}</span>
                </div>

                @forelse ($unassignedSlots as $slot)
                    <div
                        class="border border-slate-200 dark:border-slate-700 rounded-xl p-4 space-y-4"
                        x-data="{ mode: '{{ old('schedule_id') == $slot['schedule_id'] ? old('mode', 'inval_teacher') : 'inval_teacher' }}' }"
                    >
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="px-2 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 font-semibold tabular-nums">
                                        {{ __('Jam ke') }} {{ $slot['session_start'] }}–{{ $slot['session_end'] }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold">
                                        {{ $slot['classroom_name'] ?? '-' }}
                                    </span>
                                    @if (!empty($slot['leave_type']))
                                        <span class="px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 font-medium">
                                            {{ $slot['leave_type'] }}
                                        </span>
                                    @endif
                                </div>
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $slot['subject_name'] ?? __('Mata Pelajaran') }} &middot; {{ __('Pengampu Asal:') }} {{ $slot['teacher_name'] ?? '-' }}
                                </h3>
                                @if (!empty($slot['leave_reason']))
                                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Alasan izin:') }} {{ $slot['leave_reason'] }}</p>
                                @endif
                            </div>
                        </div>

                        @if ($canManageDuty)
                            <form method="POST" action="{{ route('piket.substitutions.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 pt-3 border-t border-slate-100 dark:border-slate-700/70">
                                @csrf
                                <input type="hidden" name="duty_date" value="{{ $selectedDate }}">
                                <input type="hidden" name="schedule_id" value="{{ $slot['schedule_id'] }}">
                                @if (!empty($slot['leave_request_id']))
                                    <input type="hidden" name="leave_request_id" value="{{ $slot['leave_request_id'] }}">
                                @endif

                                <div class="md:col-span-3">
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Mode Penanganan') }}</label>
                                    <select name="mode" x-model="mode" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                        <option value="inval_teacher">{{ __('Guru Pengganti (Inval)') }}</option>
                                        <option value="independent_task">{{ __('Tugas Mandiri') }}</option>
                                        <option value="merged_class">{{ __('Penggabungan Kelas') }}</option>
                                    </select>
                                </div>

                                <div class="md:col-span-4" x-show="mode === 'inval_teacher' || mode === 'merged_class'">
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Pilih Guru Pengganti') }}</label>
                                    <select name="substitute_teacher_id" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                        <option value="">{{ __('-- Pilih Guru --') }}</option>
                                        @foreach ($teachers as $teacher)
                                            @if ((int) $teacher->id !== (int) ($slot['teacher_id'] ?? 0))
                                                <option value="{{ $teacher->id }}" @selected((int) old('schedule_id') === (int) $slot['schedule_id'] && (int) old('substitute_teacher_id') === (int) $teacher->id)>
                                                    {{ $teacher->name }}
                                                </option>
                                            @endif
                                        @endforeach
                                    </select>
                                </div>

                                <div class="md:col-span-4" x-show="mode === 'independent_task'" style="display: none;">
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Instruksi Tugas Mandiri') }}</label>
                                    <input
                                        type="text"
                                        name="task_instruction"
                                        value="{{ (int) old('schedule_id') === (int) $slot['schedule_id'] ? old('task_instruction') : '' }}"
                                        placeholder="{{ __('Contoh: Kerjakan LKS halaman 42 dan kumpulkan ke ketua kelas') }}"
                                        class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs"
                                    >
                                </div>

                                <div class="md:col-span-3">
                                    <label class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Catatan Piket') }}</label>
                                    <input
                                        type="text"
                                        name="notes"
                                        value="{{ (int) old('schedule_id') === (int) $slot['schedule_id'] ? old('notes') : '' }}"
                                        placeholder="{{ __('Catatan tambahan (opsional)') }}"
                                        class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs"
                                    >
                                </div>

                                <div class="md:col-span-2 flex items-end">
                                    <button type="submit" class="w-full px-3 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                                        {{ __('Tetapkan Inval') }}
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @empty
                    <div class="p-6 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-dashed border-slate-200 dark:border-slate-700 text-center">
                        <p class="text-sm font-medium text-slate-600 dark:text-slate-300">{{ __('Semua slot pelajaran guru izin pada tanggal ini sudah tertangani.') }}</p>
                    </div>
                @endforelse
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                {{-- Daftar Guru Izin / Cuti --}}
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm space-y-3">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Guru Izin / Dinas Luar Disetujui') }}</h3>
                    @forelse ($teachersOnLeave as $leave)
                        <div class="p-3.5 rounded-lg border border-slate-200 dark:border-slate-700 flex items-start justify-between gap-3">
                            <div>
                                <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $leave->employee?->user?->name ?? __('Guru') }}</p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ $leave->reason ?: '-' }}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 text-xs font-medium shrink-0">
                                {{ $leave->type }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Tidak ada guru yang tercatat izin atau dinas luar pada tanggal ini.') }}</p>
                    @endforelse
                </div>

                {{-- Peringatan Sesi Kelas Belum Dimulai (>15 menit) --}}
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm space-y-3">
                    <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Peringatan Kelas Belum Dimulai (> 15 Menit)') }}</h3>
                    @forelse ($overdueSessions as $session)
                        <div class="p-3.5 rounded-lg border border-rose-200 dark:border-rose-800/60 bg-rose-50/40 dark:bg-rose-950/20 flex items-start justify-between gap-3">
                            <div class="space-y-1">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                        {{ $session->classroom?->name ?? '-' }} &middot; {{ $session->subject?->name ?? '-' }}
                                    </span>
                                    @if ($session->substitute_teacher_id)
                                        <span class="px-2 py-0.5 rounded-md bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 text-[11px] font-semibold">
                                            {{ __('Menggantikan / Inval') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-slate-600 dark:text-slate-400">
                                    {{ __('Guru:') }} {{ $session->substituteTeacher?->name ?? $session->teacher?->name ?? '-' }}
                                </p>
                            </div>
                            <span class="text-xs font-semibold tabular-nums text-rose-700 dark:text-rose-300 shrink-0">
                                {{ __('Jam ke') }} {{ $session->jam_ke ?? '-' }}
                            </span>
                        </div>
                    @empty
                        <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Tidak ada sesi kelas yang melewati batas toleransi keterlambatan mulai.') }}</p>
                    @endforelse
                </div>
            </div>
        </section>

        {{-- TAB 2: Penugasan Guru Pengganti (Inval) Hari Ini --}}
        <section x-show="activeTab === 'substitutions'" style="display: none;" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm space-y-4">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Daftar Penugasan Guru Pengganti (Inval)') }}</h2>
                <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $substitutions->count() }} {{ __('penugasan') }}</span>
            </div>

            @forelse ($substitutions as $sub)
                <div class="border border-slate-200 dark:border-slate-700 rounded-xl p-4 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                    <div class="space-y-1.5">
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <span class="px-2 py-0.5 rounded-md bg-amber-100 dark:bg-amber-900/50 text-amber-800 dark:text-amber-200 font-semibold">
                                {{ __('Menggantikan / Inval') }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-medium">
                                {{ $modeLabels[$sub->mode] ?? $sub->mode }}
                            </span>
                            <span class="px-2 py-0.5 rounded-md font-semibold {{ $subStatusStyles[$sub->status] ?? $subStatusStyles['assigned'] }}">
                                {{ $subStatusLabels[$sub->status] ?? $sub->status }}
                            </span>
                            @if ($sub->schedule)
                                <span class="text-slate-500 dark:text-slate-400 tabular-nums">
                                    {{ __('Jam ke') }} {{ $sub->schedule->session_start }}–{{ $sub->schedule->session_end }}
                                </span>
                            @endif
                        </div>
                        <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            {{ $sub->classroom?->name ?? '-' }} &middot; {{ $sub->subject?->name ?? '-' }}
                        </p>
                        <p class="text-xs text-slate-600 dark:text-slate-400">
                            {{ __('Pengampu Asal:') }} <span class="font-medium text-slate-800 dark:text-slate-200">{{ $sub->originalTeacher?->name ?? '-' }}</span>
                            @if ($sub->substituteTeacher)
                                &middot; {{ __('Pengganti:') }} <span class="font-medium text-slate-800 dark:text-slate-200">{{ $sub->substituteTeacher->name }}</span>
                            @endif
                        </p>
                        @if ($sub->task_instruction)
                            <p class="text-xs text-slate-600 dark:text-slate-300">{{ __('Tugas Mandiri:') }} {{ $sub->task_instruction }}</p>
                        @endif
                        @if ($sub->notes)
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Catatan:') }} {{ $sub->notes }}</p>
                        @endif
                    </div>

                    @if ($canManageDuty && ! in_array($sub->status, ['completed', 'cancelled'], true))
                        <form method="POST" action="{{ route('piket.substitutions.cancel', $sub) }}" class="flex flex-wrap items-center gap-2 shrink-0">
                            @csrf
                            <input
                                type="text"
                                name="reason"
                                placeholder="{{ __('Alasan pembatalan (opsional)') }}"
                                class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs"
                            >
                            <button type="submit" class="px-3 py-2 rounded-lg border border-rose-300 dark:border-rose-700 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-semibold transition-colors">
                                {{ __('Batalkan Inval') }}
                            </button>
                        </form>
                    @endif
                </div>
            @empty
                <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Belum ada penugasan guru pengganti pada tanggal ini.') }}</p>
            @endforelse
        </section>

        {{-- TAB 3: Buku Piket Harian (draft -> submitted -> reviewed) --}}
        <section x-show="activeTab === 'log'" style="display: none;" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="lg:col-span-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm space-y-5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Buku Piket Harian') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Alur pencatatan harian: Draf -> Diajukan -> Ditinjau Pimpinan (maker-checker).') }}</p>
                    </div>
                    @if ($dailyLog)
                        <span class="px-2.5 py-1 rounded-md text-xs font-semibold {{ $logStatusStyles[$dailyLog->status] ?? $logStatusStyles['draft'] }}">
                            {{ $logStatusLabels[$dailyLog->status] ?? $dailyLog->status }}
                        </span>
                    @else
                        <span class="px-2.5 py-1 rounded-md text-xs font-medium bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300">
                            {{ __('Belum Dicatat') }}
                        </span>
                    @endif
                </div>

                @if ($canManageDuty && (! $dailyLog || $dailyLog->status !== 'reviewed'))
                    <form method="POST" action="{{ route('piket.daily-logs.store') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="duty_date" value="{{ $selectedDate }}">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="guest_count" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Jumlah Tamu Sekolah') }}</label>
                                <input
                                    id="guest_count"
                                    type="number"
                                    min="0"
                                    max="5000"
                                    name="guest_count"
                                    value="{{ old('guest_count', $dailyLog?->guest_count ?? 0) }}"
                                    class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm tabular-nums"
                                >
                            </div>
                            <div>
                                <label for="empty_class_count" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Jumlah Kelas Kosong Tercatat') }}</label>
                                <input
                                    id="empty_class_count"
                                    type="number"
                                    min="0"
                                    max="500"
                                    name="empty_class_count"
                                    value="{{ old('empty_class_count', $dailyLog?->empty_class_count ?? ($summary['empty_class_count'] ?? 0)) }}"
                                    class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm tabular-nums"
                                >
                            </div>
                        </div>

                        <div>
                            <label for="summary_notes" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Ringkasan Pelaksanaan KBM & Piket') }}</label>
                            <textarea
                                id="summary_notes"
                                name="summary_notes"
                                rows="4"
                                class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"
                                placeholder="{{ __('Catat kondisi umum KBM, kedisiplinan gerbang, dan penanganan kelas kosong...') }}"
                            >{{ old('summary_notes', $dailyLog?->summary_notes ?? '') }}</textarea>
                        </div>

                        <div>
                            <label for="incidents_notes" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Catatan Insiden / Kejadian Khusus') }}</label>
                            <textarea
                                id="incidents_notes"
                                name="incidents_notes"
                                rows="3"
                                class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"
                                placeholder="{{ __('Catat insiden sarpras, kesehatan siswa, atau kejadian lapangan bila ada...') }}"
                            >{{ old('incidents_notes', $dailyLog?->incidents_notes ?? '') }}</textarea>
                        </div>

                        <div class="flex flex-wrap items-center gap-3">
                            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 dark:bg-slate-100 hover:bg-slate-800 dark:hover:bg-white text-white dark:text-slate-900 text-xs font-semibold transition-colors">
                                {{ __('Simpan Draf Buku Piket') }}
                            </button>
                        </div>
                    </form>
                @elseif ($dailyLog)
                    <dl class="space-y-3 text-sm">
                        <div class="grid grid-cols-2 gap-4 p-3 rounded-lg bg-slate-50 dark:bg-slate-900/50">
                            <div>
                                <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Jumlah Tamu Sekolah') }}</dt>
                                <dd class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums mt-0.5">{{ $dailyLog->guest_count }}</dd>
                            </div>
                            <div>
                                <dt class="text-xs text-slate-500 dark:text-slate-400">{{ __('Jumlah Kelas Kosong Tercatat') }}</dt>
                                <dd class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums mt-0.5">{{ $dailyLog->empty_class_count }}</dd>
                            </div>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Ringkasan Pelaksanaan KBM & Piket') }}</dt>
                            <dd class="mt-1 text-slate-800 dark:text-slate-200 whitespace-pre-line">{{ $dailyLog->summary_notes ?: '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Catatan Insiden / Kejadian Khusus') }}</dt>
                            <dd class="mt-1 text-slate-800 dark:text-slate-200 whitespace-pre-line">{{ $dailyLog->incidents_notes ?: '-' }}</dd>
                        </div>
                    </dl>
                @else
                    <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Belum ada catatan buku piket harian pada tanggal ini.') }}</p>
                @endif
            </div>

            {{-- Panel Pengajuan & Tinjauan Pimpinan (Maker-Checker) --}}
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm space-y-4">
                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Status Pengesahan Buku Piket') }}</h3>

                @if ($dailyLog)
                    <dl class="space-y-2 text-xs">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Penyusun') }}</dt>
                            <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $dailyLog->coordinator?->name ?? '-' }}</dd>
                        </div>
                        @if ($dailyLog->submitted_at)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 dark:text-slate-400">{{ __('Diajukan pada') }}</dt>
                                <dd class="font-medium text-slate-800 dark:text-slate-200 tabular-nums">{{ $dailyLog->submitted_at->format('d/m/Y H:i') }}</dd>
                            </div>
                        @endif
                        @if ($dailyLog->reviewed_at)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 dark:text-slate-400">{{ __('Ditinjau oleh') }}</dt>
                                <dd class="font-medium text-slate-800 dark:text-slate-200">{{ $dailyLog->reviewer?->name ?? '-' }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 dark:text-slate-400">{{ __('Waktu Tinjauan') }}</dt>
                                <dd class="font-medium text-slate-800 dark:text-slate-200 tabular-nums">{{ $dailyLog->reviewed_at->format('d/m/Y H:i') }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($dailyLog->review_notes)
                        <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-xs text-emerald-800 dark:text-emerald-200">
                            <p class="font-semibold mb-0.5">{{ __('Catatan Tinjauan Pimpinan') }}</p>
                            <p>{{ $dailyLog->review_notes }}</p>
                        </div>
                    @endif

                    @if ($canManageDuty && $dailyLog->status === 'draft')
                        <form method="POST" action="{{ route('piket.daily-logs.submit', $dailyLog) }}" class="pt-2 border-t border-slate-100 dark:border-slate-700">
                            @csrf
                            <button type="submit" class="w-full px-4 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                                {{ __('Ajukan untuk Tinjauan Pimpinan') }}
                            </button>
                        </form>
                    @endif

                    @if ($canReviewLog && $dailyLog->status === 'submitted')
                        @if ((int) $dailyLog->coordinator_id !== $currentUserId)
                            <form method="POST" action="{{ route('piket.daily-logs.review', $dailyLog) }}" class="space-y-3 pt-3 border-t border-slate-100 dark:border-slate-700">
                                @csrf
                                <div>
                                    <label for="review_notes" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Catatan Tinjauan Pimpinan') }}</label>
                                    <textarea
                                        id="review_notes"
                                        name="review_notes"
                                        rows="3"
                                        class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs"
                                        placeholder="{{ __('Catatan evaluasi atau tindak lanjut (opsional)') }}"
                                    ></textarea>
                                </div>
                                <button type="submit" class="w-full px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors">
                                    {{ __('Sahkan & Tinjau Buku Piket') }}
                                </button>
                            </form>
                        @else
                            <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-200">
                                {{ __('Sesuai prinsip maker-checker, penyusun buku piket tidak dapat meninjau laporannya sendiri. Menunggu pimpinan lain.') }}
                            </div>
                        @endif
                    @endif
                @else
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Simpan draf buku piket terlebih dahulu sebelum mengajukan ke pimpinan.') }}</p>
                @endif
            </div>
        </section>

        {{-- TAB 4: Roster Mingguan Guru Piket --}}
        <section x-show="activeTab === 'roster'" style="display: none;" class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <div class="{{ $canManageSchedules ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm space-y-4">
                <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Roster Mingguan Guru Piket') }}</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    @foreach ($dayLabels as $dayNumber => $dayName)
                        @php
                            $dayItems = $schedules->where('day_of_week', $dayNumber);
                        @endphp
                        <div class="border border-slate-200 dark:border-slate-700 rounded-xl p-4 space-y-2.5">
                            <div class="flex items-center justify-between">
                                <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __($dayName) }}</h3>
                                <span class="text-[11px] font-medium text-slate-500 dark:text-slate-400 tabular-nums">{{ $dayItems->count() }} {{ __('guru') }}</span>
                            </div>
                            @forelse ($dayItems as $sched)
                                <div class="flex items-center justify-between gap-2 p-2.5 rounded-lg bg-slate-50 dark:bg-slate-900/50">
                                    <div class="min-w-0">
                                        <p class="text-xs font-semibold text-slate-800 dark:text-slate-100 truncate">{{ $sched->user?->name ?? '-' }}</p>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                            {{ $sched->role_type === 'koordinator' ? __('Koordinator') : __('Anggota') }}
                                            @if ($sched->notes)
                                                &middot; {{ $sched->notes }}
                                            @endif
                                        </p>
                                    </div>
                                    @if ($canManageSchedules)
                                        <form method="POST" action="{{ route('piket.schedules.destroy', $sched) }}" class="shrink-0">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2 py-1 rounded-md text-[11px] font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/40 transition-colors">
                                                {{ __('Hapus') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            @empty
                                <p class="text-xs text-slate-400 dark:text-slate-500">{{ __('Belum ada jadwal.') }}</p>
                            @endforelse
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($canManageSchedules)
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm space-y-4">
                    <div>
                        <h3 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Atur Roster Guru Piket') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Guru yang terdaftar otomatis menerima hak kelola piket pada hari bertugasnya.') }}</p>
                    </div>
                    <form method="POST" action="{{ route('piket.schedules.store') }}" class="space-y-3.5">
                        @csrf
                        <div>
                            <label for="roster-day" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Hari Piket') }}</label>
                            <select id="roster-day" name="day_of_week" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                @foreach ($dayLabels as $dayNumber => $dayName)
                                    <option value="{{ $dayNumber }}" @selected((int) old('day_of_week', 1) === $dayNumber)>{{ __($dayName) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="roster-user" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Guru / Staf') }}</label>
                            <select id="roster-user" name="user_id" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                <option value="">{{ __('-- Pilih Guru --') }}</option>
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}" @selected((int) old('user_id') === (int) $teacher->id)>{{ $teacher->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="roster-role" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Peran Piket') }}</label>
                            <select id="roster-role" name="role_type" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                <option value="koordinator" @selected(old('role_type') === 'koordinator')>{{ __('Koordinator') }}</option>
                                <option value="anggota" @selected(old('role_type', 'anggota') === 'anggota')>{{ __('Anggota') }}</option>
                            </select>
                        </div>

                        <div>
                            <label for="roster-notes" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Catatan') }}</label>
                            <input
                                id="roster-notes"
                                type="text"
                                name="notes"
                                value="{{ old('notes') }}"
                                placeholder="{{ __('Contoh: Koordinator Piket Pagi') }}"
                                class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"
                            >
                        </div>

                        <button type="submit" class="w-full px-4 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                            {{ __('Simpan Jadwal Piket') }}
                        </button>
                    </form>
                </div>
            @endif
        </section>
    </div>
</x-app-layout>
