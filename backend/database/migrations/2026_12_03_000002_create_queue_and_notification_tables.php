<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        /*
        |--------------------------------------------------------------------------
        | SERVICE QUEUES
        |--------------------------------------------------------------------------
        |
        | Menyimpan antrean pasien berdasarkan jadwal layanan.
        |
        */

        Schema::create('service_queues', function (Blueprint $table) {
            $table->id();

            $table->string('booking_code', 40)->unique();

            $table->foreignId('service_schedule_id')
                ->constrained('service_schedules')
                ->restrictOnDelete();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('referral_id')
                ->nullable()
                ->constrained('referrals')
                ->nullOnDelete();

            $table->unsignedInteger('queue_number');

            $table->string('source', 20)->default('patient');
            $table->string('status', 20)->default('waiting')->index();

            $table->text('notes')->nullable();

            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('called_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();

            $table->timestamps();

            // Nomor antrean tidak boleh duplikat dalam satu jadwal.
            $table->unique([
                'service_schedule_id',
                'queue_number'
            ]);

            $table->index([
                'service_schedule_id',
                'status'
            ]);

            $table->index([
                'patient_id',
                'status'
            ]);
        });

        /*
        |--------------------------------------------------------------------------
        | APP NOTIFICATIONS
        |--------------------------------------------------------------------------
        |
        | Notifikasi untuk pasien dan petugas.
        | Menggunakan nama app_notifications agar tidak bentrok
        | dengan tabel notifications bawaan Laravel.
        |
        */

        Schema::create('app_notifications', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('patient_id')
                ->nullable()
                ->constrained('patients')
                ->nullOnDelete();

            $table->foreignId('referral_id')
                ->nullable()
                ->constrained('referrals')
                ->nullOnDelete();

            $table->string('type', 30)->default('info');
            $table->string('title');
            $table->text('message');

            $table->json('data')->nullable();

            $table->timestamp('read_at')->nullable();
            $table->timestamp('sent_at')->nullable();

            $table->timestamps();

            $table->index([
                'user_id',
                'read_at'
            ]);

            $table->index([
                'patient_id',
                'read_at'
            ]);

            $table->index([
                'referral_id'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('app_notifications');
        Schema::dropIfExists('service_queues');
    }
};
