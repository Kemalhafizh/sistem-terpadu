<x-app-layout>
    @php
        $activityLabels = [
            \App\Models\BusiDailyRecord::ACTIVITY_TADARUS_PAGI => __("Tadarus Al-Qur'an Pagi"),
            \App\Models\BusiDailyRecord::ACTIVITY_SHOLAT_DHUHA => __('Sholat Dhuha Berjamaah'),
            \App\Models\BusiDailyRecord::ACTIVITY_SHOLAT_DZUHUR => __('Sholat Dzuhur Berjamaah'),
            \App\Models\BusiDailyRecord::ACTIVITY_SHOLAT_ASHAR => __('Sholat Ashar Berjamaah'),
            \App\Models\BusiDailyRecord::ACTIVITY_KULTUM_JUMAT => __('Kultum & Pembinaan Jumat'),
        ];

        $exceptionLabels = [
            \App\Models\BusiStudentException::STATUS_UZUR_SYARI => __("Uzur Syar'i (Dimaafkan)"),
            \App\Models\BusiStudentException::STATUS_IZIN => __('Izin (Dimaafkan)'),
            \App\Models\BusiStudentException::STATUS_TIDAK_HADIR => __('Tidak Hadir'),
        ];

        $charityStatusMeta = [
            \App\Models\MorningCharityCollection::STATUS_SUBMITTED => [
                'label' => __('Menunggu Verifikasi'),
                'class' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
            ],
            \App\Models\MorningCharityCollection::STATUS_VERIFIED => [
                'label' => __('Terverifikasi'),
                'class' => 'bg-sky-50 text-sky-800 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800',
            ],
            \App\Models\MorningCharityCollection::STATUS_DEPOSITED => [
                'label' => __('Disetor ke ZIS'),
                'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
            ],
            \App\Models\MorningCharityCollection::STATUS_REJECTED => [
                'label' => __('Ditolak'),
                'class' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
            ],
        ];

        $certStatusMeta = [
            \App\Models\IslamicGraduationCertification::STATUS_IN_PROGRESS => [
                'label' => __('Dalam Penilaian'),
                'class' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
            ],
            \App\Models\IslamicGraduationCertification::STATUS_PASSED => [
                'label' => __('Lulus & Disahkan'),
                'class' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800',
            ],
            \App\Models\IslamicGraduationCertification::STATUS_REMEDIAL => [
                'label' => __('Pembinaan / Remedial'),
                'class' => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
            ],
        ];

        $currentUserId = (int) auth()->id();
        $firstClassroomId = $classrooms->first()?->id;
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                    {{ __('Program Khas SULAONE: BUSI, Sedekah Pagi & Syahadah') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Pencatatan BUSI/BudAI harian kelas, setoran kolektif Sedekah Pagi, dan pengesahan Syahadah Kelulusan Keislaman.') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('busi.morning-charity.recap') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors">
                    {{ __('Rekap Sedekah Bulanan') }}
                </a>
                <a href="{{ route('mentor.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold hover:bg-slate-800 dark:hover:bg-white transition-colors">
                    {{ __('Dasbor Guru Wali') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div
        class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
        data-classroom-students="{{ json_encode($classroomStudentsMap) }}"
        x-data="{
            tab: @js($activeTab),
            classroomStudents: {},
            selectedClassroomId: @js($firstClassroomId ? (string) $firstClassroomId : ''),
            exceptions: [],
            qrCert: null,
            init() {
                try {
                    this.classroomStudents = JSON.parse(this.$el.dataset.classroomStudents || '{}');
                } catch (e) {
                    this.classroomStudents = {};
                }
            },
            studentsForSelectedClassroom() {
                return this.classroomStudents[String(this.selectedClassroomId)] || [];
            },
            onClassroomChange() {
                this.exceptions = [];
            },
            addException() {
                const list = this.studentsForSelectedClassroom();
                if (!list.length) return;
                const used = new Set(this.exceptions.map(item => String(item.student_id)));
                const next = list.find(s => !used.has(String(s.id))) || list[0];
                this.exceptions.push({
                    student_id: String(next.id),
                    status: 'uzur_syari',
                    notes: ''
                });
            },
            removeException(idx) {
                this.exceptions.splice(idx, 1);
            },
            openSyahadahQr(payload) {
                this.qrCert = payload;
                this.$nextTick(() => {
                    const container = document.getElementById('syahadah-qr-canvas');
                    if (!container) return;
                    container.replaceChildren();
                    if (typeof QRCode !== 'undefined' && payload.verify_url) {
                        new QRCode(container, {
                            text: payload.verify_url,
                            width: 196,
                            height: 196,
                            correctLevel: QRCode.CorrectLevel.M
                        });
                    }
                });
            },
            closeSyahadahQr() {
                this.qrCert = null;
            }
        }"
    >
        {{-- Flash & Validation Alerts --}}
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

        {{-- Filter Tanggal & Tab Navigasi --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
            <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="{{ __('Bagian Program BUSI') }}">
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'daily'"
                    @click="tab = 'daily'"
                    :class="tab === 'daily' ? 'bg-primary-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors"
                >
                    {{ __('BUSI Harian') }}
                    <span class="ms-1 opacity-80 tabular-nums">({{ $records->count() }})</span>
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'charity'"
                    @click="tab = 'charity'"
                    :class="tab === 'charity' ? 'bg-primary-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors"
                >
                    {{ __('Sedekah Pagi Kolektif') }}
                    <span class="ms-1 opacity-80 tabular-nums">({{ $morningCharities->count() }})</span>
                </button>
                <button
                    type="button"
                    role="tab"
                    :aria-selected="tab === 'certification'"
                    @click="tab = 'certification'"
                    :class="tab === 'certification' ? 'bg-primary-600 text-white shadow-sm' : 'bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-slate-700'"
                    class="px-3.5 py-2 rounded-lg text-xs font-semibold transition-colors"
                >
                    {{ __('Syahadah Keislaman') }}
                    <span class="ms-1 opacity-80 tabular-nums">({{ $certifications->count() }})</span>
                </button>
            </div>

            <form method="GET" action="{{ route('busi.index') }}" class="flex flex-wrap items-center gap-2">
                <input type="hidden" name="tab" :value="tab">
                <label for="busi-filter-date" class="sr-only">{{ __('Tanggal') }}</label>
                <input
                    id="busi-filter-date"
                    type="date"
                    name="date"
                    value="{{ $date }}"
                    class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs tabular-nums"
                >
                <label for="busi-filter-activity" class="sr-only">{{ __('Aktivitas BUSI') }}</label>
                <select
                    id="busi-filter-activity"
                    name="activity_type"
                    class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs"
                >
                    <option value="">{{ __('Semua Aktivitas BUSI') }}</option>
                    @foreach ($activityLabels as $actKey => $actLabel)
                        <option value="{{ $actKey }}" @selected($selectedActivity === $actKey)>{{ $actLabel }}</option>
                    @endforeach
                </select>
                <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold hover:bg-slate-800 dark:hover:bg-white transition-colors">
                    {{ __('Terapkan') }}
                </button>
            </form>
        </div>

        {{-- TAB 1: BUSI / BudAI HARIAN --}}
        <section x-show="tab === 'daily'" class="space-y-6">
            {{-- Ringkasan Harian --}}
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Total Hadir Ibadah') }}</p>
                    <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-300 mt-1 tabular-nums">{{ $summary['total_present'] ?? 0 }}</p>
                </div>
                <div class="bg-white dark:bg-slate-800 border border-sky-200 dark:border-sky-800/70 rounded-xl p-4 shadow-sm">
                    <p class="text-xs font-medium text-sky-700 dark:text-sky-300">{{ __("Uzur Syar'i (Dimaafkan)") }}</p>
                    <p class="text-2xl font-bold text-sky-800 dark:text-sky-200 mt-1 tabular-nums">{{ $summary['total_uzur_syari'] ?? 0 }}</p>
                    <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">{{ __('Dicatat etis sebagai pengecualian, bukan pelanggaran.') }}</p>
                </div>
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Total Pengecualian') }}</p>
                    <p class="text-2xl font-bold text-slate-900 dark:text-slate-100 mt-1 tabular-nums">{{ $summary['total_exempt'] ?? 0 }}</p>
                </div>
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm">
                    <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ __('Tidak Hadir') }}</p>
                    <p class="text-2xl font-bold text-rose-700 dark:text-rose-300 mt-1 tabular-nums">{{ $summary['total_absent'] ?? 0 }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                {{-- Form Pencatatan BUSI Harian --}}
                @if ($canRecordBusi)
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Catat BUSI Harian Kelas') }}</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Tadarus pagi, sholat jamaah, atau kultum Jumat.') }}</p>
                        </div>

                        <form method="POST" action="{{ route('busi.daily.store') }}" class="space-y-3.5">
                            @csrf
                            <div>
                                <label for="daily-classroom" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Kelas') }}</label>
                                <select
                                    id="daily-classroom"
                                    name="classroom_id"
                                    x-model="selectedClassroomId"
                                    @change="onClassroomChange()"
                                    required
                                    class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"
                                >
                                    @foreach ($classrooms as $classroom)
                                        <option value="{{ $classroom->id }}">{{ $classroom->name }} ({{ $classroom->students->count() }} {{ __('siswa') }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="daily-date" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Tanggal') }}</label>
                                    <input
                                        id="daily-date"
                                        type="date"
                                        name="record_date"
                                        value="{{ $date }}"
                                        required
                                        class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm tabular-nums"
                                    >
                                </div>
                                <div>
                                    <label for="daily-activity" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Jenis Aktivitas') }}</label>
                                    <select
                                        id="daily-activity"
                                        name="activity_type"
                                        required
                                        class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"
                                    >
                                        @foreach ($activityLabels as $actKey => $actLabel)
                                            <option value="{{ $actKey }}">{{ $actLabel }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="daily-surah" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Nama Surah (Opsional)') }}</label>
                                    <input
                                        id="daily-surah"
                                        type="text"
                                        name="surah_name"
                                        maxlength="100"
                                        placeholder="{{ __('Contoh: Al-Mulk') }}"
                                        class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"
                                    >
                                </div>
                                <div>
                                    <label for="daily-ayah" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Rentang Ayat (Opsional)') }}</label>
                                    <input
                                        id="daily-ayah"
                                        type="text"
                                        name="ayah_range"
                                        maxlength="60"
                                        placeholder="{{ __('Contoh: 1-15') }}"
                                        class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"
                                    >
                                </div>
                            </div>

                            {{-- Pengecualian Siswa per Kelas --}}
                            <div class="pt-2 border-t border-slate-100 dark:border-slate-700 space-y-2.5">
                                <div class="flex items-center justify-between">
                                    <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Pengecualian Siswa') }}</span>
                                    <button
                                        type="button"
                                        @click="addException()"
                                        :disabled="studentsForSelectedClassroom().length === 0"
                                        class="px-2.5 py-1 rounded-md border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 disabled:opacity-50"
                                    >
                                        + {{ __('Tambah Siswa') }}
                                    </button>
                                </div>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                    {{ __("Hanya mencatat siswa berstatus Uzur Syar'i, Izin, atau Tidak Hadir. Siswa lain otomatis dihitung hadir.") }}
                                </p>

                                <template x-for="(exc, idx) in exceptions" :key="idx">
                                    <div class="p-3 rounded-lg bg-slate-50 dark:bg-slate-900/60 border border-slate-200 dark:border-slate-700 space-y-2">
                                        <div class="flex items-center justify-between gap-2">
                                            <select
                                                :name="`exceptions[${idx}][student_id]`"
                                                x-model="exc.student_id"
                                                required
                                                class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs"
                                            >
                                                <template x-for="st in studentsForSelectedClassroom()" :key="st.id">
                                                    <option :value="String(st.id)" x-text="st.name"></option>
                                                </template>
                                            </select>
                                            <button type="button" @click="removeException(idx)" class="text-xs font-semibold text-rose-600 hover:text-rose-700 shrink-0 px-1.5">
                                                {{ __('Hapus') }}
                                            </button>
                                        </div>
                                        <div class="grid grid-cols-2 gap-2">
                                            <select
                                                :name="`exceptions[${idx}][status]`"
                                                x-model="exc.status"
                                                required
                                                class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs"
                                            >
                                                <option value="uzur_syari">{{ __("Uzur Syar'i (Dimaafkan)") }}</option>
                                                <option value="izin">{{ __('Izin (Dimaafkan)') }}</option>
                                                <option value="tidak_hadir">{{ __('Tidak Hadir') }}</option>
                                            </select>
                                            <input
                                                type="text"
                                                :name="`exceptions[${idx}][notes]`"
                                                x-model="exc.notes"
                                                maxlength="255"
                                                placeholder="{{ __('Keterangan singkat') }}"
                                                class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs"
                                            >
                                        </div>
                                    </div>
                                </template>
                            </div>

                            <div>
                                <label for="daily-notes" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Catatan Pembina (Opsional)') }}</label>
                                <textarea
                                    id="daily-notes"
                                    name="notes"
                                    rows="2"
                                    maxlength="1000"
                                    class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"
                                ></textarea>
                            </div>

                            <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                                {{ __('Simpan Catatan BUSI Harian') }}
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Daftar Catatan BUSI Harian --}}
                <div class="{{ $canRecordBusi ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Catatan BUSI Tanggal') }} {{ $date }}</h2>
                        <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $records->count() }} {{ __('catatan') }}</span>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-700/70">
                        @forelse ($records as $record)
                            <div class="p-5 space-y-3">
                                <div class="flex flex-wrap items-start justify-between gap-2">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $record->classroom?->name ?? '-' }}</span>
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-slate-700">
                                                {{ $activityLabels[$record->activity_type] ?? $record->activity_type }}
                                            </span>
                                        </div>
                                        @if ($record->surah_name || $record->ayah_range)
                                            <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">
                                                {{ __('Bacaan:') }} {{ $record->surah_name ?? '-' }}@if ($record->ayah_range) ({{ __('Ayat') }} {{ $record->ayah_range }})@endif
                                            </p>
                                        @endif
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                            {{ __('Dicatat oleh:') }} {{ $record->recorder?->name ?? '-' }}
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 text-xs tabular-nums">
                                        <span class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/30 text-emerald-700 dark:text-emerald-300 font-semibold">
                                            {{ __('Hadir:') }} {{ $record->present_count }}/{{ $record->total_students }}
                                        </span>
                                        @if ($record->exempt_count > 0)
                                            <span class="px-2.5 py-1 rounded-lg bg-sky-50 dark:bg-sky-950/30 text-sky-700 dark:text-sky-300 font-semibold">
                                                {{ __('Pengecualian:') }} {{ $record->exempt_count }}
                                            </span>
                                        @endif
                                        @if ($record->absent_count > 0)
                                            <span class="px-2.5 py-1 rounded-lg bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 font-semibold">
                                                {{ __('Tidak Hadir:') }} {{ $record->absent_count }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                @if ($record->exceptions->isNotEmpty())
                                    <div class="flex flex-wrap gap-2 pt-1">
                                        @foreach ($record->exceptions as $exc)
                                            @php
                                                $excClass = match ($exc->status) {
                                                    \App\Models\BusiStudentException::STATUS_UZUR_SYARI => 'bg-sky-50 text-sky-800 border-sky-200 dark:bg-sky-950/40 dark:text-sky-300 dark:border-sky-800',
                                                    \App\Models\BusiStudentException::STATUS_IZIN => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800',
                                                    default => 'bg-rose-50 text-rose-800 border-rose-200 dark:bg-rose-950/40 dark:text-rose-300 dark:border-rose-800',
                                                };
                                            @endphp
                                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs border {{ $excClass }}">
                                                <span class="font-semibold">{{ $exc->student?->user?->name ?? __('Siswa') }}</span>
                                                <span>&middot;</span>
                                                <span>{{ $exceptionLabels[$exc->status] ?? $exc->status }}</span>
                                                @if ($exc->notes)
                                                    <span class="opacity-80">({{ $exc->notes }})</span>
                                                @endif
                                            </span>
                                        @endforeach
                                    </div>
                                @endif

                                @if ($record->notes)
                                    <p class="text-xs text-slate-600 dark:text-slate-400">{{ $record->notes }}</p>
                                @endif
                            </div>
                        @empty
                            <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                {{ __('Belum ada catatan BUSI harian pada tanggal ini.') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        {{-- TAB 2: SEDEKAH PAGI KOLEKTIF --}}
        <section x-show="tab === 'charity'" style="display: none;" class="space-y-6">
            <div class="p-4 rounded-xl bg-sky-50 dark:bg-sky-950/30 border border-sky-200 dark:border-sky-800 text-xs text-sky-900 dark:text-sky-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2">
                <p>{{ __('Program Sedekah Pagi bersifat kolektif sukarela tingkat kelas tanpa tagihan per siswa. Verifikasi wajib dilakukan oleh petugas berbeda dari pencatat (maker-checker).') }}</p>
                <a href="{{ route('busi.morning-charity.recap') }}" class="font-semibold underline shrink-0">{{ __('Lihat Rekap Bulanan') }}</a>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                {{-- Form Setoran Sedekah Pagi --}}
                @if ($canRecordBusi || $canVerifyMorningCharity)
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Catat Setoran Sedekah Pagi') }}</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Nominal total kotak kolektif kelas untuk diverifikasi bendahara/koordinator.') }}</p>
                        </div>

                        <form method="POST" action="{{ route('busi.morning-charity.store') }}" class="space-y-3.5">
                            @csrf
                            <div>
                                <label for="charity-classroom" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Kelas') }}</label>
                                <select id="charity-classroom" name="classroom_id" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                    @foreach ($classrooms as $classroom)
                                        <option value="{{ $classroom->id }}">{{ $classroom->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="charity-date" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Tanggal Setoran') }}</label>
                                    <input id="charity-date" type="date" name="collection_date" value="{{ $date }}" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm tabular-nums">
                                </div>
                                <div>
                                    <label for="charity-amount" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Nominal (Rp)') }}</label>
                                    <input id="charity-amount" type="number" name="amount" min="100" step="100" required placeholder="50000" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm tabular-nums">
                                </div>
                            </div>

                            <div>
                                <label for="charity-campaign" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Kampanye ZIS Tujuan (Opsional)') }}</label>
                                <select id="charity-campaign" name="charity_campaign_id" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                    <option value="">{{ __('Tanpa Kampanye (Verifikasi Kas Saja)') }}</option>
                                    @foreach ($campaigns as $campaign)
                                        <option value="{{ $campaign->id }}">{{ $campaign->title }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="charity-notes" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Catatan (Opsional)') }}</label>
                                <textarea id="charity-notes" name="notes" rows="2" maxlength="1000" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"></textarea>
                            </div>

                            <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                                {{ __('Kirim Setoran Kolektif') }}
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Daftar Setoran & Antrean Verifikasi --}}
                <div class="{{ ($canRecordBusi || $canVerifyMorningCharity) ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Setoran Sedekah Pagi Tanggal') }} {{ $date }}</h2>
                        <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $morningCharities->count() }} {{ __('setoran') }}</span>
                    </div>
                    <div class="divide-y divide-slate-100 dark:divide-slate-700/70">
                        @forelse ($morningCharities as $item)
                            @php
                                $statusBadge = $charityStatusMeta[$item->status] ?? ['label' => $item->status, 'class' => 'bg-slate-100 text-slate-700 border-slate-200'];
                                $isOwnSubmission = (int) $item->collected_by === $currentUserId;
                                $canActOnCollection = $canVerifyMorningCharity && $item->status === \App\Models\MorningCharityCollection::STATUS_SUBMITTED && ! $isOwnSubmission;
                            @endphp
                            <div class="p-5 space-y-3" x-data="{ showReject: false }">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $item->classroom?->name ?? '-' }}</span>
                                            <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $item->receipt_number }}</span>
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $statusBadge['class'] }}">
                                                {{ $statusBadge['label'] }}
                                            </span>
                                        </div>
                                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-1">
                                            {{ __('Pencatat:') }} {{ $item->collector?->name ?? '-' }}
                                            @if ($item->campaign)
                                                &middot; {{ __('Kampanye:') }} {{ $item->campaign->title }}
                                            @endif
                                        </p>
                                        @if ($item->verifier)
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                                {{ __('Diverifikasi oleh:') }} {{ $item->verifier->name }}
                                            </p>
                                        @endif
                                        @if ($item->notes)
                                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ $item->notes }}</p>
                                        @endif
                                    </div>
                                    <div class="text-end">
                                        <p class="text-base font-bold text-emerald-700 dark:text-emerald-300 tabular-nums">
                                            Rp {{ number_format((float) $item->amount, 0, ',', '.') }}
                                        </p>
                                    </div>
                                </div>

                                @if ($canActOnCollection)
                                    <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex flex-wrap items-center gap-2">
                                        <form method="POST" action="{{ route('busi.morning-charity.verify', $item) }}" class="flex flex-wrap items-center gap-2">
                                            @csrf
                                            @if ($campaigns->isNotEmpty() && ! $item->charity_campaign_id)
                                                <select name="charity_campaign_id" aria-label="{{ __('Kampanye ZIS Tujuan') }}" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                                    <option value="">{{ __('Verifikasi Tanpa Kampanye') }}</option>
                                                    @foreach ($campaigns as $campaign)
                                                        <option value="{{ $campaign->id }}">{{ $campaign->title }}</option>
                                                    @endforeach
                                                </select>
                                            @endif
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors">
                                                {{ __('Verifikasi Setoran') }}
                                            </button>
                                        </form>
                                        <button type="button" @click="showReject = !showReject" class="px-3 py-1.5 rounded-lg border border-rose-300 dark:border-rose-700 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-semibold transition-colors">
                                            {{ __('Tolak') }}
                                        </button>
                                    </div>

                                    <form x-show="showReject" style="display: none;" method="POST" action="{{ route('busi.morning-charity.reject', $item) }}" class="pt-2 flex flex-col sm:flex-row gap-2">
                                        @csrf
                                        <input type="text" name="reason" required maxlength="500" placeholder="{{ __('Tuliskan alasan penolakan setoran') }}" class="flex-1 rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                        <button type="submit" class="px-3.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">
                                            {{ __('Konfirmasi Penolakan') }}
                                        </button>
                                    </form>
                                @elseif ($item->status === \App\Models\MorningCharityCollection::STATUS_SUBMITTED && $isOwnSubmission)
                                    <p class="text-[11px] font-medium text-amber-700 dark:text-amber-300">
                                        {{ __('Menunggu verifikasi petugas lain (aturan maker-checker).') }}
                                    </p>
                                @endif
                            </div>
                        @empty
                            <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                {{ __('Belum ada setoran Sedekah Pagi pada tanggal ini.') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        {{-- TAB 3: SYAHADAH KELULUSAN KEISLAMAN --}}
        <section x-show="tab === 'certification'" style="display: none;" class="space-y-6">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
                {{-- Form Penilaian Syahadah --}}
                @if ($canExamineCertification)
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4">
                        <div>
                            <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Input Penilaian Syahadah') }}</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Capaian Juz Tahfidz dihitung otomatis dari Jurnal Tahfidz jika dikosongkan.') }}</p>
                        </div>

                        <form method="POST" action="{{ route('busi.certifications.store') }}" class="space-y-3.5">
                            @csrf
                            <div>
                                <label for="cert-student" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Siswa') }}</label>
                                <select id="cert-student" name="student_id" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                    @foreach ($students as $student)
                                        <option value="{{ $student->id }}">
                                            {{ $student->user?->name ?? __('Siswa').' #'.$student->id }} ({{ $student->classroom?->name ?? '-' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="cert-year" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Tahun Ajaran') }}</label>
                                    <select id="cert-year" name="school_year_id" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                        @foreach ($schoolYears as $sy)
                                            <option value="{{ $sy->id }}" @selected($activeSchoolYear?->id === $sy->id)>{{ $sy->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="cert-juz" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Juz Tahfidz (Opsional)') }}</label>
                                    <input id="cert-juz" type="number" name="tahfidz_juz_achieved" min="0" max="30" step="0.25" placeholder="{{ __('Otomatis') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm tabular-nums">
                                </div>
                            </div>

                            <div>
                                <label for="cert-btaq" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Predikat BTAQ') }}</label>
                                <select id="cert-btaq" name="btaq_predicate" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                    <option value="">{{ __('Pilih Predikat') }}</option>
                                    @foreach (\App\Models\IslamicGraduationCertification::PREDICATES as $pred)
                                        <option value="{{ $pred }}">{{ \App\Models\IslamicGraduationCertification::predicateLabel($pred) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="cert-ibadah" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Predikat Praktik Ibadah') }}</label>
                                <select id="cert-ibadah" name="ibadah_practice_predicate" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                    <option value="">{{ __('Pilih Predikat') }}</option>
                                    @foreach (\App\Models\IslamicGraduationCertification::PREDICATES as $pred)
                                        <option value="{{ $pred }}">{{ \App\Models\IslamicGraduationCertification::predicateLabel($pred) }}</option>
                                    @endforeach
                                </select>
                            </div>

                            <div>
                                <label for="cert-notes" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Catatan Penguji (Opsional)') }}</label>
                                <textarea id="cert-notes" name="notes" rows="2" maxlength="1000" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"></textarea>
                            </div>

                            <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                                {{ __('Simpan Penilaian Syahadah') }}
                            </button>
                        </form>
                    </div>
                @endif

                {{-- Tabel Daftar Syahadah --}}
                <div class="{{ $canExamineCertification ? 'lg:col-span-2' : 'lg:col-span-3' }} bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
                    <div class="px-5 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Daftar Syahadah Kelulusan Keislaman') }}</h2>
                        <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $certifications->count() }} {{ __('siswa') }}</span>
                    </div>

                    <div class="divide-y divide-slate-100 dark:divide-slate-700/70">
                        @forelse ($certifications as $cert)
                            @php
                                $cBadge = $certStatusMeta[$cert->status] ?? ['label' => $cert->status, 'class' => 'bg-slate-100 text-slate-700 border-slate-200'];
                                $isSelfExaminer = $cert->examiner_id !== null && (int) $cert->examiner_id === $currentUserId;
                                $eligibleToVerify = $canManageCertifications
                                    && $cert->status !== \App\Models\IslamicGraduationCertification::STATUS_PASSED
                                    && $cert->status !== \App\Models\IslamicGraduationCertification::STATUS_REMEDIAL
                                    && filled($cert->btaq_predicate)
                                    && filled($cert->ibadah_practice_predicate)
                                    && ! $isSelfExaminer;
                                $qrPayload = $cert->verification_token ? [
                                    'student_name' => $cert->student?->user?->name ?? '-',
                                    'classroom_name' => $cert->student?->classroom?->name ?? '-',
                                    'certificate_number' => $cert->certificate_number ?? '-',
                                    'tahfidz_juz' => number_format((float) $cert->tahfidz_juz_achieved, 2),
                                    'btaq_label' => \App\Models\IslamicGraduationCertification::predicateLabel($cert->btaq_predicate) ?? '-',
                                    'ibadah_label' => \App\Models\IslamicGraduationCertification::predicateLabel($cert->ibadah_practice_predicate) ?? '-',
                                    'verification_token' => $cert->verification_token,
                                    'verify_url' => route('syahadah.verify', $cert->verification_token),
                                ] : null;
                            @endphp
                            <div class="p-5 space-y-3">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="text-sm font-bold text-slate-900 dark:text-slate-100">{{ $cert->student?->user?->name ?? '-' }}</span>
                                            <span class="text-xs text-slate-500 dark:text-slate-400">({{ $cert->student?->classroom?->name ?? '-' }})</span>
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold border {{ $cBadge['class'] }}">
                                                {{ $cBadge['label'] }}
                                            </span>
                                        </div>
                                        @if ($cert->certificate_number)
                                            <p class="font-mono text-xs text-emerald-700 dark:text-emerald-300 mt-1">{{ $cert->certificate_number }}</p>
                                        @endif
                                        <div class="mt-2 flex flex-wrap gap-3 text-xs text-slate-600 dark:text-slate-300">
                                            <span>{{ __('Tahfidz:') }} <strong class="tabular-nums">{{ number_format((float) $cert->tahfidz_juz_achieved, 2) }} {{ __('Juz') }}</strong></span>
                                            <span>{{ __('BTAQ:') }} <strong>{{ \App\Models\IslamicGraduationCertification::predicateLabel($cert->btaq_predicate) ?? '-' }}</strong></span>
                                            <span>{{ __('Praktik Ibadah:') }} <strong>{{ \App\Models\IslamicGraduationCertification::predicateLabel($cert->ibadah_practice_predicate) ?? '-' }}</strong></span>
                                        </div>
                                        <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                            {{ __('Penguji:') }} {{ $cert->examiner?->name ?? '-' }}
                                            @if ($cert->verifier)
                                                &middot; {{ __('Disahkan oleh:') }} {{ $cert->verifier->name }}
                                            @endif
                                        </p>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2">
                                        @if ($cert->status === \App\Models\IslamicGraduationCertification::STATUS_PASSED && $qrPayload !== null)
                                            <button
                                                type="button"
                                                data-qr="{{ json_encode($qrPayload) }}"
                                                @click="openSyahadahQr(JSON.parse($el.dataset.qr))"
                                                class="px-3 py-1.5 rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 text-xs font-semibold hover:bg-slate-800 dark:hover:bg-white transition-colors"
                                            >
                                                {{ __('Lihat QR Syahadah') }}
                                            </button>
                                        @elseif ($eligibleToVerify)
                                            <form method="POST" action="{{ route('busi.certifications.verify', $cert) }}" class="flex flex-wrap items-center gap-2">
                                                @csrf
                                                <input
                                                    type="text"
                                                    name="certificate_number"
                                                    maxlength="80"
                                                    placeholder="{{ __('No. Syahadah (opsional)') }}"
                                                    class="w-44 rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs"
                                                >
                                                <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors">
                                                    {{ __('Sahkan Syahadah') }}
                                                </button>
                                            </form>
                                        @elseif ($cert->status !== \App\Models\IslamicGraduationCertification::STATUS_PASSED && $isSelfExaminer)
                                            <span class="text-[11px] font-medium text-amber-700 dark:text-amber-300">
                                                {{ __('Menunggu pengesahan verifikator lain.') }}
                                            </span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                {{ __('Belum ada data penilaian Syahadah Keislaman untuk tahun ajaran aktif.') }}
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </section>

        {{-- Modal QR Syahadah --}}
        <div
            x-show="qrCert !== null"
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            @keydown.escape.window="closeSyahadahQr()"
        >
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl max-w-md w-full p-6 space-y-5 shadow-[0_12px_32px_rgba(0,0,0,0.08)]" @click.away="closeSyahadahQr()">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ __('QR Verifikasi Syahadah Keislaman') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400" x-text="qrCert?.certificate_number"></p>
                    </div>
                    <button type="button" @click="closeSyahadahQr()" class="text-slate-400 hover:text-slate-600 text-sm font-semibold">
                        {{ __('Tutup') }}
                    </button>
                </div>

                <div class="flex justify-center py-2">
                    <div id="syahadah-qr-canvas" class="p-3 bg-white rounded-xl border border-slate-200"></div>
                </div>

                <dl class="space-y-2 text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Siswa') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100" x-text="qrCert?.student_name"></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Kelas') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100" x-text="qrCert?.classroom_name"></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Tahfidz') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums" x-text="(qrCert?.tahfidz_juz || '0') + ' Juz'"></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('BTAQ') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100" x-text="qrCert?.btaq_label"></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Praktik Ibadah') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100" x-text="qrCert?.ibadah_label"></dd>
                    </div>
                </dl>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800 print:hidden">
                    <a :href="qrCert?.verify_url" target="_blank" rel="noopener noreferrer" class="px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                        {{ __('Buka Halaman Verifikasi') }}
                    </a>
                    <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
                        {{ __('Cetak QR') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <x-vendor.script lib="qrcodejs" />
</x-app-layout>
