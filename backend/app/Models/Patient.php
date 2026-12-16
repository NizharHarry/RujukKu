<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Patient extends Model
{
    protected $fillable = [
        'medical_record_no',
        'nik',
        'name',
        'date_of_birth',
        'gender',
        'phone',
        'address',
        'blood_type',
        'insurance_number',
        'status',
        'facility_id',
        'user_id',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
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
    | USER ACCOUNT
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /*
    |--------------------------------------------------------------------------
    | REFERRALS
    |--------------------------------------------------------------------------
    */

    public function referrals(): HasMany
    {
        return $this->hasMany(Referral::class);
    }

    /*
    |--------------------------------------------------------------------------
    | PATIENT DOCUMENTS
    |--------------------------------------------------------------------------
    */

    public function documents(): HasMany
    {
        return $this->hasMany(PatientDocument::class);
    }

    /*
    |--------------------------------------------------------------------------
    | REFERRAL DOCUMENTS
    |--------------------------------------------------------------------------
    */

    public function referralDocuments(): HasMany
    {
        return $this->hasMany(ReferralDocument::class);
    }

    /*
    |--------------------------------------------------------------------------
    | SERVICE QUEUES
    |--------------------------------------------------------------------------
    */

    public function queues(): HasMany
    {
        return $this->hasMany(ServiceQueue::class);
    }

    /*
    |--------------------------------------------------------------------------
    | ACCOUNT ACTIVATIONS
    |--------------------------------------------------------------------------
    */

    public function accountActivations(): HasMany
    {
        return $this->hasMany(
            PatientAccountActivation::class
        );
    }
}
