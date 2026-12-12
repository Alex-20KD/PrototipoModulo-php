<?php

namespace Tests\Feature\Api;

use App\Enums\StaffRole;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Verifica el contrato de intercambio JSON del proceso
 * "Registrar signos vitales en triaje" (POST /api/triage/vital-signs).
 */
class VitalSignContractTest extends TestCase
{
    use RefreshDatabase;

    private User $patient;

    protected function setUp(): void
    {
        parent::setUp();

        $nurse = Staff::create([
            'name' => 'Enfermera Contrato',
            'email' => 'nurse_contract@example.com',
            'password' => 'secret',
            'role' => StaffRole::Nurse,
        ]);

        Sanctum::actingAs($nurse);

        $this->patient = User::create([
            'nombres' => 'Paciente Contrato',
            'cedula' => '9999999999',
            'edad' => 30,
            'sexo' => 'Masculino',
        ]);
    }

    /**
     * P1: JSON válido con todos los campos obligatorios.
     */
    public function test_p1_json_valido_devuelve_201_y_respuesta_serializada(): void
    {
        $response = $this->postJson('/api/triage/vital-signs', $this->payload());

        $response->assertCreated()
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.user_id', $this->patient->id)
            ->assertJsonPath('data.blood_pressure', '120/80')
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonStructure([
                'status',
                'message',
                'data' => [
                    'id',
                    'user_id',
                    'blood_pressure',
                    'heart_rate',
                    'weight_kg',
                    'height_cm',
                    'temperature',
                    'respiratory_rate',
                    'reason_for_consultation',
                    'status',
                    'created_at',
                    'updated_at',
                ],
            ]);

        $this->assertIsInt($response->json('data.id'));
        $this->assertIsInt($response->json('data.heart_rate'));
        $this->assertIsInt($response->json('data.respiratory_rate'));

        foreach (['weight_kg', 'height_cm', 'temperature'] as $field) {
            $value = $response->json("data.$field");
            $this->assertTrue(is_int($value) || is_float($value), "data.$field debe ser numérico.");
        }
        $this->assertMatchesRegularExpression(
            '/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z$/',
            $response->json('data.created_at')
        );

        $this->assertDatabaseHas('triage_vital_signs', [
            'user_id' => $this->patient->id,
            'blood_pressure' => '120/80',
            'status' => 'pending',
        ]);
    }

    /**
     * P2: falta un campo obligatorio (blood_pressure).
     */
    public function test_p2_campo_obligatorio_faltante_devuelve_422_sin_persistir(): void
    {
        $payload = $this->payload();
        unset($payload['blood_pressure']);

        $response = $this->postJson('/api/triage/vital-signs', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonStructure(['status', 'message', 'data' => ['blood_pressure']])
            ->assertJsonPath('data.blood_pressure.0', 'La presión arterial es obligatoria.');

        $this->assertDatabaseCount('triage_vital_signs', 0);
    }

    /**
     * P3: tipo de dato incorrecto (heart_rate debe ser integer).
     */
    public function test_p3_tipo_incorrecto_devuelve_422_sin_persistir(): void
    {
        $payload = $this->payload();
        $payload['heart_rate'] = 'ochenta';

        $response = $this->postJson('/api/triage/vital-signs', $payload);

        $response->assertStatus(422)
            ->assertJsonPath('status', false)
            ->assertJsonStructure(['status', 'message', 'data' => ['heart_rate']]);

        $this->assertNotEmpty($response->json('data.heart_rate'));

        $this->assertDatabaseCount('triage_vital_signs', 0);
    }

    /**
     * @return array<string, int|float|string>
     */
    private function payload(): array
    {
        return [
            'user_id' => $this->patient->id,
            'blood_pressure' => '120/80',
            'heart_rate' => 80,
            'weight_kg' => 70.5,
            'height_cm' => 175,
            'temperature' => 36.5,
            'respiratory_rate' => 16,
            'reason_for_consultation' => 'Dolor de cabeza',
        ];
    }
}
