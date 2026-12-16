<?php

namespace App\Repositories;

use App\Models\AppNotification;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class NotificationRepository implements NotificationRepositoryInterface
{
    /*
    |--------------------------------------------------------------------------
    | PAGINATE USER NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    public function paginateForUser(
        int $userId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = AppNotification::query()
            ->with([
                'referral',
                'patient',
            ])
            ->where('user_id', $userId);

        $this->applyFilters($query, $filters);

        return $query
            ->latest('id')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | PAGINATE PATIENT NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    public function paginateForPatient(
        int $patientId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = AppNotification::query()
            ->with([
                'referral',
                'patient',
            ])
            ->where('patient_id', $patientId);

        $this->applyFilters($query, $filters);

        return $query
            ->latest('id')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | FIND NOTIFICATION FOR USER
    |--------------------------------------------------------------------------
    */

    public function findForUser(
        int $id,
        int $userId
    ): ?AppNotification {
        return AppNotification::query()
            ->where('id', $id)
            ->where('user_id', $userId)
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | FIND NOTIFICATION FOR PATIENT
    |--------------------------------------------------------------------------
    */

    public function findForPatient(
        int $id,
        int $patientId
    ): ?AppNotification {
        return AppNotification::query()
            ->where('id', $id)
            ->where('patient_id', $patientId)
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE NOTIFICATION
    |--------------------------------------------------------------------------
    */

    public function create(array $data): AppNotification
    {
        return AppNotification::create($data);
    }

    /*
    |--------------------------------------------------------------------------
    | MARK ONE NOTIFICATION AS READ
    |--------------------------------------------------------------------------
    */

    public function markAsRead(
        AppNotification $notification
    ): AppNotification {
        $notification->markAsRead();

        return $notification->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | MARK ALL USER NOTIFICATIONS AS READ
    |--------------------------------------------------------------------------
    */

    public function markAllAsReadForUser(int $userId): int
    {
        return AppNotification::query()
            ->where('user_id', $userId)
            ->unread()
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | MARK ALL PATIENT NOTIFICATIONS AS READ
    |--------------------------------------------------------------------------
    */

    public function markAllAsReadForPatient(int $patientId): int
    {
        return AppNotification::query()
            ->where('patient_id', $patientId)
            ->unread()
            ->update([
                'read_at' => now(),
                'updated_at' => now(),
            ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UNREAD COUNT FOR USER
    |--------------------------------------------------------------------------
    */

    public function unreadCountForUser(int $userId): int
    {
        return AppNotification::query()
            ->where('user_id', $userId)
            ->unread()
            ->count();
    }

    /*
    |--------------------------------------------------------------------------
    | UNREAD COUNT FOR PATIENT
    |--------------------------------------------------------------------------
    */

    public function unreadCountForPatient(int $patientId): int
    {
        return AppNotification::query()
            ->where('patient_id', $patientId)
            ->unread()
            ->count();
    }

    /*
    |--------------------------------------------------------------------------
    | APPLY NOTIFICATION FILTERS
    |--------------------------------------------------------------------------
    */

    private function applyFilters(
        Builder $query,
        array $filters
    ): void {
        /*
         * Filter by notification type.
         */

        if (!empty($filters['type'])) {
            $query->where(
                'type',
                $filters['type']
            );
        }

        /*
         * Filter by read status.
         *
         * Values:
         * - unread
         * - read
         * - all
         */

        $readStatus = $filters['read_status'] ?? 'all';

        if ($readStatus === 'unread') {
            $query->unread();
        } elseif ($readStatus === 'read') {
            $query->read();
        }

        /*
         * Search by notification title or message.
         */

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('title', 'like', "%{$search}%")
                    ->orWhere(
                        'message',
                        'like',
                        "%{$search}%"
                    );
            });
        }
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE PAGINATION
    |--------------------------------------------------------------------------
    */

    private function safePerPage(int $perPage): int
    {
        return max(1, min($perPage, 100));
    }
}
