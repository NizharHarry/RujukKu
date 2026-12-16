<?php

namespace App\Repositories\Contracts;

use App\Models\AppNotification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface NotificationRepositoryInterface
{
    /*
    |--------------------------------------------------------------------------
    | USER NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    /**
     * Mengambil notifikasi milik akun pengguna.
     */
    public function paginateForUser(
        int $userId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil notifikasi milik pasien.
     */
    public function paginateForPatient(
        int $patientId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /*
    |--------------------------------------------------------------------------
    | FIND NOTIFICATIONS
    |--------------------------------------------------------------------------
    */

    /**
     * Mengambil notifikasi berdasarkan ID dan pemilik akun.
     */
    public function findForUser(
        int $id,
        int $userId
    ): ?AppNotification;

    /**
     * Mengambil notifikasi berdasarkan ID dan pemilik pasien.
     */
    public function findForPatient(
        int $id,
        int $patientId
    ): ?AppNotification;

    /*
    |--------------------------------------------------------------------------
    | CREATE NOTIFICATION
    |--------------------------------------------------------------------------
    */

    /**
     * Membuat notifikasi baru.
     */
    public function create(array $data): AppNotification;

    /*
    |--------------------------------------------------------------------------
    | MARK AS READ
    |--------------------------------------------------------------------------
    */

    /**
     * Menandai satu notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(
        AppNotification $notification
    ): AppNotification;

    /**
     * Menandai seluruh notifikasi pengguna sebagai sudah dibaca.
     *
     * Mengembalikan jumlah notifikasi yang diperbarui.
     */
    public function markAllAsReadForUser(int $userId): int;

    /**
     * Menandai seluruh notifikasi pasien sebagai sudah dibaca.
     *
     * Mengembalikan jumlah notifikasi yang diperbarui.
     */
    public function markAllAsReadForPatient(int $patientId): int;

    /*
    |--------------------------------------------------------------------------
    | UNREAD COUNTS
    |--------------------------------------------------------------------------
    */

    /**
     * Menghitung notifikasi belum dibaca milik pengguna.
     */
    public function unreadCountForUser(int $userId): int;

    /**
     * Menghitung notifikasi belum dibaca milik pasien.
     */
    public function unreadCountForPatient(int $patientId): int;
}
