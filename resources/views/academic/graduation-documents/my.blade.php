<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                    {{ __('Dokumen Kelulusan Saya (SKL, Ijazah & Legalisir)') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Pantau penerbitan SKL ber-QR, kesiapan blanko Ijazah, status kliring pinjaman fisik, dan ajukan legalisir alumni secara mandiri.') }}
                </p>
            </div>
            @if ($document && $document->skl_issued_at)
                <a href="{{ route('student.graduation-documents.skl-pdf') }}"
                   class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors shadow-sm">
                    {{ __('Unduh PDF SKL Resmi') }}
                </a>
            @endif
        </div>
    </x-slot>

    @php
        $handoverLabels = [
            \App\Models\GraduationDocument::HANDOVER_STORED => __('Tersimpan di TU'),
            \App\Models\GraduationDocument::HANDOVER_READY => __('Siap Diambil'),
            \App\Models\GraduationDocument::HANDOVER_HANDED_OVER => __('Sudah Diserahkan'),
        ];
        $thumbprintLabels = [
            \App\Models\GraduationDocument::THUMBPRINT_PENDING => __('Belum Cap 3 Jari'),
            \App\Models\GraduationDocument::THUMBPRINT_COMPLETED => __('Sudah Cap 3 Jari'),
        ];
        $typeLabels = [
            \App\Models\DocumentLegalizationRequest::TYPE_IJAZAH => __('Ijazah'),
            \App\Models\DocumentLegalizationRequest::TYPE_SKL => __('Surat Keterangan Lulus (SKL)'),
            \App\Models\DocumentLegalizationRequest::TYPE_TRANSKRIP => __('Transkrip Nilai Akhir'),
        ];
        $legStatusLabels = [
            \App\Models\DocumentLegalizationRequest::STATUS_SUBMITTED => __('Diajukan'),
            \App\Models\DocumentLegalizationRequest::STATUS_VERIFIED => __('Diverifikasi TU'),
            \App\Models\DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP => __('Siap Diambil'),
            \App\Models\DocumentLegalizationRequest::STATUS_COMPLETED => __('Selesai Diambil'),
            \App\Models\DocumentLegalizationRequest::STATUS_REJECTED => __('Ditolak'),
        ];
    @endphp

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

        @if (! $document)
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-8 text-center space-y-2 shadow-sm">
                <h2 class="text-base font-semibold text-slate-900 dark:text-slate-100">{{ __('Dokumen Kelulusan Belum Tersedia') }}</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    {{ __('Dokumen SKL dan Ijazah akan muncul di halaman ini setelah SK Kelulusan kelas XII disahkan Kepala Sekolah dan disinkronkan oleh Tata Usaha.') }}
                </p>
            </div>
        @else
            {{-- Ringkasan SKL & Ijazah --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Surat Keterangan Lulus (SKL)') }}</h2>
                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ $document->skl_issued_at ? 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300' : 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300' }}">
                            {{ $document->skl_issued_at ? __('SKL Terbit') : __('Menunggu Penerbitan TU') }}
                        </span>
                    </div>

                    <dl class="space-y-2 text-xs">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Nomor SKL') }}</dt>
                            <dd class="font-mono font-semibold text-slate-900 dark:text-slate-100">{{ $document->skl_number ?? __('Belum tersedia') }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Tahun Ajaran / Kelulusan') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">
                                {{ $document->schoolYear?->name ?? '-' }} / {{ $document->graduationDecision?->batch?->graduation_year ?? '-' }}
                            </dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Rata-rata Nilai Akhir') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100 tabular-nums">
                                {{ $document->final_exam_average !== null ? number_format((float) $document->final_exam_average, 2) : __('Belum tersedia') }}
                            </dd>
                        </div>
                    </dl>

                    @if ($document->skl_issued_at)
                        <div class="flex flex-wrap items-center gap-2 pt-2">
                            <a href="{{ route('student.graduation-documents.skl-pdf') }}"
                               class="px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors">
                                {{ __('Unduh PDF SKL') }}
                            </a>
                            @if ($document->skl_verification_token)
                                <a href="{{ route('skl.verify', $document->skl_verification_token) }}" target="_blank" rel="noopener noreferrer"
                                   class="px-3.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold transition-colors">
                                    {{ __('Buka Verifikasi QR Publik') }}
                                </a>
                            @endif
                        </div>
                    @endif
                </section>

                <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4">
                    <div class="flex items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Status Blanko Ijazah & Cap 3 Jari') }}</h2>
                        @php
                            $hoBadge = match ($document->handover_status) {
                                \App\Models\GraduationDocument::HANDOVER_HANDED_OVER => 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300',
                                \App\Models\GraduationDocument::HANDOVER_READY => 'bg-blue-100 dark:bg-blue-950/50 text-blue-800 dark:text-blue-300',
                                default => 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300',
                            };
                        @endphp
                        <span class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ $hoBadge }}">
                            {{ $handoverLabels[$document->handover_status] ?? $document->handover_status }}
                        </span>
                    </div>

                    <dl class="space-y-2 text-xs">
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Nomor Seri Blanko Ijazah') }}</dt>
                            <dd class="font-mono font-semibold text-slate-900 dark:text-slate-100">{{ $document->ijazah_serial_number ?? __('Belum dicatat TU') }}</dd>
                        </div>
                        <div class="flex justify-between gap-2">
                            <dt class="text-slate-500 dark:text-slate-400">{{ __('Status Cap 3 Jari') }}</dt>
                            <dd class="font-semibold text-slate-900 dark:text-slate-100">
                                {{ $thumbprintLabels[$document->thumbprint_status] ?? $document->thumbprint_status }}
                            </dd>
                        </div>
                        @if ($document->handed_over_at)
                            <div class="flex justify-between gap-2">
                                <dt class="text-slate-500 dark:text-slate-400">{{ __('Diterima Oleh') }}</dt>
                                <dd class="font-semibold text-slate-900 dark:text-slate-100">
                                    {{ $document->handed_over_to }} ({{ $document->handed_over_at->format('d/m/Y H:i') }})
                                </dd>
                            </div>
                        @endif
                    </dl>
                </section>
            </div>

            {{-- Transparansi Status Kliring Pinjaman Fisik & Pengingat Administrasi --}}
            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Status Kliring Perpustakaan, Sarpras & Administrasi') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ __('Pengembalian buku perpustakaan dan aset sarpras diperlukan sebelum serah terima Ijazah. Tagihan keuangan hanya bersifat pengingat administrasi dan TIDAK memblokir serah terima Ijazah.') }}
                        </p>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg text-xs font-semibold {{ ($clearance['requires_leadership_override'] ?? false) ? 'bg-amber-100 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300' : 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300' }}">
                        {{ ($clearance['requires_leadership_override'] ?? false) ? __('Ada Pinjaman Fisik Aktif') : __('Kliring Fisik Tuntas') }}
                    </span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs">
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 space-y-2">
                        <p class="font-semibold text-slate-800 dark:text-slate-200">
                            {{ __('Pinjaman Buku Perpustakaan:') }} <span class="tabular-nums">{{ $clearance['active_library_loans'] ?? 0 }}</span>
                        </p>
                        @forelse ($clearance['library_items'] ?? [] as $item)
                            <p class="text-[11px] text-amber-700 dark:text-amber-300">{{ $item['title'] ?? '-' }}</p>
                        @empty
                            <p class="text-[11px] text-emerald-700 dark:text-emerald-400">{{ __('Tidak ada tanggungan buku perpustakaan.') }}</p>
                        @endforelse
                    </div>

                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700 space-y-2">
                        <p class="font-semibold text-slate-800 dark:text-slate-200">
                            {{ __('Pinjaman Aset Sarpras:') }} <span class="tabular-nums">{{ $clearance['active_asset_loans'] ?? 0 }}</span>
                        </p>
                        @forelse ($clearance['asset_items'] ?? [] as $item)
                            <p class="text-[11px] text-amber-700 dark:text-amber-300">{{ $item['title'] ?? '-' }}</p>
                        @empty
                            <p class="text-[11px] text-emerald-700 dark:text-emerald-400">{{ __('Tidak ada tanggungan aset sarpras.') }}</p>
                        @endforelse
                    </div>

                    <div class="p-4 rounded-xl bg-blue-50/70 dark:bg-blue-950/20 border border-blue-200 dark:border-blue-800 space-y-1.5">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-semibold text-blue-900 dark:text-blue-200">
                                {{ __('Pengingat Tagihan Keuangan:') }} <span class="tabular-nums">{{ $clearance['unpaid_billings_count'] ?? 0 }}</span>
                            </p>
                            <span class="px-2 py-0.5 rounded bg-blue-100 dark:bg-blue-900 text-blue-800 dark:text-blue-200 text-[10px] font-semibold">
                                {{ __('Non-Blokir') }}
                            </span>
                        </div>
                        <p class="text-[11px] text-blue-800 dark:text-blue-300">
                            {{ __('Tagihan keuangan tidak pernah menahan atau memblokir pengambilan Ijazah.') }}
                        </p>
                    </div>
                </div>
            </section>

            {{-- Form Ajukan Legalisir Alumni --}}
            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-5 shadow-sm space-y-4">
                <div>
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Ajukan Permohonan Legalisir Dokumen') }}</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                        {{ __('Permohonan akan masuk ke antrean Tata Usaha SMA dan status kesiapan pengambilan akan diberitahukan.') }}
                    </p>
                </div>

                <form method="POST" action="{{ route('student.graduation-documents.legalizations.store') }}" class="grid grid-cols-1 md:grid-cols-4 gap-4 text-xs">
                    @csrf
                    <div>
                        <label for="my-leg-type" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Jenis Dokumen') }}</label>
                        <select id="my-leg-type" name="document_type" required class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                            @foreach ($documentTypes as $dt)
                                <option value="{{ $dt }}" @selected(old('document_type') === $dt)>{{ $typeLabels[$dt] ?? $dt }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="my-leg-copies" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Jumlah Lembar (1–20)') }}</label>
                        <input id="my-leg-copies" type="number" name="copies_count" min="1" max="20" required value="{{ old('copies_count', 3) }}"
                               class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                    </div>
                    <div>
                        <label for="my-leg-purpose" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Keperluan Legalisir') }}</label>
                        <input id="my-leg-purpose" type="text" name="purpose" required minlength="3" maxlength="255" value="{{ old('purpose') }}"
                               placeholder="{{ __('Contoh: Daftar ulang PTN / UNISSULA') }}"
                               class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                    </div>
                    <div>
                        <label for="my-leg-notes" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Catatan Tambahan (Opsional)') }}</label>
                        <input id="my-leg-notes" type="text" name="notes" maxlength="500" value="{{ old('notes') }}"
                               class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                    </div>
                    <div class="md:col-span-4 flex justify-end">
                        <button type="submit" class="px-5 py-2.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                            {{ __('Kirim Permohonan Legalisir') }}
                        </button>
                    </div>
                </form>
            </section>

            {{-- Riwayat Permohonan Legalisir --}}
            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Riwayat Permohonan Legalisir Saya') }}</h2>
                    <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $legalizations->count() }} {{ __('permohonan') }}</span>
                </div>

                @if ($legalizations->isEmpty())
                    <div class="p-6 text-center text-xs text-slate-500 dark:text-slate-400">
                        {{ __('Belum ada permohonan legalisir yang diajukan.') }}
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-900/60 text-slate-600 dark:text-slate-400 uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Dokumen') }}</th>
                                    <th class="px-4 py-3 text-end font-semibold">{{ __('Lembar') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Keperluan') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Status') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Catatan TU') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                                @foreach ($legalizations as $req)
                                    @php
                                        $reqBadge = match ($req->status) {
                                            \App\Models\DocumentLegalizationRequest::STATUS_COMPLETED => 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300',
                                            \App\Models\DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP => 'bg-blue-100 dark:bg-blue-950/50 text-blue-800 dark:text-blue-300',
                                            \App\Models\DocumentLegalizationRequest::STATUS_VERIFIED => 'bg-indigo-100 dark:bg-indigo-950/50 text-indigo-800 dark:text-indigo-300',
                                            \App\Models\DocumentLegalizationRequest::STATUS_REJECTED => 'bg-rose-100 dark:bg-rose-950/50 text-rose-800 dark:text-rose-300',
                                            default => 'bg-amber-100 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-3 font-semibold text-slate-900 dark:text-slate-100">{{ $typeLabels[$req->document_type] ?? $req->document_type }}</td>
                                        <td class="px-4 py-3 text-end tabular-nums text-slate-700 dark:text-slate-300">{{ $req->copies_count }}</td>
                                        <td class="px-4 py-3 text-slate-700 dark:text-slate-300">{{ $req->purpose }}</td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex px-2 py-0.5 rounded font-semibold {{ $reqBadge }}">
                                                {{ $legStatusLabels[$req->status] ?? $req->status }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-slate-600 dark:text-slate-300">
                                            {{ $req->rejected_reason ?: ($req->notes ?: '-') }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        @endif
    </div>
</x-app-layout>
