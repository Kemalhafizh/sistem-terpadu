<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusiStudentException extends Model
{
    public const STATUS_UZUR_SYARI = 'uzur_syari';

    public const STATUS_IZIN = 'izin';

    public const STATUS_TIDAK_HADIR = 'tidak_hadir';

    public const STATUSES = [
        self::STATUS_UZUR_SYARI,
        self::STATUS_IZIN,
        self::STATUS_TIDAK_HADIR,
    ];

    /** Excused statuses that must never count as an unexcused absence or discipline penalty. */
    public const EXCUSED_STATUSES = [
        self::STATUS_UZUR_SYARI,
        self::STATUS_IZIN,
    ];

    protected $fillable = [
        'busi_daily_record_id',
        'student_id',
        'status',
        'notes',
    ];

    /** @return BelongsTo<BusiDailyRecord, $this> */
    public function dailyRecord(): BelongsTo
    {
        return $this->belongsTo(BusiDailyRecord::class, 'busi_daily_record_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
