<?php

namespace App\Repositories\Contracts;

use App\Models\Patient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PatientRepositoryInterface
{
    /**
     * Mengambil daftar pasien dengan filter dan pagination.
     *
     * Jika facilityId null, data seluruh fasilitas dapat diakses
     * sesuai keputusan otorisasi pada Service.
     */
    public function paginate(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mencari pasien berdasarkan ID.
     *
     * facilityId digunakan untuk membatasi pencarian
     * berdasarkan fasilitas apabila nilainya diberikan.
     */
    public function find(
        int $id,
        ?int $facilityId = null
    ): ?Patient;

    /**
     * Mencari pasien berdasarkan NIK.
     */
    public function findByNik(string $nik): ?Patient;

    /**
     * Menyimpan data pasien baru.
     */
    public function create(array $data): Patient;

    /**
     * Memperbarui data pasien.
     */
    public function update(
        Patient $patient,
        array $data
    ): Patient;

    /**
     * Memperbarui status pasien.
     *
     * Contoh: active atau inactive.
     */
    public function updateStatus(
        Patient $patient,
        string $status
    ): Patient;
}
