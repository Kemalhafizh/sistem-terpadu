<?php

namespace App\Exports;

use App\Models\Billing;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class BillingsExport implements FromQuery, WithHeadings, WithMapping
{
    /**
     * @return Builder<Billing>
     */
    public function query(): Builder
    {
        return Billing::query()
            ->with(['student.user', 'category', 'academicYear'])
            ->orderBy('id');
    }

    public function headings(): array
    {
        return [
            'Nomor Tagihan',
            'Siswa',
            'Kategori',
            'Tahun Ajaran',
            'Jumlah',
            'Sisa Bayar',
            'Jatuh Tempo',
            'Status',
        ];
    }

    public function map(mixed $billing): array
    {
        return [
            '#'.$billing->id,
            $billing->student->user->name,
            $billing->category->name,
            $billing->academicYear->year.' - '.$billing->academicYear->semester,
            $billing->amount,
            $billing->remaining_balance,
            $billing->due_date,
            strtoupper($billing->status),
        ];
    }
}
