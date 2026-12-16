<?php

namespace Database\Seeders;

use App\Enums\StaffRole;
use App\Models\Staff;
use App\Modules\Triage\Models\Doctor;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StaffSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $doctors = [
            ['nombres' => 'Dr. Carlos Mendoza', 'especialidad' => 'Medicina General'],
            ['nombres' => 'Dra. Lucía Ramírez', 'especialidad' => 'Medicina Interna'],
            ['nombres' => 'Dr. Andrés Villacís Mora', 'especialidad' => 'Cardiología'],
            ['nombres' => 'Dra. Paula Cárdenas León', 'especialidad' => 'Pediatría'],
            ['nombres' => 'Dr. Ricardo Peña Herrera', 'especialidad' => 'Traumatología'],
        ];

        $doctorIds = [];

        foreach ($doctors as $doctor) {
            $model = Doctor::updateOrCreate(
                ['nombres' => $doctor['nombres']],
                ['especialidad' => $doctor['especialidad']]
            );

            $doctorIds[$doctor['nombres']] = $model->id;
        }

        $staff = [
            [
                'name' => 'Enfermera Demo',
                'email' => 'enfermera@medtriaje.test',
                'role' => StaffRole::Nurse,
                'doctor' => null,
            ],
            [
                'name' => 'Lic. Gabriela Sánchez Torres',
                'email' => 'enfermera2@medtriaje.test',
                'role' => StaffRole::Nurse,
                'doctor' => null,
            ],
            [
                'name' => 'Lic. Daniela Paredes Molina',
                'email' => 'enfermera3@medtriaje.test',
                'role' => StaffRole::Nurse,
                'doctor' => null,
            ],
            [
                'name' => 'Recepcionista Demo',
                'email' => 'recepcion@medtriaje.test',
                'role' => StaffRole::Reception,
                'doctor' => null,
            ],
            [
                'name' => 'Andrea Solórzano Pérez',
                'email' => 'recepcion2@medtriaje.test',
                'role' => StaffRole::Reception,
                'doctor' => null,
            ],
            [
                'name' => 'Miguel Ángel Mendoza Ríos',
                'email' => 'recepcion3@medtriaje.test',
                'role' => StaffRole::Reception,
                'doctor' => null,
            ],
            [
                'name' => 'Dr. Carlos Mendoza',
                'email' => 'medico@medtriaje.test',
                'role' => StaffRole::Doctor,
                'doctor' => 'Dr. Carlos Mendoza',
            ],
            [
                'name' => 'Dra. Lucía Ramírez',
                'email' => 'medico2@medtriaje.test',
                'role' => StaffRole::Doctor,
                'doctor' => 'Dra. Lucía Ramírez',
            ],
            [
                'name' => 'Dr. Andrés Villacís Mora',
                'email' => 'medico3@medtriaje.test',
                'role' => StaffRole::Doctor,
                'doctor' => 'Dr. Andrés Villacís Mora',
            ],
            [
                'name' => 'Dra. Paula Cárdenas León',
                'email' => 'medico4@medtriaje.test',
                'role' => StaffRole::Doctor,
                'doctor' => 'Dra. Paula Cárdenas León',
            ],
            [
                'name' => 'Dr. Ricardo Peña Herrera',
                'email' => 'medico5@medtriaje.test',
                'role' => StaffRole::Doctor,
                'doctor' => 'Dr. Ricardo Peña Herrera',
            ],
        ];

        foreach ($staff as $row) {
            Staff::updateOrCreate(
                ['email' => $row['email']],
                [
                    'name' => $row['name'],
                    'password' => Hash::make('password123'),
                    'role' => $row['role'],
                    'doctor_id' => $row['doctor'] ? ($doctorIds[$row['doctor']] ?? null) : null,
                ]
            );
        }
    }
}
