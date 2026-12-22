<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                    {{ __('Pemeringkatan Eligible SNBP / PDSS & Pemetaan PTN Kelas XII') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Pemeringkatan paralel transparan kuota SNBP (Akreditasi A 40%), sinkronisasi PDSS, opt-out atomik, serta pemetaan PTN / UTBK–SNBT & jalur YBWSA–UNISSULA.') }}
                </p>
            </div>
            @if ($batch && ($permissions['can_manage_snbp'] || $permissions['can_approve_snbp']))
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ route('snbp.batches.export-pdss', $batch) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors shadow-sm">
                        {{ __('Unduh Excel PDSS (Eligible)') }}
                    </a>
                    <a href="{{ route('snbp.batches.export-pdss', ['batch' => $batch, 'only_eligible' => 0]) }}"
                       class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors">
                        {{ __('Unduh Excel PDSS (Semua)') }}
                    </a>
                </div>
            @endif
        </div>
    </x-slot>

    @php
        $canManage = (bool) ($permissions['can_manage_snbp'] ?? false);
        $canApprove = (bool) ($permissions['can_approve_snbp'] ?? false);
        $canRecordOptOut = (bool) ($permissions['can_record_opt_out'] ?? false);
        $canCounsel = (bool) ($permissions['can_counsel_university_plan'] ?? false);
        $currentUserId = (int) auth()->id();

        $batchStatusBadge = match ($batch?->status) {
            \App\Models\SnbpEligibilityBatch::STATUS_PUBLISHED => 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800',
            \App\Models\SnbpEligibilityBatch::STATUS_APPROVED => 'bg-blue-100 dark:bg-blue-950/50 text-blue-800 dark:text-blue-300 border border-blue-200 dark:border-blue-800',
            \App\Models\SnbpEligibilityBatch::STATUS_PENDING => 'bg-amber-100 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800',
            \App\Models\SnbpEligibilityBatch::STATUS_REVISION, \App\Models\SnbpEligibilityBatch::STATUS_REJECTED => 'bg-rose-100 dark:bg-rose-950/50 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800',
            default => 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-600',
        };

        $batchStatusLabel = match ($batch?->status) {
            \App\Models\SnbpEligibilityBatch::STATUS_PUBLISHED => __('Diumumkan'),
            \App\Models\SnbpEligibilityBatch::STATUS_APPROVED => __('Disahkan Kepala Sekolah'),
            \App\Models\SnbpEligibilityBatch::STATUS_PENDING => __('Menunggu Pengesahan'),
            \App\Models\SnbpEligibilityBatch::STATUS_REVISION => __('Perlu Revisi'),
            \App\Models\SnbpEligibilityBatch::STATUS_REJECTED => __('Ditolak'),
            \App\Models\SnbpEligibilityBatch::STATUS_DRAFT => __('Draf'),
            default => __('Belum Dihitung'),
        };

        $pathwayLabels = [
            \App\Models\StudentUniversityPlan::PATHWAY_SNBP => __('SNBP (Prestasi)'),
            \App\Models\StudentUniversityPlan::PATHWAY_SNBT => __('UTBK–SNBT'),
            \App\Models\StudentUniversityPlan::PATHWAY_MANDIRI => __('Seleksi Mandiri PTN/PTS'),
            \App\Models\StudentUniversityPlan::PATHWAY_YBWSA_UNISSULA => __('Jalur Khusus YBWSA / UNISSULA'),
            \App\Models\StudentUniversityPlan::PATHWAY_KEDINASAN => __('Sekolah Kedinasan'),
            \App\Models\StudentUniversityPlan::PATHWAY_KERJA_WIRAUSAHA => __('Bekerja / Wirausaha'),
        ];

        $admissionLabels = [
            \App\Models\StudentUniversityPlan::ADMISSION_PLANNING => __('Perencanaan'),
            \App\Models\StudentUniversityPlan::ADMISSION_REGISTERED => __('Sudah Mendaftar'),
            \App\Models\StudentUniversityPlan::ADMISSION_ACCEPTED => __('Diterima'),
            \App\Models\StudentUniversityPlan::ADMISSION_NOT_ACCEPTED => __('Belum Diterima'),
        ];

        $rankingStatusLabels = [
            \App\Models\SnbpEligibilityRanking::STATUS_ELIGIBLE => __('Eligible'),
            \App\Models\SnbpEligibilityRanking::STATUS_RESERVE => __('Cadangan'),
            \App\Models\SnbpEligibilityRanking::STATUS_OPTED_OUT => __('Opt-Out'),
            \App\Models\SnbpEligibilityRanking::STATUS_NOT_ELIGIBLE => __('Belum Memenuhi Syarat'),
        ];
    @endphp

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
         x-data="{
             activeTab: '{{ $activeTab }}',
             optOutModalOpen: false,
             optOutAction: '',
             optOutStudentName: '',
             openOptOut(buttonEl) {
                 this.optOutAction = buttonEl.dataset.optoutUrl || '';
                 this.optOutStudentName = buttonEl.dataset.studentName || '';
                 this.optOutModalOpen = true;
             }
         }">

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

        {{-- Filter Tahun Ajaran & Navigasi Tab --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
            <form method="GET" action="{{ route('snbp.index') }}" class="flex flex-wrap items-end gap-3">
                <input type="hidden" name="tab" :value="activeTab">
                <div>
                    <label for="snbp-school-year" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Tahun Ajaran') }}</label>
                    <select id="snbp-school-year" name="school_year_id" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        @foreach ($schoolYears as $sy)
                            <option value="{{ $sy->id }}" @selected($schoolYear && (int) $schoolYear->id === (int) $sy->id)>{{ $sy->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                    {{ __('Ganti Tahun Ajaran') }}
                </button>
            </form>

            <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-900 p-1 self-start md:self-auto" role="tablist">
                <button type="button"
                        role="tab"
                        :aria-selected="activeTab === 'ranking'"
                        @click="activeTab = 'ranking'"
                        :class="activeTab === 'ranking' ? 'bg-white dark:bg-slate-800 text-primary-700 dark:text-primary-300 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'"
                        class="px-4 py-2 rounded-md text-xs font-semibold transition-all">
                    {{ __('Pemeringkatan SNBP & PDSS') }}
                </button>
                <button type="button"
                        role="tab"
                        :aria-selected="activeTab === 'plans'"
                        @click="activeTab = 'plans'"
                        :class="activeTab === 'plans' ? 'bg-white dark:bg-slate-800 text-primary-700 dark:text-primary-300 shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-slate-200'"
                        class="px-4 py-2 rounded-md text-xs font-semibold transition-all">
                    {{ __('Pemetaan PTN & Jalur YBWSA–UNISSULA') }}
                </button>
            </div>
        </div>

        {{-- ===================================================================== --}}
        {{-- TAB 1: PEMERINGKATAN ELIGIBLE SNBP & PDSS                             --}}
        {{-- ===================================================================== --}}
        <div x-show="activeTab === 'ranking'" class="space-y-6">
            {{-- KPI Cards Kuota & Status Batch --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Akreditasi & Kuota') }}</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100 tabular-nums">
                        @if ($batch)
                            {{ $batch->accreditation_grade }} ({{ $batch->quota_percent }}%)
                        @else
                            -
                        @endif
                    </p>
                </div>
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Total Siswa Kelas XII') }}</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100 tabular-nums">
                        {{ $batch ? $batch->total_grade12_students : 0 }}
                    </p>
                </div>
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Kuota Eligible / Terisi') }}</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-700 dark:text-emerald-400 tabular-nums">
                        {{ $summary['eligible_count'] ?? 0 }} / {{ $batch ? $batch->eligible_quota_count : 0 }}
                    </p>
                </div>
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Sinkronisasi PDSS') }}</p>
                    <p class="mt-1 text-2xl font-bold text-indigo-700 dark:text-indigo-400 tabular-nums">
                        {{ $summary['pdss_synced_count'] ?? 0 }} / {{ $summary['eligible_count'] ?? 0 }}
                    </p>
                </div>
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-col justify-between">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Status Batch SNBP') }}</p>
                    <div class="mt-1">
                        <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold {{ $batchStatusBadge }}">
                            {{ $batchStatusLabel }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Peringatan Jujur Semester Tidak Lengkap (< 5 Semester) --}}
            @if (($summary['incomplete_semesters_count'] ?? 0) > 0)
                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 space-y-1">
                    <p class="text-sm font-semibold">
                        {{ __('Perhatian Kelengkapan Nilai Semester 1–5') }}
                    </p>
                    <p class="text-xs">
                        {{ __('Terdapat :count siswa kelas XII yang baru memiliki kurang dari 5 semester nilai rapor. Sistem tidak memfabrikasi nilai semester yang hilang; harap lengkapi rapor/nilai terlebih dahulu sebelum pengesahan dan sinkronisasi PDSS.', ['count' => $summary['incomplete_semesters_count']]) }}
                    </p>
                </div>
            @endif

            {{-- Panel Aksi Workflow SNBP (Permission-Gated & Maker-Checker) --}}
            @if ($canManage || $canApprove)
                <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Kontrol Alur Pengesahan & Publikasi SNBP') }}</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                {{ __('Hitung pemeringkatan paralel deterministik, ajukan pengesahan Kepala Sekolah (maker-checker), lalu umumkan secara privat ke siswa kelas XII dan orang tua.') }}
                            </p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        @if ($canManage && ($batch === null || $batch->canRecalculate()))
                            <form method="POST" action="{{ route('snbp.generate') }}" class="grid grid-cols-1 md:grid-cols-4 gap-3 items-end p-4 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700">
                                @csrf
                                <input type="hidden" name="school_year_id" value="{{ $schoolYear?->id }}">
                                <div>
                                    <label for="snbp-accreditation" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Akreditasi Sekolah') }}</label>
                                    <select id="snbp-accreditation" name="accreditation_grade" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                        @foreach ($accreditationQuotas as $grade => $defaultPct)
                                            <option value="{{ $grade }}" @selected(($batch?->accreditation_grade ?? 'A') === $grade)>
                                                {{ __('Akreditasi :grade (:pct%)', ['grade' => $grade, 'pct' => $defaultPct]) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="snbp-quota" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Kuota Persen (Opsional)') }}</label>
                                    <input id="snbp-quota" type="number" name="quota_percent" min="1" max="100" value="{{ old('quota_percent', $batch?->quota_percent) }}" placeholder="40"
                                           class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                </div>
                                <div>
                                    <label for="snbp-notes" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Catatan Batch') }}</label>
                                    <input id="snbp-notes" type="text" name="notes" maxlength="1000" value="{{ old('notes', $batch?->notes) }}" placeholder="{{ __('Catatan penetapan peringkat') }}"
                                           class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                </div>
                                <div>
                                    <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                                        {{ $batch ? __('Hitung Ulang Peringkat') : __('Hitung Peringkat SNBP') }}
                                    </button>
                                </div>
                            </form>
                        @endif

                        <div class="flex flex-wrap items-center gap-3">
                            @if ($canManage && $batch && $batch->canRecalculate() && ($summary['total_students'] ?? 0) > 0)
                                <form method="POST" action="{{ route('snbp.batches.submit', $batch) }}" class="flex flex-wrap items-center gap-2">
                                    @csrf
                                    <input type="text" name="notes" maxlength="1000" placeholder="{{ __('Catatan pengajuan ke Kepala Sekolah') }}"
                                           class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                    <button type="submit" class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition-colors">
                                        {{ __('Ajukan ke Kepala Sekolah') }}
                                    </button>
                                </form>
                            @endif

                            @if ($canApprove && $batch && $batch->status === \App\Models\SnbpEligibilityBatch::STATUS_PENDING)
                                @if ((int) $batch->submitted_by !== $currentUserId)
                                    <form method="POST" action="{{ route('snbp.batches.approve', $batch) }}" class="flex flex-wrap items-center gap-2">
                                        @csrf
                                        <input type="text" name="remarks" maxlength="1000" placeholder="{{ __('Catatan pengesahan Kepala Sekolah') }}"
                                               class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                        <button type="submit" class="px-4 py-2 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-xs font-semibold transition-colors">
                                            {{ __('Sahkan Batch SNBP') }}
                                        </button>
                                    </form>
                                @else
                                    <p class="text-xs text-amber-700 dark:text-amber-300 bg-amber-50 dark:bg-amber-950/40 px-3 py-2 rounded-lg border border-amber-200 dark:border-amber-800">
                                        {{ __('Aturan maker-checker aktif: pengaju batch tidak dapat mengesahkan pengajuannya sendiri.') }}
                                    </p>
                                @endif
                            @endif

                            @if (($canManage || $canApprove) && $batch && $batch->status === \App\Models\SnbpEligibilityBatch::STATUS_APPROVED)
                                <form method="POST" action="{{ route('snbp.batches.publish', $batch) }}">
                                    @csrf
                                    <button type="submit" class="px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors">
                                        {{ __('Umumkan ke Siswa & Orang Tua') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </section>
            @endif

            {{-- Filter Daftar Peringkat --}}
            <form method="GET" action="{{ route('snbp.index') }}" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-wrap items-end gap-3">
                <input type="hidden" name="school_year_id" value="{{ $schoolYear?->id }}">
                <input type="hidden" name="tab" value="ranking">
                <div>
                    <label for="filter-eligibility-status" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Status Eligibilitas') }}</label>
                    <select id="filter-eligibility-status" name="eligibility_status" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        <option value="">{{ __('Semua Status') }}</option>
                        @foreach ($rankingStatuses as $st)
                            <option value="{{ $st }}" @selected($selectedStatus === $st)>{{ $rankingStatusLabels[$st] ?? $st }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-ranking-classroom" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Kelas') }}</label>
                    <select id="filter-ranking-classroom" name="classroom_id" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        <option value="">{{ __('Semua Kelas') }}</option>
                        @foreach ($classrooms as $cls)
                            <option value="{{ $cls->id }}" @selected($selectedClassroomId === (int) $cls->id)>{{ $cls->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 dark:bg-slate-700 hover:bg-slate-900 dark:hover:bg-slate-600 text-white text-xs font-semibold transition-colors">
                    {{ __('Terapkan Filter') }}
                </button>
            </form>

            {{-- Tabel Pemeringkatan Paralel SNBP --}}
            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Tabel Pemeringkatan Paralel Kelas XII') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ __('Urutan deterministik: Rata-rata Semester 1–5 -> Mapel Pendukung -> Prestasi Tervalidasi -> NIS.') }}
                        </p>
                    </div>
                    <span class="text-xs font-medium text-slate-500 dark:text-slate-400 tabular-nums">
                        {{ $rankings->count() }} {{ __('siswa') }}
                    </span>
                </div>

                @if ($rankings->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ $batch ? __('Tidak ada siswa yang sesuai dengan filter terpilih.') : __('Batch pemeringkatan SNBP untuk tahun ajaran ini belum dihitung.') }}
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-900/60 text-slate-600 dark:text-slate-400 uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Peringkat') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Siswa & NISN') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Kelas') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Semester 1–5') }}</th>
                                    <th class="px-4 py-3 text-end font-semibold">{{ __('Rata-rata') }}</th>
                                    <th class="px-4 py-3 text-end font-semibold">{{ __('Pendukung') }}</th>
                                    <th class="px-4 py-3 text-end font-semibold">{{ __('Prestasi') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Status') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('PDSS') }}</th>
                                    @if ($canManage || $canRecordOptOut)
                                        <th class="px-4 py-3 text-end font-semibold">{{ __('Aksi') }}</th>
                                    @endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                                @foreach ($rankings as $ranking)
                                    @php
                                        $statusBadge = match ($ranking->eligibility_status) {
                                            \App\Models\SnbpEligibilityRanking::STATUS_ELIGIBLE => 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300',
                                            \App\Models\SnbpEligibilityRanking::STATUS_RESERVE => 'bg-blue-100 dark:bg-blue-950/50 text-blue-800 dark:text-blue-300',
                                            \App\Models\SnbpEligibilityRanking::STATUS_OPTED_OUT => 'bg-amber-100 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300',
                                            default => 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300',
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-900/40">
                                        <td class="px-4 py-3 font-bold text-slate-900 dark:text-slate-100 tabular-nums">
                                            #{{ $ranking->rank_position }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $ranking->student?->user?->name ?? '-' }}</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                                {{ __('NIS:') }} {{ $ranking->student?->nis ?? '-' }} | {{ __('NISN:') }} {{ $ranking->student?->nisn ?? '-' }}
                                            </p>
                                        </td>
                                        <td class="px-4 py-3 text-slate-700 dark:text-slate-300">
                                            {{ $ranking->classroom?->name ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3">
                                            <div class="flex flex-col gap-1">
                                                <span class="tabular-nums font-medium text-slate-800 dark:text-slate-200">
                                                    {{ $ranking->semesters_count }} / 5 {{ __('Smt') }}
                                                </span>
                                                @if ($ranking->is_complete_semesters)
                                                    <span class="inline-flex w-fit px-2 py-0.5 rounded bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 text-[10px] font-semibold">
                                                        {{ __('Lengkap 5 Smt') }}
                                                    </span>
                                                @else
                                                    <span class="inline-flex w-fit px-2 py-0.5 rounded bg-amber-100 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 text-[10px] font-semibold">
                                                        {{ __('Belum Lengkap (< 5 Smt)') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="px-4 py-3 text-end font-semibold text-slate-900 dark:text-slate-100 tabular-nums">
                                            {{ $ranking->overall_average !== null ? number_format((float) $ranking->overall_average, 2) : '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-end text-slate-700 dark:text-slate-300 tabular-nums">
                                            {{ $ranking->supporting_average !== null ? number_format((float) $ranking->supporting_average, 2) : '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-end text-slate-700 dark:text-slate-300 tabular-nums">
                                            {{ $ranking->verified_achievement_count }}
                                        </td>
                                        <td class="px-4 py-3 space-y-1">
                                            <span class="inline-flex px-2 py-0.5 rounded-md font-semibold {{ $statusBadge }}">
                                                {{ $rankingStatusLabels[$ranking->eligibility_status] ?? $ranking->eligibility_status }}
                                            </span>
                                            @if ($ranking->promoted_from_reserve_at)
                                                <span class="block w-fit px-2 py-0.5 rounded bg-teal-100 dark:bg-teal-950/50 text-teal-800 dark:text-teal-300 text-[10px] font-semibold">
                                                    {{ __('Promosi Cadangan') }}
                                                </span>
                                            @endif
                                            @if ($ranking->opt_out_reason)
                                                <p class="text-[11px] text-amber-700 dark:text-amber-300 max-w-xs">
                                                    {{ $ranking->opt_out_reason }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            @if ($ranking->pdss_synced_at)
                                                <span class="inline-flex px-2 py-0.5 rounded bg-indigo-100 dark:bg-indigo-950/50 text-indigo-800 dark:text-indigo-300 font-semibold">
                                                    {{ __('Tersinkron') }}
                                                </span>
                                                <span class="block text-[10px] text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                                                    {{ $ranking->pdss_synced_at->format('d/m/Y H:i') }}
                                                </span>
                                            @else
                                                <span class="text-slate-400 dark:text-slate-500">{{ __('Belum Sinkron') }}</span>
                                            @endif
                                        </td>
                                        @if ($canManage || $canRecordOptOut)
                                            <td class="px-4 py-3 text-end">
                                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                    @if ($canManage && $ranking->eligibility_status === \App\Models\SnbpEligibilityRanking::STATUS_ELIGIBLE && $ranking->pdss_synced_at === null)
                                                        <form method="POST" action="{{ route('snbp.rankings.pdss-sync', $ranking) }}">
                                                            @csrf
                                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-semibold transition-colors">
                                                                {{ __('Sinkron PDSS') }}
                                                            </button>
                                                        </form>
                                                    @endif
                                                    @if ($canRecordOptOut && in_array($ranking->eligibility_status, [\App\Models\SnbpEligibilityRanking::STATUS_ELIGIBLE, \App\Models\SnbpEligibilityRanking::STATUS_RESERVE], true))
                                                        <button type="button"
                                                                data-optout-url="{{ route('snbp.rankings.opt-out', $ranking) }}"
                                                                data-student-name="{{ $ranking->student?->user?->name ?? '-' }}"
                                                                @click="openOptOut($el)"
                                                                class="px-2.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-semibold transition-colors">
                                                            {{ __('Catat Opt-Out') }}
                                                        </button>
                                                    @endif
                                                </div>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        {{-- ===================================================================== --}}
        {{-- TAB 2: PEMETAAN PTN / UTBK–SNBT / JALUR YBWSA–UNISSULA                --}}
        {{-- ===================================================================== --}}
        <div x-show="activeTab === 'plans'" style="display: none;" class="space-y-6">
            {{-- KPI Analitik PTN & Highlight YBWSA–UNISSULA --}}
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Total Pemetaan Kelas XII') }}</p>
                    <p class="mt-1 text-2xl font-bold text-slate-900 dark:text-slate-100 tabular-nums">
                        {{ $analytics['total_plans'] ?? 0 }}
                    </p>
                </div>
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Siswa Diterima PTN / PTS') }}</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-700 dark:text-emerald-400 tabular-nums">
                        {{ $analytics['accepted_count'] ?? 0 }}
                    </p>
                </div>
                <div class="bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl p-4 shadow-sm">
                    <p class="text-xs font-semibold text-emerald-800 dark:text-emerald-300">{{ __('Jalur Khusus YBWSA–UNISSULA') }}</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-900 dark:text-emerald-200 tabular-nums">
                        {{ $analytics['ybwsa_unissula_count'] ?? 0 }}
                        <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">
                            ({{ __('Diterima:') }} {{ $analytics['ybwsa_unissula_accepted_count'] ?? 0 }})
                        </span>
                    </p>
                </div>
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Rata-rata Skor Tryout UTBK') }}</p>
                    <p class="mt-1 text-2xl font-bold text-indigo-700 dark:text-indigo-400 tabular-nums">
                        {{ ($analytics['average_tryout_score'] ?? null) !== null ? number_format((float) $analytics['average_tryout_score'], 2) : '-' }}
                    </p>
                </div>
            </div>

            {{-- Sebaran Jalur & Top 10 PTN --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-3">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Sebaran Jalur Studi Lanjut') }}</h2>
                    <div class="grid grid-cols-2 gap-2.5">
                        @foreach ($pathways as $pw)
                            <div class="p-3 rounded-lg border {{ $pw === \App\Models\StudentUniversityPlan::PATHWAY_YBWSA_UNISSULA ? 'bg-emerald-50/70 dark:bg-emerald-950/30 border-emerald-200 dark:border-emerald-800' : 'bg-slate-50 dark:bg-slate-900/50 border-slate-200 dark:border-slate-700' }} flex items-center justify-between gap-2">
                                <span class="text-xs font-medium text-slate-700 dark:text-slate-300">{{ $pathwayLabels[$pw] ?? $pw }}</span>
                                <span class="text-sm font-bold text-slate-900 dark:text-slate-100 tabular-nums">{{ $analytics['by_pathway'][$pw] ?? 0 }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-3">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Top 10 Perguruan Tinggi Pilihan Utama') }}</h2>
                    @if (empty($analytics['top_universities']))
                        <p class="text-xs text-slate-500 dark:text-slate-400 italic">{{ __('Belum ada data pilihan perguruan tinggi.') }}</p>
                    @else
                        <div class="space-y-2">
                            @foreach ($analytics['top_universities'] as $uni)
                                <div class="flex items-center justify-between gap-3 text-xs p-2.5 rounded-lg bg-slate-50 dark:bg-slate-900/50 border border-slate-100 dark:border-slate-700/60">
                                    <span class="font-semibold text-slate-800 dark:text-slate-200 truncate">{{ $uni['university'] }}</span>
                                    <div class="flex items-center gap-2 shrink-0 tabular-nums">
                                        <span class="px-2 py-0.5 rounded bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-semibold">
                                            {{ $uni['applicants_count'] }} {{ __('peminat') }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300 font-semibold">
                                            {{ $uni['accepted_count'] }} {{ __('diterima') }}
                                        </span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            {{-- Form Catat / Perbarui Pemetaan PTN (BK / Waka Kurikulum / Guru Wali) --}}
            @if ($canCounsel)
                <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4"
                         x-data="{ admissionStatus: '{{ old('admission_status', \App\Models\StudentUniversityPlan::ADMISSION_PLANNING) }}' }">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Catat / Perbarui Pemetaan Studi Lanjut Siswa') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ __('Data PTN/prodi berstatus Diterima akan otomatis mengalir ke Database Alumni saat kelulusan dieksekusi.') }}
                        </p>
                    </div>

                    <form method="POST" action="{{ route('snbp.university-plans.store') }}" class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        @csrf
                        <input type="hidden" name="school_year_id" value="{{ $schoolYear?->id }}">

                        <div>
                            <label for="plan-student-id" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Siswa') }}</label>
                            <select id="plan-student-id" name="student_id" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                <option value="">{{ __('Pilih Siswa') }}</option>
                                @foreach ($students as $st)
                                    <option value="{{ $st->id }}" @selected((int) old('student_id') === (int) $st->id)>
                                        {{ $st->user?->name ?? '-' }} ({{ $st->classroom?->name ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="plan-pathway" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Jalur Studi Lanjut') }}</label>
                            <select id="plan-pathway" name="pathway" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                @foreach ($pathways as $pw)
                                    <option value="{{ $pw }}" @selected(old('pathway') === $pw)>{{ $pathwayLabels[$pw] ?? $pw }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="plan-admission-status" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Status Penerimaan') }}</label>
                            <select id="plan-admission-status" name="admission_status" x-model="admissionStatus" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                @foreach ($admissionStatuses as $ast)
                                    <option value="{{ $ast }}">{{ $admissionLabels[$ast] ?? $ast }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="plan-first-uni" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('PTN / Kampus Pilihan 1') }}</label>
                            <input id="plan-first-uni" type="text" name="first_choice_university" required maxlength="180" value="{{ old('first_choice_university') }}"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        </div>

                        <div>
                            <label for="plan-first-major" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Program Studi Pilihan 1') }}</label>
                            <input id="plan-first-major" type="text" name="first_choice_major" required maxlength="180" value="{{ old('first_choice_major') }}"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        </div>

                        <div>
                            <label for="plan-tryout" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Skor Tryout UTBK Terakhir (0–1000)') }}</label>
                            <input id="plan-tryout" type="number" step="0.01" min="0" max="1000" name="latest_tryout_score" value="{{ old('latest_tryout_score') }}"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        </div>

                        <div>
                            <label for="plan-second-uni" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('PTN / Kampus Pilihan 2 (Opsional)') }}</label>
                            <input id="plan-second-uni" type="text" name="second_choice_university" maxlength="180" value="{{ old('second_choice_university') }}"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        </div>

                        <div>
                            <label for="plan-second-major" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Program Studi Pilihan 2 (Opsional)') }}</label>
                            <input id="plan-second-major" type="text" name="second_choice_major" maxlength="180" value="{{ old('second_choice_major') }}"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        </div>

                        <div>
                            <label for="plan-accepted-uni" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">
                                {{ __('PTN / Instansi Diterima') }}
                                <span x-show="admissionStatus === 'accepted'" class="text-rose-600 dark:text-rose-400">*</span>
                            </label>
                            <input id="plan-accepted-uni" type="text" name="accepted_university" maxlength="180" value="{{ old('accepted_university') }}"
                                   :required="admissionStatus === 'accepted'"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        </div>

                        <div>
                            <label for="plan-accepted-major" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Program Studi Diterima') }}</label>
                            <input id="plan-accepted-major" type="text" name="accepted_major" maxlength="180" value="{{ old('accepted_major') }}"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        </div>

                        <div class="md:col-span-2">
                            <label for="plan-counselor-notes" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Catatan Konselor BK / Guru Wali') }}</label>
                            <input id="plan-counselor-notes" type="text" name="counselor_notes" maxlength="1000" value="{{ old('counselor_notes') }}"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        </div>

                        <div class="md:col-span-3 flex justify-end">
                            <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                                {{ __('Simpan Pemetaan PTN') }}
                            </button>
                        </div>
                    </form>
                </section>
            @endif

            {{-- Filter Daftar Pemetaan PTN --}}
            <form method="GET" action="{{ route('snbp.index') }}" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-wrap items-end gap-3">
                <input type="hidden" name="school_year_id" value="{{ $schoolYear?->id }}">
                <input type="hidden" name="tab" value="plans">
                <div>
                    <label for="filter-pathway" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Jalur') }}</label>
                    <select id="filter-pathway" name="pathway" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        <option value="">{{ __('Semua Jalur') }}</option>
                        @foreach ($pathways as $pw)
                            <option value="{{ $pw }}" @selected($selectedPathway === $pw)>{{ $pathwayLabels[$pw] ?? $pw }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-admission" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Status Penerimaan') }}</label>
                    <select id="filter-admission" name="admission_status" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        <option value="">{{ __('Semua Status') }}</option>
                        @foreach ($admissionStatuses as $ast)
                            <option value="{{ $ast }}" @selected($selectedAdmissionStatus === $ast)>{{ $admissionLabels[$ast] ?? $ast }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="filter-plans-classroom" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Kelas') }}</label>
                    <select id="filter-plans-classroom" name="classroom_id" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        <option value="">{{ __('Semua Kelas') }}</option>
                        @foreach ($classrooms as $cls)
                            <option value="{{ $cls->id }}" @selected($selectedClassroomId === (int) $cls->id)>{{ $cls->name }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 dark:bg-slate-700 hover:bg-slate-900 dark:hover:bg-slate-600 text-white text-xs font-semibold transition-colors">
                    {{ __('Terapkan Filter') }}
                </button>
            </form>

            {{-- Tabel Pemetaan PTN Kelas XII --}}
            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Daftar Pemetaan PTN & Studi Lanjut Siswa') }}</h2>
                    <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $plans->count() }} {{ __('siswa') }}</span>
                </div>

                @if ($plans->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Belum ada data pemetaan studi lanjut untuk tahun ajaran atau filter terpilih.') }}
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-900/60 text-slate-600 dark:text-slate-400 uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Siswa & Kelas') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Jalur') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Pilihan 1 & 2') }}</th>
                                    <th class="px-4 py-3 text-end font-semibold">{{ __('Tryout') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Status & Diterima') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Catatan Konselor') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                                @foreach ($plans as $plan)
                                    @php
                                        $isYbwsa = $plan->pathway === \App\Models\StudentUniversityPlan::PATHWAY_YBWSA_UNISSULA;
                                        $admBadge = match ($plan->admission_status) {
                                            \App\Models\StudentUniversityPlan::ADMISSION_ACCEPTED => 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300',
                                            \App\Models\StudentUniversityPlan::ADMISSION_REGISTERED => 'bg-blue-100 dark:bg-blue-950/50 text-blue-800 dark:text-blue-300',
                                            \App\Models\StudentUniversityPlan::ADMISSION_NOT_ACCEPTED => 'bg-rose-100 dark:bg-rose-950/50 text-rose-800 dark:text-rose-300',
                                            default => 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300',
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-900/40">
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $plan->student?->user?->name ?? '-' }}</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $plan->student?->classroom?->name ?? '-' }}</p>
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex px-2 py-0.5 rounded-md font-semibold {{ $isYbwsa ? 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300' : 'bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300' }}">
                                                {{ $pathwayLabels[$plan->pathway] ?? $plan->pathway }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 space-y-1">
                                            <p class="font-semibold text-slate-800 dark:text-slate-200">
                                                1. {{ $plan->first_choice_university }} — {{ $plan->first_choice_major }}
                                            </p>
                                            @if ($plan->second_choice_university)
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                    2. {{ $plan->second_choice_university }}{{ $plan->second_choice_major ? ' — '.$plan->second_choice_major : '' }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-end font-semibold text-slate-800 dark:text-slate-200 tabular-nums">
                                            {{ $plan->latest_tryout_score !== null ? number_format((float) $plan->latest_tryout_score, 2) : '-' }}
                                        </td>
                                        <td class="px-4 py-3 space-y-1">
                                            <span class="inline-flex px-2 py-0.5 rounded-md font-semibold {{ $admBadge }}">
                                                {{ $admissionLabels[$plan->admission_status] ?? $plan->admission_status }}
                                            </span>
                                            @if ($plan->accepted_university)
                                                <p class="text-[11px] font-medium text-emerald-700 dark:text-emerald-300">
                                                    {{ $plan->accepted_university }}{{ $plan->accepted_major ? ' — '.$plan->accepted_major : '' }}
                                                </p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3 text-slate-600 dark:text-slate-300 max-w-xs">
                                            {{ $plan->counselor_notes ?? '-' }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        {{-- Modal Catat Opt-Out SNBP Atomik --}}
        @if ($canRecordOptOut)
            <div x-show="optOutModalOpen"
                 x-cloak
                 class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
                 role="dialog"
                 aria-modal="true"
                 aria-labelledby="opt-out-modal-title">
                <div @click.outside="optOutModalOpen = false"
                     class="w-full max-w-md bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-xl p-6 space-y-4">
                    <div>
                        <h3 id="opt-out-modal-title" class="text-base font-bold text-slate-900 dark:text-slate-100">
                            {{ __('Catat Pengunduran Diri (Opt-Out) SNBP') }}
                        </h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                            {{ __('Jika siswa berstatus Eligible mengundurkan diri, sistem akan secara atomik mempromosikan siswa cadangan peringkat teratas.') }}
                        </p>
                        <p class="text-xs font-semibold text-slate-800 dark:text-slate-200 mt-2">
                            {{ __('Siswa:') }} <span x-text="optOutStudentName"></span>
                        </p>
                    </div>

                    <form method="POST" :action="optOutAction" class="space-y-4">
                        @csrf
                        <div>
                            <label for="opt-out-reason" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">
                                {{ __('Alasan Pengunduran Diri (Wajib)') }}
                            </label>
                            <textarea id="opt-out-reason" name="reason" rows="3" required maxlength="500"
                                      placeholder="{{ __('Contoh: Memilih fokus sekolah kedinasan atau jalur UTBK–SNBT.') }}"
                                      class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"></textarea>
                        </div>

                        <div class="flex items-center justify-end gap-2">
                            <button type="button" @click="optOutModalOpen = false"
                                    class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700">
                                {{ __('Batal') }}
                            </button>
                            <button type="submit"
                                    class="px-4 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition-colors">
                                {{ __('Konfirmasi Opt-Out') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
