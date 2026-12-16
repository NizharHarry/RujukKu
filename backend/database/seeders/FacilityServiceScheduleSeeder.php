<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\HealthcareService;
use App\Models\ServiceSchedule;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class FacilityServiceScheduleSeeder extends Seeder
{
    public function run(): void
    {
        $facilities = Facility::query()
            ->whereIn('code', ['RJK-FK-001', 'RJK-FK-002'])
            ->get()
            ->keyBy('code');

        if ($facilities->isEmpty()) {
            $this->command?->warn('Fasilitas belum tersedia. Jalankan FacilitySeeder terlebih dahulu.');
            return;
        }

        $serviceDefinitions = [
            ['facility_code' => 'RJK-FK-001', 'name' => 'Poli KIA', 'specialty' => 'Kesehatan Ibu dan Anak', 'description' => 'Pelayanan kesehatan ibu, bayi, dan anak.', 'daily_capacity' => 30],
            ['facility_code' => 'RJK-FK-001', 'name' => 'Poli Umum', 'specialty' => 'Dokter Umum', 'description' => 'Pemeriksaan kesehatan umum.', 'daily_capacity' => 40],
            ['facility_code' => 'RJK-FK-002', 'name' => 'Spesialis Penyakit Dalam', 'specialty' => 'Penyakit Dalam', 'description' => 'Konsultasi penyakit dalam sesuai jadwal fasilitas.', 'daily_capacity' => 20],
            ['facility_code' => 'RJK-FK-002', 'name' => 'Poli Umum', 'specialty' => 'Dokter Umum', 'description' => 'Pemeriksaan kesehatan umum.', 'daily_capacity' => 25],
        ];

        foreach ($serviceDefinitions as $definition) {
            $facility = $facilities->get($definition['facility_code']);
            if (!$facility) {
                continue;
            }

            $service = HealthcareService::query()->firstOrCreate(
                [
                    'facility_id' => $facility->id,
                    'name' => $definition['name'],
                ],
                [
                    'specialty' => $definition['specialty'],
                    'description' => $definition['description'],
                    'daily_capacity' => $definition['daily_capacity'],
                    'status' => 'active',
                ]
            );

            $doctor = User::query()
                ->where('role', User::ROLE_DOCTOR)
                ->where('facility_id', $facility->id)
                ->orderBy('id')
                ->first();

            // Buat jadwal praktik 7 hari ke depan. firstOrCreate menjaga data booking lama.
            for ($dayOffset = 1; $dayOffset <= 7; $dayOffset++) {
                $date = Carbon::today()->addDays($dayOffset);
                if ($date->isWeekend()) {
                    continue;
                }

                foreach ([['08:00:00', '09:00:00'], ['10:00:00', '11:00:00'], ['13:00:00', '14:00:00']] as [$start, $end]) {
                    ServiceSchedule::query()->firstOrCreate(
                        [
                            'healthcare_service_id' => $service->id,
                            'schedule_date' => $date->toDateString(),
                            'start_time' => $start,
                        ],
                        [
                            'doctor_user_id' => $doctor?->id,
                            'end_time' => $end,
                            'capacity' => min(20, (int) $service->daily_capacity),
                            'booked_count' => 0,
                            'status' => 'open',
                        ]
                    );
                }
            }
        }

        $this->command?->info('Layanan dan jadwal berhasil disiapkan tanpa mengubah booking yang sudah ada.');
    }
}
