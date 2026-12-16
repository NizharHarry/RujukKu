<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServiceQueue extends Model
{
    /*
    |--------------------------------------------------------------------------
    | QUEUE STATUSES
    |--------------------------------------------------------------------------
    */

    public const STATUS_WAITING = 'waiting';

    public const STATUS_CALLED = 'called';

    public const STATUS_SERVING = 'serving';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    /*
    |--------------------------------------------------------------------------
    | QUEUE SOURCES
    |--------------------------------------------------------------------------
    */

    public const SOURCE_PATIENT = 'patient';

    public const SOURCE_STAFF = 'staff';

    /*
    |--------------------------------------------------------------------------
    | MASS ASSIGNMENT
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'booking_code',
        'service_schedule_id',
        'patient_id',
        'referral_id',
        'queue_number',
        'source',
        'status',
        'notes',
        'checked_in_at',
        'called_at',
        'started_at',
        'completed_at',
        'cancelled_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | ATTRIBUTE CASTS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'queue_number' => 'integer',
            'checked_in_at' => 'datetime',
            'called_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | SERVICE SCHEDULE
    |--------------------------------------------------------------------------
    */

    public function serviceSchedule(): BelongsTo
    {
        return $this->belongsTo(
            ServiceSchedule::class,
            'service_schedule_id'
        );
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
    | REFERRAL
    |--------------------------------------------------------------------------
    */

    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }

    /*
    |--------------------------------------------------------------------------
    | WAITING QUEUES
    |--------------------------------------------------------------------------
    */

    public function scopeWaiting(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_WAITING
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIVE QUEUES
    |--------------------------------------------------------------------------
    */

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [
            self::STATUS_WAITING,
            self::STATUS_CALLED,
            self::STATUS_SERVING,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | COMPLETED QUEUES
    |--------------------------------------------------------------------------
    */

    public function scopeCompleted(Builder $query): Builder
    {
        return $query->where(
            'status',
            self::STATUS_COMPLETED
        );
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS CHECKS
    |--------------------------------------------------------------------------
    */

    public function isWaiting(): bool
    {
        return $this->status === self::STATUS_WAITING;
    }

    public function isServing(): bool
    {
        return $this->status === self::STATUS_SERVING;
    }

    public function isCompleted(): bool
    {
        return $this->status === self::STATUS_COMPLETED;
    }

    public function isCancelled(): bool
    {
        return $this->status === self::STATUS_CANCELLED;
    }
}
