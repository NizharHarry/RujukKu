<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private AuthService $authService
    ) {}

    /*
    |--------------------------------------------------------------------------
    | LOGIN
    |--------------------------------------------------------------------------
    */

    public function login(Request $request): JsonResponse
    {
        $result = $this->authService->login(
            $request->only([
                'email',
                'password',
            ])
        );

        return response()->json([
            'success' => true,
            'message' => 'Login berhasil.',

            'data' => [
                'user' => $this->userPayload(
                    $result['user']
                ),

                'token' => $result['token'],
                'token_type' => $result['token_type'],
                'expires_in_days' => $result['expires_in_days'],
            ],
        ], 200);
    }

    /*
    |--------------------------------------------------------------------------
    | LOGOUT
    |--------------------------------------------------------------------------
    */

    public function logout(Request $request): JsonResponse
    {
        $actor = $this->authenticatedUser($request);

        $this->authService->logout($actor);

        return response()->json([
            'success' => true,
            'message' => 'Logout berhasil.',
            'data' => null,
        ], 200);
    }

    /*
    |--------------------------------------------------------------------------
    | CURRENT AUTHENTICATED USER
    |--------------------------------------------------------------------------
    */

    public function me(Request $request): JsonResponse
    {
        $actor = $this->authenticatedUser($request);

        $actor->load([
            'facility',
            'patient',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Profil berhasil diambil.',

            'data' => [
                'user' => $this->userPayload($actor),
            ],
        ], 200);
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIVATE PATIENT ACCOUNT
    |--------------------------------------------------------------------------
    */

    public function activatePatient(
        Request $request
    ): JsonResponse {
        $result = $this->authService->activatePatientAccount(
            $request->only([
                'activation_code',
                'email',
                'password',
                'password_confirmation',
            ])
        );

        return response()->json([
            'success' => true,
            'message' => $result['message'],

            'data' => [
                'user' => $this->userPayload(
                    $result['user']
                ),

                'token' => $result['token'],
                'token_type' => $result['token_type'],
                'expires_in_days' => $result['expires_in_days'],
            ],
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | ISSUE PATIENT ACTIVATION CODE
    |--------------------------------------------------------------------------
    */

    public function issuePatientActivation(
        Request $request,
        int $patientId
    ): JsonResponse {
        $result = $this->authService->issuePatientActivation(
            $this->authenticatedUser($request),
            $patientId
        );

        return response()->json([
            'success' => true,
            'message' => 'Kode aktivasi berhasil dibuat.',
            'data' => $result,
        ], 201);
    }

    /*
    |--------------------------------------------------------------------------
    | SAFE USER RESPONSE
    |--------------------------------------------------------------------------
    |
    | Mengirim informasi pengguna dan profil pasien
    | yang dibutuhkan aplikasi Flutter.
    |
    | Informasi NIK, password, dan token tidak
    | dimasukkan ke dalam payload profil.
    |
    */

    /**
     * Pastikan principal dari request adalah model User aplikasi.
     * Request::user() secara tipe umum dapat mengembalikan null atau
     * Authenticatable, sedangkan AuthService membutuhkan App\Models\User.
     */
    private function authenticatedUser(Request $request): User
    {
        $actor = $request->user();

        if (!$actor instanceof User) {
            throw new AuthenticationException('Unauthenticated.');
        }

        return $actor;
    }

    private function userPayload(User $user): array
    {
        $user->loadMissing([
            'facility',
            'patient',
        ]);

        $facility = $user->facility;
        $patient = $user->patient;

        return [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,

            // Informasi fasilitas kesehatan.
            'facility' => $facility ? [
                'id' => $facility->id,
                'code' => $facility->code,
                'name' => $facility->name,
                'type' => $facility->type,
            ] : null,

            // Informasi profil pasien.
            'patient' => $patient ? [
                'id' => $patient->id,

                'medical_record_no' =>
                    $patient->medical_record_no,

                'name' => $patient->name,

                'date_of_birth' =>
                    $patient->date_of_birth?->toDateString(),

                'gender' => $patient->gender,

                'phone' => $patient->phone,

                'address' => $patient->address,

                'blood_type' => $patient->blood_type,

                'insurance_number' =>
                    $patient->insurance_number,

                'status' => $patient->status,
            ] : null,
        ];
    }
}
