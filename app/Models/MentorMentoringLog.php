<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MentorMentoringLog extends Model
{
    use HasUuid, LogsActivity;

    public const DOMAIN_AKADEMIK = 'akademik';

    public const DOMAIN_IBADAH_BUSI = 'ibadah_busi';

    public const DOMAIN_KARAKTER_7_KASIAT = 'karakter_7_kasiat';

    public const DOMAIN_KESEHATAN_MENTAL = 'kesehatan_mental';

    public const DOMAIN_KARIER_PTN = 'karier_ptn';

    public const DOMAINS = [
        self::DOMAIN_AKADEMIK,
        self::DOMAIN_IBADAH_BUSI,
        self::DOMAIN_KARAKTER_7_KASIAT,
        self::DOMAIN_KESEHATAN_MENTAL,
        self::DOMAIN_KARIER_PTN,
    ];

    /** 7 Kebiasaan Anak Indonesia Hebat / SIPENDIKAR 7 KASIAT Kota Semarang. */
    public const HABIT_KEYS = [
        'bangun_pagi',
        'beribadah',
        'berolahraga',
        'makan_sehat',
        'gemar_belajar',
        'bermasyarakat',
        'tidur_cepat',
    ];

    protected $fillable = [
        'uuid',
        'assignment_id',
        'student_id',
        'teacher_id',
        'session_date',
        'domain',
        'habit_scores',
        'summary',
        'follow_up_action',
        'escalated_to_bk',
        'counseling_session_id',
        'visible_to_parent',
    ];

    protected function casts(): array
    {
        return [
            'habit_scores' => 'array',
            'escalated_to_bk' => 'boolean',
            'visible_to_parent' => 'boolean',
        ];
    }

    /** @return BelongsTo<MentorTeacherAssignment, $this> */
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(MentorTeacherAssignment::class, 'assignment_id');
    }

    /** @return BelongsTo<Student, $this> */
    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    /** @return BelongsTo<User, $this> */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /** @return BelongsTo<CounselingSession, $this> */
    public function counselingSession(): BelongsTo
    {
        return $this->belongsTo(CounselingSession::class);
    }
}
