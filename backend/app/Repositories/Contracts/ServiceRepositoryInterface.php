<?php

namespace App\Repositories\Contracts;

use App\Models\Facility;
use App\Models\HealthcareService;
use App\Models\ServiceSchedule;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ServiceRepositoryInterface
{
    /**
     * Mengambil daftar fasilitas kesehatan aktif.
     * facilityId null berarti daftar aktif lintas fasilitas untuk admin/pasien.
     */
    public function paginateFacilities(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /** Mengambil akun dokter pada satu fasilitas tanpa data kredensial. */
    public function paginateDoctors(int $facilityId, int $perPage = 50): LengthAwarePaginator;

    /*
    |--------------------------------------------------------------------------
    | HEALTHCARE SERVICES
    |--------------------------------------------------------------------------
    */

    /**
     * Mengambil daftar layanan kesehatan.
     *
     * facilityId null hanya digunakan untuk akses global
     * yang sudah diotorisasi oleh Service.
     */
    public function paginateServices(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil detail layanan kesehatan.
     */
    public function findService(
        int $id,
        ?int $facilityId = null
    ): ?HealthcareService;

    /**
     * Menyimpan layanan kesehatan baru.
     */
    public function createService(array $data): HealthcareService;

    /**
     * Memperbarui layanan kesehatan.
     */
    public function updateService(
        HealthcareService $service,
        array $data
    ): HealthcareService;

    /*
    |--------------------------------------------------------------------------
    | SERVICE SCHEDULES
    |--------------------------------------------------------------------------
    */

    /**
     * Mengambil daftar jadwal pemeriksaan.
     *
     * facilityId membatasi jadwal berdasarkan fasilitas
     * pemilik layanan kesehatan.
     */
    public function paginateSchedules(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil detail jadwal pemeriksaan.
     */
    public function findSchedule(
        int $id,
        ?int $facilityId = null
    ): ?ServiceSchedule;

    /**
     * Menyimpan jadwal pemeriksaan baru.
     */
    public function createSchedule(array $data): ServiceSchedule;

    /**
     * Memperbarui jadwal pemeriksaan.
     */
    public function updateSchedule(
        ServiceSchedule $schedule,
        array $data
    ): ServiceSchedule;
}
