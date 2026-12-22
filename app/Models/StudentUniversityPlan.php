<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentUniversityPlan extends Model
{
    use HasUuid;

    public const PATHWAY_SNBP = 'snbp';

    public const PATHWAY_SNBT = 'snbt';

    public const PATHWAY_MANDIRI = 'mandiri';

    public const PATHWAY_YBWSA_UNISSULA = 'ybwsa_unissula';

    public const PATHWAY_KEDINASAN = 'kedinasan';

    public const PATHWAY_KERJA_WIRAUSAHA = 'kerja_wirausaha';

    public const PATHWAYS = [
        self::PATHWAY_SNBP,
        self::PATHWAY_SNBT,
        self::PATHWAY_MANDIRI,
        self::PATHWAY_YBWSA_UNISSULA,
        self::PATHWAY_KEDINASAN,
        self::PATHWAY_KERJA_WIRAUSAHA,
    ];

    public const ADMISSION_PLANNING = 'planning';

    public const ADMISSION_REGISTERED = 'registered';

    public const ADMISSION_ACCEPTED = 'accepted';

    public const ADMISSION_NOT_ACCEPTED = 'not_accepted';

    public const ADMISSION_STATUSES = [
        self::ADMISSION_PLANNING,
        self::ADMISSION_REGISTERED,
        self::ADMISSION_ACCEPTED,
        self::ADMISSION_NOT_ACCEPTED,
    ];

    protected $fillable = [
        'uuid',
        'school_year_id',
        'student_id',
        'pathway',
        'first_choice_university',
        'first_choice_major',
        'second_choice_university',
        'second_choice_major',
        'latest_tryout_score',
        'admission_status',
        'accepted_university',
        'accepted_major',
        'counselor_notes',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'latest_tryout_score' => 'float',
        ];
    }

    /** @return BelongsTo<SchoolYear, $this> */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function pathwayLabel(?string $pathway): string
    {
        return match ($pathway) {
            self::PATHWAY_SNBP => 'SNBP (Prestasi)',
            self::PATHWAY_SNBT => 'UTBK–SNBT',
            self::PATHWAY_MANDIRI => 'Seleksi Mandiri PTN/PTS',
            self::PATHWAY_YBWSA_UNISSULA => 'Jalur Khusus YBWSA / UNISSULA',
            self::PATHWAY_KEDINASAN => 'Sekolah Kedinasan',
            self::PATHWAY_KERJA_WIRAUSAHA => 'Bekerja / Wirausaha',
            default => '-',
        };
    }

    public static function admissionStatusLabel(?string $status): string
    {
        return match ($status) {
            self::ADMISSION_PLANNING => 'Perencanaan',
            self::ADMISSION_REGISTERED => 'Sudah Mendaftar',
            self::ADMISSION_ACCEPTED => 'Diterima',
            self::ADMISSION_NOT_ACCEPTED => 'Belum Diterima',
            default => '-',
        };
    }
}
