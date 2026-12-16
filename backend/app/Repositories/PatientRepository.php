<?php

namespace App\Repositories;

use App\Models\Patient;
use App\Repositories\Contracts\PatientRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class PatientRepository implements PatientRepositoryInterface
{
    /*
    |--------------------------------------------------------------------------
    | PAGINATE PATIENTS
    |--------------------------------------------------------------------------
    */

    public function paginate(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = Patient::query()
            ->with('facility');

        /*
         * Facility restriction.
         * Null means no facility filter; authorization must be
         * decided by the calling Service.
         */
        if ($facilityId !== null) {
            $query->where('facility_id', $facilityId);
        }

        /*
         * Search by patient name, NIK, or medical record number.
         */
        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere('nik', 'like', "%{$search}%")
                    ->orWhere(
                        'medical_record_no',
                        'like',
                        "%{$search}%"
                    );
            });
        }

        /*
         * Filter by patient status.
         */
        if (!empty($filters['status'])) {
            $query->where(
                'status',
                $filters['status']
            );
        }

        /*
         * Filter by gender.
         */
        if (!empty($filters['gender'])) {
            $query->where(
                'gender',
                $filters['gender']
            );
        }

        /*
         * Keep pagination within a safe range.
         */
        $perPage = max(1, min($perPage, 100));

        return $query
            ->latest('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | FIND PATIENT
    |--------------------------------------------------------------------------
    */

    public function find(
        int $id,
        ?int $facilityId = null
    ): ?Patient {
        $query = Patient::query()
            ->with([
                'facility',
                'documents',
            ]);

        if ($facilityId !== null) {
            $query->where('facility_id', $facilityId);
        }

        return $query->find($id);
    }

    /*
    |--------------------------------------------------------------------------
    | FIND BY NIK
    |--------------------------------------------------------------------------
    */

    public function findByNik(string $nik): ?Patient
    {
        return Patient::query()
            ->where('nik', $nik)
            ->first();
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE PATIENT
    |--------------------------------------------------------------------------
    */

    public function create(array $data): Patient
    {
        return Patient::create($data);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE PATIENT
    |--------------------------------------------------------------------------
    */

    public function update(
        Patient $patient,
        array $data
    ): Patient {
        $patient->update($data);

        return $patient->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE PATIENT STATUS
    |--------------------------------------------------------------------------
    */

    public function updateStatus(
        Patient $patient,
        string $status
    ): Patient {
        $patient->update([
            'status' => $status,
        ]);

        return $patient->refresh();
    }
}
