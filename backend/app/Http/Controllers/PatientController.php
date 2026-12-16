<?php

namespace App\Http\Controllers;

use App\Models\Patient;
use App\Models\User;
use App\Services\PatientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class PatientController extends Controller
{
    public function __construct(
        private PatientService $patientService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | INDEX - PATIENT LIST
    |--------------------------------------------------------------------------
    */

    public function index(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'per_page' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
        ]);

        $filters = $request->only([
            'search',
            'status',
            'gender',
        ]);

        $patients = $this->patientService->getPatients(
            $this->actor($request),
            $filters,
            (int) ($validated['per_page'] ?? 15)
        );

        $patients->through(
            fn (Patient $patient) => $this->patientPayload($patient)
        );

        return response()->json([
            'success' => true,
            'message' => 'Daftar pasien berhasil diambil.',
            'data' => $patients,
        ], 200);
    }

    /*
    |--------------------------------------------------------------------------
    | STORE - CREATE PATIENT
    |--------------------------------------------------------------------------
    */

    public function store(Request $request): JsonResponse
    {
        $patient = $this->patientService->createPatient(
            $this->actor($request),
            $request->all()
        );

        return response()->json([
            'success' => true,
            'message' => 'Data pasien berhasil ditambahkan.',
            'data' => $this->patientPayload($patient),
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW - PATIENT DETAIL
    |--------------------------------------------------------------------------
    */

    public function show(
        Request $request,
        int $patient
    ): JsonResponse {
        $patientData = $this->patientService->getPatient(
            $this->actor($request),
            $patient
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail pasien berhasil diambil.',
            'data' => $this->patientPayload($patientData) + [
                'last_activation' => $this->lastActivationPayload($patientData),
            ],
        ], 200);
    }

    /**
     * Status kode aktivasi terakhir (tanpa kode/hash) untuk dashboard staf.
     */
    private function lastActivationPayload(Patient $patient): ?array
    {
        $activation = DB::table('patient_account_activations')
            ->where('patient_id', $patient->id)
            ->latest('id')
            ->first();

        if (! $activation) {
            return null;
        }

        $status = match (true) {
            $activation->used_at !== null => 'used',
            $activation->revoked_at !== null => 'revoked',
            now()->greaterThan($activation->expires_at) => 'expired',
            default => 'active',
        };

        return [
            'status' => $status,
            'created_at' => \Illuminate\Support\Carbon::parse($activation->created_at)->toIso8601String(),
            'expires_at' => \Illuminate\Support\Carbon::parse($activation->expires_at)->toIso8601String(),
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE - UPDATE PATIENT
    |--------------------------------------------------------------------------
    */

    public function update(
        Request $request,
        int $patient
    ): JsonResponse {
        $patientData = $this->patientService->updatePatient(
            $this->actor($request),
            $patient,
            $request->all()
        );

        return response()->json([
            'success' => true,
            'message' => 'Data pasien berhasil diperbarui.',
            'data' => $this->patientPayload($patientData),
        ], 200);
    }

        /*
    |--------------------------------------------------------------------------
    | UPDATE OWN PATIENT PROFILE
    |--------------------------------------------------------------------------
    */

    public function updateOwnProfile(
        Request $request
    ): JsonResponse {
        $patientData = $this->patientService->updateOwnProfile(
            $this->actor($request),
            $request->all()
        );

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diperbarui.',
            'data' => $this->patientPayload($patientData),
        ], 200);
    }

    /*
    |--------------------------------------------------------------------------
    | DESTROY - DEACTIVATE PATIENT
    |--------------------------------------------------------------------------
    |
    | Data pasien tidak dihapus permanen.
    | Status diubah menjadi inactive agar riwayat kesehatan
    | dan rujukan sebelumnya tetap dipertahankan.
    |
    */

    public function destroy(
        Request $request,
        int $patient
    ): JsonResponse {
        $patientData = $this->patientService->deactivatePatient(
            $this->actor($request),
            $patient
        );

        return response()->json([
            'success' => true,
            'message' => 'Pasien berhasil dinonaktifkan.',
            'data' => $this->patientPayload($patientData),
        ], 200);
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
    | SAFE PATIENT RESPONSE
    |--------------------------------------------------------------------------
    |
    | Storage paths and internal account identifiers
    | are intentionally excluded from the response.
    |
    */

    private function patientPayload(Patient $patient): array
    {
        $patient->loadMissing('facility');

        $payload = [
            'id' => $patient->id,
            'medical_record_no' => $patient->medical_record_no,
            'nik' => $patient->nik,
            'name' => $patient->name,
            'date_of_birth' => $patient->date_of_birth,
            'gender' => $patient->gender,
            'phone' => $patient->phone,
            'address' => $patient->address,
            'blood_type' => $patient->blood_type,
            'insurance_number' => $patient->insurance_number,
            'status' => $patient->status,

            // Sudah mengaktifkan akun aplikasi mobile RujukKu?
            'has_app_account' => $patient->user_id !== null,

            'facility' => $patient->facility ? [
                'id' => $patient->facility->id,
                'code' => $patient->facility->code,
                'name' => $patient->facility->name,
                'type' => $patient->facility->type,
            ] : null,

            'created_at' => $patient->created_at,
            'updated_at' => $patient->updated_at,
        ];

        /*
         * Include sanitized documents only when the relation
         * has already been loaded by the Service/Repository.
         */

        if ($patient->relationLoaded('documents')) {
            $payload['documents'] = $patient->documents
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
                ->all();
        }

        return $payload;
    }
}
