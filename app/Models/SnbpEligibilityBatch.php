<?php

namespace App\Models;

use App\Traits\HasUuid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class SnbpEligibilityBatch extends Model
{
    use HasUuid;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REVISION = 'revision';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_PUBLISHED = 'published';

    public const STATUSES = [
        self::STATUS_DRAFT,
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REVISION,
        self::STATUS_REJECTED,
        self::STATUS_PUBLISHED,
    ];

    /**
     * Kuota SNBP resmi SNPMB berdasarkan peringkat akreditasi sekolah.
     *
     * @var array<string, int>
     */
    public const ACCREDITATION_QUOTAS = [
        'A' => 40,
        'B' => 25,
        'C' => 5,
    ];

    protected $fillable = [
        'uuid',
        'school_year_id',
        'accreditation_grade',
        'quota_percent',
        'total_grade12_students',
        'eligible_quota_count',
        'status',
        'workflow_request_id',
        'created_by',
        'submitted_by',
        'submitted_at',
        'approved_by',
        'approved_at',
        'published_by',
        'published_at',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'quota_percent' => 'integer',
            'total_grade12_students' => 'integer',
            'eligible_quota_count' => 'integer',
            'submitted_at' => 'datetime',
            'approved_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<SchoolYear, $this> */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /** @return HasMany<SnbpEligibilityRanking, $this> */
    public function rankings(): HasMany
    {
        return $this->hasMany(SnbpEligibilityRanking::class, 'batch_id')->orderBy('rank_position');
    }

    /** @return BelongsTo<WorkflowRequest, $this> */
    public function workflowRequest(): BelongsTo
    {
        return $this->belongsTo(WorkflowRequest::class);
    }

    /** @return MorphMany<WorkflowRequest, $this> */
    public function workflowRequests(): MorphMany
    {
        return $this->morphMany(WorkflowRequest::class, 'requestable');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return BelongsTo<User, $this> */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return BelongsTo<User, $this> */
    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function canRecalculate(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_REVISION, self::STATUS_REJECTED], true);
    }
}
