<?php

namespace App\Repositories\Contracts;

use App\Models\Referral;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ReferralRepositoryInterface
{
    /**
     * Mengambil daftar rujukan masuk.
     *
     * facilityId digunakan untuk membatasi fasilitas tujuan.
     * Nilai null hanya boleh digunakan untuk akses global
     * yang telah diotorisasi oleh Service.
     */
    public function paginateIncoming(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil daftar rujukan keluar.
     *
     * facilityId digunakan untuk membatasi fasilitas asal.
     * Nilai null hanya boleh digunakan untuk akses global
     * yang telah diotorisasi oleh Service.
     */
    public function paginateOutgoing(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil daftar rujukan milik satu pasien.
     */
    public function paginateForPatient(
        int $patientId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil detail rujukan yang dimiliki pasien tertentu.
     */
    public function findForPatient(
        int $id,
        int $patientId
    ): ?Referral;

    /**
     * Mengambil detail rujukan berdasarkan ID untuk staf.
     *
     * FacilityId digunakan sebagai batas akses fasilitas.
     */
    public function find(
        int $id,
        ?int $facilityId = null
    ): ?Referral;

    /**
     * Mencari rujukan berdasarkan kode unik.
     */
    public function findByCode(string $code): ?Referral;

    /**
     * Menyimpan rujukan baru.
     */
    public function create(array $data): Referral;

    /**
     * Memperbarui informasi rujukan.
     */
    public function update(
        Referral $referral,
        array $data
    ): Referral;
}
