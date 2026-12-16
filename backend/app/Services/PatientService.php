<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\User;
use App\Repositories\Contracts\PatientRepositoryInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Support\Str;

class PatientService
{
    public function __construct(
        private PatientRepositoryInterface $patientRepository
    ) {}

    /*
    |--------------------------------------------------------------------------
    | GET PATIENT LIST
    |--------------------------------------------------------------------------
    */

    public function getPatients(
        User $actor,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $facilityId = $this->getFacilityScope($actor);

        return $this->patientRepository->paginate(
            $facilityId,
            $filters,
            $perPage
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GET PATIENT DETAIL
    |--------------------------------------------------------------------------
    */

    public function getPatient(
        User $actor,
        int $patientId
    ): Patient {
        $facilityId = $this->getFacilityScope($actor);

        $patient = $this->patientRepository->find(
            $patientId,
            $facilityId
        );

        if (!$patient) {
            throw (new ModelNotFoundException())
                ->setModel(Patient::class, [$patientId]);
        }

        return $patient;
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE PATIENT
    |--------------------------------------------------------------------------
    */

    public function createPatient(
        User $actor,
        array $input
    ): Patient {
        $facilityScope = $this->getFacilityScope($actor);

        $rules = [
            'nik' => [
                'required',
                'string',
                'digits:16',
                Rule::unique('patients', 'nik'),
            ],

            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'date_of_birth' => [
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'gender' => [
                'nullable',
                'string',
                'max:20',
            ],

            'phone' => [
                'nullable',
                'string',
                'max:30',
            ],

            'address' => [
                'nullable',
                'string',
                'max:2000',
            ],

            'blood_type' => [
                'nullable',
                'string',
                'max:5',
            ],

            'insurance_number' => [
                'nullable',
                'string',
                'max:50',
            ],
        ];

        if ($actor->isAdmin()) {
            $rules['facility_id'] = [
                'nullable',
                'integer',
                'exists:facilities,id',
            ];
        } else {
            $rules['facility_id'] = ['prohibited'];
        }

        $data = Validator::make(
            $input,
            $rules
        )->validate();

        /*
         * Doctors are automatically assigned to
         * their own facility.
         */

        if ($actor->isDoctor()) {
            $data['facility_id'] = $facilityScope;
        } else {
            $data['facility_id'] ??= null;
        }

        /*
         * Generate medical record number.
         */

        $data['medical_record_no'] =
            $this->generateMedicalRecordNumber();

        $data['status'] = 'active';

        // Patient accounts are linked through activation.
        $data['user_id'] = null;

        return DB::transaction(function () use ($data) {
            return $this->patientRepository->create($data);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE PATIENT
    |--------------------------------------------------------------------------
    */

    public function updatePatient(
        User $actor,
        int $patientId,
        array $input
    ): Patient {
        $facilityId = $this->getFacilityScope($actor);

        $patient = $this->getPatient(
            $actor,
            $patientId
        );

        $rules = [
            'nik' => [
                'sometimes',
                'required',
                'string',
                'digits:16',
                Rule::unique('patients', 'nik')
                    ->ignore($patient->id),
            ],

            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'date_of_birth' => [
                'sometimes',
                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'gender' => [
                'sometimes',
                'nullable',
                'string',
                'max:20',
            ],

            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'max:30',
            ],

            'address' => [
                'sometimes',
                'nullable',
                'string',
                'max:2000',
            ],

            'blood_type' => [
                'sometimes',
                'nullable',
                'string',
                'max:5',
            ],

            'insurance_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
            ],
        ];

        /*
         * Only Admin may move a patient to another facility.
         */

        if ($actor->isAdmin()) {
            $rules['facility_id'] = [
                'sometimes',
                'nullable',
                'integer',
                'exists:facilities,id',
            ];
        } else {
            $rules['facility_id'] = ['prohibited'];
        }

        $data = Validator::make(
            $input,
            $rules
        )->validate();

        return DB::transaction(function () use (
            $patient,
            $data
        ) {
            return $this->patientRepository->update(
                $patient,
                $data
            );
        });
    }

        /*
    |--------------------------------------------------------------------------
    | UPDATE OWN PATIENT PROFILE
    |--------------------------------------------------------------------------
    */

    public function updateOwnProfile(
        User $actor,
        array $input
    ): Patient {
        if (!$actor->isPatient()) {
            throw new AuthorizationException(
                'Fitur ini hanya tersedia untuk akun pasien.'
            );
        }

        // Pasien hanya dapat mengambil profil yang terhubung
        // dengan akun yang sedang login.
        $patient = $actor->patient;

        if (!$patient || $patient->status !== 'active') {
            throw (new ModelNotFoundException())
                ->setModel(Patient::class);
        }

        // Field yang boleh diedit pasien.
        $rules = [
            'name' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'date_of_birth' => [
                'sometimes',
                'nullable',
                'date_format:Y-m-d',
                'before_or_equal:today',
            ],

            'gender' => [
                'sometimes',
                'nullable',
                Rule::in(['Laki-laki', 'Perempuan']),
            ],

            'phone' => [
                'sometimes',
                'nullable',
                'string',
                'max:30',
            ],

            'address' => [
                'sometimes',
                'nullable',
                'string',
                'max:2000',
            ],
        ];

        $data = Validator::make(
            $input,
            $rules
        )->validate();

        return DB::transaction(function () use (
            $patient,
            $actor,
            $data
        ) {
            $updatedPatient = $this->patientRepository->update(
                $patient,
                $data
            );

            // Sinkronkan nama akun dengan nama profil pasien.
            if (array_key_exists('name', $data)) {
                $actor->forceFill([
                    'name' => $data['name'],
                ])->save();
            }

            return $updatedPatient->refresh();
        });
    }

    /*
    |--------------------------------------------------------------------------
    | DEACTIVATE PATIENT
    |--------------------------------------------------------------------------
    */

    public function deactivatePatient(
        User $actor,
        int $patientId
    ): Patient {
        $this->getFacilityScope($actor);

        $patient = $this->getPatient(
            $actor,
            $patientId
        );

        if ($patient->status === 'inactive') {
            return $patient;
        }

        return DB::transaction(function () use ($patient) {
            return $this->patientRepository->updateStatus(
                $patient,
                'inactive'
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | FACILITY ACCESS SCOPE
    |--------------------------------------------------------------------------
    |
    | Admin:
    | - Can access all facilities.
    | - Returns null as the global query scope.
    |
    | Doctor:
    | - Can access only their assigned facility.
    |
    | Patient:
    | - Cannot access staff patient-management operations.
    |
    */

    private function getFacilityScope(User $actor): ?int
    {
        if ($actor->isAdmin()) {
            return null;
        }

        if (
            $actor->isDoctor()
            && $actor->facility_id !== null
        ) {
            return (int) $actor->facility_id;
        }

        throw new AuthorizationException(
            'Anda tidak memiliki akses ke manajemen pasien.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATE MEDICAL RECORD NUMBER
    |--------------------------------------------------------------------------
    */

    private function generateMedicalRecordNumber(): string
    {
        return 'RM-'
            . now()->format('Ymd')
            . '-'
            . Str::upper(Str::random(8));
    }
}
