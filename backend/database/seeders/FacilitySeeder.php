<?php

namespace Database\Seeders;

use App\Models\Facility;
use Illuminate\Database\Seeder;

class FacilitySeeder extends Seeder
{
    /**
     * Seed fasilitas kesehatan awal RujukKu.
     */
    public function run(): void
    {
        /*
         * Fasilitas kesehatan nyata di Surabaya (data direktori publik,
         * sama dengan katalog aplikasi mobile sehingga keduanya tertaut).
         */
        $facilities = [
            [
                'code' => 'RJK-FK-001',
                'name' => 'Puskesmas Ketabang',
                'type' => 'puskesmas',
                'address' => 'Jl. Jaksa Agung Suprapto No. 10, Genteng, Surabaya',
                'phone' => '0831-4425-0099',
                'latitude' => null,
                'longitude' => null,
                'bpjs_accepted' => true,
                'emergency_24_hours' => false,
                'description' => 'Fasilitas kesehatan tingkat pertama (FKTP) Dinas Kesehatan Kota Surabaya.',
                'is_active' => true,
            ],
            [
                'code' => 'RJK-FK-002',
                'name' => 'RS Umum Daerah Dr. Soetomo',
                'type' => 'hospital',
                'address' => 'Jl. Prof. DR. Moestopo No. 6-8, Airlangga, Gubeng, Surabaya',
                'phone' => null,
                'latitude' => -7.26822,
                'longitude' => 112.7583,
                'bpjs_accepted' => true,
                'emergency_24_hours' => true,
                'description' => 'Rumah sakit umum daerah tipe A rujukan Jawa Timur.',
                'is_active' => true,
            ],
        ];

        foreach ($facilities as $facility) {
            Facility::updateOrCreate(
                ['code' => $facility['code']],
                collect($facility)->except('code')->all()
            );
        }
    }
}
