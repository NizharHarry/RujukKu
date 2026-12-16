<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Patient;
use App\Models\Referral;
use App\Models\User;
use App\Repositories\Contracts\PatientRepositoryInterface;
use App\Services\DocumentService;
use App\Services\PatientService;
use App\Services\ReferralService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ReferralController extends Controller
{
    public function __construct(
        private ReferralService $referralService,
        private DocumentService $documentService,
        private PatientService $patientService,
        private PatientRepositoryInterface $patientRepository
    ) {}

    /*
    |--------------------------------------------------------------------------
    | INCOMING REFERRALS
    |--------------------------------------------------------------------------
    */

    public function incoming(Request $request): JsonResponse
    {
        $filters = $this->validateFilters($request);

        $referrals = $this->referralService->getIncomingReferrals(
            $this->actor($request),
            $filters,
            (int) $request->input('per_page', 15)
        );

        $referrals->through(
            fn (Referral $referral) =>
                $this->referralPayload($referral)
        );

        return response()->json([
            'success' => true,
            'message' => 'Daftar rujukan masuk berhasil diambil.',
            'data' => $referrals,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | OUTGOING REFERRALS
    |--------------------------------------------------------------------------
    */

    public function outgoing(Request $request): JsonResponse
    {
        $filters = $this->validateFilters($request);

        $referrals = $this->referralService->getOutgoingReferrals(
            $this->actor($request),
            $filters,
            (int) $request->input('per_page', 15)
        );

        $referrals->through(
            fn (Referral $referral) =>
                $this->referralPayload($referral)
        );

        return response()->json([
            'success' => true,
            'message' => 'Daftar rujukan keluar berhasil diambil.',
            'data' => $referrals,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | PATIENT - OWN REFERRAL LIST
    |--------------------------------------------------------------------------
    */

    public function patientIndex(Request $request): JsonResponse
    {
        $filters = $this->validateFilters($request);

        $referrals = $this->referralService->getOwnPatientReferrals(
            $this->actor($request),
            $filters,
            (int) $request->input('per_page', 15)
        );

        $referrals->through(
            fn (Referral $referral) =>
                $this->referralPayload($referral)
        );

        return response()->json([
            'success' => true,
            'message' => 'Daftar rujukan pasien berhasil diambil.',
            'data' => $referrals,
        ]);
    }

    public function patientShow(
        Request $request,
        int $referral
    ): JsonResponse {
        $referralData = $this->referralService->getOwnPatientReferral(
            $this->actor($request),
            $referral
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail rujukan pasien berhasil diambil.',
            'data' => $this->referralPayload($referralData),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE OUTGOING REFERRAL
    |--------------------------------------------------------------------------
    |
    | Accepts the existing outgoing form field names:
    | patient_name
    | patient_nik
    | destination
    | specialty
    | priority
    | referral_letter
    | examination_results[]
    | supporting_documents[]
    |
    */

    public function store(Request $request): JsonResponse
    {
        $actor = $this->actor($request);

        /*
         * Validate existing form fields and uploaded files.
         */

        $validated = $request->validate([
            'patient_name' => [
                'required',
                'string',
                'max:255',
            ],

            'patient_nik' => [
                'required',
                'string',
                'digits:16',
            ],

            'destination' => [
                'required',
                'string',
                'max:255',
            ],

            'specialty' => [
                'required',
                'string',
                'max:150',
            ],

            'priority' => [
                'required',
                Rule::in([
                    'Normal',
                    'Urgent',
                    'Emergency',
                    'normal',
                    'urgent',
                    'emergency',
                ]),
            ],

            'reason' => [
                'required',
                'string',
                'min:5',
                'max:5000',
            ],

            'notes' => [
                'nullable',
                'string',
                'max:5000',
            ],

            'referring_facility_id' => [
                'sometimes',
                'nullable',
                'integer',
                'exists:facilities,id',
            ],

            'referral_letter' => [
                'required',
                'file',
                'mimes:pdf,doc,docx',
                'max:10240',
            ],

            'examination_results' => [
                'sometimes',
                'array',
            ],

            'examination_results.*' => [
                'file',
                'mimes:pdf,doc,docx',
                'max:10240',
            ],

            'supporting_documents' => [
                'sometimes',
                'array',
                'max:3',
            ],

            'supporting_documents.*' => [
                'file',
                'mimes:pdf,doc,docx',
                'max:10240',
            ],
        ]);

        /*
         * Resolve destination facility.
         *
         * Supports both facility ID and facility name.
         * The existing Blade form currently submits names.
         */

        $destinationValue = trim($validated['destination']);

        $destinationQuery = Facility::query()
            ->where('is_active', true);

        if (ctype_digit($destinationValue)) {
            $destinationQuery->whereKey(
                (int) $destinationValue
            );
        } else {
            $destinationQuery->where(
                'name',
                $destinationValue
            );
        }

        $destination = $destinationQuery->first();

        if (!$destination) {
            throw ValidationException::withMessages([
                'destination' =>
                    'Fasilitas tujuan tidak ditemukan atau tidak aktif. Periksa kembali pilihan fasilitas.',
            ]);
        }

        /*
         * Resolve source facility.
         */

        if ($actor->isDoctor()) {
            if ($actor->facility_id === null) {
                throw ValidationException::withMessages([
                    'referring_facility_id' =>
                        'Akun Dokter belum terhubung dengan fasilitas kesehatan.',
                ]);
            }

            $sourceFacilityId = (int) $actor->facility_id;
        } elseif ($actor->isAdmin()) {
            $sourceFacilityId = (int) (
                $validated['referring_facility_id']
                ?? $actor->facility_id
                ?? 0
            );

            if ($sourceFacilityId <= 0) {
                throw ValidationException::withMessages([
                    'referring_facility_id' =>
                        'Pilih fasilitas asal rujukan untuk akun Admin.',
                ]);
            }
        } else {
            abort(403, 'Akun tidak memiliki akses membuat rujukan.');
        }

        if ($sourceFacilityId === (int) $destination->id) {
            throw ValidationException::withMessages([
                'destination' =>
                    'Fasilitas tujuan tidak boleh sama dengan fasilitas asal.',
            ]);
        }

        /*
         * Find an existing patient by NIK.
         *
         * If the patient does not exist, create a patient record
         * using the name and NIK supplied by the referral form.
         */

        $patient = $this->patientRepository->findByNik(
            $validated['patient_nik']
        );

        if ($patient) {
            if (
                mb_strtolower(trim($patient->name))
                !== mb_strtolower(trim($validated['patient_name']))
            ) {
                throw ValidationException::withMessages([
                    'patient_name' =>
                        'Nama pasien tidak sesuai dengan NIK yang terdaftar.',
                ]);
            }

            if ($patient->status !== 'active') {
                throw ValidationException::withMessages([
                    'patient_nik' =>
                        'Data pasien tidak aktif.',
                ]);
            }
        }

        $referralLetter = $request->file('referral_letter');

        $examinationResults = $request->file(
            'examination_results',
            []
        ) ?? [];

        $supportingDocuments = $request->file(
            'supporting_documents',
            []
        ) ?? [];

        /*
         * Create patient, referral, and documents in one
         * outer database transaction.
         */

        $referral = DB::transaction(function () use (
            $actor,
            $validated,
            $patient,
            $sourceFacilityId,
            $destination,
            $referralLetter,
            $examinationResults,
            $supportingDocuments
        ) {
            /*
             * Create patient if this NIK is not registered yet.
             */

            if (!$patient) {
                $patientData = [
                    'nik' => $validated['patient_nik'],
                    'name' => trim($validated['patient_name']),
                ];

                if ($actor->isAdmin()) {
                    $patientData['facility_id'] = $sourceFacilityId;
                }

                $patient = $this->patientService->createPatient(
                    $actor,
                    $patientData
                );
            }

            /*
             * Prepare referral input.
             */

            $referralData = [
                'patient_id' => $patient->id,

                'destination_facility_id' => $destination->id,

                'specialty' => $validated['specialty'],

                'priority' => strtolower(
                    $validated['priority']
                ),

                'reason' => trim($validated['reason']),

                'notes' => $validated['notes'] ?? null,
            ];

            /*
             * Admin must explicitly provide or already have
             * an assigned source facility.
             *
             * Doctor source facility comes from the account.
             */

            if ($actor->isAdmin()) {
                $referralData['referring_facility_id'] =
                    $sourceFacilityId;
            }

            /*
             * Create referral.
             */

            $createdReferral = $this->referralService
                ->createReferral(
                    $actor,
                    $referralData
                );

            /*
             * Upload referral documents.
             */

            $this->documentService->uploadReferralDocuments(
                $actor,
                $createdReferral->id,
                $referralLetter,
                $examinationResults,
                $supportingDocuments
            );

            return $createdReferral;
        });

        $referral = $this->referralService->getReferral(
            $actor,
            $referral->id
        );

        return response()->json([
            'success' => true,
            'message' => 'Rujukan berhasil dibuat dan dokumen berhasil diunggah.',
            'data' => $this->referralPayload($referral),
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | REFERRAL DETAIL
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        int $referral
    ): JsonResponse {
        $referralData = $this->referralService->getReferral(
            $this->actor($request),
            $referral
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail rujukan berhasil diambil.',
            'data' => $this->referralPayload($referralData),
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | START REVIEW
    |--------------------------------------------------------------------------
    */

    public function startReview(
        Request $request,
        int $referral
    ): JsonResponse {
        $result = $this->referralService->startReview(
            $this->actor($request),
            $referral
        );

        return $this->successResponse(
            'Rujukan berhasil masuk proses peninjauan.',
            $result
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ACCEPT REFERRAL
    |--------------------------------------------------------------------------
    */

    public function accept(
        Request $request,
        int $referral
    ): JsonResponse {
        $validated = $request->validate([
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $result = $this->referralService->acceptReferral(
            $this->actor($request),
            $referral,
            $validated['notes'] ?? null
        );

        return $this->successResponse(
            'Rujukan berhasil diterima.',
            $result
        );
    }

    /*
    |--------------------------------------------------------------------------
    | REJECT REFERRAL
    |--------------------------------------------------------------------------
    */

    public function reject(
        Request $request,
        int $referral
    ): JsonResponse {
        $validated = $request->validate([
            'reason' => [
                'required',
                'string',
                'min:5',
                'max:2000',
            ],
        ]);

        $result = $this->referralService->rejectReferral(
            $this->actor($request),
            $referral,
            $validated['reason']
        );

        return $this->successResponse(
            'Rujukan berhasil ditolak.',
            $result
        );
    }

    /*
    |--------------------------------------------------------------------------
    | SCHEDULE REFERRAL
    |--------------------------------------------------------------------------
    */

    public function schedule(
        Request $request,
        int $referral
    ): JsonResponse {
        $validated = $request->validate([
            'scheduled_at' => [
                'required',
                'date',
                'after_or_equal:now',
            ],
        ]);

        $result = $this->referralService->scheduleReferral(
            $this->actor($request),
            $referral,
            $validated['scheduled_at']
        );

        return $this->successResponse(
            'Jadwal pemeriksaan berhasil ditentukan.',
            $result
        );
    }

    /*
    |--------------------------------------------------------------------------
    | COMPLETE REFERRAL
    |--------------------------------------------------------------------------
    */

    public function complete(
        Request $request,
        int $referral
    ): JsonResponse {
        $validated = $request->validate([
            'notes' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $result = $this->referralService->completeReferral(
            $this->actor($request),
            $referral,
            $validated['notes'] ?? null
        );

        return $this->successResponse(
            'Rujukan berhasil diselesaikan.',
            $result
        );
    }

    /*
    |--------------------------------------------------------------------------
    | CANCEL REFERRAL
    |--------------------------------------------------------------------------
    */

    public function cancel(
        Request $request,
        int $referral
    ): JsonResponse {
        $validated = $request->validate([
            'reason' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ]);

        $result = $this->referralService->cancelReferral(
            $this->actor($request),
            $referral,
            $validated['reason'] ?? null
        );

        return $this->successResponse(
            'Rujukan berhasil dibatalkan.',
            $result
        );
    }

    /*
    |--------------------------------------------------------------------------
    | VALIDATE LIST FILTERS
    |--------------------------------------------------------------------------
    */

    private function validateFilters(Request $request): array
    {
        return $request->validate([
            'search' => [
                'nullable',
                'string',
                'max:255',
            ],

            'status' => [
                'nullable',
                Rule::in([
                    Referral::STATUS_PENDING,
                    Referral::STATUS_UNDER_REVIEW,
                    Referral::STATUS_ACCEPTED,
                    Referral::STATUS_REJECTED,
                    Referral::STATUS_SCHEDULED,
                    Referral::STATUS_COMPLETED,
                    Referral::STATUS_CANCELLED,
                ]),
            ],

            'priority' => [
                'nullable',
                Rule::in([
                    Referral::PRIORITY_NORMAL,
                    Referral::PRIORITY_URGENT,
                    Referral::PRIORITY_EMERGENCY,
                ]),
            ],

            'date_from' => [
                'nullable',
                'date',
            ],

            'date_to' => [
                'nullable',
                'date',
                'after_or_equal:date_from',
            ],

            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHENTICATED ACTOR
    |--------------------------------------------------------------------------
    */

    private function actor(Request $request): User
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User,
            401,
            'Silakan login terlebih dahulu.'
        );

        return $user;
    }

    /*
    |--------------------------------------------------------------------------
    | SUCCESS RESPONSE
    |--------------------------------------------------------------------------
    */

    private function successResponse(
        string $message,
        Referral $referral
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $this->referralPayload($referral),
        ], 200);
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE REFERRAL RESPONSE
    |--------------------------------------------------------------------------
    |
    | Storage paths are never returned to the client.
    | Documents must be downloaded through authorized endpoints.
    |
    */

    private function referralPayload(Referral $referral): array
    {
        $referral->loadMissing([
            'patient',
            'referringFacility',
            'destinationFacility',
            'healthcareService',
            'createdBy',
            'reviewedBy',
            'documents',
            'statusHistories.changedBy',
        ]);

        return [
            'id' => $referral->id,

            'code' => $referral->code,

            'status' => $referral->status,

            'priority' => $referral->priority,

            'specialty' => $referral->specialty,

            'reason' => $referral->reason,

            'notes' => $referral->notes,

            'review_notes' => $referral->review_notes,

            'patient' => $referral->patient ? [
                'id' => $referral->patient->id,
                'medical_record_no' =>
                    $referral->patient->medical_record_no,
                'nik' => $referral->patient->nik,
                'name' => $referral->patient->name,
                'phone' => $referral->patient->phone,
            ] : null,

            'referring_facility' =>
                $this->facilityPayload(
                    $referral->referringFacility
                ),

            'destination_facility' =>
                $this->facilityPayload(
                    $referral->destinationFacility
                ),

            'healthcare_service' =>
                $referral->healthcareService ? [
                    'id' => $referral->healthcareService->id,
                    'name' => $referral->healthcareService->name,
                    'specialty' =>
                        $referral->healthcareService->specialty,
                ] : null,

            'created_by' => $referral->createdBy?->name,

            'reviewed_by' => $referral->reviewedBy?->name,

            'reviewed_at' => $referral->reviewed_at,

            'accepted_at' => $referral->accepted_at,

            'scheduled_at' => $referral->scheduled_at,

            'completed_at' => $referral->completed_at,

            'documents' => $referral->documents
                ->map(fn ($document) => [
                    'id' => $document->id,
                    'category' => $document->category,
                    'original_name' => $document->original_name,
                    'mime_type' => $document->mime_type,
                    'file_size' => $document->file_size,
                    'verification_status' =>
                        $document->verification_status,
                    'verified_at' => $document->verified_at,
                    'verification_notes' =>
                        $document->verification_notes,
                ])
                ->values()
                ->all(),

            'status_histories' => $referral->statusHistories
                ->map(fn ($history) => [
                    'id' => $history->id,
                    'from_status' => $history->from_status,
                    'to_status' => $history->to_status,
                    'notes' => $history->notes,
                    'changed_by' => $history->changedBy?->name,
                    'created_at' => $history->created_at,
                ])
                ->values()
                ->all(),

            'created_at' => $referral->created_at,

            'updated_at' => $referral->updated_at,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE FACILITY RESPONSE
    |--------------------------------------------------------------------------
    */

    private function facilityPayload(?Facility $facility): ?array
    {
        if (!$facility) {
            return null;
        }

        return [
            'id' => $facility->id,
            'code' => $facility->code,
            'name' => $facility->name,
            'type' => $facility->type,
            'address' => $facility->address,
        ];
    }
}
