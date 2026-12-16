<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Triage\Models\Doctor;
use App\Modules\Triage\Models\VitalSign;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $patient1 = User::updateOrCreate(
            ['cedula' => '0102030405'],
            [
                'nombres' => 'María García López',
                'edad' => 34,
                'sexo' => 'Femenino',
                'contacto' => '0991234567',
            ],
        );

        User::updateOrCreate(
            ['cedula' => '0605040302'],
            [
                'nombres' => 'Juan Pérez Martínez',
                'edad' => 45,
                'sexo' => 'Masculino',
                'contacto' => '0987654321',
            ],
        );

        User::updateOrCreate(
            ['cedula' => '1710203040'],
            [
                'nombres' => 'Ana Torres Ruiz',
                'edad' => 28,
                'sexo' => 'Femenino',
                'contacto' => '0976543210',
            ],
        );

        User::updateOrCreate(
            ['cedula' => '0923456781'],
            [
                'nombres' => 'Luis Fernando Castillo Vega',
                'edad' => 41,
                'sexo' => 'Masculino',
                'contacto' => '0981122334',
            ],
        );

        User::updateOrCreate(
            ['cedula' => '1804567892'],
            [
                'nombres' => 'Sofía Elizabeth Morales Paredes',
                'edad' => 31,
                'sexo' => 'Femenino',
                'contacto' => '0995566778',
            ],
        );

        User::updateOrCreate(
            ['cedula' => '1312345679'],
            [
                'nombres' => 'Carlos Andrés Jiménez Salazar',
                'edad' => 52,
                'sexo' => 'Masculino',
                'contacto' => '0967788990',
            ],
        );

        User::updateOrCreate(
            ['cedula' => '1723456785'],
            [
                'nombres' => 'Valentina Nicole Herrera Suárez',
                'edad' => 24,
                'sexo' => 'Femenino',
                'contacto' => '0956677889',
            ],
        );

        User::updateOrCreate(
            ['cedula' => '0704567893'],
            [
                'nombres' => 'Jorge Enrique Ramírez Ortiz',
                'edad' => 60,
                'sexo' => 'Masculino',
                'contacto' => '0944455667',
            ],
        );

        Doctor::updateOrCreate(
            ['nombres' => 'Dr. Carlos Mendoza'],
            ['especialidad' => 'Medicina General'],
        );

        Doctor::updateOrCreate(
            ['nombres' => 'Dra. Lucía Ramírez'],
            ['especialidad' => 'Medicina Interna'],
        );

        Doctor::updateOrCreate(
            ['nombres' => 'Dr. Andrés Villacís Mora'],
            ['especialidad' => 'Cardiología'],
        );

        Doctor::updateOrCreate(
            ['nombres' => 'Dra. Paula Cárdenas León'],
            ['especialidad' => 'Pediatría'],
        );

        Doctor::updateOrCreate(
            ['nombres' => 'Dr. Ricardo Peña Herrera'],
            ['especialidad' => 'Traumatología'],
        );

        VitalSign::updateOrCreate(
            [
                'user_id' => $patient1->id,
                'status' => 'pending',
            ],
            [
                'blood_pressure' => '120/80',
                'weight_kg' => 65.50,
                'height_cm' => 160.00,
                'temperature' => 36.5,
                'heart_rate' => 72,
                'respiratory_rate' => 16,
                'reason_for_consultation' => 'Dolor de cabeza persistente desde hace 3 días',
            ],
        );

        $this->call(Cie10Seeder::class);
        $this->call(MedicationSeeder::class);
        $this->call(StaffSeeder::class);
    }
}
