<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminName = env('RJK_ADMIN_NAME', 'Administrator RujukKu');
        $adminEmail = env('RJK_ADMIN_EMAIL');
        $adminPassword = env('RJK_ADMIN_PASSWORD');

        $doctorName = env('RJK_DOCTOR_NAME', 'Dokter Puskesmas Ketabang');
        $doctorEmail = env('RJK_DOCTOR_EMAIL');
        $doctorPassword = env('RJK_DOCTOR_PASSWORD');

        $requiredValues = [
            'RJK_ADMIN_EMAIL' => $adminEmail,
            'RJK_ADMIN_PASSWORD' => $adminPassword,
            'RJK_DOCTOR_EMAIL' => $doctorEmail,
            'RJK_DOCTOR_PASSWORD' => $doctorPassword,
        ];

        foreach ($requiredValues as $key => $value) {
            if (!is_string($value) || trim($value) === '') {
                throw new RuntimeException(
                    "Konfigurasi {$key} belum diisi di file .env."
                );
            }
        }

        if (
            strlen($adminPassword) < 12 ||
            strlen($doctorPassword) < 12
        ) {
            throw new RuntimeException(
                'Password akun awal harus minimal 12 karakter.'
            );
        }

        if (
            !filter_var($adminEmail, FILTER_VALIDATE_EMAIL) ||
            !filter_var($doctorEmail, FILTER_VALIDATE_EMAIL)
        ) {
            throw new RuntimeException(
                'Format email Admin atau Dokter tidak valid.'
            );
        }

        if (strtolower($adminEmail) === strtolower($doctorEmail)) {
            throw new RuntimeException(
                'Email Admin dan Dokter tidak boleh sama.'
            );
        }

        $doctorFacility = Facility::where(
            'code',
            'RJK-FK-001'
        )->firstOrFail();

        User::updateOrCreate(
            ['email' => $adminEmail],
            [
                'name' => $adminName,
                'password' => $adminPassword,
                'role' => User::ROLE_ADMIN,
                'facility_id' => null,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => $doctorEmail],
            [
                'name' => $doctorName,
                'password' => $doctorPassword,
                'role' => User::ROLE_DOCTOR,
                'facility_id' => $doctorFacility->id,
                'email_verified_at' => now(),
            ]
        );
    }
}