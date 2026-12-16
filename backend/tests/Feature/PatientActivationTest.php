<?php

namespace Tests\Feature;

use App\Models\Facility;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class PatientActivationTest extends TestCase
{
    use RefreshDatabase;

    private Facility $facility;

    protected function setUp(): void
    {
        parent::setUp();

        $this->facility = Facility::create([
            'code' => 'TST-FK-001',
            'name' => 'Puskesmas Uji',
            'type' => 'puskesmas',
            'address' => 'Jl. Uji No. 1',
            'is_active' => true,
        ]);

        Sanctum::actingAs(User::create([
            'name' => 'Admin Uji',
            'email' => 'admin@uji.test',
            'password' => 'rahasia-uji-123',
            'role' => User::ROLE_ADMIN,
            'facility_id' => null,
        ]));
    }

    private function registerPatient(): int
    {
        return $this->postJson('/api/patients', [
            'name' => 'Pasien Uji',
            'nik' => '3578010101990001',
            'phone' => '081234567890',
            'facility_id' => $this->facility->id,
        ])->assertCreated()->json('data.id');
    }

    public function test_staff_gets_activation_code_right_after_registering_patient(): void
    {
        $patientId = $this->registerPatient();

        $code = $this->postJson("/api/patients/{$patientId}/activation")
            ->assertCreated()
            ->assertJsonPath('data.patient_id', $patientId)
            ->assertJsonStructure(['data' => ['activation_code', 'expires_at', 'medical_record_no']])
            ->json('data.activation_code');

        $this->assertMatchesRegularExpression('/^[A-Z2-9]{5}-[A-Z2-9]{5}$/', $code);

        // Kode tidak disimpan apa adanya, hanya hash-nya.
        $this->assertDatabaseMissing('patient_account_activations', ['token_hash' => $code]);

        $this->getJson("/api/patients/{$patientId}")
            ->assertOk()
            ->assertJsonPath('data.last_activation.status', 'active');
    }

    public function test_new_code_revokes_previous_code_and_patient_can_activate(): void
    {
        $patientId = $this->registerPatient();

        $oldCode = $this->postJson("/api/patients/{$patientId}/activation")->json('data.activation_code');
        $newCode = $this->postJson("/api/patients/{$patientId}/activation")->json('data.activation_code');

        $payload = fn (string $code) => [
            'activation_code' => $code,
            'email' => 'pasien@uji.test',
            'password' => 'PasswordUji123',
            'password_confirmation' => 'PasswordUji123',
        ];

        $this->postJson('/api/patient/activate', $payload($oldCode))
            ->assertStatus(422);

        // Huruf kecil tanpa tanda hubung tetap diterima.
        $this->postJson('/api/patient/activate', $payload(strtolower(str_replace('-', '', $newCode))))
            ->assertCreated()
            ->assertJsonStructure(['data' => ['token']]);

        $this->assertNotNull(DB::table('patients')->where('id', $patientId)->value('user_id'));

        $this->postJson("/api/patients/{$patientId}/activation")
            ->assertStatus(422);
    }
}
