<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Handle an incoming request.
     *
     * Example:
     * role:admin
     * role:doctor
     * role:patient
     * role:admin,doctor
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        /*
         * Ensure the user is authenticated.
         */

        $user = $request->user();

        abort_unless(
            $user instanceof User,
            401,
            'Silakan login terlebih dahulu.'
        );

        /*
         * Ensure at least one allowed role is provided.
         */

        if (empty($roles)) {
            abort(
                500,
                'Konfigurasi role middleware belum lengkap.'
            );
        }

        /*
         * Validate requested roles against supported roles.
         */

        $allowedRoles = [
            User::ROLE_ADMIN,
            User::ROLE_DOCTOR,
            User::ROLE_PATIENT,
        ];

        foreach ($roles as $role) {
            abort_unless(
                in_array($role, $allowedRoles, true),
                500,
                'Role middleware tidak dikenal.'
            );
        }

        /*
         * Verify the authenticated user's role.
         */

        if (!in_array($user->role, $roles, true)) {
            abort(
                403,
                'Anda tidak memiliki izin untuk mengakses fitur ini.'
            );
        }

        /*
         * Validate doctor facility assignment.
         */

        if ($user->isDoctor()) {
            $facility = $user->facility;

            if (!$facility || !$facility->is_active) {
                abort(
                    403,
                    'Fasilitas akun Dokter tidak aktif.'
                );
            }
        }

        /*
         * Validate patient profile connection.
         */

        if ($user->isPatient()) {
            $patient = $user->patient;

            if (!$patient || $patient->status !== 'active') {
                abort(
                    403,
                    'Akun belum terhubung dengan data pasien aktif.'
                );
            }
        }

        return $next($request);
    }
}
