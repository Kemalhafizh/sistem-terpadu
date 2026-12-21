<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class IslamicGraduationCertification extends Model
{
    use HasUuid, LogsActivity;

    public const PREDICATE_MUMTAZ = 'mumtaz';

    public const PREDICATE_JAYYID_JIDDAN = 'jayyid_jiddan';

    public const PREDICATE_JAYYID = 'jayyid';

    public const PREDICATE_MAQBUL = 'maqbul';

    public const PREDICATE_REMEDIAL = 'remedial';

    public const PREDICATES = [
        self::PREDICATE_MUMTAZ,
        self::PREDICATE_JAYYID_JIDDAN,
        self::PREDICATE_JAYYID,
        self::PREDICATE_MAQBUL,
        self::PREDICATE_REMEDIAL,
    ];

    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_PASSED = 'passed';

    public const STATUS_REMEDIAL = 'remedial';

    public const STATUSES = [
        self::STATUS_IN_PROGRESS,
        self::STATUS_PASSED,
        self::STATUS_REMEDIAL,
    ];

    protected $fillable = [
        'uuid',
        'school_year_id',
        'student_id',
        'tahfidz_juz_achieved',
        'btaq_predicate',
        'ibadah_practice_predicate',
        'status',
        'certificate_number',
        'verification_token',
        'examiner_id',
        'verified_by',
        'verified_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'tahfidz_juz_achieved' => 'decimal:2',
            'verified_at' => 'datetime',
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
    public function examiner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'examiner_id');
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public static function predicateLabel(?string $predicate): ?string
    {
        if ($predicate === null) {
            return null;
        }

        return match ($predicate) {
            self::PREDICATE_MUMTAZ => __('Mumtaz (Sangat Baik)'),
            self::PREDICATE_JAYYID_JIDDAN => __('Jayyid Jiddan (Baik Sekali)'),
            self::PREDICATE_JAYYID => __('Jayyid (Baik)'),
            self::PREDICATE_MAQBUL => __('Maqbul (Cukup)'),
            self::PREDICATE_REMEDIAL => __('Belum Lulus / Pembinaan'),
            default => $predicate,
        };
    }
}
