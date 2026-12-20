<?php

use App\Exports\AnalyticsExport;
use App\Exports\BillingsExport;
use App\Exports\CustomReportExport;
use App\Exports\DapodikExport;
use App\Exports\GenericExport;
use App\Exports\SurveyResponsesExport;
use App\Imports\StudentsImport;
use App\Models\Billing;
use App\Models\Classroom;
use App\Models\Student;
use App\Models\Survey;
use App\Models\User;
use App\Services\AnalyticsService;
use App\Services\ImportExportService;
use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

test('all Maatwebsite Excel v4 export classes generate readable XLSX workbooks on PHP 8.5', function () {
    $billing = Billing::factory()->create();
    $admin = User::factory()->create(['role' => 'admin']);
    $survey = Survey::create([
        'title' => 'Survei Kepuasan Layanan',
        'description' => 'Uji ekspor v4',
        'created_by' => $admin->id,
        'status' => 'active',
        'target_role' => 'student',
        'is_anonymous' => true,
    ]);

    $exports = [
        'analytics' => new AnalyticsExport(app(AnalyticsService::class)),
        'billings' => new BillingsExport,
        'dapodik' => new DapodikExport([['NIS-01', 'Ahmad']], ['NIS', 'Nama'], 'Dapodik'),
        'generic' => new GenericExport(collect([['A', 1]]), ['Kolom', 'Nilai'], fn (mixed $row): array => (array) $row),
        'custom' => new CustomReportExport(collect([(object) ['nama' => 'Budi', 'nilai' => 95]]), ['Nama', 'Nilai'], ['nama', 'nilai']),
        'survey' => new SurveyResponsesExport($survey),
    ];

    foreach ($exports as $name => $export) {
        $binary = Excel::raw($export, Maatwebsite\Excel\Excel::XLSX);
        expect($binary)->toBeString()->not->toBeEmpty("Export {$name} gagal menghasilkan biner XLSX");

        $tmp = tempnam(sys_get_temp_dir(), 'sista_xlsx_');
        file_put_contents($tmp, $binary);
        try {
            $spreadsheet = IOFactory::load($tmp);
            expect($spreadsheet->getSheetCount())->toBeGreaterThan(0);

            if ($name === 'analytics') {
                expect($spreadsheet->getSheetCount())->toBe(5);
            }

            if ($name === 'billings') {
                $rows = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
                expect($rows[0][0])->toBe('Nomor Tagihan')
                    ->and($rows[1][0])->toBe('#'.$billing->id);
            }
        } finally {
            @unlink($tmp);
        }
    }
});

test('ImportExportService::parseUploadedFile and StudentsImport work end-to-end with Excel v4', function () {
    $classroom = Classroom::factory()->create(['name' => 'XI-IPA-Excel4']);

    $spreadsheet = new Spreadsheet;
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->fromArray([
        ['nama', 'email', 'nis', 'nisn', 'gender', 'classroom_id'],
        ['Zaidan Impor V4', 'zaidan.excel4@sultanagung1.sch.id', '20269901', '0026990101', 'L', $classroom->id],
    ]);

    $tmp = tempnam(sys_get_temp_dir(), 'sista_import_').'.xlsx';
    (new Xlsx($spreadsheet))->save($tmp);

    try {
        $uploaded = new UploadedFile($tmp, 'siswa_v4.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        $parsed = app(ImportExportService::class)->parseUploadedFile($uploaded);
        expect($parsed['headers'])->toBe(['nama', 'email', 'nis', 'nisn', 'gender', 'classroom_id'])
            ->and($parsed['all_data'])->toHaveCount(1);

        Excel::import(new StudentsImport, $uploaded);

        $student = Student::where('nis', '20269901')->with('user')->first();
        expect($student)->not->toBeNull()
            ->and($student->nisn)->toBe('0026990101')
            ->and($student->user->name)->toBe('Zaidan Impor V4')
            ->and($student->user->email)->toBe('zaidan.excel4@sultanagung1.sch.id')
            ->and($student->classroom_id)->toBe($classroom->id);
    } finally {
        @unlink($tmp);
    }
});
