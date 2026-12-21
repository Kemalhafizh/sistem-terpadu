<x-guest-layout>
    @php
        $statusLabels = [
            'requested' => __('Menunggu Persetujuan'),
            'approved' => __('Disetujui'),
            'checked_out' => __('Sedang Di Luar Gerbang'),
            'returned' => __('Sudah Kembali'),
            'closed' => __('Selesai'),
            'rejected' => __('Ditolak'),
        ];
    @endphp

    <div class="max-w-xl mx-auto py-8 px-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-lg border border-slate-200 dark:border-slate-800 p-6 sm:p-8 space-y-6">
            <div class="text-center space-y-1.5 border-b border-slate-100 dark:border-slate-800 pb-5">
                <p class="text-xs font-semibold uppercase tracking-widest text-primary-600 dark:text-primary-400">
                    {{ school_short_name() }}
                </p>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">
                    {{ __('Verifikasi Gate Pass QR Siswa') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Pemeriksaan keabsahan izin gerbang non-PII') }}
                </p>
            </div>

            @if ($payload !== null && ($payload['valid'] ?? false))
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 flex items-center gap-3">
                    <svg class="w-6 h-6 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-bold text-emerald-800 dark:text-emerald-300">{{ __('GATE PASS SAH & AKTIF') }}</p>
                        <p class="text-xs text-emerald-700 dark:text-emerald-400">{{ __('Izin gerbang ini tercatat aktif pada sistem piket sekolah.') }}</p>
                    </div>
                </div>
            @elseif ($payload !== null)
                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 flex items-center gap-3">
                    <svg class="w-6 h-6 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-bold text-amber-800 dark:text-amber-300">{{ __('GATE PASS TIDAK AKTIF / SELESAI') }}</p>
                        <p class="text-xs text-amber-700 dark:text-amber-400">{{ __('Izin gerbang ini sudah selesai, kedaluwarsa, atau belum/tidak disetujui.') }}</p>
                    </div>
                </div>
            @else
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 flex items-center gap-3">
                    <svg class="w-6 h-6 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-bold text-rose-800 dark:text-rose-300">{{ __('TOKEN QR TIDAK DITEMUKAN') }}</p>
                        <p class="text-xs text-rose-700 dark:text-rose-400">{{ __('Kode verifikasi tidak terdaftar pada sistem gerbang sekolah.') }}</p>
                    </div>
                </div>
            @endif

            @if ($payload !== null)
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Status Izin') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">
                            {{ $statusLabels[$payload['status'] ?? ''] ?? ($payload['status'] ?? '-') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Jenis Izin') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['pass_type_label'] ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Siswa (Tersamar)') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['student_masked_name'] ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Kelas') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['classroom_name'] ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Tanggal Berlaku') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end tabular-nums">{{ $payload['pass_date'] ?? '-' }}</dd>
                    </div>
                    @if (!empty($payload['valid_from']))
                        <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Jam Berlaku') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end tabular-nums">
                                {{ \Illuminate\Support\Carbon::parse($payload['valid_from'])->format('H:i') }}
                                @if (!empty($payload['expected_return_at']))
                                    – {{ \Illuminate\Support\Carbon::parse($payload['expected_return_at'])->format('H:i') }}
                                @endif
                            </dd>
                        </div>
                    @endif
                    @if (!empty($payload['actual_out_at']))
                        <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Waktu Keluar Gerbang') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end tabular-nums">{{ \Illuminate\Support\Carbon::parse($payload['actual_out_at'])->format('d/m/Y H:i') }}</dd>
                        </div>
                    @endif
                    @if (!empty($payload['actual_return_at']))
                        <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Waktu Kembali') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end tabular-nums">{{ \Illuminate\Support\Carbon::parse($payload['actual_return_at'])->format('d/m/Y H:i') }}</dd>
                        </div>
                    @endif
                    @if (!empty($payload['approved_by_name']))
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Disetujui Oleh') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['approved_by_name'] }}</dd>
                        </div>
                    @endif
                </dl>
            @endif
        </div>
    </div>
</x-guest-layout>
