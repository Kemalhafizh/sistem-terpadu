<?php

namespace App\Models;

use App\Traits\HasUuid;
use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MorningCharityCollection extends Model
{
    use HasUuid, LogsActivity;

    public const STATUS_SUBMITTED = 'submitted';

    public const STATUS_VERIFIED = 'verified';

    public const STATUS_DEPOSITED = 'deposited';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_VERIFIED,
        self::STATUS_DEPOSITED,
        self::STATUS_REJECTED,
    ];

    protected $fillable = [
        'uuid',
        'school_year_id',
        'classroom_id',
        'collection_date',
        'amount',
        'collected_by',
        'charity_campaign_id',
        'charity_donation_id',
        'status',
        'verified_by',
        'verified_at',
        'receipt_number',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'verified_at' => 'datetime',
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
    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    /** @return BelongsTo<User, $this> */
    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    /** @return BelongsTo<CharityCampaign, $this> */
    public function campaign(): BelongsTo
    {
        return $this->belongsTo(CharityCampaign::class, 'charity_campaign_id');
    }

    /** @return BelongsTo<CharityDonation, $this> */
    public function donation(): BelongsTo
    {
        return $this->belongsTo(CharityDonation::class, 'charity_donation_id');
    }
}
