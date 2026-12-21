<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BusiDailyRecord extends Model
{
    use HasUuid, LogsActivity;

    public const ACTIVITY_TADARUS_PAGI = 'tadarus_pagi';

    public const ACTIVITY_SHOLAT_DHUHA = 'sholat_dhuha';

    public const ACTIVITY_SHOLAT_DZUHUR = 'sholat_dzuhur';

    public const ACTIVITY_SHOLAT_ASHAR = 'sholat_ashar';

    public const ACTIVITY_KULTUM_JUMAT = 'kultum_jumat';

    public const ACTIVITY_TYPES = [
        self::ACTIVITY_TADARUS_PAGI,
        self::ACTIVITY_SHOLAT_DHUHA,
        self::ACTIVITY_SHOLAT_DZUHUR,
        self::ACTIVITY_SHOLAT_ASHAR,
        self::ACTIVITY_KULTUM_JUMAT,
    ];

    protected $fillable = [
        'uuid',
        'school_year_id',
        'classroom_id',
        'record_date',
        'activity_type',
        'surah_name',
        'ayah_range',
        'total_students',
        'present_count',
        'exempt_count',
        'absent_count',
        'recorded_by',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'total_students' => 'integer',
            'present_count' => 'integer',
            'exempt_count' => 'integer',
            'absent_count' => 'integer',
        ];
    }

    /** @return BelongsTo<SchoolYear, $this> */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /** @return BelongsTo<Classroom, $this> */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /** @return BelongsTo<User, $this> */
    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    /** @return HasMany<BusiStudentException, $this> */
    public function exceptions(): HasMany
    {
        return $this->hasMany(BusiStudentException::class);
    }

    public function activityLabel(): string
    {
        return match ($this->activity_type) {
            self::ACTIVITY_TADARUS_PAGI => __('Tadarus Al-Qur\'an Pagi'),
            self::ACTIVITY_SHOLAT_DHUHA => __('Sholat Dhuha Berjamaah'),
            self::ACTIVITY_SHOLAT_DZUHUR => __('Sholat Dzuhur Berjamaah'),
            self::ACTIVITY_SHOLAT_ASHAR => __('Sholat Ashar Berjamaah'),
            self::ACTIVITY_KULTUM_JUMAT => __('Kultum & Pembinaan Jumat'),
            default => $this->activity_type,
        };
    }
}
