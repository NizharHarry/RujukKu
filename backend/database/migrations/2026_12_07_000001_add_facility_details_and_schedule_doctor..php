<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('facilities', function (Blueprint $table): void {
            $table->decimal('latitude', 10, 7)->nullable()->after('phone');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->json('operational_hours')->nullable()->after('longitude');
            $table->boolean('bpjs_accepted')->nullable()->after('operational_hours');
            $table->boolean('emergency_24_hours')->nullable()->after('bpjs_accepted');
            $table->text('description')->nullable()->after('emergency_24_hours');
        });

        Schema::table('service_schedules', function (Blueprint $table): void {
            $table->foreignId('doctor_user_id')
                ->nullable()
                ->after('healthcare_service_id')
                ->constrained('users')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('service_schedules', function (Blueprint $table): void {
            $table->dropForeign(['doctor_user_id']);
            $table->dropColumn('doctor_user_id');
        });

        Schema::table('facilities', function (Blueprint $table): void {
            $table->dropColumn([
                'latitude',
                'longitude',
                'operational_hours',
                'bpjs_accepted',
                'emergency_24_hours',
                'description',
            ]);
        });
    }
};
