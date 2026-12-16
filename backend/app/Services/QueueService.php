<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\HealthcareService;
use App\Models\Patient;
use App\Models\Referral;
use App\Models\ServiceQueue;
use App\Models\ServiceSchedule;
use App\Models\User;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\QueueRepositoryInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class QueueService
{
    public function __construct(
        private QueueRepositoryInterface $queueRepository,
        private NotificationRepositoryInterface $notificationRepository
    ) {}

    /*
    |--------------------------------------------------------------------------
    | GET QUEUES FOR STAFF
    |--------------------------------------------------------------------------
    */

    public function getScheduleQueues(
        User $actor,
        int $scheduleId,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $facilityId = $this->getStaffFacilityScope($actor);

        $this->findAuthorizedSchedule(
            $actor,
            $scheduleId
        );

        return $this->queueRepository->paginateForSchedule(
            $scheduleId,
            $facilityId,
            $filters,
            $perPage
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GET PATIENT QUEUE HISTORY
    |--------------------------------------------------------------------------
    */

    public function getPatientQueues(
        User $actor,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $patient = $this->getAuthenticatedPatient($actor);

        return $this->queueRepository->paginateForPatient(
            $patient->id,
            $filters,
            $perPage
        );
    }

    /*
    |--------------------------------------------------------------------------
    | BOOK QUEUE
    |--------------------------------------------------------------------------
    |
    | Patient:
    | - Uses their own linked patient profile.
    | - Cannot submit another patient ID.
    |
    | Admin:
    | - Can create a booking for any patient.
    |
    | Doctor:
    | - Can create a booking at their assigned facility.
    |
    */

    public function bookQueue(
        User $actor,
        array $input
    ): ServiceQueue {
        $isPatient = $actor->isPatient();
        $isStaff = $actor->isAdmin() || $actor->isDoctor();

        if (!$isPatient && !$isStaff) {
            throw new AuthorizationException(
                'Anda tidak memiliki izin untuk melakukan booking antrean.'
            );
        }

        if ($actor->isDoctor()) {
            $this->getStaffFacilityScope($actor);
        }

        $rules = [
            'service_schedule_id' => [
                'required',
                'integer',
                Rule::exists('service_schedules', 'id'),
            ],

            'referral_id' => [
                'nullable',
                'integer',
                Rule::exists('referrals', 'id'),
            ],

            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];

        if ($isPatient) {
            $rules['patient_id'] = ['prohibited'];
        } else {
            $rules['patient_id'] = [
                'required',
                'integer',
                Rule::exists('patients', 'id'),
            ];
        }

        $data = Validator::make(
            $input,
            $rules
        )->validate();

        $patient = $isPatient
            ? $this->getAuthenticatedPatient($actor)
            : Patient::findOrFail($data['patient_id']);

        return DB::transaction(function () use (
            $actor,
            $patient,
            $data,
            $isPatient
        ) {
            /*
             * Lock the schedule row.
             *
             * All booking operations for this schedule must
             * acquire this lock before checking capacity
             * and generating a queue number.
             */

            $schedule = ServiceSchedule::query()
                ->with([
                    'healthcareService.facility',
                ])
                ->lockForUpdate()
                ->findOrFail($data['service_schedule_id']);

            $service = $schedule->healthcareService;

            if (!$service || $service->status !== 'active') {
                throw ValidationException::withMessages([
                    'service_schedule_id' =>
                        'Layanan kesehatan sedang tidak tersedia.',
                ]);
            }

            $facility = $service->facility;

            if (!$facility || !$facility->is_active) {
                throw ValidationException::withMessages([
                    'service_schedule_id' =>
                        'Fasilitas kesehatan sedang tidak aktif.',
                ]);
            }

            /*
             * Verify the actor can book at this facility.
             */

            if ($actor->isDoctor()) {
                $this->authorizeScheduleFacility(
                    $actor,
                    $schedule
                );
            }

            /*
             * Validate schedule date and availability.
             */

            if (
                $schedule->status !== 'open'
                || $schedule->schedule_date->lt(today())
            ) {
                throw ValidationException::withMessages([
                    'service_schedule_id' =>
                        'Jadwal pemeriksaan sudah tidak tersedia.',
                ]);
            }

            if (
                $schedule->schedule_date->isToday()
                && $schedule->end_time !== null
                && now()->format('H:i:s') >= $schedule->end_time
            ) {
                throw ValidationException::withMessages([
                    'service_schedule_id' =>
                        'Waktu pelayanan pada jadwal ini sudah berakhir.',
                ]);
            }

            /*
             * Lock and validate the patient.
             */

            $patient = Patient::query()
                ->lockForUpdate()
                ->findOrFail($patient->id);

            if ($patient->status !== 'active') {
                throw ValidationException::withMessages([
                    'patient_id' =>
                        'Pasien tidak aktif dan tidak dapat melakukan booking.',
                ]);
            }

            /*
             * A doctor may book:
             * - A patient registered at their facility.
             * - A referred patient whose referral destination
             *   is the doctor's facility.
             */

            if (
                $actor->isDoctor()
                && (int) $patient->facility_id !==
                    (int) $facility->id
                && empty($data['referral_id'])
            ) {
                throw new AuthorizationException(
                    'Dokter hanya dapat membuat booking untuk pasien fasilitasnya sendiri, kecuali melalui rujukan yang ditujukan ke fasilitasnya.'
                );
            }

            /*
             * Validate linked referral, when provided.
             */

            if (!empty($data['referral_id'])) {
                $referral = Referral::query()
                    ->lockForUpdate()
                    ->findOrFail($data['referral_id']);

                if (
                    (int) $referral->patient_id !==
                    (int) $patient->id
                ) {
                    throw ValidationException::withMessages([
                        'referral_id' =>
                            'Rujukan tidak sesuai dengan pasien yang dipilih.',
                    ]);
                }

                if (
                    (int) $referral->destination_facility_id !==
                    (int) $facility->id
                ) {
                    throw ValidationException::withMessages([
                        'referral_id' =>
                            'Rujukan tidak ditujukan ke fasilitas layanan ini.',
                    ]);
                }

                if (!in_array($referral->status, [
                    Referral::STATUS_ACCEPTED,
                    Referral::STATUS_SCHEDULED,
                ], true)) {
                    throw ValidationException::withMessages([
                        'referral_id' =>
                            'Rujukan harus diterima sebelum pasien melakukan booking.',
                    ]);
                }

                if (
                    $referral->healthcare_service_id !== null
                    && (int) $referral->healthcare_service_id !==
                        (int) $service->id
                ) {
                    throw ValidationException::withMessages([
                        'referral_id' =>
                            'Rujukan tidak sesuai dengan layanan yang dipilih.',
                    ]);
                }
            }

            /*
             * Prevent duplicate active bookings by one patient
             * within the same schedule.
             */

            $alreadyBooked = ServiceQueue::query()
                ->where('service_schedule_id', $schedule->id)
                ->where('patient_id', $patient->id)
                ->whereIn('status', [
                    ServiceQueue::STATUS_WAITING,
                    ServiceQueue::STATUS_CALLED,
                    ServiceQueue::STATUS_SERVING,
                ])
                ->exists();

            if ($alreadyBooked) {
                throw ValidationException::withMessages([
                    'service_schedule_id' =>
                        'Pasien sudah memiliki antrean aktif pada jadwal ini.',
                ]);
            }

            /*
             * Recalculate active bookings while the schedule
             * row is locked to avoid relying on stale counters.
             */

            $activeCount = ServiceQueue::query()
                ->where('service_schedule_id', $schedule->id)
                ->whereIn('status', [
                    ServiceQueue::STATUS_WAITING,
                    ServiceQueue::STATUS_CALLED,
                    ServiceQueue::STATUS_SERVING,
                ])
                ->count();

            if ($activeCount >= $schedule->capacity) {
                throw ValidationException::withMessages([
                    'service_schedule_id' =>
                        'Kapasitas antrean pada jadwal ini sudah penuh.',
                ]);
            }

            /*
             * Generate next queue number.
             *
             * Cancelled numbers are never reused.
             */

            $queueNumber = $this->queueRepository
                ->nextQueueNumber($schedule->id);

            $bookingCode = $this->generateBookingCode();

            /*
             * Create queue.
             */

            $queue = $this->queueRepository->create([
                'booking_code' => $bookingCode,
                'service_schedule_id' => $schedule->id,
                'patient_id' => $patient->id,
                'referral_id' => $data['referral_id'] ?? null,
                'queue_number' => $queueNumber,
                'source' => $isPatient
                    ? ServiceQueue::SOURCE_PATIENT
                    : ServiceQueue::SOURCE_STAFF,
                'status' => ServiceQueue::STATUS_WAITING,
                'notes' => $data['notes'] ?? null,
            ]);

            /*
             * Synchronize schedule capacity counter.
             */

            $schedule->update([
                'booked_count' => $activeCount + 1,
            ]);

            /*
             * Notify patient and facility staff.
             */

            $this->notifyQueueParties(
                $queue,
                $actor,
                'Booking Antrean Berhasil',
                "Booking berhasil. Nomor antrean Anda adalah {$queueNumber}.",
                AppNotification::TYPE_SUCCESS
            );

            return $queue->refresh()->load([
                'patient',
                'serviceSchedule.healthcareService.facility',
                'referral',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE QUEUE STATUS BY STAFF
    |--------------------------------------------------------------------------
    |
    | Allowed transitions:
    | waiting  -> called
    | waiting  -> cancelled
    | called   -> serving
    | called   -> cancelled
    | serving  -> completed
    |
    */

    public function updateQueueStatus(
        User $actor,
        int $queueId,
        string $newStatus,
        ?string $notes = null
    ): ServiceQueue {
        $this->getStaffFacilityScope($actor);

        $validated = Validator::make(
            [
                'status' => $newStatus,
                'notes' => $notes,
            ],
            [
                'status' => [
                    'required',
                    Rule::in([
                        ServiceQueue::STATUS_CALLED,
                        ServiceQueue::STATUS_SERVING,
                        ServiceQueue::STATUS_COMPLETED,
                        ServiceQueue::STATUS_CANCELLED,
                    ]),
                ],
                'notes' => [
                    'nullable',
                    'string',
                    'max:1000',
                ],
            ]
        )->validate();

        return DB::transaction(function () use (
            $actor,
            $queueId,
            $validated
        ) {
            $queue = ServiceQueue::query()
                ->with([
                    'patient',
                    'serviceSchedule.healthcareService.facility',
                ])
                ->lockForUpdate()
                ->find($queueId);

            if (!$queue) {
                throw (new ModelNotFoundException())
                    ->setModel(ServiceQueue::class, [$queueId]);
            }

            $schedule = $queue->serviceSchedule;

            $this->authorizeScheduleFacility(
                $actor,
                $schedule
            );

            $currentStatus = $queue->status;
            $newStatus = $validated['status'];

            $allowedTransitions = [
                ServiceQueue::STATUS_WAITING => [
                    ServiceQueue::STATUS_CALLED,
                    ServiceQueue::STATUS_CANCELLED,
                ],
                ServiceQueue::STATUS_CALLED => [
                    ServiceQueue::STATUS_SERVING,
                    ServiceQueue::STATUS_CANCELLED,
                ],
                ServiceQueue::STATUS_SERVING => [
                    ServiceQueue::STATUS_COMPLETED,
                ],
            ];

            if (!in_array(
                $newStatus,
                $allowedTransitions[$currentStatus] ?? [],
                true
            )) {
                throw ValidationException::withMessages([
                    'status' =>
                        "Status antrean tidak dapat diubah dari {$currentStatus} menjadi {$newStatus}.",
                ]);
            }

            /*
             * Lock the schedule before changing its counter.
             */

            if (in_array($newStatus, [ServiceQueue::STATUS_CANCELLED, ServiceQueue::STATUS_COMPLETED], true)) {
                $schedule = ServiceSchedule::query()
                    ->lockForUpdate()
                    ->findOrFail($schedule->id);
            }

            $timestamps = [];

            if ($newStatus === ServiceQueue::STATUS_CALLED) {
                $timestamps['called_at'] = now();
                $timestamps['checked_in_at'] = now();
            } elseif ($newStatus === ServiceQueue::STATUS_SERVING) {
                $timestamps['started_at'] = now();
            } elseif ($newStatus === ServiceQueue::STATUS_COMPLETED) {
                $timestamps['completed_at'] = now();
            } elseif ($newStatus === ServiceQueue::STATUS_CANCELLED) {
                $timestamps['cancelled_at'] = now();
            }

            $queue = $this->queueRepository->update(
                $queue,
                array_merge(
                    [
                        'status' => $newStatus,
                        'notes' => $validated['notes'] ?? $queue->notes,
                    ],
                    $timestamps
                )
            );

            /*
             * Recalculate capacity after cancellation.
             */

            if (in_array($newStatus, [ServiceQueue::STATUS_CANCELLED, ServiceQueue::STATUS_COMPLETED], true)) {
                $activeCount = ServiceQueue::query()
                    ->where('service_schedule_id', $schedule->id)
                    ->whereIn('status', [
                        ServiceQueue::STATUS_WAITING,
                        ServiceQueue::STATUS_CALLED,
                        ServiceQueue::STATUS_SERVING,
                    ])
                    ->count();

                $schedule->update([
                    'booked_count' => $activeCount,
                ]);
            }

            $messages = $this->getStatusNotification($newStatus);

            $this->notifyQueueParties(
                $queue,
                $actor,
                $messages['title'],
                $messages['message'],
                $messages['type']
            );

            return $queue->refresh()->load([
                'patient',
                'serviceSchedule.healthcareService.facility',
                'referral',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | CANCEL OWN QUEUE BOOKING
    |--------------------------------------------------------------------------
    |
    | Patients may cancel only their own waiting queue.
    |
    */

    public function cancelOwnBooking(
        User $actor,
        int $queueId
    ): ServiceQueue {
        $patient = $this->getAuthenticatedPatient($actor);

        return DB::transaction(function () use (
            $actor,
            $patient,
            $queueId
        ) {
            $queue = ServiceQueue::query()
                ->with([
                    'patient',
                    'serviceSchedule.healthcareService.facility',
                ])
                ->where('patient_id', $patient->id)
                ->lockForUpdate()
                ->find($queueId);

            if (!$queue) {
                throw (new ModelNotFoundException())
                    ->setModel(ServiceQueue::class, [$queueId]);
            }

            if ($queue->status !== ServiceQueue::STATUS_WAITING) {
                throw ValidationException::withMessages([
                    'status' =>
                        'Antrean hanya dapat dibatalkan sebelum pasien dipanggil.',
                ]);
            }

            /*
             * Lock schedule and update booking counter.
             */

            $schedule = ServiceSchedule::query()
                ->lockForUpdate()
                ->findOrFail($queue->service_schedule_id);

            $queue = $this->queueRepository->update(
                $queue,
                [
                    'status' => ServiceQueue::STATUS_CANCELLED,
                    'cancelled_at' => now(),
                ]
            );

            $activeCount = ServiceQueue::query()
                ->where('service_schedule_id', $schedule->id)
                ->whereIn('status', [
                    ServiceQueue::STATUS_WAITING,
                    ServiceQueue::STATUS_CALLED,
                    ServiceQueue::STATUS_SERVING,
                ])
                ->count();

            $schedule->update([
                'booked_count' => $activeCount,
            ]);

            $this->notifyQueueParties(
                $queue,
                $actor,
                'Antrean Dibatalkan',
                'Booking antrean Anda berhasil dibatalkan.',
                AppNotification::TYPE_WARNING
            );

            return $queue->refresh()->load([
                'patient',
                'serviceSchedule.healthcareService.facility',
                'referral',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | GET QUEUE DETAIL BY BOOKING CODE
    |--------------------------------------------------------------------------
    */

    public function getPatientBooking(
        User $actor,
        string $bookingCode
    ): ServiceQueue {
        $patient = $this->getAuthenticatedPatient($actor);

        $queue = $this->queueRepository->findByBookingCode(
            $bookingCode,
            $patient->id
        );

        if (!$queue) {
            throw (new ModelNotFoundException())
                ->setModel(ServiceQueue::class, [$bookingCode]);
        }

        return $queue;
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATED PATIENT
    |--------------------------------------------------------------------------
    */

    private function getAuthenticatedPatient(User $actor): Patient
    {
        if (!$actor->isPatient()) {
            throw new AuthorizationException(
                'Fitur ini hanya tersedia untuk akun pasien.'
            );
        }

        $patient = $actor->patient;

        if (!$patient || $patient->status !== 'active') {
            throw new AuthorizationException(
                'Akun Anda belum terhubung dengan data pasien aktif.'
            );
        }

        return $patient;
    }

    /*
    |--------------------------------------------------------------------------
    | STAFF FACILITY SCOPE
    |--------------------------------------------------------------------------
    */

    private function getStaffFacilityScope(User $actor): ?int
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
            'Anda tidak memiliki izin untuk mengelola antrean.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | FIND AND AUTHORIZE SCHEDULE
    |--------------------------------------------------------------------------
    */

    private function findAuthorizedSchedule(
        User $actor,
        int $scheduleId
    ): ServiceSchedule {
        $schedule = ServiceSchedule::query()
            ->with([
                'healthcareService.facility',
            ])
            ->find($scheduleId);

        if (!$schedule) {
            throw (new ModelNotFoundException())
                ->setModel(ServiceSchedule::class, [$scheduleId]);
        }

        $this->authorizeScheduleFacility(
            $actor,
            $schedule
        );

        return $schedule;
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHORIZE STAFF FACILITY
    |--------------------------------------------------------------------------
    */

    private function authorizeScheduleFacility(
        User $actor,
        ServiceSchedule $schedule
    ): void {
        if ($actor->isAdmin()) {
            return;
        }

        $facilityId = $schedule->healthcareService?->facility_id;

        if (
            !$actor->isDoctor()
            || $actor->facility_id === null
            || (int) $actor->facility_id !== (int) $facilityId
        ) {
            throw new AuthorizationException(
                'Anda tidak memiliki izin untuk mengakses antrean fasilitas ini.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATE BOOKING CODE
    |--------------------------------------------------------------------------
    */

    private function generateBookingCode(): string
    {
        do {
            $code = 'Q-' . now()->format('Ymd')
                . '-'
                . Str::upper(Str::random(8));
        } while (
            ServiceQueue::query()
                ->where('booking_code', $code)
                ->exists()
        );

        return $code;
    }

    /*
    |--------------------------------------------------------------------------
    | STATUS NOTIFICATION CONTENT
    |--------------------------------------------------------------------------
    */

    private function getStatusNotification(string $status): array
    {
        return match ($status) {
            ServiceQueue::STATUS_CALLED => [
                'title' => 'Antrean Anda Dipanggil',
                'message' => 'Silakan menuju ruang pemeriksaan.',
                'type' => AppNotification::TYPE_INFO,
            ],

            ServiceQueue::STATUS_SERVING => [
                'title' => 'Pemeriksaan Dimulai',
                'message' => 'Pemeriksaan Anda sedang berlangsung.',
                'type' => AppNotification::TYPE_INFO,
            ],

            ServiceQueue::STATUS_COMPLETED => [
                'title' => 'Pemeriksaan Selesai',
                'message' => 'Pemeriksaan Anda telah selesai.',
                'type' => AppNotification::TYPE_SUCCESS,
            ],

            ServiceQueue::STATUS_CANCELLED => [
                'title' => 'Antrean Dibatalkan',
                'message' => 'Antrean Anda telah dibatalkan.',
                'type' => AppNotification::TYPE_WARNING,
            ],

            default => [
                'title' => 'Pembaruan Antrean',
                'message' => 'Status antrean Anda telah diperbarui.',
                'type' => AppNotification::TYPE_INFO,
            ],
        };
    }

    /*
    |--------------------------------------------------------------------------
    | NOTIFY PATIENT AND FACILITY STAFF
    |--------------------------------------------------------------------------
    */

    private function notifyQueueParties(
        ServiceQueue $queue,
        User $actor,
        string $title,
        string $message,
        string $type
    ): void {
        $queue->loadMissing([
            'patient',
            'serviceSchedule.healthcareService',
        ]);

        $patient = $queue->patient;

        $notificationData = [
            'queue_id' => $queue->id,
            'booking_code' => $queue->booking_code,
            'queue_number' => $queue->queue_number,
            'status' => $queue->status,
        ];

        /*
         * Notify linked patient account.
         */

        if ($patient && $patient->user_id !== null) {
            $this->notificationRepository->create([
                'user_id' => $patient->user_id,
                'patient_id' => $patient->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => $notificationData,
                'sent_at' => now(),
            ]);
        }

        /*
         * Notify staff at the service facility.
         */

        $facilityId = $queue->serviceSchedule
            ?->healthcareService
            ?->facility_id;

        if ($facilityId === null) {
            return;
        }

        $recipients = User::query()
            ->where('facility_id', $facilityId)
            ->where('id', '!=', $actor->id)
            ->whereIn('role', [
                User::ROLE_ADMIN,
                User::ROLE_DOCTOR,
            ])
            ->get();

        foreach ($recipients as $recipient) {
            $this->notificationRepository->create([
                'user_id' => $recipient->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => $notificationData,
                'sent_at' => now(),
            ]);
        }
    }
}
