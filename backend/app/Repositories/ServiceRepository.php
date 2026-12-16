<?php

namespace App\Repositories;

use App\Models\Facility;
use App\Models\HealthcareService;
use App\Models\ServiceSchedule;
use App\Models\User;
use App\Repositories\Contracts\ServiceRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class ServiceRepository implements ServiceRepositoryInterface
{
    /**
     * Daftar fasilitas aktif beserta layanan aktif yang tersedia.
     */
    public function paginateFacilities(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = Facility::query()
            ->where('is_active', true)
            ->with([
                'services' => function ($serviceQuery) {
                    $serviceQuery
                        ->where('status', 'active')
                        ->orderBy('name');
                },
            ]);

        if ($facilityId !== null) {
            $query->whereKey($facilityId);
        }

        $type = trim((string) ($filters['type'] ?? ''));
        if ($type !== '') {
            $query->where('type', $type);
        }

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('code', 'like', "%{$search}%")
                    ->orWhere('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        return $query
            ->orderBy('name')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /**
     * Daftar akun dokter yang terhubung ke fasilitas tertentu.
     * Respons controller hanya mengekspos ID dan nama, tidak mengekspos email atau atribut akun lain.
     */
    public function paginateDoctors(int $facilityId, int $perPage = 50): LengthAwarePaginator
    {
        return User::query()
            ->where('role', User::ROLE_DOCTOR)
            ->where('facility_id', $facilityId)
            ->orderBy('name')
            ->paginate($this->safePerPage($perPage));
    }

    /*
    |--------------------------------------------------------------------------
    | PAGINATE HEALTHCARE SERVICES
    |--------------------------------------------------------------------------
    */

    public function paginateServices(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = HealthcareService::query()
            ->with('facility')
            ->withCount('schedules');

        if ($facilityId !== null) {
            $query->where('facility_id', $facilityId);
        }

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search) {
                $builder
                    ->where('name', 'like', "%{$search}%")
                    ->orWhere(
                        'specialty',
                        'like',
                        "%{$search}%"
                    );
            });
        }

        if (!empty($filters['status'])) {
            $query->where(
                'status',
                $filters['status']
            );
        }

        return $query
            ->latest('id')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | FIND HEALTHCARE SERVICE
    |--------------------------------------------------------------------------
    */

    public function findService(
        int $id,
        ?int $facilityId = null
    ): ?HealthcareService {
        $query = HealthcareService::query()
            ->with([
                'facility',
                'schedules' => function ($scheduleQuery) {
                    $scheduleQuery->orderBy('schedule_date')
                        ->orderBy('start_time');
                },
            ])
            ->withCount('schedules');

        if ($facilityId !== null) {
            $query->where('facility_id', $facilityId);
        }

        return $query->find($id);
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE HEALTHCARE SERVICE
    |--------------------------------------------------------------------------
    */

    public function createService(array $data): HealthcareService
    {
        return HealthcareService::create($data);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE HEALTHCARE SERVICE
    |--------------------------------------------------------------------------
    */

    public function updateService(
        HealthcareService $service,
        array $data
    ): HealthcareService {
        $service->update($data);

        return $service->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | PAGINATE SERVICE SCHEDULES
    |--------------------------------------------------------------------------
    */

    public function paginateSchedules(
        ?int $facilityId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = ServiceSchedule::query()
            ->with([
                'healthcareService.facility',
                'doctor',
            ]);

        if ($facilityId !== null) {
            $query->whereHas(
                'healthcareService',
                function (Builder $serviceQuery) use ($facilityId) {
                    $serviceQuery->where(
                        'facility_id',
                        $facilityId
                    );
                }
            );
        }

        /*
         * Filter by service ID.
         */

        if (!empty($filters['service_id'])) {
            $query->where(
                'healthcare_service_id',
                $filters['service_id']
            );
        }

        /*
         * Filter by schedule status.
         */

        if (!empty($filters['status'])) {
            $query->where(
                'status',
                $filters['status']
            );
        }

        /*
         * Filter by date range.
         */

        if (!empty($filters['date_from'])) {
            $query->whereDate(
                'schedule_date',
                '>=',
                $filters['date_from']
            );
        }

        if (!empty($filters['date_to'])) {
            $query->whereDate(
                'schedule_date',
                '<=',
                $filters['date_to']
            );
        }

        /*
         * Filter by service name or specialty.
         */

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->whereHas(
                'healthcareService',
                function (Builder $serviceQuery) use ($search) {
                    $serviceQuery->where(function (
                        Builder $builder
                    ) use ($search) {
                        $builder
                            ->where(
                                'name',
                                'like',
                                "%{$search}%"
                            )
                            ->orWhere(
                                'specialty',
                                'like',
                                "%{$search}%"
                            );
                    });
                }
            );
        }

        return $query
            ->orderBy('schedule_date')
            ->orderBy('start_time')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | FIND SERVICE SCHEDULE
    |--------------------------------------------------------------------------
    */

    public function findSchedule(
        int $id,
        ?int $facilityId = null
    ): ?ServiceSchedule {
        $query = ServiceSchedule::query()
            ->with([
                'healthcareService.facility',
                'doctor',
                'queues.patient',
            ]);

        if ($facilityId !== null) {
            $query->whereHas(
                'healthcareService',
                function (Builder $serviceQuery) use ($facilityId) {
                    $serviceQuery->where(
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
    | CREATE SERVICE SCHEDULE
    |--------------------------------------------------------------------------
    */

    public function createSchedule(array $data): ServiceSchedule
    {
        return ServiceSchedule::create($data);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE SERVICE SCHEDULE
    |--------------------------------------------------------------------------
    */

    public function updateSchedule(
        ServiceSchedule $schedule,
        array $data
    ): ServiceSchedule {
        $schedule->update($data);

        return $schedule->refresh();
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
