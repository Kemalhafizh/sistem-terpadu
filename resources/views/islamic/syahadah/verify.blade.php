<x-guest-layout>
    @php
        $statusLabels = [
            'passed' => __('Lulus & Disahkan'),
            'in_progress' => __('Dalam Penilaian'),
            'remedial' => __('Belum Lulus / Pembinaan'),
        ];
    @endphp

    <div class="max-w-xl mx-auto py-8 px-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-lg border border-slate-200 dark:border-slate-800 p-6 sm:p-8 space-y-6">
            <div class="text-center space-y-1.5 border-b border-slate-100 dark:border-slate-800 pb-5">
                <p class="text-xs font-semibold uppercase tracking-widest text-primary-600 dark:text-primary-400">
                    {{ school_short_name() }}
                </p>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">
                    {{ __('Verifikasi Syahadah Kelulusan Keislaman') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Pemeriksaan keabsahan sertifikat Syahadah Keislaman non-PII') }}
                </p>
            </div>

            @if ($payload !== null && ($payload['valid'] ?? false))
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 flex items-center gap-3">
                    <svg class="w-6 h-6 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-bold text-emerald-800 dark:text-emerald-300">{{ __('SYAHADAH SAH & TERVERIFIKASI') }}</p>
                        <p class="text-xs text-emerald-700 dark:text-emerald-400">{{ __('Syahadah Kelulusan Keislaman ini resmi tercatat dan disahkan oleh sekolah.') }}</p>
                    </div>
                </div>
            @elseif ($payload !== null)
                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 flex items-center gap-3">
                    <svg class="w-6 h-6 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-bold text-amber-800 dark:text-amber-300">{{ __('SYAHADAH BELUM DISAHKAN') }}</p>
                        <p class="text-xs text-amber-700 dark:text-amber-400">{{ __('Status Syahadah masih dalam proses penilaian atau pembinaan.') }}</p>
                    </div>
                </div>
            @else
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 flex items-center gap-3">
                    <svg class="w-6 h-6 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-bold text-rose-800 dark:text-rose-300">{{ __('TOKEN QR SYAHADAH TIDAK DITEMUKAN') }}</p>
                        <p class="text-xs text-rose-700 dark:text-rose-400">{{ __('Kode verifikasi Syahadah tidak terdaftar pada sistem sekolah.') }}</p>
                    </div>
                </div>
            @endif

            @if ($payload !== null)
                <dl class="space-y-3 text-sm">
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Status Syahadah') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">
                            {{ $statusLabels[$payload['status'] ?? ''] ?? ($payload['status'] ?? '-') }}
                        </dd>
                    </div>
                    @if (! empty($payload['certificate_number']))
                        <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Nomor Syahadah') }}</dt>
                            <dd class="font-mono font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['certificate_number'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($payload['school_year_name']))
                        <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Tahun Ajaran') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end tabular-nums">{{ $payload['school_year_name'] }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Siswa (Tersamar)') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['student_masked_name'] ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Kelas') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['classroom_name'] ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Capaian Tahfidz') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end tabular-nums">
                            {{ number_format((float) ($payload['tahfidz_juz_achieved'] ?? 0), 2) }} {{ __('Juz') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Predikat BTAQ') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['btaq_predicate_label'] ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Predikat Praktik Ibadah') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['ibadah_practice_predicate_label'] ?? '-' }}</dd>
                    </div>
                    @if (! empty($payload['verified_by_name']))
                        <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Disahkan Oleh') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['verified_by_name'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($payload['verified_at']))
                        <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Tanggal Pengesahan') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end tabular-nums">
                                {{ \Illuminate\Support\Carbon::parse($payload['verified_at'])->format('d/m/Y H:i') }}
                            </dd>
                        </div>
                    @endif
                    @if (! empty($payload['principal_name']))
                        <div class="flex justify-between gap-4">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Kepala Sekolah') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['principal_name'] }}</dd>
                        </div>
                    @endif
                </dl>
            @endif
        </div>
    </div>
</x-guest-layout>
