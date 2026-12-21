<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                    {{ __('Guru Wali & Pendampingan 7 KASIAT') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Pendampingan siswa bimbingan lintas tahun ajaran (Kepmendikdasmen 221/P/2025) dan profil kebiasaan SIPENDIKAR 7 KASIAT.') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('busi.index') }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors">
                    {{ __('Program BUSI & Syahadah') }}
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

        {{-- Filter Tahun Ajaran & Guru --}}
        <form method="GET" action="{{ route('mentor.index') }}" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-wrap items-end gap-4">
            <div>
                <label for="mentor-filter-year" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Tahun Ajaran') }}</label>
                <select id="mentor-filter-year" name="school_year_id" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                    @foreach ($schoolYears as $sy)
                        <option value="{{ $sy->id }}" @selected((int) $selectedSchoolYearId === (int) $sy->id)>{{ $sy->name }}</option>
                    @endforeach
                </select>
            </div>
            @if ($canManageAssignments)
                <div>
                    <label for="mentor-filter-teacher" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Filter Guru Wali') }}</label>
                    <select id="mentor-filter-teacher" name="teacher_id" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        <option value="">{{ __('Semua Guru / Bimbingan Saya') }}</option>
                        @foreach ($teachers as $teacher)
                            <option value="{{ $teacher->id }}" @selected((int) $selectedTeacherId === (int) $teacher->id)>{{ $teacher->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <button type="submit" class="px-4 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                {{ __('Terapkan Filter') }}
            </button>
        </form>

        {{-- Bagian 1: Daftar Siswa Bimbingan Aktif --}}
        <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Daftar Siswa Bimbingan Aktif') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Buka profil 360 derajat untuk memantau kehadiran, kedisiplinan, BUSI, dan mencatat sesi bimbingan 7 KASIAT.') }}</p>
                </div>
                <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $mentees->count() }} {{ __('siswa') }}</span>
            </div>

            @if ($mentees->isEmpty())
                <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                    {{ __('Belum ada siswa bimbingan aktif untuk tahun ajaran terpilih.') }}
                </div>
            @else
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 p-5">
                    @foreach ($mentees as $item)
                        <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 flex flex-col justify-between gap-4">
                            <div class="space-y-1.5">
                                <div class="flex items-start justify-between gap-2">
                                    <h3 class="text-sm font-bold text-slate-900 dark:text-slate-100">
                                        {{ $item->student?->user?->name ?? '-' }}
                                    </h3>
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                                        {{ $item->student?->classroom?->name ?? '-' }}
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400">
                                    {{ __('Guru Wali:') }} <span class="font-medium text-slate-700 dark:text-slate-200">{{ $item->teacher?->name ?? '-' }}</span>
                                </p>
                                <p class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">
                                    {{ __('Catatan Bimbingan:') }} <strong class="text-slate-800 dark:text-slate-200">{{ $item->logs_count ?? 0 }}</strong>
                                    @if ($item->schoolYear)
                                        &middot; {{ $item->schoolYear->name }}
                                    @endif
                                </p>
                                @if ($item->notes)
                                    <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2">{{ $item->notes }}</p>
                                @endif
                            </div>

                            @if ($item->student)
                                <a href="{{ route('mentor.mentees.summary', $item->student) }}" class="inline-flex items-center justify-center px-3.5 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                                    {{ __('Buka Ringkasan 360° & Catat Bimbingan') }}
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>

        {{-- Bagian 2: Kelola Penugasan & Carry-Over Lintas Tahun Ajaran (Khusus Pimpinan / Pengelola) --}}
        @if ($canManageAssignments)
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
                {{-- Form Penetapan Guru Wali --}}
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Tetapkan Penugasan Guru Wali') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Pasangkan guru wali pendamping untuk satu siswa pada tahun ajaran tertentu.') }}</p>
                    </div>

                    <form method="POST" action="{{ route('mentor.assignments.store') }}" class="space-y-3.5">
                        @csrf
                        <div>
                            <label for="assign-year" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Tahun Ajaran') }}</label>
                            <select id="assign-year" name="school_year_id" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                @foreach ($schoolYears as $sy)
                                    <option value="{{ $sy->id }}" @selected((int) $selectedSchoolYearId === (int) $sy->id)>{{ $sy->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="assign-teacher" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Guru Wali') }}</label>
                            <select id="assign-teacher" name="teacher_id" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                @foreach ($teachers as $teacher)
                                    <option value="{{ $teacher->id }}">{{ $teacher->name }} ({{ $teacher->role }})</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="assign-student" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Siswa') }}</label>
                            <select id="assign-student" name="student_id" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                @foreach ($students as $student)
                                    <option value="{{ $student->id }}">
                                        {{ $student->user?->name ?? __('Siswa').' #'.$student->id }} ({{ $student->classroom?->name ?? '-' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="assign-notes" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Catatan Penugasan (Opsional)') }}</label>
                            <textarea id="assign-notes" name="notes" rows="2" maxlength="1000" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"></textarea>
                        </div>

                        <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                            {{ __('Simpan Penugasan Guru Wali') }}
                        </button>
                    </form>
                </div>

                {{-- Form Carry-Over Lintas Tahun Ajaran --}}
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Carry-Over Penugasan Lintas Tahun Ajaran') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Salin otomatis seluruh penugasan Guru Wali aktif dari tahun ajaran sebelumnya agar pendampingan berlanjut dari kelas X hingga XII. Siswa alumni/tidak aktif dilewati otomatis.') }}</p>
                    </div>

                    <form method="POST" action="{{ route('mentor.assignments.carry-over') }}" class="space-y-3.5">
                        @csrf
                        <div>
                            <label for="carry-from-year" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Dari Tahun Ajaran') }}</label>
                            <select id="carry-from-year" name="from_school_year_id" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                @foreach ($schoolYears as $sy)
                                    <option value="{{ $sy->id }}">{{ $sy->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="carry-to-year" class="block text-xs font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Ke Tahun Ajaran Tujuan') }}</label>
                            <select id="carry-to-year" name="to_school_year_id" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                @foreach ($schoolYears as $sy)
                                    <option value="{{ $sy->id }}" @selected((int) $selectedSchoolYearId === (int) $sy->id)>{{ $sy->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-slate-900 dark:bg-slate-100 text-white dark:text-slate-900 hover:bg-slate-800 dark:hover:bg-white text-xs font-semibold transition-colors">
                            {{ __('Salin Penugasan Guru Wali (Carry-Over)') }}
                        </button>
                    </form>
                </div>
            </div>

            {{-- Tabel Seluruh Penugasan --}}
            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Semua Penugasan Guru Wali') }}</h2>
                    <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $allAssignments->count() }} {{ __('penugasan') }}</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-sm">
                        <thead class="bg-slate-50 dark:bg-slate-900/50 text-xs font-semibold text-slate-600 dark:text-slate-300">
                            <tr>
                                <th scope="col" class="px-5 py-3 text-start">{{ __('Siswa') }}</th>
                                <th scope="col" class="px-5 py-3 text-start">{{ __('Kelas') }}</th>
                                <th scope="col" class="px-5 py-3 text-start">{{ __('Guru Wali') }}</th>
                                <th scope="col" class="px-5 py-3 text-start">{{ __('Tahun Ajaran') }}</th>
                                <th scope="col" class="px-5 py-3 text-end">{{ __('Log') }}</th>
                                <th scope="col" class="px-5 py-3 text-start">{{ __('Status') }}</th>
                                <th scope="col" class="px-5 py-3 text-end">{{ __('Aksi') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 dark:divide-slate-700/70">
                            @forelse ($allAssignments as $row)
                                <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-900/30">
                                    <td class="px-5 py-3 font-medium text-slate-900 dark:text-slate-100">{{ $row->student?->user?->name ?? '-' }}</td>
                                    <td class="px-5 py-3 text-slate-600 dark:text-slate-300">{{ $row->student?->classroom?->name ?? '-' }}</td>
                                    <td class="px-5 py-3 text-slate-700 dark:text-slate-200">{{ $row->teacher?->name ?? '-' }}</td>
                                    <td class="px-5 py-3 text-slate-600 dark:text-slate-300 tabular-nums">{{ $row->schoolYear?->name ?? '-' }}</td>
                                    <td class="px-5 py-3 text-end tabular-nums text-slate-700 dark:text-slate-300">{{ $row->logs_count ?? 0 }}</td>
                                    <td class="px-5 py-3">
                                        @if ($row->status === \App\Models\MentorTeacherAssignment::STATUS_ACTIVE)
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800">{{ __('Aktif') }}</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-600 border border-slate-200 dark:bg-slate-900 dark:text-slate-400 dark:border-slate-700">{{ __('Diakhiri') }}</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-3 text-end">
                                        <div class="inline-flex items-center gap-2">
                                            @if ($row->student)
                                                <a href="{{ route('mentor.mentees.summary', $row->student) }}" class="text-xs font-semibold text-primary-600 dark:text-primary-400 hover:underline">
                                                    {{ __('360°') }}
                                                </a>
                                            @endif
                                            @if ($row->status === \App\Models\MentorTeacherAssignment::STATUS_ACTIVE)
                                                <form method="POST" action="{{ route('mentor.assignments.end', $row) }}">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:underline">
                                                        {{ __('Akhiri') }}
                                                    </button>
                                                </form>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-8 text-center text-sm text-slate-500 dark:text-slate-400">
                                        {{ __('Belum ada data penugasan Guru Wali pada filter ini.') }}
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        @endif
    </div>
</x-app-layout>
