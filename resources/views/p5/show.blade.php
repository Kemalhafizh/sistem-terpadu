<x-app-layout>
    @php
        $statusStyles = [
            'draft' => 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300',
            'active' => 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300',
            'closed' => 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300',
        ];
        $statusLabels = [
            'draft' => __('Draf'),
            'active' => __('Aktif'),
            'closed' => __('Selesai / Ditutup'),
        ];
        $initialFacilitators = $project->facilitators->map(fn ($f) => [
            'user_id' => (string) $f->user_id,
            'classroom_id' => $f->classroom_id ? (string) $f->classroom_id : '',
        ])->values()->all();
        if (empty($initialFacilitators)) {
            $initialFacilitators = [[
                'user_id' => (string) ($teachers->first()?->id ?? ''),
                'classroom_id' => (string) ($classrooms->first()?->id ?? ''),
            ]];
        }
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <a href="{{ route('p5.projects.index') }}" class="inline-flex items-center gap-1 text-xs font-medium text-primary-600 dark:text-primary-400 hover:underline">
                    <svg class="w-3.5 h-3.5 rtl:rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path></svg>
                    <span>{{ __('Kembali ke Daftar Projek P5') }}</span>
                </a>
                <h2 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight mt-1">
                    {{ $project->title }}
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                    {{ $project->theme_label }} &middot; {{ __('Kelas') }} {{ $project->grade_level }} ({{ __('Fase') }} {{ $project->phase }}) &middot; {{ __('Tahun Ajaran') }} {{ $project->schoolYear?->name ?? '-' }}
                </p>
            </div>
            <span class="inline-flex items-center px-3 py-1 rounded-lg text-xs font-semibold {{ $statusStyles[$project->status] ?? $statusStyles['draft'] }}">
                {{ $statusLabels[$project->status] ?? $project->status }}
            </span>
        </div>
    </x-slot>

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
        @if (session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm">
                <ul class="list-disc ps-5 space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Pemetaan Dimensi & Capaian Fase --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm">
            <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100 mb-3">{{ __('Dimensi & Target Capaian Projek') }}</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                @foreach ($project->dimensions as $dim)
                    <div class="border border-slate-200 dark:border-slate-700 rounded-lg p-4 space-y-1 bg-slate-50/50 dark:bg-slate-900/40">
                        <div class="text-xs font-semibold text-primary-600 dark:text-primary-400">
                            {{ $dim->characterDimension?->name }}
                        </div>
                        <div class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                            {{ $dim->element }}{{ $dim->sub_element ? ' — '.$dim->sub_element : '' }}
                        </div>
                        <p class="text-xs text-slate-600 dark:text-slate-400">
                            {{ $dim->target_achievement }}
                        </p>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Pengaturan Status & Fasilitator Rombel (Khusus Koordinator P5 / Waka Kurikulum / Admin) --}}
        @if ($canManage)
            <div
                class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm"
                x-data='{
                    openConfig: false,
                    facilitators: @json($initialFacilitators),
                    addFacilitator() {
                        this.facilitators.push({ user_id: "{{ $teachers->first()?->id ?? '' }}", classroom_id: "" });
                    },
                    removeFacilitator(index) {
                        this.facilitators.splice(index, 1);
                    }
                }'
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Kelola Status & Fasilitator Projek') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ __('Atur status pelaksanaan projek (Draf/Aktif/Ditutup) dan penugasan guru fasilitator per rombel.') }}
                        </p>
                    </div>
                    <button
                        type="button"
                        @click="openConfig = !openConfig"
                        class="px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors"
                    >
                        <span x-text="openConfig ? '{{ __('Tutup Pengaturan') }}' : '{{ __('Ubah Konfigurasi') }}'"></span>
                    </button>
                </div>

                @if ($project->facilitators->isNotEmpty())
                    <div class="mt-3 flex flex-wrap gap-2">
                        @foreach ($project->facilitators as $fac)
                            <span class="inline-flex items-center px-2.5 py-1 rounded-md bg-slate-100 dark:bg-slate-700 text-xs text-slate-700 dark:text-slate-200">
                                {{ $fac->user?->name ?? '-' }}
                                <span class="ms-1.5 text-slate-500 dark:text-slate-400">({{ $fac->classroom?->name ?? __('Semua Rombel') }})</span>
                            </span>
                        @endforeach
                    </div>
                @endif

                <form x-show="openConfig" x-cloak method="POST" action="{{ route('p5.projects.update', $project) }}" class="mt-4 pt-4 border-t border-slate-200 dark:border-slate-700 space-y-4">
                    @csrf
                    @method('PUT')

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <label for="edit_status" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Status Projek') }}</label>
                            <select id="edit_status" name="status" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                <option value="draft" @selected($project->status === 'draft')>{{ __('Draf') }}</option>
                                <option value="active" @selected($project->status === 'active')>{{ __('Aktif') }}</option>
                                <option value="closed" @selected($project->status === 'closed')>{{ __('Selesai / Ditutup') }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="edit_coordinator_id" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Koordinator') }}</label>
                            <select id="edit_coordinator_id" name="coordinator_id" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                @foreach ($teachers as $t)
                                    <option value="{{ $t->id }}" @selected((int) $project->coordinator_id === (int) $t->id)>{{ $t->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="edit_theme" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Tema Resmi Kemendikdasmen') }}</label>
                            <select id="edit_theme" name="theme" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                @foreach ($themes as $code => $label)
                                    <option value="{{ $code }}" @selected($project->theme === $code)>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-slate-700 dark:text-slate-300">{{ __('Penugasan Fasilitator Rombel') }}</span>
                            <button type="button" @click="addFacilitator()" class="text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline">
                                + {{ __('Tambah Fasilitator') }}
                            </button>
                        </div>
                        <template x-for="(fac, idx) in facilitators" :key="idx">
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                <div class="sm:col-span-6">
                                    <select :name="'facilitators[' + idx + '][user_id]'" x-model="fac.user_id" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                        @foreach ($teachers as $t)
                                            <option value="{{ $t->id }}">{{ $t->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-4">
                                    <select :name="'facilitators[' + idx + '][classroom_id]'" x-model="fac.classroom_id" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                        <option value="">{{ __('Semua Rombel') }}</option>
                                        @foreach ($classrooms as $cls)
                                            <option value="{{ $cls->id }}">{{ $cls->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="sm:col-span-2 text-end">
                                    <button type="button" @click="removeFacilitator(idx)" class="text-xs font-medium text-rose-600 dark:text-rose-400 hover:underline">
                                        {{ __('Hapus') }}
                                    </button>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div class="flex justify-end">
                        <button type="submit" class="px-4 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                            {{ __('Simpan Konfigurasi Projek') }}
                        </button>
                    </div>
                </form>
            </div>
        @endif

        {{-- Matriks Penilaian Fasilitator per Rombel --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 space-y-4 shadow-sm">
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div>
                    <h3 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Penilaian Fasilitator per Rombel') }}</h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Skala resmi: MB (Mulai Berkembang), SB (Sedang Berkembang), BSH (Berkembang Sesuai Harapan), SAB (Sangat Berkembang)') }}
                    </p>
                </div>
                <form method="GET" action="{{ route('p5.projects.show', $project) }}" class="flex items-center gap-2">
                    <select name="classroom_id" onchange="this.form.submit()" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        @forelse ($classrooms as $cls)
                            <option value="{{ $cls->id }}" @selected((int) $selectedClassroomId === (int) $cls->id)>{{ $cls->name }}</option>
                        @empty
                            <option value="">{{ __('Belum ada rombel tingkat ini') }}</option>
                        @endforelse
                    </select>
                </form>
            </div>

            @if ($students->isNotEmpty() && $project->dimensions->isNotEmpty())
                <form method="POST" action="{{ route('p5.projects.assessments.update', $project) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="classroom_id" value="{{ $selectedClassroomId }}">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-sm">
                            <thead>
                                <tr class="text-start text-xs font-semibold text-slate-500 dark:text-slate-400">
                                    <th class="py-3 pe-4 text-start">{{ __('Siswa') }}</th>
                                    @foreach ($project->dimensions as $dim)
                                        <th class="py-3 px-3 text-start">{{ $dim->element }}</th>
                                    @endforeach
                                    <th class="py-3 px-3 text-start">{{ __('Catatan Proses Projek') }}</th>
                                    <th class="py-3 ps-3 text-end">{{ __('Rapor P5') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 dark:divide-slate-700/80">
                                @foreach ($students as $student)
                                    @php
                                        $studentDimMap = $existingAssessments->get($student->id);
                                        $studentNote = $existingNotes->get($student->id);
                                    @endphp
                                    <tr>
                                        <td class="py-3 pe-4">
                                            <div class="font-medium text-slate-900 dark:text-slate-100">{{ $student->user?->name ?? '-' }}</div>
                                            <div class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ __('NIS') }} {{ $student->nis ?? '-' }}</div>
                                            <input type="hidden" name="assessments[{{ $student->id }}][student_id]" value="{{ $student->id }}">
                                        </td>
                                        @foreach ($project->dimensions as $dim)
                                            @php
                                                $currentPredicate = $studentDimMap?->get($dim->id)?->predicate;
                                            @endphp
                                            <td class="py-3 px-3">
                                                <select name="assessments[{{ $student->id }}][predicates][{{ $dim->id }}]" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                                    <option value="">{{ __('-- Belum dinilai --') }}</option>
                                                    @foreach ($predicates as $code => $label)
                                                        <option value="{{ $code }}" @selected($currentPredicate === $code)>{{ $code }} — {{ $label }}</option>
                                                    @endforeach
                                                </select>
                                            </td>
                                        @endforeach
                                        <td class="py-3 px-3">
                                            <input type="text" name="assessments[{{ $student->id }}][process_notes]" value="{{ $studentNote?->process_notes }}" class="w-full min-w-[220px] rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs" placeholder="{{ __('Catatan keterlibatan siswa...') }}">
                                        </td>
                                        <td class="py-3 ps-3 text-end whitespace-nowrap">
                                            <a href="{{ route('p5.reports.show', $student) }}" class="text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline">
                                                {{ __('Lihat Rapor') }}
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    @if ($project->status !== 'closed')
                        <div class="flex justify-end">
                            <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-sm font-semibold transition-colors">
                                {{ __('Simpan Penilaian Rombel') }}
                            </button>
                        </div>
                    @endif
                </form>
            @else
                <p class="text-sm text-slate-500 dark:text-slate-400">{{ __('Pilih rombel yang memiliki siswa aktif untuk mulai menginput predikat P5.') }}</p>
            @endif
        </div>
    </div>
</x-app-layout>
