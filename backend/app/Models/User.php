<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'facility_id',
])]
#[Hidden([
    'password',
    'remember_token',
])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /*
    |--------------------------------------------------------------------------
    | USER ROLES
    |--------------------------------------------------------------------------
    */

    public const ROLE_ADMIN = 'admin';

    public const ROLE_DOCTOR = 'doctor';

    public const ROLE_PATIENT = 'patient';

    /*
    |--------------------------------------------------------------------------
    | ATTRIBUTE CASTS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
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
    | PATIENT PROFILE
    |--------------------------------------------------------------------------
    */

    public function patient(): HasOne
    {
        return $this->hasOne(Patient::class);
    }

    /*
    |--------------------------------------------------------------------------
    | CREATED REFERRALS
    |--------------------------------------------------------------------------
    */

    public function createdReferrals(): HasMany
    {
        return $this->hasMany(
            Referral::class,
            'created_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REVIEWED REFERRALS
    |--------------------------------------------------------------------------
    */

    public function reviewedReferrals(): HasMany
    {
        return $this->hasMany(
            Referral::class,
            'reviewed_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPLOADED REFERRAL DOCUMENTS
    |--------------------------------------------------------------------------
    */

    public function uploadedReferralDocuments(): HasMany
    {
        return $this->hasMany(
            ReferralDocument::class,
            'uploaded_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFIED REFERRAL DOCUMENTS
    |--------------------------------------------------------------------------
    */

    public function verifiedReferralDocuments(): HasMany
    {
        return $this->hasMany(
            ReferralDocument::class,
            'verified_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPLOADED PATIENT DOCUMENTS
    |--------------------------------------------------------------------------
    */

    public function uploadedPatientDocuments(): HasMany
    {
        return $this->hasMany(
            PatientDocument::class,
            'uploaded_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VERIFIED PATIENT DOCUMENTS
    |--------------------------------------------------------------------------
    */

    public function verifiedPatientDocuments(): HasMany
    {
        return $this->hasMany(
            PatientDocument::class,
            'verified_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | APP NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    public function appNotifications(): HasMany
    {
        return $this->hasMany(
            AppNotification::class
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ROLE CHECKS
    |--------------------------------------------------------------------------
    */

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isDoctor(): bool
    {
        return $this->role === self::ROLE_DOCTOR;
    }

    public function isPatient(): bool
    {
        return $this->role === self::ROLE_PATIENT;
    }

    public function isStaff(): bool
    {
        return in_array($this->role, [
            self::ROLE_ADMIN,
            self::ROLE_DOCTOR,
        ], true);
    }

    /*
    |--------------------------------------------------------------------------
    | FACILITY ACCESS
    |--------------------------------------------------------------------------
    */

    public function belongsToFacility(): bool
    {
        return $this->facility_id !== null;
    }
}
