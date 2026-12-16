<?php

namespace App\Repositories;

use App\Models\PatientDocument;
use App\Models\ReferralDocument;
use App\Repositories\Contracts\DocumentRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class DocumentRepository implements DocumentRepositoryInterface
{
    /*
    |--------------------------------------------------------------------------
    | PATIENT DOCUMENTS - PAGINATION
    |--------------------------------------------------------------------------
    */

    public function paginatePatientDocuments(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = PatientDocument::query()
            ->with([
                'patient',
                'uploadedBy',
                'verifiedBy',
            ]);

        if ($facilityId !== null) {
            $query->whereHas(
                'patient',
                function (Builder $patientQuery) use ($facilityId) {
                    $patientQuery->where(
                        'facility_id',
                        $facilityId
                    );
                }
            );
        }

        $this->applyPatientDocumentFilters($query, $filters);

        return $query
            ->latest('id')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | PATIENT-OWNED DOCUMENTS
    |--------------------------------------------------------------------------
    */

    public function paginateForPatient(
        int $patientId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = PatientDocument::query()
            ->with([
                'patient',
                'uploadedBy',
                'verifiedBy',
            ])
            ->where('patient_id', $patientId);

        $this->applyPatientDocumentFilters($query, $filters);

        return $query
            ->latest('id')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | FIND PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function findPatientDocument(
        int $id,
        ?int $facilityId = null
    ): ?PatientDocument {
        $query = PatientDocument::query()
            ->with([
                'patient.facility',
                'uploadedBy',
                'verifiedBy',
            ]);

        if ($facilityId !== null) {
            $query->whereHas(
                'patient',
                function (Builder $patientQuery) use ($facilityId) {
                    $patientQuery->where(
                        'facility_id',
                        $facilityId
                    );
                }
            );
        }

        return $query->find($id);
    }

    /*
    |--------------------------------------------------------------------------
    | FIND DOCUMENT OWNED BY PATIENT
    |--------------------------------------------------------------------------
    */

    public function findForPatient(
        int $documentId,
        int $patientId
    ): ?PatientDocument {
        return PatientDocument::query()
            ->where('patient_id', $patientId)
            ->find($documentId);
    }

    /*
    |--------------------------------------------------------------------------
    | DELETE PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function deletePatientDocument(
        PatientDocument $document
    ): bool {
        return (bool) $document->delete();
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function createPatientDocument(
        array $data
    ): PatientDocument {
        return PatientDocument::create($data);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE PATIENT DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function updatePatientDocument(
        PatientDocument $document,
        array $data
    ): PatientDocument {
        $document->update($data);

        return $document->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | REFERRAL DOCUMENTS - PAGINATION
    |--------------------------------------------------------------------------
    */

    public function paginateReferralDocuments(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = ReferralDocument::query()
            ->with([
                'patient',
                'referral',
                'referral.referringFacility',
                'referral.destinationFacility',
                'uploadedBy',
                'verifiedBy',
            ]);

        if ($facilityId !== null) {
            $query->whereHas(
                'referral',
                function (Builder $referralQuery) use ($facilityId) {
                    $referralQuery->where(function (
                        Builder $facilityQuery
                    ) use ($facilityId) {
                        $facilityQuery
                            ->where(
                                'referring_facility_id',
                                $facilityId
                            )
                            ->orWhere(
                                'destination_facility_id',
                                $facilityId
                            );
                    });
                }
            );
        }

        $this->applyReferralDocumentFilters($query, $filters);

        return $query
            ->latest('id')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | FIND REFERRAL DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function findReferralDocument(
        int $id,
        ?int $facilityId = null
    ): ?ReferralDocument {
        $query = ReferralDocument::query()
            ->with([
                'patient',
                'referral.referringFacility',
                'referral.destinationFacility',
                'uploadedBy',
                'verifiedBy',
            ]);

        if ($facilityId !== null) {
            $query->whereHas(
                'referral',
                function (Builder $referralQuery) use ($facilityId) {
                    $referralQuery->where(function (
                        Builder $facilityQuery
                    ) use ($facilityId) {
                        $facilityQuery
                            ->where(
                                'referring_facility_id',
                                $facilityId
                            )
                            ->orWhere(
                                'destination_facility_id',
                                $facilityId
                            );
                    });
                }
            );
        }

        return $query->find($id);
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE REFERRAL DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function createReferralDocument(
        array $data
    ): ReferralDocument {
        return ReferralDocument::create($data);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE REFERRAL DOCUMENT
    |--------------------------------------------------------------------------
    */

    public function updateReferralDocument(
        ReferralDocument $document,
        array $data
    ): ReferralDocument {
        $document->update($data);

        return $document->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | PATIENT DOCUMENT FILTERS
    |--------------------------------------------------------------------------
    */

    private function applyPatientDocumentFilters(
        Builder $query,
        array $filters
    ): void {
        if (!empty($filters['category'])) {
            $query->where(
                'category',
                $filters['category']
            );
        }

        if (!empty($filters['verification_status'])) {
            $query->where(
                'verification_status',
                $filters['verification_status']
            );
        }

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where(
                        'original_name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhereHas(
                        'patient',
                        function (Builder $patientQuery) use ($search) {
                            $patientQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere('nik', 'like', "%{$search}%")
                                ->orWhere(
                                    'medical_record_no',
                                    'like',
                                    "%{$search}%"
                                );
                        }
                    );
            });
        }
    }

    /*
    |--------------------------------------------------------------------------
    | REFERRAL DOCUMENT FILTERS
    |--------------------------------------------------------------------------
    */

    private function applyReferralDocumentFilters(
        Builder $query,
        array $filters
    ): void {
        if (!empty($filters['category'])) {
            $query->where(
                'category',
                $filters['category']
            );
        }

        if (!empty($filters['verification_status'])) {
            $query->where(
                'verification_status',
                $filters['verification_status']
            );
        }

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where(
                        'original_name',
                        'like',
                        "%{$search}%"
                    )
                    ->orWhereHas(
                        'referral',
                        function (Builder $referralQuery) use ($search) {
                            $referralQuery
                                ->where(
                                    'code',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhereHas(
                                    'patient',
                                    function (Builder $patientQuery) use ($search) {
                                        $patientQuery
                                            ->where(
                                                'name',
                                                'like',
                                                "%{$search}%"
                                            )
                                            ->orWhere(
                                                'nik',
                                                'like',
                                                "%{$search}%"
                                            );
                                    }
                                );
                        }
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
