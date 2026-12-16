<?php

namespace App\Repositories\Contracts;

use App\Models\PatientDocument;
use App\Models\ReferralDocument;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface DocumentRepositoryInterface
{
    /*
    |--------------------------------------------------------------------------
    | PATIENT DOCUMENTS
    |--------------------------------------------------------------------------
    */

    /**
     * Mengambil daftar dokumen pasien.
     *
     * facilityId digunakan untuk membatasi data berdasarkan
     * fasilitas pasien. Nilai null hanya untuk akses global
     * yang sudah diotorisasi oleh Service.
     */
    public function paginatePatientDocuments(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil dokumen untuk satu pasien tertentu (self-service).
     */
    public function paginateForPatient(
        int $patientId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil detail dokumen pasien.
     */
    public function findPatientDocument(
        int $id,
        ?int $facilityId = null
    ): ?PatientDocument;

    /**
     * Mengambil dokumen yang dimiliki pasien tertentu.
     */
    public function findForPatient(
        int $documentId,
        int $patientId
    ): ?PatientDocument;

    /**
     * Menghapus record dokumen pasien.
     */
    public function deletePatientDocument(
        PatientDocument $document
    ): bool;

    /**
     * Menyimpan dokumen pasien baru.
     */
    public function createPatientDocument(
        array $data
    ): PatientDocument;

    /**
     * Memperbarui status verifikasi dokumen pasien.
     */
    public function updatePatientDocument(
        PatientDocument $document,
        array $data
    ): PatientDocument;

    /*
    |--------------------------------------------------------------------------
    | REFERRAL DOCUMENTS
    |--------------------------------------------------------------------------
    */

    /**
     * Mengambil daftar dokumen rujukan.
     *
     * facilityId digunakan untuk membatasi data berdasarkan
     * fasilitas asal atau tujuan rujukan.
     */
    public function paginateReferralDocuments(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator;

    /**
     * Mengambil detail dokumen rujukan.
     */
    public function findReferralDocument(
        int $id,
        ?int $facilityId = null
    ): ?ReferralDocument;

    /**
     * Menyimpan dokumen rujukan baru.
     */
    public function createReferralDocument(
        array $data
    ): ReferralDocument;

    /**
     * Memperbarui status verifikasi dokumen rujukan.
     */
    public function updateReferralDocument(
        ReferralDocument $document,
        array $data
    ): ReferralDocument;
}
