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
        | PATIENT DOCUMENTS
        |--------------------------------------------------------------------------
        |
        | Menyimpan dokumen identitas dan dokumen milik pasien
        | yang tidak harus terikat dengan satu rujukan tertentu.
        |
        */

        Schema::create('patient_documents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->cascadeOnDelete();

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('category', 30)->default('identity')->index();

            $table->string('original_name');
            $table->string('storage_path');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('file_size');

            $table->string('verification_status', 20)
                ->default('pending')
                ->index();

            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();

            $table->timestamps();

            $table->index([
                'patient_id',
                'category'
            ]);
        });

        /*
        |--------------------------------------------------------------------------
        | PATIENT ACCOUNT ACTIVATIONS
        |--------------------------------------------------------------------------
        |
        | Menyimpan token aktivasi sekali pakai untuk menghubungkan
        | data pasien dengan akun aplikasi Flutter.
        |
        | Token asli tidak disimpan. Database hanya menyimpan hash.
        |
        */

        Schema::create('patient_account_activations', function (Blueprint $table) {
            $table->id();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->cascadeOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->char('token_hash', 64)->unique();

            $table->unsignedTinyInteger('failed_attempts')->default(0);

            $table->timestamp('expires_at')->index();
            $table->timestamp('used_at')->nullable();
            $table->timestamp('revoked_at')->nullable();

            $table->timestamps();

            $table->index([
                'patient_id',
                'expires_at'
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('patient_account_activations');
        Schema::dropIfExists('patient_documents');
    }
};
