<?php

namespace App\Http\Controllers;

use App\Models\AppNotification;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function __construct(
        private NotificationService $notificationService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | NOTIFICATION LIST
    |--------------------------------------------------------------------------
    |
    | GET /api/notifications
    |
    | Automatically separates staff and patient notifications.
    |
    */

    public function index(Request $request): JsonResponse
    {
        $actor = $this->actor($request);

        $validated = $request->validate([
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

            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $perPage = (int) (
            $validated['per_page'] ?? 15
        );

        unset($validated['per_page']);

        if ($actor->isPatient()) {
            $notifications = $this->notificationService
                ->getPatientNotifications(
                    $actor,
                    $validated,
                    $perPage
                );
        } else {
            $notifications = $this->notificationService
                ->getUserNotifications(
                    $actor,
                    $validated,
                    $perPage
                );
        }

        $notifications->through(
            fn (AppNotification $notification) =>
                $this->notificationPayload($notification)
        );

        return response()->json([
            'success' => true,
            'message' => 'Daftar notifikasi berhasil diambil.',
            'data' => $notifications,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | UNREAD NOTIFICATION COUNT
    |--------------------------------------------------------------------------
    |
    | GET /api/notifications/unread-count
    |
    */

    public function unreadCount(Request $request): JsonResponse
    {
        $actor = $this->actor($request);

        $count = $actor->isPatient()
            ? $this->notificationService
                ->unreadCountForPatient($actor)
            : $this->notificationService
                ->unreadCountForUser($actor);

        return response()->json([
            'success' => true,
            'message' => 'Jumlah notifikasi belum dibaca berhasil diambil.',
            'data' => [
                'unread_count' => $count,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | MARK SINGLE NOTIFICATION AS READ
    |--------------------------------------------------------------------------
    |
    | PATCH /api/notifications/{notification}/read
    |
    | The Service checks notification ownership.
    |
    */

    public function markAsRead(
        Request $request,
        int $notification
    ): JsonResponse {
        $actor = $this->actor($request);

        $result = $actor->isPatient()
            ? $this->notificationService
                ->markPatientNotificationAsRead(
                    $actor,
                    $notification
                )
            : $this->notificationService
                ->markUserNotificationAsRead(
                    $actor,
                    $notification
                );

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi berhasil ditandai sudah dibaca.',
            'data' => $this->notificationPayload($result),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | MARK ALL NOTIFICATIONS AS READ
    |--------------------------------------------------------------------------
    |
    | PATCH /api/notifications/read-all
    |
    */

    public function markAllAsRead(
        Request $request
    ): JsonResponse {
        $actor = $this->actor($request);

        $updated = $actor->isPatient()
            ? $this->notificationService
                ->markAllPatientNotificationsAsRead($actor)
            : $this->notificationService
                ->markAllUserNotificationsAsRead($actor);

        return response()->json([
            'success' => true,
            'message' => 'Seluruh notifikasi berhasil ditandai sudah dibaca.',
            'data' => [
                'updated_count' => $updated,
                'unread_count' => 0,
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATED ACTOR
    |--------------------------------------------------------------------------
    */

    private function actor(Request $request): User
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User,
            401,
            'Silakan login terlebih dahulu.'
        );

        abort_unless(
            $user->isStaff() || $user->isPatient(),
            403,
            'Jenis akun tidak memiliki akses notifikasi.'
        );

        return $user;
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE NOTIFICATION RESPONSE
    |--------------------------------------------------------------------------
    */

    private function notificationPayload(
        AppNotification $notification
    ): array {
        return [
            'id' => $notification->id,

            'type' => $notification->type,

            'title' => $notification->title,

            'message' => $notification->message,

            'data' => $notification->data,

            'is_read' => $notification->read_at !== null,

            'read_at' => $notification->read_at,

            'sent_at' => $notification->sent_at,

            'created_at' => $notification->created_at,

            'referral' => $notification->referral
                ? [
                    'id' => $notification->referral->id,
                    'code' => $notification->referral->code,
                    'status' => $notification->referral->status,
                ]
                : null,
        ];
    }
}
