<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentLegalizationRequest extends Model
{
    use HasUuid, LogsActivity;

    public const TYPE_IJAZAH = 'ijazah';

    public const TYPE_SKL = 'skl';

    public const TYPE_TRANSKRIP = 'transkrip';

    public const DOCUMENT_TYPES = [
        self::TYPE_IJAZAH,
        self::TYPE_SKL,
        self::TYPE_TRANSKRIP,
    ];

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_READY_FOR_PICKUP = 'ready_for_pickup';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_VERIFIED,
        self::STATUS_READY_FOR_PICKUP,
        self::STATUS_COMPLETED,
        self::STATUS_REJECTED,
    ];

    protected $fillable = [
        'uuid',
        'graduation_document_id',
        'student_id',
        'document_type',
        'copies_count',
        'purpose',
        'status',
        'requested_by',
        'handled_by',
        'verified_at',
        'ready_at',
        'completed_at',
        'rejected_reason',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'copies_count' => 'integer',
            'verified_at' => 'datetime',
            'ready_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    public static function typeLabel(?string $type): string
    {
        return match ($type) {
            self::TYPE_IJAZAH => 'Ijazah',
            self::TYPE_SKL => 'Surat Keterangan Lulus (SKL)',
            self::TYPE_TRANSKRIP => 'Transkrip Nilai Akhir',
            default => (string) $type,
        };
    }

    public static function statusLabel(?string $status): string
    {
        return match ($status) {
            self::STATUS_SUBMITTED => 'Diajukan',
            self::STATUS_VERIFIED => 'Diverifikasi TU',
            self::STATUS_READY_FOR_PICKUP => 'Siap Diambil',
            self::STATUS_COMPLETED => 'Selesai Diambil',
            self::STATUS_REJECTED => 'Ditolak',
            default => (string) $status,
        };
    }

    /** @return BelongsTo<GraduationDocument, $this> */
    public function graduationDocument(): BelongsTo
    {
        return $this->belongsTo(GraduationDocument::class);
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function handler(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handled_by');
    }
}
