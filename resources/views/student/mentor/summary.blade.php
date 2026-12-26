<x-app-layout>
    @php
        $studentInfo = $summary['student'] ?? [];
        $assignmentInfo = $summary['assignment'] ?? null;
        $attendance = $summary['attendance_last_30_days'] ?? [];
        $discipline = $summary['discipline'] ?? [];
        $busi = $summary['busi'] ?? [];
        $habitAverages = $summary['habit_7_kasiat_averages'] ?? [];
        $recentLogs = $summary['recent_logs'] ?? collect();

        $domainLabels = [
            \App\Models\MentorMentoringLog::DOMAIN_AKADEMIK => __('Akademik'),
            \App\Models\MentorMentoringLog::DOMAIN_IBADAH_BUSI => __('Ibadah & BUSI'),
            \App\Models\MentorMentoringLog::DOMAIN_KARAKTER_7_KASIAT => __('Karakter 7 KASIAT'),
            \App\Models\MentorMentoringLog::DOMAIN_KESEHATAN_MENTAL => __('Kesehatan Mental'),
            \App\Models\MentorMentoringLog::DOMAIN_KARIER_PTN => __('Karier & Perguruan Tinggi'),
        ];

        $habitLabels = [
            'bangun_pagi' => __('Bangun Pagi'),
            'beribadah' => __('Beribadah'),
            'berolahraga' => __('Berolahraga'),
            'makan_sehat' => __('Makan Sehat & Bergizi'),
            'gemar_belajar' => __('Gemar Belajar'),
            'bermasyarakat' => __('Bermasyarakat'),
            'tidur_cepat' => __('Tidur Cepat'),
        ];

        $certStatusLabels = [
            'passed' => __('Lulus & Disahkan'),
            'in_progress' => __('Dalam Penilaian'),
            'remedial' => __('Pembinaan / Remedial'),
        ];
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                    {{ __('Ringkasan 360° Siswa Bimbingan:') }} {{ $studentInfo['name'] ?? '-' }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Kelas:') }} {{ $studentInfo['classroom_name'] ?? '-' }}
                    @if (! empty($studentInfo['nis']))
                        &middot; {{ __('NIS:') }} {{ $studentInfo['nis'] }}
                    @endif
                    @if ($assignmentInfo)
                        &middot; {{ __('Guru Wali:') }} {{ $assignmentInfo['teacher_name'] ?? '-' }}
                    @endif
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('mentor.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold hover:bg-slate-800 dark:hover:bg-white transition-colors">
                    {{ __('Kembali ke Daftar Bimbingan') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if (session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-800 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-sm text-rose-800 dark:text-rose-300 space-y-1">
                <p class="font-semibold">{{ __('Terdapat kesalahan pada data yang dikirim:') }}</p>
                <ul class="list-disc list-inside text-xs space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- 360-Degree Snapshot Grid --}}
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            {{-- Presensi 30 Hari --}}
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Kehadiran 30 Hari Terakhir') }}</h2>
                <div class="grid grid-cols-5 gap-2 text-center">
                    <div class="p-2 rounded-lg bg-emerald-50 dark:bg-emerald-950/30">
                        <p class="text-base font-bold text-emerald-700 dark:text-emerald-300 tabular-nums">{{ $attendance['hadir'] ?? 0 }}</p>
                        <p class="text-[10px] text-slate-600 dark:text-slate-400">{{ __('Hadir') }}</p>
                    </div>
                    <div class="p-2 rounded-lg bg-amber-50 dark:bg-amber-950/30">
                        <p class="text-base font-bold text-amber-700 dark:text-amber-300 tabular-nums">{{ $attendance['telat'] ?? 0 }}</p>
                        <p class="text-[10px] text-slate-600 dark:text-slate-400">{{ __('Telat') }}</p>
                    </div>
                    <div class="p-2 rounded-lg bg-sky-50 dark:bg-sky-950/30">
                        <p class="text-base font-bold text-sky-700 dark:text-sky-300 tabular-nums">{{ $attendance['sakit'] ?? 0 }}</p>
                        <p class="text-[10px] text-slate-600 dark:text-slate-400">{{ __('Sakit') }}</p>
                    </div>
                    <div class="p-2 rounded-lg bg-slate-100 dark:bg-slate-900">
                        <p class="text-base font-bold text-slate-700 dark:text-slate-300 tabular-nums">{{ $attendance['izin'] ?? 0 }}</p>
                        <p class="text-[10px] text-slate-600 dark:text-slate-400">{{ __('Izin') }}</p>
                    </div>
                    <div class="p-2 rounded-lg bg-rose-50 dark:bg-rose-950/30">
                        <p class="text-base font-bold text-rose-700 dark:text-rose-300 tabular-nums">{{ $attendance['alpha'] ?? 0 }}</p>
                        <p class="text-[10px] text-slate-600 dark:text-slate-400">{{ __('Alpha') }}</p>
                    </div>
                </div>
            </div>

            {{-- Poin Kedisiplinan --}}
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Poin Kedisiplinan & Prestasi') }}</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div class="p-3 rounded-lg bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200/70 dark:border-emerald-800/60">
                        <p class="text-xs text-emerald-700 dark:text-emerald-300">{{ __('Poin Prestasi') }}</p>
                        <p class="text-2xl font-bold text-emerald-800 dark:text-emerald-200 tabular-nums mt-0.5">+{{ $discipline['reward_points'] ?? 0 }}</p>
                    </div>
                    <div class="p-3 rounded-lg bg-rose-50 dark:bg-rose-950/30 border border-rose-200/70 dark:border-rose-800/60">
                        <p class="text-xs text-rose-700 dark:text-rose-300">{{ __('Poin Pelanggaran') }}</p>
                        <p class="text-2xl font-bold text-rose-800 dark:text-rose-200 tabular-nums mt-0.5">{{ $discipline['penalty_points'] ?? 0 }}</p>
                    </div>
                </div>
            </div>

            {{-- Program BUSI & Syahadah --}}
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-3">
                <h2 class="text-xs font-semibold uppercase tracking-wider text-slate-500 dark:text-slate-400">{{ __('Program BUSI, Tahfidz & Syahadah') }}</h2>
                <div class="flex flex-wrap gap-2 text-xs tabular-nums">
                    <span class="px-2.5 py-1 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-300 border border-sky-200 dark:border-sky-800 font-semibold">
                        {{ __("Uzur Syar'i:") }} {{ $busi['uzur_syari_count'] ?? 0 }}
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800 font-semibold">
                        {{ __('Izin BUSI:') }} {{ $busi['izin_count'] ?? 0 }}
                    </span>
                    <span class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800 font-semibold">
                        {{ __('Tidak Hadir:') }} {{ $busi['tidak_hadir_count'] ?? 0 }}
                    </span>
                </div>
                <p class="text-xs text-slate-600 dark:text-slate-300">
                    {{ __('Setoran Tahfidz:') }} <strong class="tabular-nums">{{ $busi['tahfidz_logs_count'] ?? 0 }}</strong>
                    @if (($busi['tahfidz_juz_achieved'] ?? null) !== null)
                        &middot; {{ __('Capaian:') }} <strong class="tabular-nums">{{ number_format((float) $busi['tahfidz_juz_achieved'], 2) }} {{ __('Juz') }}</strong>
                    @endif
                </p>
                <p class="text-xs text-slate-600 dark:text-slate-300">
                    {{ __('Status Syahadah:') }}
                    <strong>{{ $certStatusLabels[$busi['certification_status'] ?? ''] ?? __('Belum Dinilai') }}</strong>
                </p>
            </div>
        </div>

        {{-- Profil Kebiasaan 7 KASIAT --}}
        <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Rata-Rata 7 Kebiasaan Anak Indonesia Hebat (7 KASIAT)') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400">{{ __('Skala penilaian 1 (Perlu Pendampingan) hingga 4 (Membudaya) dari riwayat sesi bimbingan.') }}</p>
                </div>
                <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $summary['mentoring_logs_count'] ?? 0 }} {{ __('sesi tercatat') }}</span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3.5">
                @foreach ($habitKeys as $key)
                    @php
                        $avg = $habitAverages[$key] ?? null;
                        $pct = $avg !== null ? min(100, max(0, round(((float) $avg / 4.0) * 100))) : 0;
                    @endphp
                    <div class="p-3.5 rounded-lg bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 space-y-2">
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-slate-800 dark:text-slate-200">{{ $habitLabels[$key] ?? $key }}</span>
                            <span class="font-bold tabular-nums {{ $avg !== null ? 'text-primary-700 dark:text-primary-300' : 'text-slate-400' }}">
                                {{ $avg !== null ? number_format((float) $avg, 2).'/4' : '-' }}
                            </span>
                        </div>
                        <div class="h-2 w-full rounded-full bg-slate-200 dark:bg-slate-700 overflow-hidden">
                            <div class="h-full rounded-full bg-primary-600 dark:bg-primary-400" style="width: {{ $pct }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        {{-- Form Bimbingan 7 KASIAT & Riwayat --}}
        <div class="grid grid-cols-1 lg:grid-cols-5 gap-6 items-start">
            {{-- Form Catat Bimbingan --}}
            <div class="lg:col-span-2 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Catat Sesi Bimbingan & 7 KASIAT') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Dokumentasikan sesi pendampingan serta opsi eskalasi rahasia 1-klik ke Konselor BK.') }}</p>
                </div>

                @if ($assignmentInfo === null)
                    <div class="p-4 rounded-lg bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs text-amber-800 dark:text-amber-300">
                        {{ __('Siswa ini belum memiliki penugasan Guru Wali aktif sehingga catatan bimbingan belum dapat disimpan.') }}
                    </div>
                @else
                    <form
                        method="POST"
                        action="{{ route('mentor.logs.store') }}"
                        class="space-y-4"
                        x-data="{
                            escalateToBk: false,
                            visibleToParent: true,
                            onEscalateToggle() {
                                if (this.escalateToBk) {
                                    this.visibleToParent = false;
                                }
                            }
                        }"
                    >
                        @csrf
                        <input type="hidden" name="student_id" value="{{ $student->id }}">
                        <input type="hidden" name="visible_to_parent" value="1" :value="(visibleToParent && !escalateToBk) ? '1' : '0'">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="log-date" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Tanggal Sesi') }}</label>
                                <input id="log-date" type="date" name="session_date" value="{{ now()->toDateString() }}" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm tabular-nums">
                            </div>
                            <div>
                                <label for="log-domain" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Domain Bimbingan') }}</label>
                                <select id="log-domain" name="domain" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                    @foreach ($domains as $dom)
                                        <option value="{{ $dom }}">{{ $domainLabels[$dom] ?? $dom }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="space-y-2 pt-2 border-t border-slate-100 dark:border-slate-700">
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Skor 7 KASIAT (Opsional, 1-4)') }}</p>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                                @foreach ($habitKeys as $key)
                                    <div>
                                        <label for="habit-{{ $key }}" class="block text-[11px] font-medium text-slate-600 dark:text-slate-400 mb-1">{{ $habitLabels[$key] ?? $key }}</label>
                                        <select id="habit-{{ $key }}" name="habit_scores[{{ $key }}]" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                            <option value="">{{ __('Tidak Dinilai') }}</option>
                                            <option value="1">1 - {{ __('Perlu Pendampingan') }}</option>
                                            <option value="2">2 - {{ __('Mulai Terbiasa') }}</option>
                                            <option value="3">3 - {{ __('Konsisten') }}</option>
                                            <option value="4">4 - {{ __('Membudaya') }}</option>
                                        </select>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        <div>
                            <label for="log-summary" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Ringkasan Bimbingan') }}</label>
                            <textarea id="log-summary" name="summary" rows="3" required maxlength="4000" placeholder="{{ __('Tuliskan hasil observasi, capaian, atau kendala siswa...') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"></textarea>
                        </div>

                        <div>
                            <label for="log-followup" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Rencana Tindak Lanjut (Opsional)') }}</label>
                            <textarea id="log-followup" name="follow_up_action" rows="2" maxlength="2000" placeholder="{{ __('Langkah pendampingan bersama siswa/orang tua...') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"></textarea>
                        </div>

                        {{-- Eskalasi 1-Klik ke BK (Rahasia) --}}
                        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50 space-y-3">
                            <label class="flex items-start gap-2.5 cursor-pointer">
                                <input
                                    type="checkbox"
                                    name="escalate_to_bk"
                                    value="1"
                                    x-model="escalateToBk"
                                    @change="onEscalateToggle()"
                                    class="mt-0.5 rounded border-slate-300 dark:border-slate-600 text-rose-600 focus:ring-rose-500"
                                >
                                <span class="text-xs">
                                    <span class="font-semibold text-slate-900 dark:text-slate-100 block">{{ __('Eskalasi 1-Klik ke Konselor BK (Rahasia)') }}</span>
                                    <span class="text-slate-500 dark:text-slate-400">{{ __('Otomatis membuat sesi konseling BK bersifat rahasia dan menyembunyikan catatan ini dari portal orang tua.') }}</span>
                                </span>
                            </label>

                            <div x-show="escalateToBk" style="display: none;" class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-[11px] text-amber-800 dark:text-amber-300">
                                {{ __('Mode Rahasia BK aktif: catatan ini tidak akan ditampilkan kepada orang tua atau siswa.') }}
                            </div>

                            <label class="flex items-start gap-2.5" :class="escalateToBk ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'">
                                <input
                                    type="checkbox"
                                    x-model="visibleToParent"
                                    :disabled="escalateToBk"
                                    class="mt-0.5 rounded border-slate-300 dark:border-slate-600 text-primary-600 focus:ring-primary-500"
                                >
                                <span class="text-xs text-slate-700 dark:text-slate-300">
                                    {{ __('Tampilkan ringkasan bimbingan ini pada portal Orang Tua & Siswa') }}
                                </span>
                            </label>
                        </div>

                        <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                            {{ __('Simpan Catatan Bimbingan') }}
                        </button>
                    </form>
                @endif
            </div>

            {{-- Riwayat Bimbingan Terbaru --}}
            <div class="lg:col-span-3 bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Riwayat Catatan Bimbingan') }}</h2>
                    <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ count($recentLogs) }} {{ __('catatan') }}</span>
                </div>

                <div class="divide-y divide-slate-100 dark:divide-slate-700/70">
                    @forelse ($recentLogs as $log)
                        <article class="p-5 space-y-2.5">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="text-xs font-bold text-slate-900 dark:text-slate-100 tabular-nums">{{ $log->session_date }}</span>
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                        {{ $domainLabels[$log->domain] ?? $log->domain }}
                                    </span>
                                    @if ($log->escalated_to_bk)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800">
                                            {{ __('Eskalasi BK (Rahasia)') }}
                                        </span>
                                    @endif
                                    @if ($log->visible_to_parent)
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                            {{ __('Terlihat Orang Tua') }}
                                        </span>
                                    @else
                                        <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800">
                                            {{ __('Internal Sekolah') }}
                                        </span>
                                    @endif
                                </div>
                                <span class="text-[11px] text-slate-500 dark:text-slate-400">{{ $log->teacher?->name ?? '-' }}</span>
                            </div>

                            <p class="text-sm text-slate-800 dark:text-slate-200 leading-relaxed">{{ $log->summary }}</p>

                            @if ($log->follow_up_action)
                                <p class="text-xs text-slate-600 dark:text-slate-400">
                                    <strong class="text-slate-700 dark:text-slate-300">{{ __('Tindak Lanjut:') }}</strong> {{ $log->follow_up_action }}
                                </p>
                            @endif

                            @if (is_array($log->habit_scores) && count($log->habit_scores) > 0)
                                <div class="flex flex-wrap gap-1.5 pt-1">
                                    @foreach ($log->habit_scores as $hKey => $hScore)
                                        <span class="px-2 py-0.5 rounded bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 text-[11px] text-slate-700 dark:text-slate-300 tabular-nums">
                                            {{ $habitLabels[$hKey] ?? $hKey }}: <strong>{{ $hScore }}/4</strong>
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </article>
                    @empty
                        <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                            {{ __('Belum ada catatan bimbingan untuk siswa ini.') }}
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
