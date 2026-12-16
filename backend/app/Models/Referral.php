<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Referral extends Model
{
    /*
    |--------------------------------------------------------------------------
    | REFERRAL STATUSES
    |--------------------------------------------------------------------------
    */

    public const STATUS_PENDING = 'pending';

    public const STATUS_UNDER_REVIEW = 'under_review';

    public const STATUS_ACCEPTED = 'accepted';

    public const STATUS_REJECTED = 'rejected';

    public const STATUS_SCHEDULED = 'scheduled';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /*
    |--------------------------------------------------------------------------
    | REFERRAL PRIORITIES
    |--------------------------------------------------------------------------
    */

    public const PRIORITY_NORMAL = 'normal';

    public const PRIORITY_URGENT = 'urgent';

    public const PRIORITY_EMERGENCY = 'emergency';

    /*
    |--------------------------------------------------------------------------
    | MASS ASSIGNMENT
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'code',
        'patient_id',
        'referring_facility_id',
        'destination_facility_id',
        'healthcare_service_id',
        'created_by',
        'reviewed_by',
        'specialty',
        'priority',
        'status',
        'reason',
        'notes',
        'review_notes',
        'reviewed_at',
        'accepted_at',
        'scheduled_at',
        'completed_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | ATTRIBUTE CASTS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'reviewed_at' => 'datetime',
            'accepted_at' => 'datetime',
            'scheduled_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | PATIENT
    |--------------------------------------------------------------------------
    */

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /*
    |--------------------------------------------------------------------------
    | REFERRING FACILITY
    |--------------------------------------------------------------------------
    */

    public function referringFacility(): BelongsTo
    {
        return $this->belongsTo(
            Facility::class,
            'referring_facility_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | DESTINATION FACILITY
    |--------------------------------------------------------------------------
    */

    public function destinationFacility(): BelongsTo
    {
        return $this->belongsTo(
            Facility::class,
            'destination_facility_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | HEALTHCARE SERVICE
    |--------------------------------------------------------------------------
    */

    public function healthcareService(): BelongsTo
    {
        return $this->belongsTo(
            HealthcareService::class,
            'healthcare_service_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CREATED BY
    |--------------------------------------------------------------------------
    */

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REVIEWED BY
    |--------------------------------------------------------------------------
    */

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'reviewed_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REFERRAL DOCUMENTS
    |--------------------------------------------------------------------------
    */

    public function documents(): HasMany
    {
        return $this->hasMany(
            ReferralDocument::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS HISTORIES
    |--------------------------------------------------------------------------
    */

    public function statusHistories(): HasMany
    {
        return $this->hasMany(
            ReferralStatusHistory::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SERVICE QUEUES
    |--------------------------------------------------------------------------
    */

    public function queues(): HasMany
    {
        return $this->hasMany(
            ServiceQueue::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | INCOMING REFERRALS SCOPE
    |--------------------------------------------------------------------------
    */

    public function scopeIncoming(
        Builder $query,
        int $facilityId
    ): Builder {
        return $query->where(
            'destination_facility_id',
            $facilityId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | OUTGOING REFERRALS SCOPE
    |--------------------------------------------------------------------------
    */

    public function scopeOutgoing(
        Builder $query,
        int $facilityId
    ): Builder {
        return $query->where(
            'referring_facility_id',
            $facilityId
        );
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS SCOPE
    |--------------------------------------------------------------------------
    */

    public function scopeStatus(
        Builder $query,
        string $status
    ): Builder {
        return $query->where('status', $status);
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS CHECKS
    |--------------------------------------------------------------------------
    */

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }

    public function isRejected(): bool
    {
        return $this->status === self::STATUS_REJECTED;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }
}
