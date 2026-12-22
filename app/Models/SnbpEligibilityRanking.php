<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SnbpEligibilityRanking extends Model
{
    use HasUuid;

    public const STATUS_ELIGIBLE = 'eligible';

    public const STATUS_RESERVE = 'reserve';

    public const STATUS_OPTED_OUT = 'opted_out';

    public const STATUS_NOT_ELIGIBLE = 'not_eligible';

    public const STATUSES = [
        self::STATUS_ELIGIBLE,
        self::STATUS_RESERVE,
        self::STATUS_OPTED_OUT,
        self::STATUS_NOT_ELIGIBLE,
    ];

    protected $fillable = [
        'uuid',
        'batch_id',
        'student_id',
        'classroom_id',
        'rank_position',
        'semesters_count',
        'semester_averages',
        'overall_average',
        'supporting_average',
        'verified_achievement_count',
        'is_complete_semesters',
        'eligibility_status',
        'opt_out_reason',
        'opt_out_recorded_by',
        'opt_out_at',
        'promoted_from_reserve_at',
        'pdss_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'rank_position' => 'integer',
            'semesters_count' => 'integer',
            'semester_averages' => 'array',
            'overall_average' => 'float',
            'supporting_average' => 'float',
            'verified_achievement_count' => 'integer',
            'is_complete_semesters' => 'boolean',
            'opt_out_at' => 'datetime',
            'promoted_from_reserve_at' => 'datetime',
            'pdss_synced_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SnbpEligibilityBatch, $this> */
    public function batch(): BelongsTo
    {
        return $this->belongsTo(SnbpEligibilityBatch::class, 'batch_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<Classroom, $this> */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /** @return BelongsTo<User, $this> */
    public function optOutRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'opt_out_recorded_by');
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            self::STATUS_ELIGIBLE => 'Eligible (Masuk Kuota SNBP)',
            self::STATUS_RESERVE => 'Cadangan',
            self::STATUS_OPTED_OUT => 'Mengundurkan Diri (Opt-Out)',
            self::STATUS_NOT_ELIGIBLE => 'Belum Memenuhi Syarat',
            default => '-',
        };
    }
}
