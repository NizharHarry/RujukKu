<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class HealthcareService extends Model
{
    protected $fillable = [
        'facility_id',
        'name',
        'specialty',
        'description',
        'daily_capacity',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'daily_capacity' => 'integer',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | FACILITY
    |--------------------------------------------------------------------------
    */

    public function facility(): BelongsTo
    {
        return $this->belongsTo(Facility::class);
    }

    /*
    |--------------------------------------------------------------------------
    | SERVICE SCHEDULES
    |--------------------------------------------------------------------------
    */

    public function schedules(): HasMany
    {
        return $this->hasMany(
            ServiceSchedule::class,
            'healthcare_service_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REFERRALS
    |--------------------------------------------------------------------------
    */

    public function referrals(): HasMany
    {
        return $this->hasMany(
            Referral::class,
            'healthcare_service_id'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIVE SERVICES SCOPE
    |--------------------------------------------------------------------------
    */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }
}
