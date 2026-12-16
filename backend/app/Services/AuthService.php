<?php

namespace App\Services;

use App\Models\Patient;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Carbon;

class AuthService
{
    /*
    |--------------------------------------------------------------------------
    | TOKEN CONFIGURATION
    |--------------------------------------------------------------------------
    */

    private const STAFF_TOKEN_NAME = 'rujukku-dashboard';

    private const PATIENT_TOKEN_NAME = 'rujukku-mobile';

    private const TOKEN_EXPIRATION_DAYS = 30;

    private const ACTIVATION_EXPIRATION_MINUTES = 1440; // 24 jam

    /*
    |--------------------------------------------------------------------------
    | LOGIN
    |--------------------------------------------------------------------------
    */

    public function login(array $credentials): array
    {
        $validated = Validator::make(
            $credentials,
            [
                'email' => [
                    'required',
                    'email',
                    'max:255',
                ],
                'password' => [
                    'required',
                    'string',
                    'max:255',
                ],
            ]
        )->validate();

        $email = mb_strtolower(trim($validated['email']));

        $user = User::query()
            ->where('email', $email)
            ->first();

        /*
         * Use a generic error to avoid exposing
         * whether an email is registered.
         */

        if (
            !$user
            || !Hash::check(
                $validated['password'],
                $user->password
            )
        ) {
            throw ValidationException::withMessages([
                'email' => 'Email atau password tidak valid.',
            ]);
        }

        $this->ensureAccountCanLogin($user);

        /*
         * Create Sanctum token.
         *
         * Existing tokens on other devices remain valid.
         */

        $tokenName = $user->isPatient()
            ? self::PATIENT_TOKEN_NAME
            : self::STAFF_TOKEN_NAME;

        $token = $user->createToken(
            $tokenName,
            ['*'],
            now()->addDays(self::TOKEN_EXPIRATION_DAYS)
        )->plainTextToken;

        return [
            'user' => $user->load([
                'facility',
                'patient',
            ]),

            'token' => $token,

            'token_type' => 'Bearer',

            'expires_in_days' => self::TOKEN_EXPIRATION_DAYS,
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | LOGOUT
    |--------------------------------------------------------------------------
    */

    public function logout(User $actor): void
    {
        /*
         * Delete only the token currently being used.
         * Other devices remain authenticated.
         */

        $currentToken = $actor->currentAccessToken();

        if (
            $currentToken !== null
            && method_exists($currentToken, 'delete')
        ) {
            $currentToken->delete();
        }
    }

    /*
    |--------------------------------------------------------------------------
    | ISSUE PATIENT ACTIVATION CODE
    |--------------------------------------------------------------------------
    |
    | Only Admin or a Doctor at the patient's facility
    | can issue an activation code.
    |
    | The plain token is returned only once.
    | Only its SHA-256 hash is saved in the database.
    |
    */

    public function issuePatientActivation(
        User $actor,
        int $patientId
    ): array {
        $this->authorizeStaff($actor);

        return DB::transaction(function () use (
            $actor,
            $patientId
        ) {
            $patient = Patient::query()
                ->lockForUpdate()
                ->find($patientId);

            if (!$patient) {
                throw (new ModelNotFoundException())
                    ->setModel(Patient::class, [$patientId]);
            }

            $this->authorizePatientActivation(
                $actor,
                $patient
            );

            if ($patient->status !== 'active') {
                throw ValidationException::withMessages([
                    'patient_id' =>
                        'Pasien tidak aktif dan tidak dapat menerima kode aktivasi.',
                ]);
            }

            if ($patient->user_id !== null) {
                throw ValidationException::withMessages([
                    'patient_id' =>
                        'Pasien sudah memiliki akun aplikasi.',
                ]);
            }

            /*
             * Revoke all previous unused activation codes.
             */

            DB::table('patient_account_activations')
                ->where('patient_id', $patient->id)
                ->whereNull('used_at')
                ->whereNull('revoked_at')
                ->update([
                    'revoked_at' => now(),
                    'updated_at' => now(),
                ]);

            /*
             * Generate a cryptographically secure token.
             */

            /*
             * Kode pendek agar mudah diketik pasien di aplikasi mobile,
             * mis. "K7QPM-3XH9A". Alfabet tanpa karakter ambigu (0/O, 1/I).
             * Hanya hash SHA-256 dari bentuk ternormalisasi yang disimpan;
             * endpoint aktivasi dibatasi throttle dan kode kedaluwarsa.
             */
            $plainToken = $this->generateActivationCode();

            $expiresAt = now()->addMinutes(
                self::ACTIVATION_EXPIRATION_MINUTES
            );

            DB::table('patient_account_activations')->insert([
                'patient_id' => $patient->id,
                'created_by' => $actor->id,
                'token_hash' => hash(
                    'sha256',
                    $this->normalizeActivationCode($plainToken)
                ),
                'failed_attempts' => 0,
                'expires_at' => $expiresAt,
                'used_at' => null,
                'revoked_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return [
                'patient_id' => $patient->id,
                'patient_name' => $patient->name,
                'medical_record_no' => $patient->medical_record_no,

                // Display this token only once to authorized staff.
                'activation_code' => $plainToken,

                'expires_at' => $expiresAt->toIso8601String(),

                'expires_in_minutes' =>
                    self::ACTIVATION_EXPIRATION_MINUTES,
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIVATE PATIENT ACCOUNT
    |--------------------------------------------------------------------------
    |
    | The patient supplies:
    | - Activation code
    | - Email address
    | - Password
    | - Password confirmation
    |
    | User account and patient relationship are created
    | within a single database transaction.
    |
    */

    public function activatePatientAccount(array $input): array
    {
        $validated = Validator::make(
            $input,
            [
                'activation_code' => [
                    'required',
                    'string',
                    'min:10',
                    'max:80',
                ],

                'email' => [
                    'required',
                    'email',
                    'max:255',
                    'unique:users,email',
                ],

                'password' => [
                    'required',
                    'confirmed',
                    Password::min(8),
                ],
            ]
        )->validate();

        $rawCode = trim($validated['activation_code']);

        // Kode baru: huruf/angka tanpa tanda hubung, huruf besar.
        // Kode lama (64 karakter heksadesimal) tetap diterima.
        $tokenHashes = array_values(array_unique([
            hash('sha256', $this->normalizeActivationCode($rawCode)),
            hash('sha256', mb_strtolower($rawCode)),
        ]));

        $email = mb_strtolower(trim($validated['email']));

        return DB::transaction(function () use (
            $validated,
            $tokenHashes,
            $email
        ) {
            /*
             * Find and lock activation record.
             */

            $activation = DB::table(
                'patient_account_activations'
            )
                ->whereIn('token_hash', $tokenHashes)
                ->lockForUpdate()
                ->first();

            if (!$activation) {
                throw ValidationException::withMessages([
                    'activation_code' =>
                        'Kode aktivasi tidak valid.',
                ]);
            }

            /*
             * Check activation status.
             */

            if (
                $activation->used_at !== null
                || $activation->revoked_at !== null
            ) {
                throw ValidationException::withMessages([
                    'activation_code' =>
                        'Kode aktivasi sudah digunakan atau tidak berlaku.',
                ]);
            }

            if (Carbon::parse($activation->expires_at)->isPast()) {
                throw ValidationException::withMessages([
                    'activation_code' =>
                        'Kode aktivasi sudah kedaluwarsa.',
                ]);
            }

            /*
             * Lock patient record.
             */

            $patient = Patient::query()
                ->lockForUpdate()
                ->find($activation->patient_id);

            if (!$patient) {
                throw (new ModelNotFoundException())
                    ->setModel(Patient::class, [
                        $activation->patient_id,
                    ]);
            }

            if ($patient->status !== 'active') {
                throw ValidationException::withMessages([
                    'activation_code' =>
                        'Data pasien tidak aktif.',
                ]);
            }

            if ($patient->user_id !== null) {
                throw ValidationException::withMessages([
                    'activation_code' =>
                        'Data pasien sudah terhubung dengan akun lain.',
                ]);
            }

            /*
             * Check email uniqueness again inside the transaction.
             */

            if (
                User::query()
                    ->where('email', $email)
                    ->exists()
            ) {
                throw ValidationException::withMessages([
                    'email' =>
                        'Email sudah digunakan oleh akun lain.',
                ]);
            }

            /*
             * Create patient account.
             *
             * Password will be hashed automatically by
             * the User model password cast.
             */

            $user = User::create([
                'name' => $patient->name,
                'email' => $email,
                'password' => $validated['password'],
                'role' => User::ROLE_PATIENT,
                'facility_id' => $patient->facility_id,
            ]);

            /*
             * Connect the account to patient profile.
             */

            $patient->update([
                'user_id' => $user->id,
            ]);

            /*
             * Mark activation token as used.
             */

            DB::table('patient_account_activations')
                ->where('id', $activation->id)
                ->update([
                    'used_at' => now(),
                    'updated_at' => now(),
                ]);

            /*
             * Automatically authenticate the newly activated
             * patient in the Flutter application.
             */

            $token = $user->createToken(
                self::PATIENT_TOKEN_NAME,
                ['*'],
                now()->addDays(self::TOKEN_EXPIRATION_DAYS)
            )->plainTextToken;

            return [
                'user' => $user->load([
                    'facility',
                    'patient',
                ]),

                'token' => $token,

                'token_type' => 'Bearer',

                'expires_in_days' => self::TOKEN_EXPIRATION_DAYS,

                'message' =>
                    'Akun pasien berhasil diaktifkan.',
            ];
        });
    }

    /*
    |--------------------------------------------------------------------------
    | ACCOUNT LOGIN VALIDATION
    |--------------------------------------------------------------------------
    */

    private function ensureAccountCanLogin(User $user): void
    {
        /*
         * Only known roles are permitted to authenticate.
         */

        if (!$user->isStaff() && !$user->isPatient()) {
            throw ValidationException::withMessages([
                'email' => 'Akun tidak memiliki peran yang valid.',
            ]);
        }

        /*
         * Doctor must have an active assigned facility.
         */

        if ($user->isDoctor()) {
            $facility = $user->facility;

            if (!$facility || !$facility->is_active) {
                throw ValidationException::withMessages([
                    'email' =>
                        'Fasilitas akun Dokter tidak aktif.',
                ]);
            }
        }

        /*
         * Patient must be connected to an active patient profile.
         */

        if ($user->isPatient()) {
            $patient = $user->patient;

            if (!$patient || $patient->status !== 'active') {
                throw ValidationException::withMessages([
                    'email' =>
                        'Akun pasien belum terhubung dengan data pasien aktif.',
                ]);
            }
        }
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
                'Hanya Admin atau Dokter yang dapat menerbitkan kode aktivasi.'
            );
        }

        if ($actor->isDoctor() && $actor->facility_id === null) {
            throw new AuthorizationException(
                'Akun Dokter belum terhubung dengan fasilitas kesehatan.'
            );
        }

        if ($actor->isDoctor()) {
            $facility = $actor->facility;

            if (!$facility || !$facility->is_active) {
                throw new AuthorizationException(
                    'Fasilitas Dokter tidak aktif.'
                );
            }
        }
    }

    /*
    |--------------------------------------------------------------------------
    | AUTHORIZE PATIENT ACTIVATION
    |--------------------------------------------------------------------------
    */

    private function authorizePatientActivation(
        User $actor,
        Patient $patient
    ): void {
        /*
         * Admin can issue activation codes for any facility.
         */

        if ($actor->isAdmin()) {
            return;
        }

        /*
         * Doctor can issue activation codes only
         * for patients registered at their facility.
         */

        if (
            $actor->isDoctor()
            && $actor->facility_id !== null
            && (int) $actor->facility_id ===
                (int) $patient->facility_id
        ) {
            return;
        }

        throw new AuthorizationException(
            'Anda tidak memiliki izin untuk menerbitkan kode aktivasi pasien ini.'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | ACTIVATION CODE HELPERS
    |--------------------------------------------------------------------------
    */

    private function generateActivationCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';

        for ($i = 0; $i < 10; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return substr($code, 0, 5).'-'.substr($code, 5);
    }

    private function normalizeActivationCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }
}
