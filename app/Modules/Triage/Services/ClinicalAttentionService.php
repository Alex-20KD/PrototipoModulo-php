<?php

namespace App\Modules\Triage\Services;

use App\Exceptions\AppointmentAlreadyCompletedException;
use App\Modules\Triage\DTO\ClinicalAttentionData;
use App\Modules\Triage\Models\Appointment;
use App\Modules\Triage\Models\AppointmentDiagnosis;
use App\Modules\Triage\Models\Cie10;
use App\Modules\Triage\Models\Prescription;
use Illuminate\Support\Facades\DB;

class ClinicalAttentionService
{
    public function complete(Appointment $appointment, ClinicalAttentionData $data): Appointment
    {
        $primaryDiagnosis = $data->diagnoses[0];
        $primaryCie10 = Cie10::where('code', $primaryDiagnosis->cie10Code)->firstOrFail();

        $conflict = false;

        DB::transaction(function () use ($appointment, $data, $primaryCie10, $primaryDiagnosis, &$conflict): void {
            /** @var Appointment $locked */
            $locked = Appointment::whereKey($appointment->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'completed') {
                $conflict = true;

                return;
            }

            $locked->update(array_merge($data->appointmentAttributes(), [
                'cie10_code' => $primaryCie10->code,
                'cie10_description' => $primaryCie10->description,
                'diagnosis_type' => $primaryDiagnosis->diagnosisType,
                'status' => 'completed',
            ]));

            $locked->diagnoses()->delete();
            $locked->prescriptions()->delete();

            foreach ($data->diagnoses as $index => $diagnosis) {
                $cie10 = Cie10::where('code', $diagnosis->cie10Code)->first();

                AppointmentDiagnosis::create([
                    'appointment_id' => $locked->id,
                    'cie10_code' => $diagnosis->cie10Code,
                    'cie10_description' => $cie10?->description ?? '',
                    'diagnosis_type' => $diagnosis->diagnosisType,
                    'is_primary' => $index === 0,
                ]);
            }

            foreach ($data->prescriptions as $prescription) {
                Prescription::create([
                    'appointment_id' => $locked->id,
                    'generic_name' => $prescription->genericName,
                    'concentration' => $prescription->concentration,
                    'form' => $prescription->form,
                    'quantity' => $prescription->quantity,
                    'indications' => $prescription->indications,
                ]);
            }
        });

        if ($conflict) {
            throw AppointmentAlreadyCompletedException::forAppointment((int) $appointment->id);
        }

        return $appointment->refresh()->load(['vitalSigns', 'diagnoses', 'prescriptions']);
    }
}
