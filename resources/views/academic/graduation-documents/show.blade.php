<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                    {{ __('Detail Dokumen Kelulusan:') }} {{ $document->student?->user?->name ?? '-' }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5 tabular-nums">
                    {{ $document->graduationDecision?->classroom?->name ?? $document->student?->classroom?->name ?? '-' }}
                    | {{ __('NIS:') }} {{ $document->student?->nis ?? '-' }}
                    | {{ __('NISN:') }} {{ $document->student?->nisn ?? '-' }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @if ($document->skl_issued_at)
                    <a href="{{ route('graduation-documents.skl-pdf', $document) }}" class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold">
                        {{ __('Unduh PDF SKL') }}
                    </a>
                @endif
                <a href="{{ route('graduation-documents.index', ['school_year_id' => $document->school_year_id]) }}" class="px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs font-semibold">
                    {{ __('Kembali ke Register') }}
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $canManage = (bool) ($permissions['can_manage_documents'] ?? false);
        $canOverride = (bool) ($permissions['can_override_clearance'] ?? false);
        $requiresOverride = (bool) ($clearance['requires_leadership_override'] ?? false);
    @endphp

    <div class="py-6 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6">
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

        {{-- Ringkasan SKL & Transkrip --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-3">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Surat Keterangan Lulus (SKL)') }}</h2>
                <dl class="space-y-2 text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Nomor SKL') }}</dt>
                        <dd class="font-mono font-semibold text-slate-900 dark:text-slate-100">{{ $document->skl_number ?? __('Belum diterbitkan') }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Nomor SK Kelulusan') }}</dt>
                        <dd class="font-mono font-semibold text-slate-900 dark:text-slate-100">{{ $document->graduationDecision?->batch?->sk_number ?? '-' }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500 dark:text-slate-400">{{ __('Rata-rata Nilai Akhir') }}</dt>
                        <dd class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">
                            {{ $document->final_exam_average !== null ? number_format((float) $document->final_exam_average, 2) : __('Belum tersedia') }}
                        </dd>
                    </div>
                </dl>
                @if ($document->skl_verification_token)
                    <a href="{{ route('skl.verify', $document->skl_verification_token) }}" target="_blank" rel="noopener noreferrer"
                       class="inline-flex items-center px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700">
                        {{ __('Buka Verifikasi QR Publik') }}
                    </a>
                @endif
            </section>

            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Kliring Perpustakaan, Sarpras & Keuangan') }}</h2>
                    @if ($canManage)
                        <form method="POST" action="{{ route('graduation-documents.refresh-clearance', $document) }}">
                            @csrf
                            <button type="submit" class="px-2.5 py-1 rounded-lg border border-slate-300 dark:border-slate-600 text-[11px] font-semibold text-slate-700 dark:text-slate-200">
                                {{ __('Refresh Kliring') }}
                            </button>
                        </form>
                    @endif
                </div>
                <div class="space-y-2 text-xs">
                    <p class="font-medium text-slate-800 dark:text-slate-200">
                        {{ __('Pinjaman Buku Perpustakaan:') }} <strong class="tabular-nums">{{ $clearance['active_library_loans'] ?? 0 }}</strong>
                    </p>
                    @foreach ($clearance['library_items'] ?? [] as $item)
                        <p class="text-[11px] text-amber-700 dark:text-amber-300 ps-3">{{ $item['title'] ?? '-' }}</p>
                    @endforeach
                    <p class="font-medium text-slate-800 dark:text-slate-200">
                        {{ __('Pinjaman Aset Sarpras:') }} <strong class="tabular-nums">{{ $clearance['active_asset_loans'] ?? 0 }}</strong>
                    </p>
                    @foreach ($clearance['asset_items'] ?? [] as $item)
                        <p class="text-[11px] text-amber-700 dark:text-amber-300 ps-3">{{ $item['title'] ?? '-' }}</p>
                    @endforeach
                    <div class="p-3 rounded-lg bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800 text-blue-800 dark:text-blue-200 text-[11px]">
                        {{ __('Pengingat :count tagihan (Non-Blokir)', ['count' => (int) ($clearance['unpaid_billings_count'] ?? 0)]) }} —
                        {{ __('Tagihan keuangan tidak pernah menahan atau memblokir pengambilan Ijazah.') }}
                    </div>
                </div>
            </section>
        </div>

        {{-- Transkrip Nilai Snapshot --}}
        <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700">
                <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Transkrip Nilai Akhir (Snapshot SKL)') }}</h2>
            </div>
            @if (empty($document->transcript_snapshot))
                <div class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">{{ __('Belum ada data mata pelajaran pada transkrip snapshot.') }}</div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-xs">
                        <thead class="bg-slate-50 dark:bg-slate-900/60 text-slate-600 dark:text-slate-400 uppercase tracking-wider">
                            <tr>
                                <th class="px-4 py-2.5 text-start font-semibold">{{ __('Mata Pelajaran') }}</th>
                                <th class="px-4 py-2.5 text-start font-semibold">{{ __('Kategori') }}</th>
                                <th class="px-4 py-2.5 text-end font-semibold">{{ __('Nilai Akhir') }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                            @foreach ($document->transcript_snapshot as $row)
                                <tr>
                                    <td class="px-4 py-2.5 font-semibold text-slate-900 dark:text-slate-100">{{ $row['subject_name'] ?? '-' }}</td>
                                    <td class="px-4 py-2.5 text-slate-600 dark:text-slate-300">{{ $row['category'] ?? '-' }}</td>
                                    <td class="px-4 py-2.5 text-end font-bold text-slate-900 dark:text-slate-100 tabular-nums">
                                        {{ isset($row['final_score']) ? number_format((float) $row['final_score'], 2) : '-' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        {{-- Jejak Berita Acara Serah Terima & Override Beraudit --}}
        @if ($document->handover_status === \App\Models\GraduationDocument::HANDOVER_HANDED_OVER)
            <section class="bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 rounded-xl p-5 space-y-2 text-xs text-emerald-900 dark:text-emerald-200">
                <h2 class="text-sm font-semibold">{{ __('Berita Acara Serah Terima Ijazah Tercatat') }}</h2>
                <p>{{ __('Diterima:') }} <strong>{{ $document->handed_over_to }}</strong> ({{ \App\Models\GraduationDocument::relationLabel($document->handed_over_relation) }})</p>
                <p>{{ __('Petugas TU:') }} <strong>{{ $document->handedOverOfficer?->name ?? '-' }}</strong> | {{ $document->handed_over_at?->format('d/m/Y H:i') }}</p>
                @if ($document->handover_override_reason)
                    <div class="p-3 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200">
                        <p class="font-semibold">{{ __('Override Pimpinan Beraudit:') }} {{ $document->handoverOverrideOfficer?->name ?? '-' }}</p>
                        <p>{{ $document->handover_override_reason }}</p>
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-app-layout>
