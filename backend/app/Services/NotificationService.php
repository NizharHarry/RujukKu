<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Patient;
use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class NotificationService
{
    public function __construct(
        private NotificationRepositoryInterface $notificationRepository
    ) {}

    /*
    |--------------------------------------------------------------------------
    | GET STAFF NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    public function getUserNotifications(
        User $actor,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $this->authorizeStaff($actor);

        $validated = $this->validateFilters($filters);

        return $this->notificationRepository->paginateForUser(
            $actor->id,
            $validated,
            $perPage
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GET PATIENT NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    public function getPatientNotifications(
        User $actor,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $patient = $this->getAuthenticatedPatient($actor);

        $validated = $this->validateFilters($filters);

        return $this->notificationRepository->paginateForPatient(
            $patient->id,
            $validated,
            $perPage
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UNREAD COUNT FOR STAFF
    |--------------------------------------------------------------------------
    */

    public function unreadCountForUser(User $actor): int
    {
        $this->authorizeStaff($actor);

        return $this->notificationRepository->unreadCountForUser(
            $actor->id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UNREAD COUNT FOR PATIENT
    |--------------------------------------------------------------------------
    */

    public function unreadCountForPatient(User $actor): int
    {
        $patient = $this->getAuthenticatedPatient($actor);

        return $this->notificationRepository->unreadCountForPatient(
            $patient->id
        );
    }

    /*
    |--------------------------------------------------------------------------
    | MARK STAFF NOTIFICATION AS READ
    |--------------------------------------------------------------------------
    */

    public function markUserNotificationAsRead(
        User $actor,
        int $notificationId
    ): AppNotification {
        $this->authorizeStaff($actor);

        $notification = $this->notificationRepository->findForUser(
            $notificationId,
            $actor->id
        );

        if (!$notification) {
            throw (new ModelNotFoundException())
                ->setModel(AppNotification::class, [$notificationId]);
        }

        return $this->notificationRepository->markAsRead(
            $notification
        );
    }

    /*
    |--------------------------------------------------------------------------
    | MARK PATIENT NOTIFICATION AS READ
    |--------------------------------------------------------------------------
    */

    public function markPatientNotificationAsRead(
        User $actor,
        int $notificationId
    ): AppNotification {
        $patient = $this->getAuthenticatedPatient($actor);

        $notification = $this->notificationRepository->findForPatient(
            $notificationId,
            $patient->id
        );

        if (!$notification) {
            throw (new ModelNotFoundException())
                ->setModel(AppNotification::class, [$notificationId]);
        }

        return $this->notificationRepository->markAsRead(
            $notification
        );
    }

    /*
    |--------------------------------------------------------------------------
    | MARK ALL STAFF NOTIFICATIONS AS READ
    |--------------------------------------------------------------------------
    */

    public function markAllUserNotificationsAsRead(
        User $actor
    ): int {
        $this->authorizeStaff($actor);

        return $this->notificationRepository
            ->markAllAsReadForUser($actor->id);
    }

    /*
    |--------------------------------------------------------------------------
    | MARK ALL PATIENT NOTIFICATIONS AS READ
    |--------------------------------------------------------------------------
    */

    public function markAllPatientNotificationsAsRead(
        User $actor
    ): int {
        $patient = $this->getAuthenticatedPatient($actor);

        return $this->notificationRepository
            ->markAllAsReadForPatient($patient->id);
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE USER NOTIFICATION
    |--------------------------------------------------------------------------
    */

    public function notifyUser(
        User $recipient,
        string $title,
        string $message,
        string $type = AppNotification::TYPE_INFO,
        ?array $data = null
    ): AppNotification {
        $validated = Validator::make(
            [
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'data' => $data,
            ],
            [
                'title' => [
                    'required',
                    'string',
                    'max:255',
                ],
                'message' => [
                    'required',
                    'string',
                    'max:5000',
                ],
                'type' => [
                    'required',
                    Rule::in([
                        AppNotification::TYPE_INFO,
                        AppNotification::TYPE_SUCCESS,
                        AppNotification::TYPE_WARNING,
                        AppNotification::TYPE_ERROR,
                    ]),
                ],
                'data' => [
                    'nullable',
                    'array',
                ],
            ]
        )->validate();

        return $this->notificationRepository->create([
            'user_id' => $recipient->id,
            'patient_id' => null,
            'type' => $validated['type'],
            'title' => $validated['title'],
            'message' => $validated['message'],
            'data' => $validated['data'] ?? null,
            'sent_at' => now(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE PATIENT NOTIFICATION
    |--------------------------------------------------------------------------
    */

    public function notifyPatient(
        Patient $patient,
        string $title,
        string $message,
        string $type = AppNotification::TYPE_INFO,
        ?array $data = null
    ): AppNotification {
        $validated = Validator::make(
            [
                'title' => $title,
                'message' => $message,
                'type' => $type,
                'data' => $data,
            ],
            [
                'title' => [
                    'required',
                    'string',
                    'max:255',
                ],
                'message' => [
                    'required',
                    'string',
                    'max:5000',
                ],
                'type' => [
                    'required',
                    Rule::in([
                        AppNotification::TYPE_INFO,
                        AppNotification::TYPE_SUCCESS,
                        AppNotification::TYPE_WARNING,
                        AppNotification::TYPE_ERROR,
                    ]),
                ],
                'data' => [
                    'nullable',
                    'array',
                ],
            ]
        )->validate();

        return $this->notificationRepository->create([
            'user_id' => $patient->user_id,
            'patient_id' => $patient->id,
            'type' => $validated['type'],
            'title' => $validated['title'],
            'message' => $validated['message'],
            'data' => $validated['data'] ?? null,
            'sent_at' => now(),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHORIZATION: STAFF
    |--------------------------------------------------------------------------
    */

    private function authorizeStaff(User $actor): void
    {
        if (!$actor->isStaff()) {
            throw new AuthorizationException(
                'Anda tidak memiliki akses ke notifikasi petugas.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATED PATIENT
    |--------------------------------------------------------------------------
    */

    private function getAuthenticatedPatient(
        User $actor
    ): Patient {
        if (!$actor->isPatient()) {
            throw new AuthorizationException(
                'Fitur ini hanya tersedia untuk akun pasien.'
            );
        }

        $patient = $actor->patient;

        if (!$patient || $patient->status !== 'active') {
            throw new AuthorizationException(
                'Akun Anda belum terhubung dengan data pasien aktif.'
            );
        }

        return $patient;
    }

    /*
    |--------------------------------------------------------------------------
    | FILTER VALIDATION
    |--------------------------------------------------------------------------
    */

    private function validateFilters(array $filters): array
    {
        return Validator::make(
            $filters,
            [
                'type' => [
                    'nullable',
                    Rule::in([
                        AppNotification::TYPE_INFO,
                        AppNotification::TYPE_SUCCESS,
                        AppNotification::TYPE_WARNING,
                        AppNotification::TYPE_ERROR,
                    ]),
                ],
                'read_status' => [
                    'nullable',
                    Rule::in([
                        'all',
                        'read',
                        'unread',
                    ]),
                ],
                'search' => [
                    'nullable',
                    'string',
                    'max:255',
                ],
            ]
        )->validate();
    }
}
