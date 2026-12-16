<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Facility extends Model
{
    protected $fillable = [
        'code',
        'name',
        'type',
        'address',
        'phone',
        'latitude',
        'longitude',
        'operational_hours',
        'bpjs_accepted',
        'emergency_24_hours',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'operational_hours' => 'array',
            'bpjs_accepted' => 'boolean',
            'emergency_24_hours' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class, 'facility_id');
    }

    public function patients(): HasMany
    {
        return $this->hasMany(Patient::class, 'facility_id');
    }

    public function services(): HasMany
    {
        return $this->hasMany(HealthcareService::class, 'facility_id');
    }

    public function outgoingReferrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'referring_facility_id');
    }

    public function incomingReferrals(): HasMany
    {
        return $this->hasMany(Referral::class, 'destination_facility_id');
    }
}
