<?php

namespace App\Exports;

use App\Models\SnbpEligibilityBatch;
use App\Models\SnbpEligibilityRanking;
use Illuminate\Support\Collection;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class SnbpPdssExport implements FromCollection, ShouldAutoSize, WithHeadings, WithTitle
{
    public function __construct(
        private readonly SnbpEligibilityBatch $batch,
        private readonly bool $onlyEligible = true,
    ) {}

    /**
     * @return Enumerable<int, array<int, mixed>>
     */
    public function collection(): Enumerable
    {
        $query = $this->batch->rankings()
            ->with(['student.user:id,name', 'classroom:id,name'])
            ->orderBy('rank_position');

        if ($this->onlyEligible) {
            $query->where('eligibility_status', SnbpEligibilityRanking::STATUS_ELIGIBLE);
        }

        /** @var Collection<int, array<int, mixed>> $rows */
        $rows = $query->get()->map(function (SnbpEligibilityRanking $ranking): array {
            $semesters = is_array($ranking->semester_averages) ? array_values($ranking->semester_averages) : [];

            $smt = [];
            for ($i = 0; $i < 5; $i++) {
                $avg = $semesters[$i]['average'] ?? null;
                $smt[] = $avg !== null ? number_format((float) $avg, 2, '.', '') : '-';
            }

            return [
                $ranking->rank_position,
                $ranking->student?->nis ?? '-',
                $ranking->student?->nisn ?? '-',
                $ranking->student?->user?->name ?? '-',
                $ranking->classroom?->name ?? '-',
                SnbpEligibilityRanking::statusLabel($ranking->eligibility_status),
                $ranking->is_complete_semesters ? 'Lengkap (5 Smt)' : 'Belum Lengkap',
                $ranking->semesters_count,
                $smt[0],
                $smt[1],
                $smt[2],
                $smt[3],
                $smt[4],
                $ranking->overall_average !== null ? number_format((float) $ranking->overall_average, 3, '.', '') : '-',
                $ranking->supporting_average !== null ? number_format((float) $ranking->supporting_average, 3, '.', '') : '-',
                $ranking->verified_achievement_count,
                $ranking->pdss_synced_at ? $ranking->pdss_synced_at->format('Y-m-d H:i') : 'Belum Sinkron',
                $ranking->opt_out_reason ?? '-',
            ];
        });

        return $rows;
    }

    /** @return list<string> */
    public function headings(): array
    {
        return [
            'Peringkat',
            'NIS',
            'NISN',
            'Nama Siswa',
            'Kelas',
            'Status Eligibilitas',
            'Kelengkapan Rapor',
            'Jumlah Semester',
            'Rata-rata Smt 1',
            'Rata-rata Smt 2',
            'Rata-rata Smt 3',
            'Rata-rata Smt 4',
            'Rata-rata Smt 5',
            'Rata-rata Keseluruhan',
            'Rata-rata Mapel Pilihan',
            'Prestasi Tervalidasi',
            'Sinkronisasi PDSS',
            'Catatan Opt-Out',
        ];
    }

    public function title(): string
    {
        $year = preg_replace('/[^A-Za-z0-9_-]/', '-', (string) ($this->batch->schoolYear?->name ?? $this->batch->id));

        return substr("PDSS-SNBP-{$year}", 0, 31);
    }
}
