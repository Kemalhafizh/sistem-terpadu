<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentGatePass extends Model
{
    use HasUuid, LogsActivity;

    public const TYPE_IZIN_KELUAR = 'izin_keluar';

    public const TYPE_DISPENSASI_LOMBA = 'dispensasi_lomba';

    public const TYPE_PULANG_SAKIT_UKS = 'pulang_sakit_uks';

    public const TYPE_KETERLAMBATAN_MASUK = 'keterlambatan_masuk';

    public const TYPES = [
        self::TYPE_IZIN_KELUAR,
        self::TYPE_DISPENSASI_LOMBA,
        self::TYPE_PULANG_SAKIT_UKS,
        self::TYPE_KETERLAMBATAN_MASUK,
    ];

    /** Types that excuse the student from overlapping class sessions. */
    public const SESSION_EXCUSE_TYPES = [
        self::TYPE_IZIN_KELUAR,
        self::TYPE_DISPENSASI_LOMBA,
        self::TYPE_PULANG_SAKIT_UKS,
    ];

    public const STATUS_REQUESTED = 'requested';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_CHECKED_OUT = 'checked_out';

    public const STATUS_RETURNED = 'returned';

    public const STATUS_CLOSED = 'closed';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_REQUESTED,
        self::STATUS_APPROVED,
        self::STATUS_CHECKED_OUT,
        self::STATUS_RETURNED,
        self::STATUS_CLOSED,
        self::STATUS_REJECTED,
    ];

    /** Statuses in which an exit/dispensation pass is active for class attendance sync. */
    public const ACTIVE_EXCUSE_STATUSES = [
        self::STATUS_APPROVED,
        self::STATUS_CHECKED_OUT,
        self::STATUS_RETURNED,
        self::STATUS_CLOSED,
    ];

    protected $fillable = [
        'uuid',
        'student_id',
        'classroom_id',
        'pass_date',
        'pass_type',
        'reason',
        'destination',
        'pickup_person_name',
        'pickup_person_relation',
        'uks_visit_id',
        'valid_from',
        'expected_return_at',
        'actual_out_at',
        'actual_return_at',
        'late_minutes',
        'qr_token',
        'status',
        'requested_by',
        'approved_by',
        'approved_at',
        'gate_verified_out_by',
        'gate_verified_in_by',
        'discipline_log_id',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'valid_from' => 'datetime',
            'expected_return_at' => 'datetime',
            'actual_out_at' => 'datetime',
            'actual_return_at' => 'datetime',
            'approved_at' => 'datetime',
            'late_minutes' => 'integer',
        ];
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

    /** @return BelongsTo<UksVisit, $this> */
    public function uksVisit(): BelongsTo
    {
        return $this->belongsTo(UksVisit::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function gateExitVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'gate_verified_out_by');
    }

    /** @return BelongsTo<User, $this> */
    public function gateReturnVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'gate_verified_in_by');
    }

    /** @return BelongsTo<StudentPointLog, $this> */
    public function disciplineLog(): BelongsTo
    {
        return $this->belongsTo(StudentPointLog::class, 'discipline_log_id');
    }

    public function typeLabel(): string
    {
        return match ($this->pass_type) {
            self::TYPE_IZIN_KELUAR => __('Izin Keluar Sekolah'),
            self::TYPE_DISPENSASI_LOMBA => __('Dispensasi Kegiatan / Lomba'),
            self::TYPE_PULANG_SAKIT_UKS => __('Pulang Sakit (UKS)'),
            self::TYPE_KETERLAMBATAN_MASUK => __('Izin Masuk (Terlambat Pagi)'),
            default => $this->pass_type,
        };
    }

    public function overlapsClassSession(ClassSession $session): bool
    {
        if (! in_array($this->pass_type, self::SESSION_EXCUSE_TYPES, true)) {
            return false;
        }
        if ((string) $this->pass_date !== (string) $session->session_date) {
            return false;
        }

        $sessionStart = $session->scheduledStartAt();
        $sessionEnd = $session->scheduledEndAt();
        $passStart = $this->valid_from;
        $passEnd = $this->actual_return_at ?? $this->expected_return_at;

        if ($passStart === null) {
            return false;
        }

        if ($passStart->gt($sessionEnd)) {
            return false;
        }

        if ($passEnd !== null && $passEnd->lt($sessionStart)) {
            return false;
        }

        return true;
    }
}
