<?php

namespace App\Repositories;

use App\Models\Referral;
use App\Repositories\Contracts\ReferralRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ReferralRepository implements ReferralRepositoryInterface
{
    /*
    |--------------------------------------------------------------------------
    | PAGINATE INCOMING REFERRALS
    |--------------------------------------------------------------------------
    */

    public function paginateIncoming(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = Referral::query()
            ->with([
                'patient',
                'referringFacility',
                'destinationFacility',
                'healthcareService',
            ]);

        if ($facilityId !== null) {
            $query->where(
                'destination_facility_id',
                $facilityId
            );
        }

        $this->applyFilters($query, $filters);

        return $query
            ->latest('id')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | PAGINATE OUTGOING REFERRALS
    |--------------------------------------------------------------------------
    */

    public function paginateOutgoing(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = Referral::query()
            ->with([
                'patient',
                'referringFacility',
                'destinationFacility',
                'healthcareService',
            ]);

        if ($facilityId !== null) {
            $query->where(
                'referring_facility_id',
                $facilityId
            );
        }

        $this->applyFilters($query, $filters);

        return $query
            ->latest('id')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | PATIENT-OWNED REFERRALS
    |--------------------------------------------------------------------------
    */

    public function paginateForPatient(
        int $patientId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = Referral::query()
            ->with([
                'patient',
                'referringFacility',
                'destinationFacility',
                'healthcareService',
                'documents',
                'statusHistories.changedBy',
            ])
            ->where('patient_id', $patientId);

        $this->applyFilters($query, $filters);

        return $query
            ->latest('id')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    public function findForPatient(
        int $id,
        int $patientId
    ): ?Referral {
        return Referral::query()
            ->with([
                'patient',
                'referringFacility',
                'destinationFacility',
                'healthcareService',
                'createdBy',
                'reviewedBy',
                'documents',
                'statusHistories.changedBy',
                'queues',
            ])
            ->where('patient_id', $patientId)
            ->whereKey($id)
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | FIND REFERRAL
    |--------------------------------------------------------------------------
    |
    | Jika facilityId diberikan, pengguna hanya dapat menemukan
    | rujukan yang fasilitasnya menjadi asal atau tujuan rujukan.
    |
    */

    public function find(
        int $id,
        ?int $facilityId = null
    ): ?Referral {
        $query = Referral::query()
            ->with([
                'patient',
                'referringFacility',
                'destinationFacility',
                'healthcareService',
                'createdBy',
                'reviewedBy',
                'documents',
                'statusHistories.changedBy',
                'queues',
            ]);

        if ($facilityId !== null) {
            $query->where(function (Builder $builder) use ($facilityId) {
                $builder
                    ->where('referring_facility_id', $facilityId)
                    ->orWhere('destination_facility_id', $facilityId);
            });
        }

        return $query->find($id);
    }

    /*
    |--------------------------------------------------------------------------
    | FIND BY REFERRAL CODE
    |--------------------------------------------------------------------------
    */

    public function findByCode(string $code): ?Referral
    {
        return Referral::query()
            ->with([
                'patient',
                'referringFacility',
                'destinationFacility',
                'healthcareService',
                'documents',
            ])
            ->where('code', $code)
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE REFERRAL
    |--------------------------------------------------------------------------
    */

    public function create(array $data): Referral
    {
        return Referral::create($data);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE REFERRAL
    |--------------------------------------------------------------------------
    */

    public function update(
        Referral $referral,
        array $data
    ): Referral {
        $referral->update($data);

        return $referral->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | APPLY COMMON FILTERS
    |--------------------------------------------------------------------------
    */

    private function applyFilters(
        Builder $query,
        array $filters
    ): void {
        /*
         * Search by referral code, patient name, or NIK.
         */

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('code', 'like', "%{$search}%")
                    ->orWhereHas(
                        'patient',
                        function (Builder $patientQuery) use ($search) {
                            $patientQuery
                                ->where('name', 'like', "%{$search}%")
                                ->orWhere(
                                    'nik',
                                    'like',
                                    "%{$search}%"
                                )
                                ->orWhere(
                                    'medical_record_no',
                                    'like',
                                    "%{$search}%"
                                );
                        }
                    );
            });
        }

        /*
         * Filter by referral status.
         */

        if (!empty($filters['status'])) {
            $query->where(
                'status',
                $filters['status']
            );
        }

        /*
         * Filter by referral priority.
         */

        if (!empty($filters['priority'])) {
            $query->where(
                'priority',
                $filters['priority']
            );
        }

        /*
         * Filter by creation date range.
         */

        if (!empty($filters['date_from'])) {
            $query->whereDate(
                'created_at',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate(
                'created_at',
                '<=',
                $filters['date_to']
            );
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
