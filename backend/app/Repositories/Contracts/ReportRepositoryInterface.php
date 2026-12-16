<?php

namespace App\Repositories\Contracts;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface ReportRepositoryInterface
{
    /**
     * Mengambil ringkasan statistik rujukan.
     *
     * Menghasilkan total rujukan, rujukan masuk, keluar,
     * rekap status, dan rekap prioritas.
     *
     * facilityId null hanya untuk akses global yang
     * telah diotorisasi oleh Service.
     */
    public function getReferralSummary(
        ?int $facilityId,
        array $filters = []
    ): array;

    /**
     * Mengambil daftar detail rujukan dengan pagination.
     *
     * Untuk Dokter, data dibatasi pada rujukan yang
     * melibatkan fasilitas tempatnya bertugas.
     */
    public function paginateReferrals(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil statistik rujukan per bulan.
     *
     * Mencakup jumlah rujukan masuk dan keluar.
     */
    public function getMonthlyReferralStats(
        ?int $facilityId,
        array $filters = []
    ): array;

    /**
     * Mengambil statistik performa fasilitas tujuan.
     *
     * Admin dapat melihat seluruh fasilitas.
     * Dokter hanya dapat melihat fasilitasnya sendiri.
     */
    public function getFacilityPerformance(
        ?int $facilityId,
        array $filters = []
    ): array;
}
