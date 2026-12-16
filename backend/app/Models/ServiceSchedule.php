<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceSchedule extends Model
{
    protected $fillable = [
        'healthcare_service_id',
        'doctor_user_id',
        'schedule_date',
        'start_time',
        'end_time',
        'capacity',
        'booked_count',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'schedule_date' => 'date',
            'capacity' => 'integer',
            'booked_count' => 'integer',
        ];
    }

    public function healthcareService(): BelongsTo
    {
        return $this->belongsTo(HealthcareService::class, 'healthcare_service_id');
    }

    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_user_id');
    }

    public function queues(): HasMany
    {
        return $this->hasMany(ServiceQueue::class, 'service_schedule_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', 'open');
    }

    public function remainingCapacity(): int
    {
        return max(0, (int) $this->capacity - (int) $this->booked_count);
    }

    public function hasAvailableCapacity(): bool
    {
        return $this->status === 'open' && $this->remainingCapacity() > 0;
    }
}
