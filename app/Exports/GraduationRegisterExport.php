<?php

namespace App\Exports;

use App\Models\GraduationDocument;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class GraduationRegisterExport implements FromCollection, ShouldAutoSize, WithHeadings, WithTitle
{
    /**
     * @param  Collection<int, GraduationDocument>  $documents
     */
    public function __construct(
        private readonly Collection $documents,
        private readonly string $sheetTitle = 'Register SKL & Ijazah',
    ) {}

    public function collection(): Enumerable
    {
        $rows = [];
        $no = 1;

        foreach ($this->documents as $doc) {
            $clearance = is_array($doc->clearance_snapshot) ? $doc->clearance_snapshot : [];
            $rows[] = [
                $no++,
                $doc->student?->nis ?? '-',
                $doc->student?->nisn ?? '-',
                $doc->student?->user?->name ?? '-',
                $doc->graduationDecision?->classroom?->name ?? $doc->student?->classroom?->name ?? '-',
                $doc->graduationDecision?->batch?->sk_number ?? '-',
                $doc->skl_number ?? '-',
                $doc->skl_issued_at?->format('Y-m-d') ?? '-',
                $doc->final_exam_average !== null ? number_format((float) $doc->final_exam_average, 2, '.', '') : '-',
                $doc->ijazah_serial_number ?? '-',
                $doc->ijazah_received_at?->format('Y-m-d') ?? '-',
                GraduationDocument::thumbprintLabel($doc->thumbprint_status),
                (int) ($clearance['active_library_loans'] ?? 0),
                (int) ($clearance['active_asset_loans'] ?? 0),
                (int) ($clearance['unpaid_billings_count'] ?? 0),
                GraduationDocument::handoverLabel($doc->handover_status),
                $doc->handed_over_at?->format('Y-m-d H:i') ?? '-',
                $doc->handed_over_to ?? '-',
                $doc->handedOverOfficer?->name ?? '-',
                $doc->handover_override_reason ?? '-',
            ];
        }

        return collect($rows);
    }

    /** @return list<string> */
    public function headings(): array
    {
        return [
            'No',
            'NIS',
            'NISN',
            'Nama Lengkap',
            'Rombel Kelas XII',
            'Nomor SK Kelulusan',
            'Nomor SKL',
            'Tanggal Terbit SKL',
            'Rata-rata Nilai Akhir',
            'Nomor Seri Ijazah',
            'Tanggal Terima Blanko',
            'Status Cap 3 Jari',
            'Pinjaman Perpus Aktif',
            'Pinjaman Sarpras Aktif',
            'Pengingat Tagihan (Non-Blokir)',
            'Status Serah Terima',
            'Waktu Serah Terima',
            'Penerima Ijazah',
            'Petugas TU',
            'Catatan Override Pimpinan',
        ];
    }

    public function title(): string
    {
        return mb_substr($this->sheetTitle, 0, 31);
    }
}
