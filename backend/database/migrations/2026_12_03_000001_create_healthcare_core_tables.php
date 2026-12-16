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
        | FACILITIES
        |--------------------------------------------------------------------------
        */

        Schema::create('facilities', function (Blueprint $table) {
            $table->id();
            $table->string('code', 30)->unique();
            $table->string('name');
            $table->string('type', 30)->default('hospital');
            $table->text('address')->nullable();
            $table->string('phone', 30)->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | UPDATE USERS TABLE
        |--------------------------------------------------------------------------
        */

        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('doctor')->index();

            $table->foreignId('facility_id')
                ->nullable()
                ->after('id')
                ->constrained('facilities')
                ->nullOnDelete();
        });

        /*
        |--------------------------------------------------------------------------
        | PATIENTS
        |--------------------------------------------------------------------------
        */

        Schema::create('patients', function (Blueprint $table) {
            $table->id();
            $table->string('medical_record_no', 40)->unique();
            $table->string('nik', 16)->unique();
            $table->string('name');
            $table->date('date_of_birth')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->string('blood_type', 5)->nullable();
            $table->string('insurance_number', 50)->nullable();
            $table->string('status', 20)->default('active')->index();

            $table->foreignId('facility_id')
                ->nullable()
                ->constrained('facilities')
                ->nullOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->unique()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->index(['name', 'nik']);
        });

        /*
        |--------------------------------------------------------------------------
        | HEALTHCARE SERVICES
        |--------------------------------------------------------------------------
        */

        Schema::create('healthcare_services', function (Blueprint $table) {
            $table->id();

            $table->foreignId('facility_id')
                ->constrained('facilities')
                ->cascadeOnDelete();

            $table->string('name');
            $table->string('specialty')->nullable();
            $table->text('description')->nullable();
            $table->unsignedInteger('daily_capacity')->default(30);
            $table->string('status', 20)->default('active')->index();

            $table->timestamps();

            $table->unique(['facility_id', 'name']);
        });

        /*
        |--------------------------------------------------------------------------
        | SERVICE SCHEDULES
        |--------------------------------------------------------------------------
        */

        Schema::create('service_schedules', function (Blueprint $table) {
            $table->id();

            $table->foreignId('healthcare_service_id')
                ->constrained('healthcare_services')
                ->cascadeOnDelete();

            $table->date('schedule_date')->index();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->unsignedInteger('capacity');
            $table->unsignedInteger('booked_count')->default(0);
            $table->string('status', 20)->default('open')->index();

            $table->timestamps();

            $table->unique(
                [
                'healthcare_service_id',
                'schedule_date',
                'start_time'
         ],
        'svc_sched_service_date_start_unique'
    );
        });

        /*
        |--------------------------------------------------------------------------
        | REFERRALS
        |--------------------------------------------------------------------------
        */

        Schema::create('referrals', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->restrictOnDelete();

            $table->foreignId('referring_facility_id')
                ->constrained('facilities')
                ->restrictOnDelete();

            $table->foreignId('destination_facility_id')
                ->constrained('facilities')
                ->restrictOnDelete();

            $table->foreignId('healthcare_service_id')
                ->nullable()
                ->constrained('healthcare_services')
                ->nullOnDelete();

            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('reviewed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('specialty')->nullable();
            $table->string('priority', 20)->default('normal')->index();
            $table->string('status', 20)->default('pending')->index();

            $table->text('reason')->nullable();
            $table->text('notes')->nullable();
            $table->text('review_notes')->nullable();

            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('completed_at')->nullable();

            $table->timestamps();

            $table->index(['destination_facility_id', 'status']);
            $table->index(['referring_facility_id', 'status']);
        });

        /*
        |--------------------------------------------------------------------------
        | REFERRAL DOCUMENTS
        |--------------------------------------------------------------------------
        */

        Schema::create('referral_documents', function (Blueprint $table) {
            $table->id();

            $table->foreignId('referral_id')
                ->constrained('referrals')
                ->cascadeOnDelete();

            $table->foreignId('patient_id')
                ->constrained('patients')
                ->cascadeOnDelete();

            $table->foreignId('uploaded_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('category', 30)->index();
            $table->string('original_name');
            $table->string('storage_path');
            $table->string('mime_type', 150)->nullable();
            $table->unsignedBigInteger('file_size');

            $table->string('verification_status', 20)
                ->default('pending')
                ->index();

            $table->foreignId('verified_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamp('verified_at')->nullable();
            $table->text('verification_notes')->nullable();

            $table->timestamps();
        });

        /*
        |--------------------------------------------------------------------------
        | REFERRAL STATUS HISTORIES
        |--------------------------------------------------------------------------
        */

        Schema::create('referral_status_histories', function (Blueprint $table) {
            $table->id();

            $table->foreignId('referral_id')
                ->constrained('referrals')
                ->cascadeOnDelete();

            $table->foreignId('changed_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('from_status', 20)->nullable();
            $table->string('to_status', 20);
            $table->text('notes')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referral_status_histories');
        Schema::dropIfExists('referral_documents');
        Schema::dropIfExists('referrals');
        Schema::dropIfExists('service_schedules');
        Schema::dropIfExists('healthcare_services');
        Schema::dropIfExists('patients');

        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('facility_id');
            $table->dropColumn('role');
        });

        Schema::dropIfExists('facilities');
    }
};
