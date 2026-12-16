<?php

namespace App\Repositories\Contracts;

use App\Models\ServiceQueue;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface QueueRepositoryInterface
{
    /**
     * Mengambil antrean berdasarkan jadwal layanan.
     *
     * facilityId membatasi antrean berdasarkan fasilitas
     * pemilik layanan dari jadwal tersebut.
     */
    public function paginateForSchedule(
        int $scheduleId,
        ?int $facilityId = null,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil riwayat antrean milik pasien.
     */
    public function paginateForPatient(
        int $patientId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil detail antrean berdasarkan ID.
     */
    public function find(
        int $id,
        ?int $facilityId = null
    ): ?ServiceQueue;

    /**
     * Mencari antrean berdasarkan kode booking.
     *
     * patientId digunakan untuk memastikan kepemilikan
     * apabila pencarian dilakukan oleh akun pasien.
     */
    public function findByBookingCode(
        string $bookingCode,
        ?int $patientId = null
    ): ?ServiceQueue;

    /**
     * Membuat antrean baru.
     */
    public function create(array $data): ServiceQueue;

    /**
     * Memperbarui informasi atau status antrean.
     */
    public function update(
        ServiceQueue $queue,
        array $data
    ): ServiceQueue;

    /**
     * Mendapatkan nomor antrean berikutnya.
     *
     * Wajib dipanggil di dalam database transaction
     * setelah baris ServiceSchedule dikunci menggunakan
     * lockForUpdate() untuk mencegah nomor duplikat.
     */
    public function nextQueueNumber(
        int $scheduleId
    ): int;
}
