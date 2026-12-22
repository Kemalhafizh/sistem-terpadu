<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GraduationDocument extends Model
{
    use HasUuid, LogsActivity;

    public const THUMBPRINT_PENDING = 'pending';

    public const THUMBPRINT_COMPLETED = 'completed';

    public const THUMBPRINT_STATUSES = [
        self::THUMBPRINT_PENDING,
        self::THUMBPRINT_COMPLETED,
    ];

    public const HANDOVER_STORED = 'stored';

    public const HANDOVER_READY = 'ready';

    public const HANDOVER_HANDED_OVER = 'handed_over';

    public const HANDOVER_STATUSES = [
        self::HANDOVER_STORED,
        self::HANDOVER_READY,
        self::HANDOVER_HANDED_OVER,
    ];

    public const HANDOVER_RELATIONS = [
        'siswa_sendiri',
        'orang_tua',
        'wali_kuasa',
    ];

    protected $fillable = [
        'uuid',
        'graduation_decision_id',
        'school_year_id',
        'student_id',
        'skl_number',
        'skl_issued_at',
        'skl_issued_by',
        'skl_verification_token',
        'final_exam_average',
        'transcript_snapshot',
        'ijazah_serial_number',
        'ijazah_received_at',
        'thumbprint_status',
        'thumbprint_at',
        'thumbprint_recorded_by',
        'clearance_snapshot',
        'handover_status',
        'handed_over_at',
        'handed_over_to',
        'handed_over_relation',
        'handed_over_by',
        'handover_override_by',
        'handover_override_reason',
        'handover_notes',
    ];

    protected function casts(): array
    {
        return [
            'skl_issued_at' => 'datetime',
            'final_exam_average' => 'float',
            'transcript_snapshot' => 'array',
            'ijazah_received_at' => 'date',
            'thumbprint_at' => 'datetime',
            'clearance_snapshot' => 'array',
            'handed_over_at' => 'datetime',
        ];
    }

    public static function thumbprintLabel(?string $status): string
    {
        return match ($status) {
            self::THUMBPRINT_COMPLETED => 'Sudah Cap 3 Jari',
            default => 'Belum Cap 3 Jari',
        };
    }

    public static function handoverLabel(?string $status): string
    {
        return match ($status) {
            self::HANDOVER_READY => 'Siap Diambil',
            self::HANDOVER_HANDED_OVER => 'Sudah Diserahkan',
            default => 'Tersimpan di TU',
        };
    }

    public static function relationLabel(?string $relation): ?string
    {
        return match ($relation) {
            'siswa_sendiri' => 'Alumni / Siswa Sendiri',
            'orang_tua' => 'Orang Tua',
            'wali_kuasa' => 'Wali dengan Surat Kuasa',
            default => $relation,
        };
    }

    /** @return BelongsTo<GraduationDecision, $this> */
    public function graduationDecision(): BelongsTo
    {
        return $this->belongsTo(GraduationDecision::class);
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
    public function sklIssuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'skl_issued_by');
    }

    /** @return BelongsTo<User, $this> */
    public function thumbprintRecorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'thumbprint_recorded_by');
    }

    /** @return BelongsTo<User, $this> */
    public function handedOverOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handed_over_by');
    }

    /** @return BelongsTo<User, $this> */
    public function handoverOverrideOfficer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'handover_override_by');
    }

    /** @return HasMany<DocumentLegalizationRequest, $this> */
    public function legalizationRequests(): HasMany
    {
        return $this->hasMany(DocumentLegalizationRequest::class)->latest('id');
    }
}
