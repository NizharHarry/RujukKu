<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Di MySQL/MariaDB (explicit_defaults_for_timestamp = OFF), kolom TIMESTAMP
 * NOT NULL pertama otomatis mendapat "ON UPDATE CURRENT_TIMESTAMP".
 * Akibatnya expires_at ikut berubah menjadi "sekarang" setiap kali baris
 * aktivasi di-update (mis. failed_attempts bertambah saat pasien salah
 * memasukkan kode), sehingga kode langsung kedaluwarsa.
 * DATETIME tidak memiliki perilaku otomatis tersebut.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement(
            'ALTER TABLE patient_account_activations MODIFY expires_at DATETIME NOT NULL'
        );
    }

    public function down(): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        DB::statement(
            'ALTER TABLE patient_account_activations MODIFY expires_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP'
        );
    }
};
