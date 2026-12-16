<?php

namespace App\Services;

use App\Models\Facility;
use App\Models\HealthcareService;
use App\Models\ServiceSchedule;
use App\Models\ServiceQueue;
use App\Models\User;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ServiceService
{
    public function __construct(
        private ServiceRepositoryInterface $serviceRepository
    ) {}

    /**
     * Mengambil katalog fasilitas aktif sesuai cakupan akses pengguna.
     * Pasien dan admin dapat melihat semua fasilitas aktif; dokter dibatasi
     * pada fasilitas tempat akun dokternya terdaftar.
     */
    public function getFacilities(
        User $actor,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $facilityId = $this->getFacilityScopeForListing($actor);

        return $this->serviceRepository->paginateFacilities(
            $facilityId,
            $filters,
            $perPage
        );
    }

    /**
     * Mengambil dokter yang aktif terdaftar di sebuah fasilitas.
     * Dokter tidak dibuat otomatis; akun harus memiliki role doctor dan facility_id yang sesuai.
     */
    public function getDoctors(User $actor, int $facilityId, int $perPage = 50): LengthAwarePaginator
    {
        $facility = Facility::query()
            ->whereKey($facilityId)
            ->where('is_active', true)
            ->first();

        if (!$facility) {
            throw (new ModelNotFoundException())->setModel(Facility::class, [$facilityId]);
        }

        $scope = $this->getFacilityScopeForListing($actor);
        if ($scope !== null && (int) $scope !== $facilityId) {
            throw new AuthorizationException('Dokter hanya dapat melihat dokter pada fasilitasnya sendiri.');
        }

        return $this->serviceRepository->paginateDoctors($facilityId, $perPage);
    }

    /*
    |--------------------------------------------------------------------------
    | GET HEALTHCARE SERVICES
    |--------------------------------------------------------------------------
    */

    public function getServices(
        User $actor,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $facilityId = $this->getFacilityScopeForListing($actor);

        if ($actor->isPatient()) {
            $filters['status'] = 'active';
        }

        return $this->serviceRepository->paginateServices(
            $facilityId,
            $filters,
            $perPage
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GET HEALTHCARE SERVICE DETAIL
    |--------------------------------------------------------------------------
    */

    public function getService(
        User $actor,
        int $serviceId
    ): HealthcareService {
        $facilityId = $this->getFacilityScopeForListing($actor);

        $service = $this->serviceRepository->findService(
            $serviceId,
            $facilityId
        );

        if (!$service) {
            throw (new ModelNotFoundException())
                ->setModel(HealthcareService::class, [$serviceId]);
        }

        if (
            $actor->isPatient()
            && $service->status !== 'active'
        ) {
            throw (new ModelNotFoundException())
                ->setModel(HealthcareService::class, [$serviceId]);
        }

        return $service;
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE HEALTHCARE SERVICE
    |--------------------------------------------------------------------------
    */

    public function createService(
        User $actor,
        array $input
    ): HealthcareService {
        $this->authorizeStaff($actor);

        $rules = [
            'name' => [
                'required',
                'string',
                'max:255',
            ],

            'specialty' => [
                'nullable',
                'string',
                'max:150',
            ],

            'description' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'daily_capacity' => [
                'required',
                'integer',
                'min:1',
                'max:10000',
            ],
        ];

        if ($actor->isAdmin()) {
            $rules['facility_id'] = [
                'required',
                'integer',
                'exists:facilities,id',
            ];
        } else {
            $rules['facility_id'] = ['prohibited'];
        }

        $data = Validator::make($input, $rules)->validate();

        $facilityId = $actor->isAdmin()
            ? (int) $data['facility_id']
            : (int) $actor->facility_id;

        $facility = Facility::query()
            ->whereKey($facilityId)
            ->where('is_active', true)
            ->first();

        if (!$facility) {
            throw ValidationException::withMessages([
                'facility_id' =>
                    'Fasilitas tidak ditemukan atau sedang tidak aktif.',
            ]);
        }

        $data['facility_id'] = $facilityId;
        $data['status'] = 'active';

        return DB::transaction(function () use ($data) {
            return $this->serviceRepository->createService($data);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE HEALTHCARE SERVICE
    |--------------------------------------------------------------------------
    */

    public function updateService(
        User $actor,
        int $serviceId,
        array $input
    ): HealthcareService {
        $this->authorizeStaff($actor);

        $service = $this->getService(
            $actor,
            $serviceId
        );

        /*
         * Facility ownership is immutable after creation.
         * This avoids accidentally moving existing schedules
         * and referral relationships to another facility.
         */

        $validated = Validator::make(
            $input,
            [
                'name' => [
                    'sometimes',
                    'required',
                    'string',
                    'max:255',
                ],

                'specialty' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:150',
                ],

                'description' => [
                    'sometimes',
                    'nullable',
                    'string',
                    'max:5000',
                ],

                'daily_capacity' => [
                    'sometimes',
                    'required',
                    'integer',
                    'min:1',
                    'max:10000',
                ],

                // Mengaktifkan kembali layanan yang sempat dinonaktifkan.
                // Penonaktifan tetap lewat DELETE agar jadwal ikut ditutup.
                'status' => [
                    'sometimes',
                    Rule::in(['active']),
                ],

                'facility_id' => ['prohibited'],
            ]
        )->validate();

        return DB::transaction(function () use (
            $service,
            $validated
        ) {
            return $this->serviceRepository->updateService(
                $service,
                $validated
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | DEACTIVATE HEALTHCARE SERVICE
    |--------------------------------------------------------------------------
    */

    public function deactivateService(
        User $actor,
        int $serviceId
    ): HealthcareService {
        $this->authorizeStaff($actor);

        $service = $this->getService(
            $actor,
            $serviceId
        );

        if ($service->status === 'inactive') {
            return $service;
        }

        return DB::transaction(function () use ($service) {
            /*
             * Close future schedules that do not have
             * active bookings. Existing bookings remain intact.
             */

            ServiceSchedule::query()
                ->where('healthcare_service_id', $service->id)
                ->where('schedule_date', '>=', today())
                ->where('booked_count', 0)
                ->where('status', 'open')
                ->update([
                    'status' => 'closed',
                    'updated_at' => now(),
                ]);

            return $this->serviceRepository->updateService(
                $service,
                ['status' => 'inactive']
            );
        });
    }

    /*
    |--------------------------------------------------------------------------
    | GET SERVICE SCHEDULES
    |--------------------------------------------------------------------------
    */

    public function getSchedules(
        User $actor,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $facilityId = $this->getFacilityScopeForListing($actor);

        if ($actor->isPatient()) {
            $filters['status'] = 'open';

            $filters['date_from'] = today()->toDateString();
        }

        return $this->serviceRepository->paginateSchedules(
            $facilityId,
            $filters,
            $perPage
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GET SCHEDULE DETAIL
    |--------------------------------------------------------------------------
    */

    public function getSchedule(
        User $actor,
        int $scheduleId
    ): ServiceSchedule {
        $facilityId = $this->getFacilityScopeForListing($actor);

        $schedule = $this->serviceRepository->findSchedule(
            $scheduleId,
            $facilityId
        );

        if (!$schedule) {
            throw (new ModelNotFoundException())
                ->setModel(ServiceSchedule::class, [$scheduleId]);
        }

        if ($actor->isPatient()) {
            $service = $schedule->healthcareService;
            $facility = $service?->facility;

            $available =
                $service
                && $service->status === 'active'
                && $facility
                && $facility->is_active
                && $schedule->hasAvailableCapacity()
                && !$schedule->schedule_date->lt(today());

            if (!$available) {
                throw (new ModelNotFoundException())
                    ->setModel(ServiceSchedule::class, [$scheduleId]);
            }
        }

        return $schedule;
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE SERVICE SCHEDULE
    |--------------------------------------------------------------------------
    */

    public function createSchedule(
        User $actor,
        array $input
    ): ServiceSchedule {
        $this->authorizeStaff($actor);

        $data = Validator::make(
            $input,
            [
                'healthcare_service_id' => [
                    'required',
                    'integer',
                    'exists:healthcare_services,id',
                ],

                'schedule_date' => [
                    'required',
                    'date',
                    'after_or_equal:today',
                ],

                'start_time' => [
                    'required',
                    'date_format:H:i',
                ],

                'end_time' => [
                    'required',
                    'date_format:H:i',
                    'after:start_time',
                ],

                'capacity' => [
                    'required',
                    'integer',
                    'min:1',
                ],
                'doctor_user_id' => [
                    'nullable',
                    'integer',
                    Rule::exists('users', 'id')->where(
                        fn ($query) => $query->where('role', User::ROLE_DOCTOR)
                    ),
                ],
            ]
        )->validate();

        $service = HealthcareService::query()
            ->whereKey($data['healthcare_service_id'])
            ->where('status', 'active')
            ->first();

        if (!$service) {
            throw ValidationException::withMessages([
                'healthcare_service_id' =>
                    'Layanan tidak ditemukan atau tidak aktif.',
            ]);
        }

        $this->authorizeServiceFacility(
            $actor,
            $service
        );

        $this->validateScheduleDoctor(
            $actor,
            $service,
            isset($data['doctor_user_id']) ? (int) $data['doctor_user_id'] : null
        );

        $facility = $service->facility;

        if (!$facility || !$facility->is_active) {
            throw ValidationException::withMessages([
                'healthcare_service_id' =>
                    'Fasilitas layanan sedang tidak aktif.',
            ]);
        }

        if ($data['capacity'] > $service->daily_capacity) {
            throw ValidationException::withMessages([
                'capacity' =>
                    'Kapasitas jadwal tidak boleh melebihi kapasitas harian layanan.',
            ]);
        }

        return DB::transaction(function () use ($data) {
            /*
             * A unique constraint in the database also prevents
             * duplicate service/date/start-time schedules.
             */

            return $this->serviceRepository->createSchedule([
                ...$data,
                'booked_count' => 0,
                'status' => 'open',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE SERVICE SCHEDULE
    |--------------------------------------------------------------------------
    */

    public function updateSchedule(
        User $actor,
        int $scheduleId,
        array $input
    ): ServiceSchedule {
        $this->authorizeStaff($actor);

        return DB::transaction(function () use (
            $actor,
            $scheduleId,
            $input
        ) {
            $schedule = ServiceSchedule::query()
                ->lockForUpdate()
                ->find($scheduleId);

            if (!$schedule) {
                throw (new ModelNotFoundException())
                    ->setModel(ServiceSchedule::class, [$scheduleId]);
            }

            $service = $schedule->healthcareService;

            if (!$service) {
                throw ValidationException::withMessages([
                    'schedule' => 'Layanan jadwal tidak ditemukan.',
                ]);
            }

            $this->authorizeServiceFacility(
                $actor,
                $service
            );

            $validated = Validator::make(
                $input,
                [
                    'schedule_date' => [
                        'sometimes',
                        'required',
                        'date',
                        'after_or_equal:today',
                    ],

                    'start_time' => [
                        'sometimes',
                        'required',
                        'date_format:H:i',
                    ],

                    'end_time' => [
                        'sometimes',
                        'required',
                        'date_format:H:i',
                    ],

                    'capacity' => [
                        'sometimes',
                        'required',
                        'integer',
                        'min:1',
                    ],

                    'status' => [
                        'sometimes',
                        'required',
                        Rule::in([
                            'open',
                            'closed',
                        ]),
                    ],

                    'doctor_user_id' => [
                        'sometimes',
                        'nullable',
                        'integer',
                        Rule::exists('users', 'id')->where(
                            fn ($query) => $query->where('role', User::ROLE_DOCTOR)
                        ),
                    ],

                    'healthcare_service_id' => ['prohibited'],
                    'booked_count' => ['prohibited'],
                ]
            )->validate();

            if (array_key_exists('doctor_user_id', $validated)) {
                $this->validateScheduleDoctor(
                    $actor,
                    $service,
                    $validated['doctor_user_id'] === null
                        ? null
                        : (int) $validated['doctor_user_id']
                );
            }

            $newStart = $validated['start_time']
                ?? substr((string) $schedule->start_time, 0, 5);

            $newEnd = $validated['end_time']
                ?? substr((string) $schedule->end_time, 0, 5);

            if ($newEnd <= $newStart) {
                throw ValidationException::withMessages([
                    'end_time' =>
                        'Waktu selesai harus lebih besar daripada waktu mulai.',
                ]);
            }

            if (
                isset($validated['capacity'])
                && $validated['capacity'] < $schedule->booked_count
            ) {
                throw ValidationException::withMessages([
                    'capacity' =>
                        'Kapasitas tidak boleh lebih kecil dari jumlah antrean aktif.',
                ]);
            }

            if (
                isset($validated['capacity'])
                && $validated['capacity'] > $service->daily_capacity
            ) {
                throw ValidationException::withMessages([
                    'capacity' =>
                        'Kapasitas jadwal tidak boleh melebihi kapasitas harian layanan.',
                ]);
            }

            /*
             * Prevent modifying the date/time of a schedule
             * that already has bookings.
             */

            $timeChanged =
                isset($validated['schedule_date'])
                || isset($validated['start_time'])
                || isset($validated['end_time']);

            if ($timeChanged && $schedule->booked_count > 0) {
                throw ValidationException::withMessages([
                    'schedule_date' =>
                        'Tanggal atau jam jadwal tidak dapat diubah karena sudah memiliki antrean.',
                ]);
            }

            return $this->serviceRepository->updateSchedule(
                $schedule,
                $validated
            );
        });
    }

    /** Memastikan dokter yang dipilih benar-benar terdaftar pada fasilitas layanan. */
    private function validateScheduleDoctor(
        User $actor,
        HealthcareService $service,
        ?int $doctorUserId
    ): void {
        if ($doctorUserId === null) {
            return;
        }

        $doctor = User::query()
            ->whereKey($doctorUserId)
            ->where('role', User::ROLE_DOCTOR)
            ->where('facility_id', $service->facility_id)
            ->first();

        if (!$doctor) {
            throw ValidationException::withMessages([
                'doctor_user_id' => 'Dokter harus terdaftar pada fasilitas layanan yang dipilih.',
            ]);
        }

        if ($actor->isDoctor() && (int) $doctor->id !== (int) $actor->id) {
            throw new AuthorizationException('Dokter hanya dapat menetapkan jadwal untuk akun dokternya sendiri.');
        }
    }

    /*
    |--------------------------------------------------------------------------
    | FACILITY SCOPE FOR LISTING
    |--------------------------------------------------------------------------
    */

    private function getFacilityScopeForListing(
        User $actor
    ): ?int {
        if ($actor->isAdmin()) {
            return null;
        }

        if ($actor->isDoctor()) {
            $this->authorizeStaff($actor);

            return (int) $actor->facility_id;
        }

        if ($actor->isPatient()) {
            return null;
        }

        throw new AuthorizationException(
            'Anda tidak memiliki akses ke layanan kesehatan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHORIZE STAFF
    |--------------------------------------------------------------------------
    */

    private function authorizeStaff(User $actor): void
    {
        if (!$actor->isStaff()) {
            throw new AuthorizationException(
                'Hanya Admin atau Dokter yang dapat mengelola layanan dan jadwal.'
            );
        }

        if ($actor->isDoctor()) {
            $facility = $actor->facility;

            if (!$facility || !$facility->is_active) {
                throw new AuthorizationException(
                    'Fasilitas akun Dokter tidak aktif.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHORIZE SERVICE FACILITY
    |--------------------------------------------------------------------------
    */

    private function authorizeServiceFacility(
        User $actor,
        HealthcareService $service
    ): void {
        if ($actor->isAdmin()) {
            return;
        }

        if (
            $actor->isDoctor()
            && $actor->facility_id !== null
            && (int) $actor->facility_id ===
                (int) $service->facility_id
        ) {
            return;
        }

        throw new AuthorizationException(
            'Anda tidak memiliki izin untuk mengelola layanan fasilitas ini.'
        );
    }
}
