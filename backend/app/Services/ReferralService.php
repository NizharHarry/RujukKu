<?php

namespace App\Services;

use App\Models\AppNotification;
use App\Models\Facility;
use App\Models\HealthcareService;
use App\Models\Patient;
use App\Models\Referral;
use App\Models\ReferralStatusHistory;
use App\Models\User;
use App\Repositories\Contracts\ReferralRepositoryInterface;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;

class ReferralService
{
    public function __construct(
        private ReferralRepositoryInterface $referralRepository
    ) {}

    /*
    |--------------------------------------------------------------------------
    | GET INCOMING REFERRALS
    |--------------------------------------------------------------------------
    */

    public function getIncomingReferrals(
        User $actor,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $facilityId = $this->getFacilityScope($actor);

        return $this->referralRepository->paginateIncoming(
            $facilityId,
            $filters,
            $perPage
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GET OUTGOING REFERRALS
    |--------------------------------------------------------------------------
    */

    public function getOutgoingReferrals(
        User $actor,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $facilityId = $this->getFacilityScope($actor);

        return $this->referralRepository->paginateOutgoing(
            $facilityId,
            $filters,
            $perPage
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GET OWN PATIENT REFERRALS
    |--------------------------------------------------------------------------
    */

    public function getOwnPatientReferrals(
        User $actor,
        array $filters = [],
        int $perPage = 15
    ): LengthAwarePaginator {
        $patient = $this->getActivePatientForActor($actor);

        return $this->referralRepository->paginateForPatient(
            (int) $patient->id,
            $filters,
            $perPage
        );
    }

    public function getOwnPatientReferral(
        User $actor,
        int $referralId
    ): Referral {
        $patient = $this->getActivePatientForActor($actor);

        $referral = $this->referralRepository->findForPatient(
            $referralId,
            (int) $patient->id
        );

        if (!$referral) {
            throw (new ModelNotFoundException())
                ->setModel(Referral::class, [$referralId]);
        }

        return $referral;
    }

    /*
    |--------------------------------------------------------------------------
    | GET REFERRAL DETAIL
    |--------------------------------------------------------------------------
    */

    public function getReferral(
        User $actor,
        int $referralId
    ): Referral {
        $facilityId = $this->getFacilityScope($actor);

        $referral = $this->referralRepository->find(
            $referralId,
            $facilityId
        );

        if (!$referral) {
            throw (new ModelNotFoundException())
                ->setModel(Referral::class, [$referralId]);
        }

        return $referral;
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE OUTGOING REFERRAL
    |--------------------------------------------------------------------------
    */

    public function createReferral(
        User $actor,
        array $input
    ): Referral {
        $facilityScope = $this->getFacilityScope($actor);

        $rules = [
            'patient_id' => [
                'required',
                'integer',
                'exists:patients,id',
            ],

            'destination_facility_id' => [
                'required',
                'integer',
                'exists:facilities,id',
            ],

            'healthcare_service_id' => [
                'nullable',
                'integer',
                'exists:healthcare_services,id',
            ],

            'specialty' => [
                'nullable',
                'string',
                'max:150',
            ],

            'priority' => [
                'required',
                Rule::in([
                    Referral::PRIORITY_NORMAL,
                    Referral::PRIORITY_URGENT,
                    Referral::PRIORITY_EMERGENCY,
                ]),
            ],

            'reason' => [
                'required',
                'string',
                'max:5000',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],
        ];

        /*
         * Admin can select the referring facility.
         * Doctor automatically uses their assigned facility.
         */

        if ($actor->isAdmin()) {
            $rules['referring_facility_id'] = [
                'required',
                'integer',
                'exists:facilities,id',
            ];
        } else {
            $rules['referring_facility_id'] = ['prohibited'];
        }

        $data = Validator::make(
            $input,
            $rules
        )->validate();

        $sourceFacilityId = $actor->isAdmin()
            ? (int) $data['referring_facility_id']
            : $facilityScope;

        $destinationFacilityId = (int) $data['destination_facility_id'];

        /*
         * Source and destination must be different.
         */

        if ($sourceFacilityId === $destinationFacilityId) {
            throw ValidationException::withMessages([
                'destination_facility_id' =>
                    'Fasilitas tujuan tidak boleh sama dengan fasilitas asal.',
            ]);
        }

        return DB::transaction(function () use (
            $actor,
            $data,
            $sourceFacilityId,
            $destinationFacilityId
        ) {
            /*
             * Validate active facilities.
             */

            $sourceFacility = Facility::query()
                ->whereKey($sourceFacilityId)
                ->where('is_active', true)
                ->first();

            if (!$sourceFacility) {
                throw ValidationException::withMessages([
                    'referring_facility_id' =>
                        'Fasilitas asal tidak ditemukan atau tidak aktif.',
                ]);
            }

            $destinationFacility = Facility::query()
                ->whereKey($destinationFacilityId)
                ->where('is_active', true)
                ->first();

            if (!$destinationFacility) {
                throw ValidationException::withMessages([
                    'destination_facility_id' =>
                        'Fasilitas tujuan tidak ditemukan atau tidak aktif.',
                ]);
            }

            /*
             * Validate patient.
             */

            $patient = Patient::query()
                ->whereKey($data['patient_id'])
                ->lockForUpdate()
                ->first();

            if (!$patient || $patient->status !== 'active') {
                throw ValidationException::withMessages([
                    'patient_id' =>
                        'Pasien tidak ditemukan atau tidak aktif.',
                ]);
            }

            if (
                (int) $patient->facility_id !== $sourceFacilityId
            ) {
                throw ValidationException::withMessages([
                    'patient_id' =>
                        'Pasien harus terdaftar pada fasilitas asal rujukan.',
                ]);
            }

            /*
             * Validate destination healthcare service.
             */

            if (!empty($data['healthcare_service_id'])) {
                $service = HealthcareService::query()
                    ->whereKey($data['healthcare_service_id'])
                    ->where(
                        'facility_id',
                        $destinationFacilityId
                    )
                    ->where('status', 'active')
                    ->first();

                if (!$service) {
                    throw ValidationException::withMessages([
                        'healthcare_service_id' =>
                            'Layanan tidak tersedia pada fasilitas tujuan.',
                    ]);
                }
            }

            /*
             * Create referral.
             */

            $referral = $this->referralRepository->create([
                'code' => $this->generateReferralCode(),

                'patient_id' => $patient->id,

                'referring_facility_id' => $sourceFacilityId,

                'destination_facility_id' => $destinationFacilityId,

                'healthcare_service_id' =>
                    $data['healthcare_service_id'] ?? null,

                'created_by' => $actor->id,

                'specialty' => $data['specialty'] ?? null,

                'priority' => $data['priority'],

                'status' => Referral::STATUS_PENDING,

                'reason' => $data['reason'],

                'notes' => $data['notes'] ?? null,
            ]);

            /*
             * Record initial referral history.
             */

            ReferralStatusHistory::create([
                'referral_id' => $referral->id,
                'changed_by' => $actor->id,
                'from_status' => null,
                'to_status' => Referral::STATUS_PENDING,
                'notes' => 'Rujukan berhasil dibuat dan dikirim.',
            ]);

            /*
             * Notify destination facility and patient.
             */

            $this->notifyReferralParties(
                $referral,
                $actor,
                'Rujukan Baru',
                'Terdapat rujukan baru yang perlu ditinjau.',
                AppNotification::TYPE_INFO
            );

            return $referral->load([
                'patient',
                'referringFacility',
                'destinationFacility',
                'healthcareService',
                'documents',
                'statusHistories',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | START REFERRAL REVIEW
    |--------------------------------------------------------------------------
    */

    public function startReview(
        User $actor,
        int $referralId
    ): Referral {
        return $this->transitionStatus(
            $actor,
            $referralId,
            'destination',
            [Referral::STATUS_PENDING],
            Referral::STATUS_UNDER_REVIEW,
            [
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ],
            'Rujukan mulai ditinjau oleh fasilitas tujuan.',
            'Rujukan Sedang Ditinjau',
            'Rujukan Anda sedang dalam proses peninjauan.',
            AppNotification::TYPE_INFO
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ACCEPT REFERRAL
    |--------------------------------------------------------------------------
    */

    public function acceptReferral(
        User $actor,
        int $referralId,
        ?string $notes = null
    ): Referral {
        return $this->transitionStatus(
            $actor,
            $referralId,
            'destination',
            [Referral::STATUS_UNDER_REVIEW],
            Referral::STATUS_ACCEPTED,
            [
                'accepted_at' => now(),
                'review_notes' => $notes,
            ],
            $notes ?? 'Rujukan diterima oleh fasilitas tujuan.',
            'Rujukan Diterima',
            'Rujukan Anda telah diterima oleh fasilitas tujuan.',
            AppNotification::TYPE_SUCCESS
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REJECT REFERRAL
    |--------------------------------------------------------------------------
    */

    public function rejectReferral(
        User $actor,
        int $referralId,
        string $reason
    ): Referral {
        $validated = Validator::make(
            ['reason' => $reason],
            [
                'reason' => [
                    'required',
                    'string',
                    'min:5',
                    'max:2000',
                ],
            ]
        )->validate();

        return $this->transitionStatus(
            $actor,
            $referralId,
            'destination',
            [Referral::STATUS_UNDER_REVIEW],
            Referral::STATUS_REJECTED,
            [
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'review_notes' => $validated['reason'],
            ],
            $validated['reason'],
            'Rujukan Ditolak',
            'Rujukan Anda ditolak. Silakan periksa alasan penolakan.',
            AppNotification::TYPE_WARNING
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SCHEDULE REFERRAL
    |--------------------------------------------------------------------------
    */

    public function scheduleReferral(
        User $actor,
        int $referralId,
        string $scheduledAt
    ): Referral {
        $validated = Validator::make(
            ['scheduled_at' => $scheduledAt],
            [
                'scheduled_at' => [
                    'required',
                    'date',
                    'after_or_equal:now',
                ],
            ]
        )->validate();

        $scheduledAtUtc = Carbon::parse(
        $validated['scheduled_at']
        )->utc()->format('Y-m-d H:i:s');

        return $this->transitionStatus(
            $actor,
            $referralId,
            'destination',
            [Referral::STATUS_ACCEPTED],
            Referral::STATUS_SCHEDULED,
            [
                'scheduled_at' => $scheduledAtUtc,
            ],
            'Jadwal pemeriksaan telah ditentukan.',
            'Jadwal Pemeriksaan Tersedia',
            'Jadwal pemeriksaan rujukan Anda telah ditentukan.',
            AppNotification::TYPE_SUCCESS
        );
    }

    /*
    |--------------------------------------------------------------------------
    | COMPLETE REFERRAL
    |--------------------------------------------------------------------------
    */

    public function completeReferral(
        User $actor,
        int $referralId,
        ?string $notes = null
    ): Referral {
        return $this->transitionStatus(
            $actor,
            $referralId,
            'destination',
            [Referral::STATUS_SCHEDULED],
            Referral::STATUS_COMPLETED,
            [
                'completed_at' => now(),
            ],
            $notes ?? 'Proses pemeriksaan rujukan telah selesai.',
            'Rujukan Selesai',
            'Proses rujukan Anda telah selesai.',
            AppNotification::TYPE_SUCCESS
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CANCEL REFERRAL
    |--------------------------------------------------------------------------
    */

    public function cancelReferral(
        User $actor,
        int $referralId,
        ?string $reason = null
    ): Referral {
        return $this->transitionStatus(
            $actor,
            $referralId,
            'source',
            [
                Referral::STATUS_PENDING,
                Referral::STATUS_ACCEPTED,
            ],
            Referral::STATUS_CANCELLED,
            [],
            $reason ?? 'Rujukan dibatalkan oleh fasilitas asal.',
            'Rujukan Dibatalkan',
            'Rujukan Anda telah dibatalkan oleh fasilitas asal.',
            AppNotification::TYPE_WARNING
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GENERIC STATUS TRANSITION
    |--------------------------------------------------------------------------
    |
    | All status changes are performed inside a transaction.
    | The referral row is locked to prevent concurrent updates.
    |
    */

    private function transitionStatus(
        User $actor,
        int $referralId,
        string $requiredSide,
        array $allowedStatuses,
        string $newStatus,
        array $extraAttributes,
        string $historyNotes,
        string $notificationTitle,
        string $notificationMessage,
        string $notificationType
    ): Referral {
        $this->getFacilityScope($actor);

        return DB::transaction(function () use (
            $actor,
            $referralId,
            $requiredSide,
            $allowedStatuses,
            $newStatus,
            $extraAttributes,
            $historyNotes,
            $notificationTitle,
            $notificationMessage,
            $notificationType
        ) {
            $referral = Referral::query()
                ->whereKey($referralId)
                ->lockForUpdate()
                ->first();

            if (!$referral) {
                throw (new ModelNotFoundException())
                    ->setModel(Referral::class, [$referralId]);
            }

            /*
             * Verify facility authorization.
             */

            if ($requiredSide === 'destination') {
                $this->authorizeDestinationAction(
                    $actor,
                    $referral
                );
            } elseif ($requiredSide === 'source') {
                $this->authorizeSourceAction(
                    $actor,
                    $referral
                );
            }

            /*
             * Validate status transition.
             */

            if (!in_array($referral->status, $allowedStatuses, true)) {
                throw ValidationException::withMessages([
                    'status' =>
                        "Rujukan tidak dapat diubah dari status {$referral->status} menjadi {$newStatus}.",
                ]);
            }

            $oldStatus = $referral->status;

            /*
             * Update referral.
             */

            $referral->update(array_merge(
                $extraAttributes,
                [
                    'status' => $newStatus,
                ]
            ));

            /*
             * Save status history.
             */

            ReferralStatusHistory::create([
                'referral_id' => $referral->id,
                'changed_by' => $actor->id,
                'from_status' => $oldStatus,
                'to_status' => $newStatus,
                'notes' => $historyNotes,
            ]);

            /*
             * Notify involved parties.
             */

            $this->notifyReferralParties(
                $referral,
                $actor,
                $notificationTitle,
                $notificationMessage,
                $notificationType
            );

            return $referral->refresh()->load([
                'patient',
                'referringFacility',
                'destinationFacility',
                'healthcareService',
                'documents',
                'statusHistories',
            ]);
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIVE PATIENT FOR SELF-SERVICE REQUESTS
    |--------------------------------------------------------------------------
    */

    private function getActivePatientForActor(User $actor): Patient
    {
        if (!$actor->isPatient()) {
            throw new AuthorizationException(
                'Fitur ini hanya dapat diakses oleh akun pasien.'
            );
        }

        $patient = Patient::query()
            ->where('user_id', $actor->id)
            ->where('status', 'active')
            ->first();

        if (!$patient) {
            throw new AuthorizationException(
                'Profil pasien aktif tidak ditemukan atau belum terhubung.'
            );
        }

        return $patient;
    }

    /*
    |--------------------------------------------------------------------------
    | FACILITY SCOPE
    |--------------------------------------------------------------------------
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
            'Anda tidak memiliki akses ke pengelolaan rujukan.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHORIZE DESTINATION ACTION
    |--------------------------------------------------------------------------
    */

    private function authorizeDestinationAction(
        User $actor,
        Referral $referral
    ): void {
        if ($actor->isAdmin()) {
            return;
        }

        if (
            !$actor->isDoctor()
            || (int) $actor->facility_id !==
                (int) $referral->destination_facility_id
        ) {
            throw new AuthorizationException(
                'Anda tidak memiliki izin untuk memproses rujukan ini.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHORIZE SOURCE ACTION
    |--------------------------------------------------------------------------
    */

    private function authorizeSourceAction(
        User $actor,
        Referral $referral
    ): void {
        if ($actor->isAdmin()) {
            return;
        }

        if (
            !$actor->isDoctor()
            || (int) $actor->facility_id !==
                (int) $referral->referring_facility_id
        ) {
            throw new AuthorizationException(
                'Anda tidak memiliki izin untuk membatalkan rujukan ini.'
            );
        }
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATE REFERRAL CODE
    |--------------------------------------------------------------------------
    */

    private function generateReferralCode(): string
    {
        do {
            $code = 'RJK-'
                . now()->format('Ymd')
                . '-'
                . Str::upper(Str::random(8));
        } while (
            Referral::query()->where('code', $code)->exists()
        );

        return $code;
    }

    /*
    |--------------------------------------------------------------------------
    | NOTIFY REFERRAL PARTIES
    |--------------------------------------------------------------------------
    */

    private function notifyReferralParties(
        Referral $referral,
        User $actor,
        string $title,
        string $message,
        string $type
    ): void {
        /*
         * Notify linked patient account.
         */

        $patient = $referral->patient;

        if ($patient && $patient->user_id !== null) {
            AppNotification::create([
                'user_id' => $patient->user_id,
                'patient_id' => $patient->id,
                'referral_id' => $referral->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => [
                    'referral_id' => $referral->id,
                    'referral_code' => $referral->code,
                    'status' => $referral->status,
                ],
                'sent_at' => now(),
            ]);
        }

        /*
         * Notify staff assigned to the source and destination
         * facilities, plus global administrators (no facility),
         * who monitor and process referrals from the dashboard.
         */

        $facilityIds = array_unique([
            (int) $referral->referring_facility_id,
            (int) $referral->destination_facility_id,
        ]);

        $recipients = User::query()
            ->where('id', '!=', $actor->id)
            ->where(function ($query) use ($facilityIds) {
                $query
                    ->where(function ($staff) use ($facilityIds) {
                        $staff->whereIn('facility_id', $facilityIds)
                            ->whereIn('role', [
                                User::ROLE_ADMIN,
                                User::ROLE_DOCTOR,
                            ]);
                    })
                    ->orWhere(function ($admin) {
                        $admin->whereNull('facility_id')
                            ->where('role', User::ROLE_ADMIN);
                    });
            })
            ->get();

        foreach ($recipients as $recipient) {
            AppNotification::create([
                'user_id' => $recipient->id,
                'referral_id' => $referral->id,
                'type' => $type,
                'title' => $title,
                'message' => $message,
                'data' => [
                    'referral_id' => $referral->id,
                    'referral_code' => $referral->code,
                    'status' => $referral->status,
                ],
                'sent_at' => now(),
            ]);
        }
    }
}
