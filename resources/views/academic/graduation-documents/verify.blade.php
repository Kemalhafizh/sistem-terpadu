<x-guest-layout>
    <div class="max-w-xl mx-auto py-8 px-4">
        <div class="bg-white dark:bg-slate-900 rounded-2xl shadow-lg border border-slate-200 dark:border-slate-800 p-6 sm:p-8 space-y-6">
            <div class="text-center space-y-1.5 border-b border-slate-100 dark:border-slate-800 pb-5">
                <p class="text-xs font-semibold uppercase tracking-widest text-primary-600 dark:text-primary-400">
                    {{ $payload['school_name'] ?? school_short_name() }}
                </p>
                <h1 class="text-xl font-bold text-slate-900 dark:text-slate-100">
                    {{ __('Verifikasi Surat Keterangan Lulus (SKL)') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Pemeriksaan keabsahan dokumen SKL secara publik tanpa menampilkan data pribadi sensitif (Non-PII).') }}
                </p>
            </div>

            @if ($payload !== null && ($payload['valid'] ?? false))
                <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 flex items-center gap-3">
                    <svg class="w-6 h-6 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-bold text-emerald-800 dark:text-emerald-300">{{ __('SKL SAH & TERVERIFIKASI') }}</p>
                        <p class="text-xs text-emerald-700 dark:text-emerald-400">{{ __('Surat Keterangan Lulus ini resmi diterbitkan dan tercatat dalam sistem sekolah.') }}</p>
                    </div>
                </div>
            @elseif ($payload !== null)
                <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 flex items-center gap-3">
                    <svg class="w-6 h-6 text-amber-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-bold text-amber-800 dark:text-amber-300">{{ __('SKL BELUM TERBIT RESMI') }}</p>
                        <p class="text-xs text-amber-700 dark:text-amber-400">{{ __('Dokumen ini belum memiliki status kelulusan terverifikasi.') }}</p>
                    </div>
                </div>
            @else
                <div class="p-4 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 flex items-center gap-3">
                    <svg class="w-6 h-6 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <div>
                        <p class="text-sm font-bold text-rose-800 dark:text-rose-300">{{ __('TOKEN QR SKL TIDAK DITEMUKAN') }}</p>
                        <p class="text-xs text-rose-700 dark:text-rose-400">{{ __('Kode verifikasi SKL tidak terdaftar pada sistem sekolah.') }}</p>
                    </div>
                </div>
            @endif

            @if ($payload !== null)
                <dl class="space-y-3 text-sm">
                    @if (! empty($payload['skl_number']))
                        <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Nomor SKL') }}</dt>
                            <dd class="font-mono font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['skl_number'] }}</dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Nama Lulusan (Tersamar)') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['student_masked_name'] ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Kelas') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['classroom_name'] ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Keputusan Kelulusan') }}</dt>
                        <dd class="font-semibold text-emerald-700 dark:text-emerald-300 text-end uppercase">
                            {{ ($payload['decision'] ?? '') === 'lulus' ? __('LULUS') : ($payload['decision'] ?? '-') }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Tahun Kelulusan / Tahun Ajaran') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end tabular-nums">
                            {{ $payload['graduation_year'] ?? '-' }} ({{ $payload['school_year_name'] ?? '-' }})
                        </dd>
                    </div>
                    @if (! empty($payload['sk_number']))
                        <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Nomor SK Kelulusan') }}</dt>
                            <dd class="font-mono font-semibold text-slate-900 dark:text-slate-100 text-end">{{ $payload['sk_number'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($payload['graduation_date']))
                        <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Tanggal Kelulusan') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end tabular-nums">{{ $payload['graduation_date'] }}</dd>
                        </div>
                    @endif
                    @if (! empty($payload['skl_issued_at']))
                        <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Tanggal Penerbitan SKL') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end tabular-nums">
                                {{ \Illuminate\Support\Carbon::parse($payload['skl_issued_at'])->format('d/m/Y H:i') }}
                            </dd>
                        </div>
                    @endif
                    <div class="flex justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Satuan Pendidikan / NPSN') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">
                            {{ $payload['school_name'] ?? '-' }}{{ ! empty($payload['school_npsn']) ? ' ('.$payload['school_npsn'].')' : '' }}
                        </dd>
                    </div>
                    <div class="flex justify-between gap-4">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Kepala Sekolah') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 text-end">
                            {{ ! empty($payload['principal_name']) ? $payload['principal_name'] : __('Belum diatur di Profil Sekolah') }}
                        </dd>
                    </div>
                </dl>
            @endif
        </div>
    </div>
</x-guest-layout>
