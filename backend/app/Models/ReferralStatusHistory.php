<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralStatusHistory extends Model
{
    protected $fillable = [
        'referral_id',
        'changed_by',
        'from_status',
        'to_status',
        'notes',
    ];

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
    | CHANGED BY
    |--------------------------------------------------------------------------
    */

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(
            User::class,
            'changed_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER BY STATUS
    |--------------------------------------------------------------------------
    */

    public function scopeToStatus(
        Builder $query,
        string $status
    ): Builder {
        return $query->where('to_status', $status);
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER BY REFERRAL
    |--------------------------------------------------------------------------
    */

    public function scopeForReferral(
        Builder $query,
        int $referralId
    ): Builder {
        return $query->where(
            'referral_id',
            $referralId
        );
    }
}
