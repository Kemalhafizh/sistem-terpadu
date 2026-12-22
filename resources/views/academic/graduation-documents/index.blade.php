<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="font-semibold text-xl text-slate-900 dark:text-slate-100 leading-tight">
                    {{ __('Pasca-Kelulusan TU SMA: SKL ber-QR, Ijazah & Legalisir Alumni') }}
                </h1>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                    {{ __('Penerbitan SKL & Transkrip PDF ber-QR offline, register blanko Ijazah, Cap 3 Jari, kliring pinjaman fisik dengan override pimpinan beraudit, serta antrean legalisir alumni.') }}
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <a href="{{ route('graduation-documents.export-register', array_filter(['school_year_id' => $schoolYear?->id])) }}"
                   class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold transition-colors shadow-sm">
                    {{ __('Unduh Register XLSX') }}
                </a>
            </div>
        </div>
    </x-slot>

    @php
        $canManage = (bool) ($permissions['can_manage_documents'] ?? false);
        $canOverride = (bool) ($permissions['can_override_clearance'] ?? false);

        $handoverLabels = [
            \App\Models\GraduationDocument::HANDOVER_STORED => __('Tersimpan di TU'),
            \App\Models\GraduationDocument::HANDOVER_READY => __('Siap Diambil'),
            \App\Models\GraduationDocument::HANDOVER_HANDED_OVER => __('Sudah Diserahkan'),
        ];

        $thumbprintLabels = [
            \App\Models\GraduationDocument::THUMBPRINT_PENDING => __('Belum Cap 3 Jari'),
            \App\Models\GraduationDocument::THUMBPRINT_COMPLETED => __('Sudah Cap 3 Jari'),
        ];

        $relationLabels = [
            'siswa_sendiri' => __('Alumni / Siswa Sendiri'),
            'orang_tua' => __('Orang Tua'),
            'wali_kuasa' => __('Wali dengan Surat Kuasa'),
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

    <div class="py-6 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-6"
         x-data="{
             activeTab: '{{ $activeTab }}',
             copiedNotice: false,
             ijazahModalOpen: false,
             ijazahAction: '',
             ijazahStudentName: '',
             ijazahSerial: '',
             ijazahStatus: 'stored',
             handoverModalOpen: false,
             handoverAction: '',
             handoverStudentName: '',
             handoverRequiresOverride: false,
             handoverLibCount: 0,
             handoverAssetCount: 0,
             handoverBillingCount: 0,
             rejectModalOpen: false,
             rejectAction: '',
             rejectStudentName: '',
             openIjazah(el) {
                 this.ijazahAction = el.dataset.ijazahUrl || '';
                 this.ijazahStudentName = el.dataset.studentName || '';
                 this.ijazahSerial = el.dataset.serial || '';
                 this.ijazahStatus = el.dataset.status === 'ready' ? 'ready' : 'stored';
                 this.ijazahModalOpen = true;
             },
             openHandover(el) {
                 this.handoverAction = el.dataset.handoverUrl || '';
                 this.handoverStudentName = el.dataset.studentName || '';
                 this.handoverRequiresOverride = el.dataset.requiresOverride === '1';
                 this.handoverLibCount = parseInt(el.dataset.libCount || '0', 10);
                 this.handoverAssetCount = parseInt(el.dataset.assetCount || '0', 10);
                 this.handoverBillingCount = parseInt(el.dataset.billingCount || '0', 10);
                 this.handoverModalOpen = true;
             },
             openReject(el) {
                 this.rejectAction = el.dataset.rejectUrl || '';
                 this.rejectStudentName = el.dataset.studentName || '';
                 this.rejectModalOpen = true;
             },
             copyVerifyUrl(el) {
                 const url = el.dataset.verifyUrl || '';
                 if (url && navigator.clipboard) {
                     navigator.clipboard.writeText(url);
                     this.copiedNotice = true;
                     setTimeout(() => { this.copiedNotice = false; }, 2500);
                 }
             }
         }">

        @if (session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-sm text-emerald-800 dark:text-emerald-300">
                {{ session('success') }}
            </div>
        @endif

        <div x-show="copiedNotice" x-cloak class="p-3 rounded-xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800 text-xs text-blue-800 dark:text-blue-200">
            {{ __('Tautan verifikasi QR publik SKL berhasil disalin.') }}
        </div>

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

        @if (! empty($missingOfficialFields))
            <div class="p-4 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 space-y-1">
                <p class="text-sm font-semibold">{{ __('Identitas Resmi Profil Sekolah Belum Lengkap') }}</p>
                <p class="text-xs">
                    {{ __('Beberapa kolom identitas resmi belum diatur di Profil Sekolah:') }}
                    <span class="font-semibold">{{ implode(', ', $missingOfficialFields) }}</span>.
                    {{ __('PDF SKL tetap dapat diterbitkan secara jujur tanpa memfabrikasi data pejabat yang kosong.') }}
                </p>
            </div>
        @endif

        {{-- Baris Tahun Ajaran, Sinkronisasi SK Kelulusan & Navigasi 2 Tab --}}
        <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-end gap-3">
                <form method="GET" action="{{ route('graduation-documents.index') }}" class="flex flex-wrap items-end gap-2">
                    <input type="hidden" name="tab" :value="activeTab">
                    <div>
                        <label for="gd-school-year" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Tahun Ajaran') }}</label>
                        <select id="gd-school-year" name="school_year_id" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                            @foreach ($schoolYears as $sy)
                                <option value="{{ $sy->id }}" @selected($schoolYear && (int) $schoolYear->id === (int) $sy->id)>{{ $sy->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <button type="submit" class="px-3.5 py-2 rounded-lg bg-slate-800 dark:bg-slate-700 hover:bg-slate-900 text-white text-xs font-semibold transition-colors">
                        {{ __('Ganti Tahun Ajaran') }}
                    </button>
                </form>

                @if ($canManage && $batches->isNotEmpty())
                    <form method="POST" action="{{ route('graduation-documents.sync') }}" class="flex flex-wrap items-end gap-2 ps-0 sm:ps-3 sm:border-s border-slate-200 dark:border-slate-700">
                        @csrf
                        <div>
                            <label for="gd-sync-batch" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('SK Kelulusan (A5) Disahkan') }}</label>
                            <select id="gd-sync-batch" name="graduation_batch_id" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                @foreach ($batches as $batch)
                                    <option value="{{ $batch->id }}">
                                        {{ $batch->graduation_year }} — {{ $batch->sk_number }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="submit" class="px-3.5 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold transition-colors">
                            {{ __('Sinkronkan dari SK Kelulusan') }}
                        </button>
                    </form>
                @endif
            </div>

            <div class="inline-flex rounded-lg bg-slate-100 dark:bg-slate-900 p-1 self-start lg:self-auto" role="tablist">
                <button type="button"
                        role="tab"
                        :aria-selected="activeTab === 'register'"
                        @click="activeTab = 'register'"
                        :class="activeTab === 'register' ? 'bg-white dark:bg-slate-800 text-primary-700 dark:text-primary-300 shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                        class="px-4 py-2 rounded-md text-xs font-semibold transition-all">
                    {{ __('Register SKL & Ijazah') }}
                </button>
                <button type="button"
                        role="tab"
                        :aria-selected="activeTab === 'legalizations'"
                        @click="activeTab = 'legalizations'"
                        :class="activeTab === 'legalizations' ? 'bg-white dark:bg-slate-800 text-primary-700 dark:text-primary-300 shadow-sm' : 'text-slate-600 dark:text-slate-400'"
                        class="px-4 py-2 rounded-md text-xs font-semibold transition-all">
                    {{ __('Antrean Legalisir Alumni') }} ({{ $summary['open_legalizations_count'] ?? 0 }})
                </button>
            </div>
        </div>

        {{-- KPI Cards Ringkasan --}}
        <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3">
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Total Lulusan') }}</p>
                <p class="mt-1 text-xl font-bold text-slate-900 dark:text-slate-100 tabular-nums">{{ $summary['total_documents'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('SKL Terbit') }}</p>
                <p class="mt-1 text-xl font-bold text-emerald-700 dark:text-emerald-400 tabular-nums">{{ $summary['skl_issued_count'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Ijazah Tercatat') }}</p>
                <p class="mt-1 text-xl font-bold text-indigo-700 dark:text-indigo-400 tabular-nums">{{ $summary['ijazah_registered_count'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Cap 3 Jari') }}</p>
                <p class="mt-1 text-xl font-bold text-slate-900 dark:text-slate-100 tabular-nums">{{ $summary['thumbprint_completed_count'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Siap Diambil') }}</p>
                <p class="mt-1 text-xl font-bold text-blue-700 dark:text-blue-400 tabular-nums">{{ $summary['handover_ready_count'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Diserahkan') }}</p>
                <p class="mt-1 text-xl font-bold text-emerald-700 dark:text-emerald-400 tabular-nums">{{ $summary['handover_completed_count'] ?? 0 }}</p>
            </div>
            <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-semibold text-amber-800 dark:text-amber-300">{{ __('Butuh Kliring') }}</p>
                <p class="mt-1 text-xl font-bold text-amber-900 dark:text-amber-200 tabular-nums">{{ $summary['outstanding_clearance_count'] ?? 0 }}</p>
            </div>
            <div class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-3.5 shadow-sm">
                <p class="text-[11px] font-medium text-slate-500 dark:text-slate-400">{{ __('Legalisir Aktif') }}</p>
                <p class="mt-1 text-xl font-bold text-primary-700 dark:text-primary-400 tabular-nums">{{ $summary['open_legalizations_count'] ?? 0 }}</p>
            </div>
        </div>

        {{-- ===================================================================== --}}
        {{-- TAB 1: REGISTER SKL & IJAZAH + KLIRING                                --}}
        {{-- ===================================================================== --}}
        <div x-show="activeTab === 'register'" class="space-y-6">
            {{-- Filter Register --}}
            <form method="GET" action="{{ route('graduation-documents.index') }}" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-wrap items-end gap-3">
                <input type="hidden" name="school_year_id" value="{{ $schoolYear?->id }}">
                <input type="hidden" name="tab" value="register">
                <div>
                    <label for="gd-filter-handover" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Status Ijazah') }}</label>
                    <select id="gd-filter-handover" name="handover_status" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        <option value="">{{ __('Semua Status') }}</option>
                        @foreach ($handoverStatuses as $hs)
                            <option value="{{ $hs }}" @selected($selectedHandoverStatus === $hs)>{{ $handoverLabels[$hs] ?? $hs }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="gd-filter-thumbprint" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Cap 3 Jari') }}</label>
                    <select id="gd-filter-thumbprint" name="thumbprint_status" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        <option value="">{{ __('Semua') }}</option>
                        @foreach ($thumbprintStatuses as $ts)
                            <option value="{{ $ts }}" @selected($selectedThumbprintStatus === $ts)>{{ $thumbprintLabels[$ts] ?? $ts }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="gd-filter-skl" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Status SKL') }}</label>
                    <select id="gd-filter-skl" name="skl_issued" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        <option value="">{{ __('Semua') }}</option>
                        <option value="1" @selected($selectedSklIssued === '1')>{{ __('SKL Terbit') }}</option>
                        <option value="0" @selected($selectedSklIssued === '0')>{{ __('SKL Belum Terbit') }}</option>
                    </select>
                </div>
                <div class="flex-1 min-w-[180px]">
                    <label for="gd-filter-search" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Cari Siswa / Nomor SKL / Seri Ijazah') }}</label>
                    <input id="gd-filter-search" type="text" name="search" value="{{ $searchQuery }}" placeholder="{{ __('Nama, NIS, NISN, atau nomor dokumen') }}"
                           class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 dark:bg-slate-700 hover:bg-slate-900 text-white text-xs font-semibold transition-colors">
                    {{ __('Terapkan Filter') }}
                </button>
            </form>

            {{-- Tabel Register Dokumen Kelulusan --}}
            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Register SKL, Blanko Ijazah & Kliring Lulusan') }}</h2>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                            {{ __('Tagihan keuangan hanya bersifat pengingat administrasi non-blokir. Hanya pinjaman buku/aset fisik aktif yang memerlukan pengembalian atau override pimpinan beraudit.') }}
                        </p>
                    </div>
                    <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $documents->count() }} {{ __('dokumen') }}</span>
                </div>

                @if ($documents->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Belum ada dokumen kelulusan pada filter ini. Sinkronkan dari SK Kelulusan yang telah disahkan Kepala Sekolah.') }}
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-900/60 text-slate-600 dark:text-slate-400 uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Lulusan & Kelas') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('SKL & QR') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Ijazah & Cap 3 Jari') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Kliring Live') }}</th>
                                    <th class="px-4 py-3 text-end font-semibold">{{ __('Aksi TU') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-200 dark:divide-slate-700">
                                @foreach ($documents as $doc)
                                    @php
                                        $clr = $doc->clearance_snapshot ?? [];
                                        $libCount = (int) ($clr['active_library_loans'] ?? 0);
                                        $assetCount = (int) ($clr['active_asset_loans'] ?? 0);
                                        $billingCount = (int) ($clr['unpaid_billings_count'] ?? 0);
                                        $requiresOverride = (bool) ($clr['requires_leadership_override'] ?? false);
                                        $hoBadge = match ($doc->handover_status) {
                                            \App\Models\GraduationDocument::HANDOVER_HANDED_OVER => 'bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300',
                                            \App\Models\GraduationDocument::HANDOVER_READY => 'bg-blue-100 dark:bg-blue-950/50 text-blue-800 dark:text-blue-300',
                                            default => 'bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-300',
                                        };
                                    @endphp
                                    <tr class="hover:bg-slate-50/70 dark:hover:bg-slate-900/40">
                                        <td class="px-4 py-3">
                                            <a href="{{ route('graduation-documents.show', $doc) }}" class="font-semibold text-primary-700 dark:text-primary-400 hover:underline">
                                                {{ $doc->student?->user?->name ?? '-' }}
                                            </a>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                                {{ $doc->graduationDecision?->classroom?->name ?? $doc->student?->classroom?->name ?? '-' }}
                                                | {{ __('NIS:') }} {{ $doc->student?->nis ?? '-' }}
                                            </p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">
                                                {{ __('Rata-rata:') }} {{ $doc->final_exam_average !== null ? number_format((float) $doc->final_exam_average, 2) : __('Belum tersedia') }}
                                            </p>
                                        </td>

                                        <td class="px-4 py-3 space-y-1.5">
                                            @if ($doc->skl_issued_at)
                                                <span class="inline-flex px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300 font-semibold font-mono">
                                                    {{ $doc->skl_number }}
                                                </span>
                                                <div class="flex flex-wrap gap-1.5">
                                                    <a href="{{ route('graduation-documents.skl-pdf', $doc) }}" class="text-[11px] font-semibold text-emerald-700 dark:text-emerald-400 hover:underline">
                                                        {{ __('Unduh PDF SKL') }}
                                                    </a>
                                                    @if ($doc->skl_verification_token)
                                                        <button type="button"
                                                                data-verify-url="{{ route('skl.verify', $doc->skl_verification_token) }}"
                                                                @click="copyVerifyUrl($el)"
                                                                class="text-[11px] font-semibold text-blue-700 dark:text-blue-400 hover:underline">
                                                            {{ __('Salin Tautan QR') }}
                                                        </button>
                                                    @endif
                                                </div>
                                            @else
                                                <span class="inline-flex px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 font-semibold">
                                                    {{ __('SKL Belum Terbit') }}
                                                </span>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3 space-y-1">
                                            <p class="font-mono font-semibold text-slate-800 dark:text-slate-200">
                                                {{ $doc->ijazah_serial_number ?? __('Seri Belum Dicatat') }}
                                            </p>
                                            <div class="flex flex-wrap gap-1">
                                                <span class="inline-flex px-2 py-0.5 rounded font-semibold {{ $hoBadge }}">
                                                    {{ $handoverLabels[$doc->handover_status] ?? $doc->handover_status }}
                                                </span>
                                                <span class="inline-flex px-2 py-0.5 rounded font-semibold {{ $doc->thumbprint_status === \App\Models\GraduationDocument::THUMBPRINT_COMPLETED ? 'bg-teal-100 dark:bg-teal-950/50 text-teal-800 dark:text-teal-300' : 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300' }}">
                                                    {{ $thumbprintLabels[$doc->thumbprint_status] ?? $doc->thumbprint_status }}
                                                </span>
                                            </div>
                                            @if ($doc->handed_over_to)
                                                <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                                    {{ __('Diterima:') }} {{ $doc->handed_over_to }}
                                                </p>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3 space-y-1">
                                            @if ($requiresOverride)
                                                <span class="inline-flex px-2 py-0.5 rounded bg-amber-100 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 font-semibold">
                                                    {{ __('Pinjaman Fisik Aktif') }} ({{ $libCount + $assetCount }})
                                                </span>
                                                <p class="text-[11px] text-amber-700 dark:text-amber-300 tabular-nums">
                                                    {{ __('Perpus:') }} {{ $libCount }} | {{ __('Sarpras:') }} {{ $assetCount }}
                                                </p>
                                            @else
                                                <span class="inline-flex px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/50 text-emerald-800 dark:text-emerald-300 font-semibold">
                                                    {{ __('Kliring Fisik Tuntas') }}
                                                </span>
                                            @endif
                                            @if ($billingCount > 0)
                                                <p class="text-[11px] text-blue-700 dark:text-blue-300">
                                                    {{ __('Pengingat :count tagihan (Non-Blokir)', ['count' => $billingCount]) }}
                                                </p>
                                            @endif
                                        </td>

                                        <td class="px-4 py-3 text-end">
                                            <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                @if ($canManage && ! $doc->skl_issued_at)
                                                    <form method="POST" action="{{ route('graduation-documents.issue-skl', $doc) }}">
                                                        @csrf
                                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold">
                                                            {{ __('Terbitkan SKL') }}
                                                        </button>
                                                    </form>
                                                @endif

                                                @if ($canManage)
                                                    <button type="button"
                                                            data-ijazah-url="{{ route('graduation-documents.ijazah', $doc) }}"
                                                            data-student-name="{{ $doc->student?->user?->name ?? '-' }}"
                                                            data-serial="{{ $doc->ijazah_serial_number ?? '' }}"
                                                            data-status="{{ $doc->handover_status }}"
                                                            @click="openIjazah($el)"
                                                            class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-semibold">
                                                        {{ __('Catat Seri Ijazah') }}
                                                    </button>

                                                    @if ($doc->thumbprint_status !== \App\Models\GraduationDocument::THUMBPRINT_COMPLETED)
                                                        <form method="POST" action="{{ route('graduation-documents.thumbprint', $doc) }}">
                                                            @csrf
                                                            <input type="hidden" name="thumbprint_status" value="completed">
                                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-[11px] font-semibold">
                                                                {{ __('Tandai Cap 3 Jari') }}
                                                            </button>
                                                        </form>
                                                    @endif

                                                    <form method="POST" action="{{ route('graduation-documents.refresh-clearance', $doc) }}">
                                                        @csrf
                                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-900 hover:bg-slate-50 text-slate-700 dark:text-slate-200 text-[11px] font-semibold">
                                                            {{ __('Refresh Kliring') }}
                                                        </button>
                                                    </form>

                                                    @if (filled($doc->ijazah_serial_number) && $doc->handover_status !== \App\Models\GraduationDocument::HANDOVER_HANDED_OVER)
                                                        <button type="button"
                                                                data-handover-url="{{ route('graduation-documents.handover', $doc) }}"
                                                                data-student-name="{{ $doc->student?->user?->name ?? '-' }}"
                                                                data-requires-override="{{ $requiresOverride ? '1' : '0' }}"
                                                                data-lib-count="{{ $libCount }}"
                                                                data-asset-count="{{ $assetCount }}"
                                                                data-billing-count="{{ $billingCount }}"
                                                                @click="openHandover($el)"
                                                                class="px-2.5 py-1.5 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-[11px] font-semibold">
                                                            {{ __('Serah Terima Ijazah') }}
                                                        </button>
                                                    @endif
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        {{-- ===================================================================== --}}
        {{-- TAB 2: ANTREAN LEGALISIR ALUMNI                                       --}}
        {{-- ===================================================================== --}}
        <div x-show="activeTab === 'legalizations'" style="display: none;" class="space-y-6">
            <form method="GET" action="{{ route('graduation-documents.index') }}" class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl p-4 shadow-sm flex flex-wrap items-end gap-3">
                <input type="hidden" name="school_year_id" value="{{ $schoolYear?->id }}">
                <input type="hidden" name="tab" value="legalizations">
                <div>
                    <label for="gd-leg-status" class="block text-xs font-medium text-slate-600 dark:text-slate-400 mb-1">{{ __('Status Legalisir') }}</label>
                    <select id="gd-leg-status" name="legalization_status" class="rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        <option value="">{{ __('Semua Status') }}</option>
                        @foreach ($legalizationStatuses as $lst)
                            <option value="{{ $lst }}" @selected($selectedLegalizationStatus === $lst)>{{ $legStatusLabels[$lst] ?? $lst }}</option>
                        @endforeach
                    </select>
                </div>
                <button type="submit" class="px-4 py-2 rounded-lg bg-slate-800 dark:bg-slate-700 hover:bg-slate-900 text-white text-xs font-semibold transition-colors">
                    {{ __('Terapkan Filter') }}
                </button>
            </form>

            <section class="bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-xl shadow-sm overflow-hidden">
                <div class="px-6 py-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between">
                    <h2 class="text-sm font-semibold text-slate-900 dark:text-slate-100">{{ __('Antrean Permohonan Legalisir Alumni') }}</h2>
                    <span class="text-xs text-slate-500 dark:text-slate-400 tabular-nums">{{ $legalizations->count() }} {{ __('permohonan') }}</span>
                </div>

                @if ($legalizations->isEmpty())
                    <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">
                        {{ __('Belum ada permohonan legalisir alumni pada filter ini.') }}
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 dark:divide-slate-700 text-xs">
                            <thead class="bg-slate-50 dark:bg-slate-900/60 text-slate-600 dark:text-slate-400 uppercase tracking-wider">
                                <tr>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Alumni / Pemohon') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Dokumen & Lembar') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Keperluan') }}</th>
                                    <th class="px-4 py-3 text-start font-semibold">{{ __('Status') }}</th>
                                    @if ($canManage)
                                        <th class="px-4 py-3 text-end font-semibold">{{ __('Proses TU') }}</th>
                                    @endif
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
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-slate-900 dark:text-slate-100">{{ $req->student?->user?->name ?? '-' }}</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400">{{ $req->student?->classroom?->name ?? '-' }}</p>
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="font-semibold text-slate-800 dark:text-slate-200">{{ $typeLabels[$req->document_type] ?? $req->document_type }}</p>
                                            <p class="text-[11px] text-slate-500 dark:text-slate-400 tabular-nums">{{ $req->copies_count }} {{ __('lembar') }}</p>
                                        </td>
                                        <td class="px-4 py-3">
                                            <p class="text-slate-700 dark:text-slate-300">{{ $req->purpose }}</p>
                                            @if ($req->rejected_reason)
                                                <p class="text-[11px] text-rose-700 dark:text-rose-400 mt-0.5">{{ $req->rejected_reason }}</p>
                                            @endif
                                        </td>
                                        <td class="px-4 py-3">
                                            <span class="inline-flex px-2 py-0.5 rounded font-semibold {{ $reqBadge }}">
                                                {{ $legStatusLabels[$req->status] ?? $req->status }}
                                            </span>
                                            @if ($req->handler)
                                                <p class="text-[10px] text-slate-400 mt-0.5">{{ $req->handler->name }}</p>
                                            @endif
                                        </td>
                                        @if ($canManage)
                                            <td class="px-4 py-3 text-end">
                                                <div class="inline-flex flex-wrap justify-end gap-1.5">
                                                    @if ($req->status === \App\Models\DocumentLegalizationRequest::STATUS_SUBMITTED)
                                                        <form method="POST" action="{{ route('graduation-documents.legalizations.status', $req) }}">
                                                            @csrf
                                                            <input type="hidden" name="status" value="verified">
                                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-[11px] font-semibold">
                                                                {{ __('Verifikasi TU') }}
                                                            </button>
                                                        </form>
                                                    @endif
                                                    @if (in_array($req->status, [\App\Models\DocumentLegalizationRequest::STATUS_SUBMITTED, \App\Models\DocumentLegalizationRequest::STATUS_VERIFIED], true))
                                                        <form method="POST" action="{{ route('graduation-documents.legalizations.status', $req) }}">
                                                            @csrf
                                                            <input type="hidden" name="status" value="ready_for_pickup">
                                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-blue-600 hover:bg-blue-700 text-white text-[11px] font-semibold">
                                                                {{ __('Siap Diambil') }}
                                                            </button>
                                                        </form>
                                                    @endif
                                                    @if (in_array($req->status, [\App\Models\DocumentLegalizationRequest::STATUS_VERIFIED, \App\Models\DocumentLegalizationRequest::STATUS_READY_FOR_PICKUP], true))
                                                        <form method="POST" action="{{ route('graduation-documents.legalizations.status', $req) }}">
                                                            @csrf
                                                            <input type="hidden" name="status" value="completed">
                                                            <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-[11px] font-semibold">
                                                                {{ __('Selesai Diambil') }}
                                                            </button>
                                                        </form>
                                                    @endif
                                                    @if (! in_array($req->status, [\App\Models\DocumentLegalizationRequest::STATUS_COMPLETED, \App\Models\DocumentLegalizationRequest::STATUS_REJECTED], true))
                                                        <button type="button"
                                                                data-reject-url="{{ route('graduation-documents.legalizations.status', $req) }}"
                                                                data-student-name="{{ $req->student?->user?->name ?? '-' }}"
                                                                @click="openReject($el)"
                                                                class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-semibold">
                                                            {{ __('Tolak') }}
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

        {{-- Modal Catat Seri Blanko Ijazah --}}
        @if ($canManage)
            <div x-show="ijazahModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" role="dialog" aria-modal="true">
                <div @click.outside="ijazahModalOpen = false" class="w-full max-w-md bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-xl p-6 space-y-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ __('Catat Seri Blanko Ijazah') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ __('Siswa:') }} <span x-text="ijazahStudentName"></span></p>
                    </div>
                    <form method="POST" :action="ijazahAction" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label for="modal-ijazah-serial" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Nomor Seri Blanko Ijazah (Wajib)') }}</label>
                            <input id="modal-ijazah-serial" type="text" name="ijazah_serial_number" required maxlength="100" x-model="ijazahSerial"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm font-mono">
                        </div>
                        <div>
                            <label for="modal-ijazah-date" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Tanggal Blanko Diterima TU') }}</label>
                            <input id="modal-ijazah-date" type="date" name="ijazah_received_at" value="{{ now()->toDateString() }}"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        </div>
                        <div>
                            <label for="modal-ijazah-status" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Status Penyimpanan') }}</label>
                            <select id="modal-ijazah-status" name="handover_status" x-model="ijazahStatus" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                <option value="stored">{{ __('Tersimpan di TU') }}</option>
                                <option value="ready">{{ __('Siap Diambil (Notifikasi Siswa & Orang Tua)') }}</option>
                            </select>
                        </div>
                        <div>
                            <label for="modal-ijazah-notes" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Catatan (Opsional)') }}</label>
                            <input id="modal-ijazah-notes" type="text" name="handover_notes" maxlength="1000"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="ijazahModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Batal') }}</button>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-semibold">{{ __('Simpan Seri Ijazah') }}</button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Berita Acara Serah Terima Ijazah + Kliring / Override Pimpinan --}}
            <div x-show="handoverModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" role="dialog" aria-modal="true">
                <div @click.outside="handoverModalOpen = false" class="w-full max-w-md bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-xl p-6 space-y-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ __('Berita Acara Serah Terima Ijazah') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ __('Siswa:') }} <span x-text="handoverStudentName"></span></p>
                    </div>

                    <div x-show="handoverBillingCount > 0" class="p-3 rounded-xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800 text-xs text-blue-800 dark:text-blue-200">
                        {{ __('Pengingat administrasi keuangan aktif, namun TIDAK memblokir serah terima Ijazah.') }}
                    </div>

                    <div x-show="handoverRequiresOverride" class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800 text-xs text-amber-900 dark:text-amber-200 space-y-1">
                        <p class="font-semibold">{{ __('Masih Terdapat Pinjaman Buku / Aset Fisik Sekolah Aktif') }}</p>
                        @if ($canOverride)
                            <p>{{ __('Sebagai Kepala TU / Pimpinan, Anda dapat melakukan override beraudit dengan mencantumkan alasan tertulis minimal 10 karakter.') }}</p>
                        @else
                            <p>{{ __('Harap selesaikan pengembalian buku perpustakaan / alat sarpras terlebih dahulu, atau eskalasikan ke Kepala TU / Kepala Sekolah untuk override beraudit.') }}</p>
                        @endif
                    </div>

                    <form method="POST" :action="handoverAction" class="space-y-3 text-xs">
                        @csrf
                        <div>
                            <label for="modal-ho-to" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Nama Penerima Ijazah (Wajib)') }}</label>
                            <input id="modal-ho-to" type="text" name="handed_over_to" required maxlength="150"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        </div>
                        <div>
                            <label for="modal-ho-relation" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Hubungan Penerima') }}</label>
                            <select id="modal-ho-relation" name="handed_over_relation" class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                                @foreach ($handoverRelations as $rel)
                                    <option value="{{ $rel }}">{{ $relationLabels[$rel] ?? $rel }}</option>
                                @endforeach
                            </select>
                        </div>
                        @if ($canOverride)
                            <div x-show="handoverRequiresOverride">
                                <label for="modal-ho-override" class="block font-medium text-amber-800 dark:text-amber-300 mb-1">{{ __('Alasan Override Pimpinan Beraudit (Min. 10 Karakter)') }} *</label>
                                <textarea id="modal-ho-override" name="handover_override_reason" rows="3" maxlength="1000"
                                          :required="handoverRequiresOverride"
                                          placeholder="{{ __('Contoh: Surat pernyataan pengembalian buku dalam 7 hari disetujui Kepala Sekolah.') }}"
                                          class="w-full rounded-lg border-amber-300 dark:border-amber-700 dark:bg-slate-900 dark:text-slate-100 text-sm"></textarea>
                            </div>
                        @endif
                        <div>
                            <label for="modal-ho-notes" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Catatan Berita Acara (Opsional)') }}</label>
                            <input id="modal-ho-notes" type="text" name="handover_notes" maxlength="1000"
                                   class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm">
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="handoverModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Batal') }}</button>
                            <button type="submit"
                                    @if (! $canOverride) :disabled="handoverRequiresOverride" :class="handoverRequiresOverride ? 'opacity-50 cursor-not-allowed' : ''" @endif
                                    class="px-4 py-2 rounded-lg bg-primary-600 hover:bg-primary-700 text-white text-xs font-semibold">
                                {{ __('Catat Serah Terima') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            {{-- Modal Tolak Permohonan Legalisir --}}
            <div x-show="rejectModalOpen" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60" role="dialog" aria-modal="true">
                <div @click.outside="rejectModalOpen = false" class="w-full max-w-md bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-2xl shadow-xl p-6 space-y-4">
                    <div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-slate-100">{{ __('Tolak Permohonan Legalisir') }}</h3>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">{{ __('Pemohon:') }} <span x-text="rejectStudentName"></span></p>
                    </div>
                    <form method="POST" :action="rejectAction" class="space-y-3 text-xs">
                        @csrf
                        <input type="hidden" name="status" value="rejected">
                        <div>
                            <label for="modal-leg-reject-reason" class="block font-medium text-slate-700 dark:text-slate-300 mb-1">{{ __('Alasan Penolakan (Wajib)') }}</label>
                            <textarea id="modal-leg-reject-reason" name="rejected_reason" rows="3" required maxlength="1000"
                                      class="w-full rounded-lg border-slate-300 dark:border-slate-600 dark:bg-slate-900 dark:text-slate-100 text-sm"></textarea>
                        </div>
                        <div class="flex justify-end gap-2 pt-2">
                            <button type="button" @click="rejectModalOpen = false" class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-semibold text-slate-700 dark:text-slate-200">{{ __('Batal') }}</button>
                            <button type="submit" class="px-4 py-2 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold">{{ __('Konfirmasi Penolakan') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
