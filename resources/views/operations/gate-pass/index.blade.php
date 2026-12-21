<x-app-layout>
    @php
        $currentUserId = (int) auth()->id();
        $typeLabels = [
            'izin_keluar' => __('Izin Keluar'),
            'dispensasi_lomba' => __('Dispensasi Lomba / Kegiatan'),
            'pulang_sakit_uks' => __('Pulang Sakit (UKS)'),
            'keterlambatan_masuk' => __('Terlambat Gerbang Pagi'),
        ];
        $statusLabels = [
            'requested' => __('Menunggu Persetujuan'),
            'approved' => __('Disetujui'),
            'checked_out' => __('Sedang Di Luar'),
            'returned' => __('Sudah Kembali'),
            'closed' => __('Selesai'),
            'rejected' => __('Ditolak'),
        ];
        $statusStyles = [
            'requested' => 'bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300',
            'approved' => 'bg-primary-50 dark:bg-primary-950/40 text-primary-700 dark:text-primary-300',
            'checked_out' => 'bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300',
            'returned' => 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300',
            'closed' => 'bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300',
            'rejected' => 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300',
        ];
        $tardyAlert = session('tardy_alert');
    @endphp

    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                    {{ __('Manajemen Gate Pass QR & Gerbang Pagi') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Penerbitan surat izin keluar ber-QR, persetujuan piket, verifikasi keluar/kembali gerbang, dan pencatatan keterlambatan pagi.') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 print:hidden">
                <a href="{{ route('piket.index', ['date' => $selectedDate]) }}" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors">
                    {{ __('Kembali ke Papan Piket') }}
                </a>
            </div>
        </div>
    </x-slot>

    <div
        class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
        x-data="{
            qrModalOpen: false,
            qrPass: null,
            openQr(passData) {
                this.qrPass = passData;
                this.qrModalOpen = true;
                this.$nextTick(() => {
                    const container = document.getElementById('gate-pass-qr-canvas');
                    if (container && typeof QRCode !== 'undefined') {
                        container.replaceChildren();
                        new QRCode(container, {
                            text: passData.verify_url,
                            width: 192,
                            height: 192,
                            colorDark: '#0f172a',
                            colorLight: '#ffffff',
                            correctLevel: QRCode.CorrectLevel.M
                        });
                    }
                });
            }
        }"
    >
        @if (session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-300 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if (is_array($tardyAlert))
            <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-300 dark:border-amber-700 text-amber-900 dark:text-amber-200 text-sm space-y-1" role="alert">
                <p class="font-bold">{{ __('Peringatan Ambang Keterlambatan Bulanan Tercapai') }}</p>
                <p>
                    {{ __(':name telah tercatat terlambat :count kali pada bulan ini (ambang: :threshold).', [
                        'name' => $tardyAlert['student_name'] ?? __('Siswa'),
                        'count' => $tardyAlert['monthly_tardy_count'] ?? 0,
                        'threshold' => $tardyAlert['monthly_threshold'] ?? 3,
                    ]) }}
                    @if (!empty($tardyAlert['discipline_log_created']))
                        {{ __('Catatan poin kedisiplinan BK telah dibuat secara otomatis.') }}
                    @endif
                </p>
            </div>
        @endif

        @if ($errors->any())
            <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-300 text-sm" role="alert">
                <ul class="list-disc ps-5 space-y-0.5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Ringkasan 5 Status Harian --}}
        <div class="grid grid-cols-2 sm:grid-cols-5 gap-3 print:hidden">
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Menunggu Persetujuan') }}</p>
                <p class="text-2xl font-bold text-amber-700 dark:text-amber-300 tabular-nums mt-1">{{ $summary['requested'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Disetujui') }}</p>
                <p class="text-2xl font-bold text-primary-700 dark:text-primary-300 tabular-nums mt-1">{{ $summary['approved'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Sedang Di Luar') }}</p>
                <p class="text-2xl font-bold text-orange-700 dark:text-orange-300 tabular-nums mt-1">{{ $summary['checked_out'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Sudah Kembali') }}</p>
                <p class="text-2xl font-bold text-emerald-700 dark:text-emerald-300 tabular-nums mt-1">{{ $summary['returned'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Terlambat Pagi') }}</p>
                <p class="text-2xl font-bold text-slate-900 dark:text-slate-100 tabular-nums mt-1">{{ $summary['tardy'] ?? 0 }}</p>
            </div>
        </div>

        {{-- Filter Daftar --}}
        <form method="GET" action="{{ route('piket.gate-passes.index') }}" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-wrap items-end gap-4 print:hidden">
            <div>
                <label for="gp-date" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Tanggal') }}</label>
                <input id="gp-date" type="date" name="date" value="{{ $selectedDate }}" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
            </div>
            <div>
                <label for="gp-status" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Status') }}</label>
                <select id="gp-status" name="status" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                    <option value="">{{ __('Semua Status') }}</option>
                    @foreach ($statusLabels as $statusKey => $statusLabel)
                        <option value="{{ $statusKey }}" @selected($selectedStatus === $statusKey)>{{ $statusLabel }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="gp-type" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Jenis Izin') }}</label>
                <select id="gp-type" name="pass_type" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                    <option value="">{{ __('Semua Jenis') }}</option>
                    @foreach ($typeLabels as $typeKey => $typeLabel)
                        <option value="{{ $typeKey }}" @selected($selectedType === $typeKey)>{{ $typeLabel }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-lg bg-slate-900 dark:bg-slate-100 hover:bg-slate-800 dark:hover:bg-white text-white dark:text-slate-900 text-xs font-semibold transition-colors">
                {{ __('Terapkan Filter') }}
            </button>
        </form>

        {{-- Panel Aksi Operasional: Terbitkan Gate Pass & Kontrol Gerbang --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 print:hidden">
            @if ($canRequestPass)
                <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm space-y-4">
                    <div>
                        <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Terbitkan / Ajukan Gate Pass Siswa') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            @if ($canManageDuty)
                                {{ __('Izin yang diterbitkan guru piket dapat langsung disetujui dan otomatis menyinkronkan presensi sesi kelas.') }}
                            @else
                                {{ __('Pengajuan akan masuk status Menunggu Persetujuan guru piket aktif.') }}
                            @endif
                        </p>
                    </div>
                    <form method="POST" action="{{ route('piket.gate-passes.store') }}" class="space-y-3.5">
                        @csrf
                        <input type="hidden" name="pass_date" value="{{ $selectedDate }}">

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="create-student" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Siswa') }}</label>
                                <select id="create-student" name="student_id" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                    <option value="">{{ __('-- Pilih Siswa --') }}</option>
                                    @foreach ($students as $student)
                                        <option value="{{ $student->id }}" @selected((int) old('student_id') === (int) $student->id)>
                                            {{ $student->user?->name ?? __('Siswa') }} ({{ $student->classroom?->name ?? '-' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="create-type" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Jenis Izin') }}</label>
                                <select id="create-type" name="pass_type" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                    <option value="izin_keluar" @selected(old('pass_type') === 'izin_keluar')>{{ __('Izin Keluar') }}</option>
                                    <option value="dispensasi_lomba" @selected(old('pass_type') === 'dispensasi_lomba')>{{ __('Dispensasi Lomba / Kegiatan') }}</option>
                                    <option value="pulang_sakit_uks" @selected(old('pass_type') === 'pulang_sakit_uks')>{{ __('Pulang Sakit (UKS)') }}</option>
                                </select>
                            </div>
                        </div>

                        <div>
                            <label for="create-reason" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Alasan Izin') }}</label>
                            <textarea id="create-reason" name="reason" rows="2" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm" placeholder="{{ __('Tuliskan keperluan izin keluar atau kondisi medis UKS...') }}">{{ old('reason') }}</textarea>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="create-destination" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Tujuan / Lokasi') }}</label>
                                <input id="create-destination" type="text" name="destination" value="{{ old('destination') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                            </div>
                            <div>
                                <label for="create-pickup" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Nama Penjemput (Opsional)') }}</label>
                                <input id="create-pickup" type="text" name="pickup_person_name" value="{{ old('pickup_person_name') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="create-valid-from" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Berlaku Mulai') }}</label>
                                <input id="create-valid-from" type="datetime-local" name="valid_from" value="{{ old('valid_from', $selectedDate.'T'.now()->format('H:i')) }}" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                            </div>
                            <div>
                                <label for="create-return-at" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Estimasi Kembali') }}</label>
                                <input id="create-return-at" type="datetime-local" name="expected_return_at" value="{{ old('expected_return_at') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                            </div>
                        </div>

                        <button type="submit" class="w-full px-4 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                            {{ $canManageDuty ? __('Terbitkan & Setujui Gate Pass') : __('Ajukan Gate Pass') }}
                        </button>
                    </form>
                </div>
            @endif

            @if ($canVerifyGate)
                <div class="space-y-6">
                    {{-- Verifikasi Keluar / Kembali via QR atau Token --}}
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm space-y-4">
                        <div class="flex items-center justify-between gap-3">
                            <div>
                                <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Verifikasi Gerbang (Keluar / Kembali)') }}</h2>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Pindai QR siswa atau masukkan kode token GP-... secara manual.') }}</p>
                            </div>
                            <button type="button" id="gate-scan-toggle-btn" class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors">
                                {{ __('Buka Kamera QR') }}
                            </button>
                        </div>

                        <div id="gate-qr-reader" class="hidden rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-slate-950"></div>
                        <p id="gate-qr-status" class="text-xs text-slate-500 dark:text-slate-400 hidden"></p>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <form method="POST" action="{{ route('piket.gate-passes.verify-exit') }}" class="space-y-2 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700">
                                @csrf
                                <label for="exit-qr-token" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Token QR Keluar Gerbang') }}</label>
                                <input id="exit-qr-token" type="text" name="qr_token" required placeholder="GP-XXXXXXXXXXXX" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs font-mono uppercase">
                                <input type="text" name="notes" placeholder="{{ __('Catatan keluar (opsional)') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                <button type="submit" class="w-full px-3 py-2 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold transition-colors">
                                    {{ __('Verifikasi Keluar') }}
                                </button>
                            </form>

                            <form method="POST" action="{{ route('piket.gate-passes.verify-return') }}" class="space-y-2 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700">
                                @csrf
                                <label for="return-qr-token" class="block text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Token QR Kembali Ke Sekolah') }}</label>
                                <input id="return-qr-token" type="text" name="qr_token" required placeholder="GP-XXXXXXXXXXXX" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs font-mono uppercase">
                                <input type="text" name="notes" placeholder="{{ __('Catatan kembali (opsional)') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                <button type="submit" class="w-full px-3 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors">
                                    {{ __('Verifikasi Kembali') }}
                                </button>
                            </form>
                        </div>
                    </div>

                    {{-- Catat Keterlambatan Pagi --}}
                    <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-6 shadow-sm space-y-3.5">
                        <div>
                            <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Catat Keterlambatan Gerbang Pagi') }}</h2>
                            <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">{{ __('Keterlambatan yang mencapai ambang bulanan otomatis menerbitkan catatan poin kedisiplinan BK.') }}</p>
                        </div>
                        <form method="POST" action="{{ route('piket.tardy.store') }}" class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                            @csrf
                            <input type="hidden" name="pass_date" value="{{ $selectedDate }}">

                            <div class="sm:col-span-6">
                                <label for="tardy-student" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Siswa') }}</label>
                                <select id="tardy-student" name="student_id" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                    <option value="">{{ __('-- Pilih Siswa --') }}</option>
                                    @foreach ($students as $student)
                                        <option value="{{ $student->id }}">
                                            {{ $student->user?->name ?? __('Siswa') }} ({{ $student->classroom?->name ?? '-' }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-3">
                                <label for="tardy-minutes" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Terlambat (Menit)') }}</label>
                                <input id="tardy-minutes" type="number" name="late_minutes" min="1" max="360" value="10" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm tabular-nums">
                            </div>
                            <div class="sm:col-span-3 flex items-end">
                                <button type="submit" class="w-full px-3 py-2 rounded-lg bg-slate-900 dark:bg-slate-100 hover:bg-slate-800 dark:hover:bg-white text-white dark:text-slate-900 text-xs font-semibold transition-colors">
                                    {{ __('Catat Terlambat') }}
                                </button>
                            </div>
                            <div class="sm:col-span-12">
                                <input type="text" name="reason" placeholder="{{ __('Alasan keterlambatan (opsional, contoh: Macet / Ban bocor)') }}" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>

        {{-- Daftar Gate Pass Siswa --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden print:hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Daftar Gate Pass Harian') }}</h2>
                <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $passes->total() }} {{ __('catatan') }}</span>
            </div>

            <div class="divide-y divide-slate-100 dark:divide-slate-700/70">
                @forelse ($passes as $pass)
                    @php
                        $verifyUrl = route('gate-pass.verify', $pass->qr_token);
                        $qrPayload = [
                            'student_name' => $pass->student?->user?->name ?? __('Siswa'),
                            'classroom_name' => $pass->classroom?->name ?? '-',
                            'pass_type' => $typeLabels[$pass->pass_type] ?? $pass->typeLabel(),
                            'pass_date' => $pass->pass_date,
                            'status' => $statusLabels[$pass->status] ?? $pass->status,
                            'qr_token' => $pass->qr_token,
                            'verify_url' => $verifyUrl,
                            'reason' => $pass->reason,
                        ];
                    @endphp
                    <div class="p-5 flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
                        <div class="space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <span class="px-2 py-0.5 rounded-md font-semibold {{ $statusStyles[$pass->status] ?? $statusStyles['requested'] }}">
                                    {{ $statusLabels[$pass->status] ?? $pass->status }}
                                </span>
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-medium">
                                    {{ $typeLabels[$pass->pass_type] ?? $pass->typeLabel() }}
                                </span>
                                <span class="font-mono text-[11px] text-slate-500 dark:text-slate-400">{{ $pass->qr_token }}</span>
                            </div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                {{ $pass->student?->user?->name ?? __('Siswa') }}
                                <span class="font-normal text-slate-500 dark:text-slate-400">&middot; {{ $pass->classroom?->name ?? '-' }}</span>
                            </p>
                            <p class="text-xs text-slate-600 dark:text-slate-300">{{ $pass->reason }}</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                @if ($pass->valid_from)
                                    {{ __('Berlaku:') }} {{ $pass->valid_from->format('H:i') }}
                                @endif
                                @if ($pass->expected_return_at)
                                    – {{ $pass->expected_return_at->format('H:i') }}
                                @endif
                                @if ($pass->actual_out_at)
                                    &middot; {{ __('Keluar:') }} {{ $pass->actual_out_at->format('H:i') }}
                                @endif
                                @if ($pass->actual_return_at)
                                    &middot; {{ __('Kembali:') }} {{ $pass->actual_return_at->format('H:i') }}
                                @endif
                                @if ($pass->approver)
                                    &middot; {{ __('Disetujui oleh:') }} {{ $pass->approver->name }}
                                @endif
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button
                                type="button"
                                data-qr="{{ json_encode($qrPayload) }}"
                                @click="openQr(JSON.parse($el.dataset.qr))"
                                class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700 transition-colors"
                            >
                                {{ __('Pratinjau QR') }}
                            </button>

                            @if ($canManageDuty && $pass->status === 'requested' && (int) $pass->requested_by !== $currentUserId)
                                <form method="POST" action="{{ route('piket.gate-passes.approve', $pass) }}">
                                    @csrf
                                    <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors">
                                        {{ __('Setujui') }}
                                    </button>
                                </form>
                            @endif

                            @if ($canManageDuty && in_array($pass->status, ['requested', 'approved'], true))
                                <form method="POST" action="{{ route('piket.gate-passes.reject', $pass) }}" class="flex items-center gap-1.5">
                                    @csrf
                                    <input type="text" name="reason" required placeholder="{{ __('Alasan tolak') }}" class="w-36 rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-xs">
                                    <button type="submit" class="px-3 py-1.5 rounded-lg border border-rose-300 dark:border-rose-700 text-rose-700 dark:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/40 text-xs font-semibold transition-colors">
                                        {{ __('Tolak') }}
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Belum ada data gate pass siswa untuk filter dan tanggal ini.') }}
                    </div>
                @endforelse
            </div>

            @if ($passes->hasPages())
                <div class="px-6 py-4 border-t border-slate-200 dark:border-slate-700">
                    {{ $passes->links() }}
                </div>
            @endif
        </div>

        {{-- Daftar Keterlambatan Gerbang Pagi --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden print:hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Catatan Keterlambatan Gerbang Pagi') }}</h2>
                <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $morningTardies->count() }} {{ __('siswa') }}</span>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-slate-700/70">
                @forelse ($morningTardies as $tardy)
                    <div class="px-6 py-3.5 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900 dark:text-slate-100">
                                {{ $tardy->student?->user?->name ?? __('Siswa') }}
                                <span class="font-normal text-slate-500 dark:text-slate-400">&middot; {{ $tardy->classroom?->name ?? '-' }}</span>
                            </p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $tardy->reason }}</p>
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="px-2.5 py-0.5 rounded-md bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 font-semibold tabular-nums">
                                +{{ $tardy->late_minutes ?? 0 }} {{ __('menit') }}
                            </span>
                            @if ($tardy->discipline_log_id)
                                <span class="px-2.5 py-0.5 rounded-md bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 font-semibold">
                                    {{ __('Poin BK Tercatat') }}
                                </span>
                            @endif
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Tidak ada catatan keterlambatan gerbang pagi pada tanggal ini.') }}
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Modal Pratinjau & Cetak Slip QR Gate Pass --}}
        <div
            x-show="qrModalOpen"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4"
            @keydown.escape.window="qrModalOpen = false"
            style="display: none;"
        >
            <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-2xl max-w-md w-full p-6 space-y-4 shadow-xl" @click.away="qrModalOpen = false">
                <div class="flex items-start justify-between gap-3 border-b border-slate-100 dark:border-slate-800 pb-3">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-wider text-primary-600 dark:text-primary-400">{{ school_short_name() }}</p>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ __('Slip Gate Pass QR Siswa') }}</h3>
                    </div>
                    <button type="button" @click="qrModalOpen = false" class="text-xs font-semibold text-slate-500 hover:text-slate-800 dark:hover:text-slate-200 print:hidden">
                        {{ __('Tutup') }}
                    </button>
                </div>

                <div class="flex justify-center py-2">
                    <div id="gate-pass-qr-canvas" class="p-3 bg-white border border-slate-200 rounded-xl"></div>
                </div>

                <dl class="space-y-1.5 text-xs" x-show="qrPass">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Siswa') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100" x-text="qrPass?.student_name"></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Kelas') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100" x-text="qrPass?.classroom_name"></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Jenis Izin') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100" x-text="qrPass?.pass_type"></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Status') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100" x-text="qrPass?.status"></dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">{{ __('Kode Token') }}</dt>
                        <dd class="font-mono font-semibold text-slate-900 dark:text-slate-100" x-text="qrPass?.qr_token"></dd>
                    </div>
                </dl>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-slate-100 dark:border-slate-800 print:hidden">
                    <a :href="qrPass?.verify_url" target="_blank" rel="noopener noreferrer" class="px-3 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800">
                        {{ __('Buka Halaman Verifikasi') }}
                    </a>
                    <button type="button" onclick="window.print()" class="px-3.5 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
                        {{ __('Cetak Slip QR') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <x-vendor.script lib="qrcodejs" />
    @if ($canVerifyGate)
        <x-vendor.script lib="html5-qrcode" />
        <script>
            (function () {
                const toggleBtn = document.getElementById('gate-scan-toggle-btn');
                const readerEl = document.getElementById('gate-qr-reader');
                const statusEl = document.getElementById('gate-qr-status');
                const exitInput = document.getElementById('exit-qr-token');
                const returnInput = document.getElementById('return-qr-token');
                if (!toggleBtn || !readerEl) return;

                let scanner = null;
                let scanning = false;

                function extractToken(raw) {
                    const text = String(raw || '').trim();
                    const match = text.match(/GP-[A-Za-z0-9_-]+/i);
                    return match ? match[0].toUpperCase() : text;
                }

                function setStatus(msg) {
                    if (!statusEl) return;
                    statusEl.textContent = msg;
                    statusEl.classList.remove('hidden');
                }

                function stopScanner() {
                    if (scanner && scanning) {
                        scanner.stop().catch(() => {}).finally(() => {
                            scanner = null;
                            scanning = false;
                            readerEl.classList.add('hidden');
                            toggleBtn.textContent = @js(__('Buka Kamera QR'));
                        });
                    } else {
                        scanning = false;
                        readerEl.classList.add('hidden');
                        toggleBtn.textContent = @js(__('Buka Kamera QR'));
                    }
                }

                toggleBtn.addEventListener('click', function () {
                    if (scanning) {
                        stopScanner();
                        return;
                    }
                    if (typeof Html5Qrcode === 'undefined') {
                        setStatus(@js(__('Pemindai kamera tidak tersedia di peramban ini. Gunakan input token manual.')));
                        return;
                    }
                    readerEl.classList.remove('hidden');
                    scanner = new Html5Qrcode('gate-qr-reader');
                    scanning = true;
                    toggleBtn.textContent = @js(__('Hentikan Kamera'));
                    scanner.start(
                        { facingMode: 'environment' },
                        { fps: 10, qrbox: { width: 220, height: 220 } },
                        function (decodedText) {
                            const token = extractToken(decodedText);
                            if (exitInput) exitInput.value = token;
                            if (returnInput) returnInput.value = token;
                            setStatus(@js(__('Token terdeteksi:')) + ' ' + token);
                            stopScanner();
                        }
                    ).catch(function () {
                        setStatus(@js(__('Gagal mengakses kamera. Silakan masukkan kode token QR secara manual.')));
                        stopScanner();
                    });
                });
            })();
        </script>
    @endif
</x-app-layout>
