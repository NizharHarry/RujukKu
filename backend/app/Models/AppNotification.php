<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppNotification extends Model
{
    /*
    |--------------------------------------------------------------------------
    | NOTIFICATION TYPES
    |--------------------------------------------------------------------------
    */

    public const TYPE_INFO = 'info';

    public const TYPE_SUCCESS = 'success';

    public const TYPE_WARNING = 'warning';

    public const TYPE_ERROR = 'error';

    /*
    |--------------------------------------------------------------------------
    | MASS ASSIGNMENT
    |--------------------------------------------------------------------------
    */

    protected $fillable = [
        'user_id',
        'patient_id',
        'referral_id',
        'type',
        'title',
        'message',
        'data',
        'read_at',
        'sent_at',
    ];

    /*
    |--------------------------------------------------------------------------
    | ATTRIBUTE CASTS
    |--------------------------------------------------------------------------
    */

    protected function casts(): array
    {
        return [
            'data' => 'array',
            'read_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | USER RECIPIENT
    |--------------------------------------------------------------------------
    */

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /*
    |--------------------------------------------------------------------------
    | PATIENT RECIPIENT
    |--------------------------------------------------------------------------
    */

    public function patient(): BelongsTo
    {
        return $this->belongsTo(Patient::class);
    }

    /*
    |--------------------------------------------------------------------------
    | RELATED REFERRAL
    |--------------------------------------------------------------------------
    */

    public function referral(): BelongsTo
    {
        return $this->belongsTo(Referral::class);
    }

    /*
    |--------------------------------------------------------------------------
    | UNREAD NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    public function scopeUnread(Builder $query): Builder
    {
        return $query->whereNull('read_at');
    }

    /*
    |--------------------------------------------------------------------------
    | READ NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    public function scopeRead(Builder $query): Builder
    {
        return $query->whereNotNull('read_at');
    }

    /*
    |--------------------------------------------------------------------------
    | USER NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    public function scopeForUser(
        Builder $query,
        int $userId
    ): Builder {
        return $query->where('user_id', $userId);
    }

    /*
    |--------------------------------------------------------------------------
    | PATIENT NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    public function scopeForPatient(
        Builder $query,
        int $patientId
    ): Builder {
        return $query->where('patient_id', $patientId);
    }

    /*
    |--------------------------------------------------------------------------
    | MARK AS READ
    |--------------------------------------------------------------------------
    */

    public function markAsRead(): bool
    {
        if ($this->read_at !== null) {
            return true;
        }

        return $this->forceFill([
            'read_at' => now(),
        ])->save();
    }

    /*
    |--------------------------------------------------------------------------
    | MARK AS UNREAD
    |--------------------------------------------------------------------------
    */

    public function markAsUnread(): bool
    {
        return $this->forceFill([
            'read_at' => null,
        ])->save();
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS CHECK
    |--------------------------------------------------------------------------
    */

    public function isRead(): bool
    {
        return $this->read_at !== null;
    }

    public function isUnread(): bool
    {
        return $this->read_at === null;
    }
}
