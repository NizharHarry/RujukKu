<?php

namespace App\Repositories;

use App\Models\ServiceQueue;
use App\Repositories\Contracts\QueueRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class QueueRepository implements QueueRepositoryInterface
{
    /*
    |--------------------------------------------------------------------------
    | PAGINATE QUEUES FOR SCHEDULE
    |--------------------------------------------------------------------------
    */

    public function paginateForSchedule(
        int $scheduleId,
        ?int $facilityId = null,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = ServiceQueue::query()
            ->with([
                'patient',
                'serviceSchedule.healthcareService',
                'referral',
            ])
            ->where('service_schedule_id', $scheduleId);

        if ($facilityId !== null) {
            $query->whereHas(
                'serviceSchedule.healthcareService',
                function (Builder $serviceQuery) use ($facilityId) {
                    $serviceQuery->where(
                        'facility_id',
                        $facilityId
                    );
                }
            );
        }

        if (!empty($filters['status'])) {
            $query->where(
                'status',
                $filters['status']
            );
        }

        $search = trim((string) ($filters['search'] ?? ''));

        if ($search !== '') {
            $query->whereHas(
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
        }

        return $query
            ->orderBy('queue_number')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | PAGINATE QUEUES FOR PATIENT
    |--------------------------------------------------------------------------
    */

    public function paginateForPatient(
        int $patientId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $query = ServiceQueue::query()
            ->with([
                'patient',
                'serviceSchedule.healthcareService.facility',
                'referral',
            ])
            ->where('patient_id', $patientId);

        if (!empty($filters['status'])) {
            $query->where(
                'status',
                $filters['status']
            );
        }

        if (!empty($filters['date_from'])) {
            $query->whereHas(
                'serviceSchedule',
                function (Builder $scheduleQuery) use ($filters) {
                    $scheduleQuery->whereDate(
                        'schedule_date',
                        '>=',
                        $filters['date_from']
                    );
                }
            );
        }

        if (!empty($filters['date_to'])) {
            $query->whereHas(
                'serviceSchedule',
                function (Builder $scheduleQuery) use ($filters) {
                    $scheduleQuery->whereDate(
                        'schedule_date',
                        '<=',
                        $filters['date_to']
                    );
                }
            );
        }

        return $query
            ->latest('id')
            ->paginate($this->safePerPage($perPage))
            ->withQueryString();
    }

    /*
    |--------------------------------------------------------------------------
    | FIND QUEUE
    |--------------------------------------------------------------------------
    */

    public function find(
        int $id,
        ?int $facilityId = null
    ): ?ServiceQueue {
        $query = ServiceQueue::query()
            ->with([
                'patient',
                'serviceSchedule.healthcareService.facility',
                'referral',
            ]);

        if ($facilityId !== null) {
            $query->whereHas(
                'serviceSchedule.healthcareService',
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
    | FIND BY BOOKING CODE
    |--------------------------------------------------------------------------
    */

    public function findByBookingCode(
        string $bookingCode,
        ?int $patientId = null
    ): ?ServiceQueue {
        $query = ServiceQueue::query()
            ->with([
                'patient',
                'serviceSchedule.healthcareService.facility',
                'referral',
            ])
            ->where('booking_code', $bookingCode);

        if ($patientId !== null) {
            $query->where('patient_id', $patientId);
        }

        return $query->first();
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE QUEUE
    |--------------------------------------------------------------------------
    */

    public function create(array $data): ServiceQueue
    {
        return ServiceQueue::create($data);
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE QUEUE
    |--------------------------------------------------------------------------
    */

    public function update(
        ServiceQueue $queue,
        array $data
    ): ServiceQueue {
        $queue->update($data);

        return $queue->refresh();
    }

    /*
    |--------------------------------------------------------------------------
    | GET NEXT QUEUE NUMBER
    |--------------------------------------------------------------------------
    |
    | Nomor antrean yang pernah digunakan, termasuk antrean
    | yang dibatalkan, tidak akan digunakan kembali.
    |
    | Pemanggil wajib menjalankan method ini di dalam database
    | transaction setelah mengunci ServiceSchedule terkait.
    |
    */

    public function nextQueueNumber(int $scheduleId): int
    {
        $lastNumber = ServiceQueue::query()
            ->where('service_schedule_id', $scheduleId)
            ->max('queue_number');

        return ((int) $lastNumber) + 1;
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
