<?php

namespace Tests\Feature;

use App\Enums\StaffRole;
use App\Models\Staff;
use App\Models\User;
use App\Modules\Triage\Controllers\DoctorController;
use App\Modules\Triage\Models\Appointment;
use App\Modules\Triage\Models\Cie10;
use App\Modules\Triage\Models\Doctor;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use League\Flysystem\UnableToWriteFile;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class DoctorAppointmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('pc5');
    }

    private function appointmentPayload(array $overrides = []): array
    {
        return array_merge([
            'anamnesis' => 'El paciente refiere cefalea intensa de dos horas de evolución.',
            'diagnoses' => [
                [
                    'cie10_code' => 'R51',
                    'diagnosis_type' => 'presuntivo_ingreso',
                    'is_primary' => true,
                ],
            ],
            'ant_hta' => false,
            'ant_dm' => false,
        ], $overrides);
    }

    private function makeScheduledAppointment(): array
    {
        $patient = User::create([
            'nombres' => 'Paciente Consulta',
            'cedula' => '1212121212',
            'edad' => 45,
            'sexo' => 'Masculino',
        ]);

        $doctor = Doctor::create([
            'nombres' => 'Dr. Consulta',
            'especialidad' => 'Medicina General',
        ]);

        Cie10::create([
            'code' => 'R51',
            'description' => 'Cefalea',
        ]);

        $appointment = Appointment::create([
            'user_id' => $patient->id,
            'doctor_id' => $doctor->id,
            'appointment_date' => Carbon::today()->setTime(9, 0),
            'status' => 'scheduled',
        ]);

        return [$appointment, $patient, $doctor];
    }

    public function test_second_attempt_to_complete_appointment_returns_409(): void
    {
        [$appointment] = $this->makeScheduledAppointment();

        $first = $this->post(
            route('triage.doctor.attend.store', $appointment),
            $this->appointmentPayload()
        );

        $first->assertStatus(302);

        $this->assertDatabaseHas('triage_appointments', [
            'id' => $appointment->id,
            'status' => 'completed',
        ]);

        $this->assertDatabaseCount('triage_appointment_diagnoses', 1);

        $second = $this->post(
            route('triage.doctor.attend.store', $appointment),
            $this->appointmentPayload()
        );

        $second->assertStatus(409);
        $this->assertDatabaseCount('triage_appointment_diagnoses', 1);
    }

    public function test_completed_appointment_rejects_immediately_with_409(): void
    {
        [$appointment] = $this->makeScheduledAppointment();

        DB::table('triage_appointments')
            ->where('id', $appointment->id)
            ->update(['status' => 'completed']);

        $response = $this->post(
            route('triage.doctor.attend.store', $appointment),
            $this->appointmentPayload()
        );

        $response->assertStatus(409);
        $this->assertDatabaseCount('triage_appointment_diagnoses', 0);
        $this->assertDatabaseHas('triage_appointments', [
            'id' => $appointment->id,
            'status' => 'completed',
        ]);
    }

    public function test_revalidates_status_under_lock_inside_transaction(): void
    {
        [$appointment] = $this->makeScheduledAppointment();

        $stale = Appointment::find($appointment->id);
        $stale->status = 'scheduled';

        DB::table('triage_appointments')
            ->where('id', $appointment->id)
            ->update(['status' => 'completed']);

        $request = Request::create(
            route('triage.doctor.attend.store', $appointment),
            'POST',
            $this->appointmentPayload()
        );
        $request->headers->set('Accept', 'application/json');

        try {
            app(DoctorController::class)->store($request, $stale);
            $this->fail('Se esperaba un conflicto 409 al revalidar el estado bajo bloqueo.');
        } catch (HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }

        $this->assertDatabaseCount('triage_appointment_diagnoses', 0);
        $this->assertDatabaseHas('triage_appointments', [
            'id' => $appointment->id,
            'status' => 'completed',
        ]);
    }

    public function test_successful_completion_generates_and_uploads_pdf(): void
    {
        [$appointment] = $this->makeScheduledAppointment();

        $response = $this->post(
            route('triage.doctor.attend.store', $appointment),
            $this->appointmentPayload()
        );

        $response->assertStatus(302);

        $appointment->refresh();
        $this->assertNotNull($appointment->report_path);

        Storage::disk('pc5')->assertExists($appointment->report_path);
    }

    public function test_completion_succeeds_even_if_sftp_fails(): void
    {
        // Mock the disk to throw UnableToWriteFile to simulate SFTP failure
        Storage::shouldReceive('disk')
            ->with('pc5')
            ->andThrow(new UnableToWriteFile('Simulated failure'));

        [$appointment] = $this->makeScheduledAppointment();

        $response = $this->post(
            route('triage.doctor.attend.store', $appointment),
            $this->appointmentPayload()
        );

        // The appointment should be completed without a 500 error
        $response->assertStatus(302);
        $response->assertSessionHas('success');

        $appointment->refresh();
        $this->assertEquals('completed', $appointment->status);

        // report_path should be null because it failed
        $this->assertNull($appointment->report_path);
    }

    public function test_completion_persists_family_history_and_review_of_systems(): void
    {
        [$appointment] = $this->makeScheduledAppointment();

        $response = $this->post(
            route('triage.doctor.attend.store', $appointment),
            $this->appointmentPayload([
                'ant_family' => [
                    'cardiopatias' => 'si',
                    'diabetes' => 'no',
                    'hta' => 'si',
                    'cancer' => 'no',
                    'tuberculosis' => 'no',
                    'mentales' => 'no',
                ],
                'ant_family_other' => 'Padre con cardiopatía hipertensiva.',
                'ros' => [
                    'sentidos' => 'sin_patologia',
                    'respiratorio' => 'alterado',
                    'cardiovascular' => 'sin_patologia',
                ],
                'ros_notes' => 'Rinorrea leve.',
            ])
        );

        $response->assertStatus(302);

        $appointment->refresh();
        $this->assertSame('si', $appointment->ant_family['cardiopatias']);
        $this->assertSame('no', $appointment->ant_family['diabetes']);
        $this->assertSame('Padre con cardiopatía hipertensiva.', $appointment->ant_family_other);
        $this->assertSame('sin_patologia', $appointment->ros['sentidos']);
        $this->assertSame('alterado', $appointment->ros['respiratorio']);
        $this->assertSame('Rinorrea leve.', $appointment->ros_notes);
        $this->assertNotNull($appointment->report_path);
        Storage::disk('pc5')->assertExists($appointment->report_path);
    }

    public function test_api_completion_persists_family_history_and_review_of_systems(): void
    {
        [$appointment, $patient, $doctor] = $this->makeScheduledAppointment();

        $staff = Staff::create([
            'name' => 'Dr. Consulta',
            'email' => 'consulta.api@medtriaje.test',
            'password' => 'secret',
            'role' => StaffRole::Doctor,
            'doctor_id' => $doctor->id,
        ]);

        $response = $this->actingAs($staff, 'sanctum')->postJson(
            '/api/doctor/appointments/'.$appointment->id.'/complete',
            $this->appointmentPayload([
                'ant_family' => [
                    'cardiopatias' => 'si',
                    'hta' => 'no',
                ],
                'ant_family_other' => 'Sin otros antecedentes.',
                'ros' => [
                    'nervioso' => 'sin_patologia',
                    'respiratorio' => 'alterado',
                ],
                'ros_notes' => 'Rinorrea leve.',
            ])
        );

        $response->assertStatus(200)
            ->assertJsonPath('status', true)
            ->assertJsonPath('data.status', 'completed')
            ->assertJsonPath('data.ant_family.cardiopatias', 'si')
            ->assertJsonPath('data.ant_family.hta', 'no')
            ->assertJsonPath('data.ant_family_other', 'Sin otros antecedentes.')
            ->assertJsonPath('data.ros.nervioso', 'sin_patologia')
            ->assertJsonPath('data.ros.respiratorio', 'alterado')
            ->assertJsonPath('data.ros_notes', 'Rinorrea leve.');

        $appointment->refresh();
        $this->assertSame('si', $appointment->ant_family['cardiopatias']);
        $this->assertSame('sin_patologia', $appointment->ros['nervioso']);
        $this->assertDatabaseHas('cierres_cita', [
            'appointment_id' => $appointment->id,
            'estado_nuevo' => 'completed',
        ]);
    }

    public function test_completion_rejects_invalid_family_history_and_ros_values(): void
    {
        [$appointment] = $this->makeScheduledAppointment();

        $response = $this->post(
            route('triage.doctor.attend.store', $appointment),
            $this->appointmentPayload([
                'ant_family' => ['hta' => 'talvez'],
                'ros' => ['nervioso' => 'desconocido'],
            ])
        );

        $response->assertSessionHasErrors(['ant_family.hta', 'ros.nervioso']);
        $this->assertDatabaseHas('triage_appointments', [
            'id' => $appointment->id,
            'status' => 'scheduled',
        ]);
    }
}
