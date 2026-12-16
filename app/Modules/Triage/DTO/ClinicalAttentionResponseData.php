<?php

namespace App\Modules\Triage\DTO;

use App\Modules\Triage\Models\Appointment;
use App\Modules\Triage\Models\AppointmentDiagnosis;
use App\Modules\Triage\Models\Prescription;
use JsonSerializable;

final readonly class ClinicalAttentionResponseData implements JsonSerializable
{
    /**
     * @param  string[]  $antChronic
     * @param  array<string, string>  $antFamily
     * @param  array<string, string>  $ros
     * @param  DiagnosisResponseData[]  $diagnoses
     * @param  PrescriptionResponseData[]  $prescriptions
     */
    public function __construct(
        public int $id,
        public int $userId,
        public int $doctorId,
        public ?int $vitalSignsId,
        public string $appointmentDate,
        public string $status,
        public string $anamnesis,
        public ?string $physicalExam,
        public string $cie10Code,
        public string $cie10Description,
        public string $diagnosisType,
        public string $diagnosisTypeLabel,
        public bool $antHta,
        public ?int $antHtaYears,
        public bool $antHtaTreatment,
        public ?string $antHtaMedication,
        public bool $antDm,
        public ?int $antDmYears,
        public bool $antDmTreatment,
        public ?string $antDmMedication,
        public array $antChronic,
        public ?string $antChronicOther,
        public ?string $antObservations,
        public array $antFamily,
        public ?string $antFamilyOther,
        public array $ros,
        public ?string $rosNotes,
        public ?VitalSignResponseData $vitalSigns,
        public array $diagnoses,
        public array $prescriptions,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}

    public static function fromModel(Appointment $appointment): self
    {
        $appointment->loadMissing(['vitalSigns', 'diagnoses', 'prescriptions']);

        return new self(
            id: (int) $appointment->id,
            userId: (int) $appointment->user_id,
            doctorId: (int) $appointment->doctor_id,
            vitalSignsId: $appointment->vital_signs_id !== null ? (int) $appointment->vital_signs_id : null,
            appointmentDate: (string) $appointment->appointment_date?->toIso8601ZuluString(),
            status: (string) $appointment->status,
            anamnesis: (string) $appointment->anamnesis,
            physicalExam: $appointment->physical_exam,
            cie10Code: (string) $appointment->cie10_code,
            cie10Description: (string) $appointment->cie10_description,
            diagnosisType: (string) $appointment->diagnosis_type,
            diagnosisTypeLabel: (string) $appointment->diagnosis_type_label,
            antHta: (bool) $appointment->ant_hta,
            antHtaYears: $appointment->ant_hta_years !== null ? (int) $appointment->ant_hta_years : null,
            antHtaTreatment: (bool) $appointment->ant_hta_treatment,
            antHtaMedication: $appointment->ant_hta_medication,
            antDm: (bool) $appointment->ant_dm,
            antDmYears: $appointment->ant_dm_years !== null ? (int) $appointment->ant_dm_years : null,
            antDmTreatment: (bool) $appointment->ant_dm_treatment,
            antDmMedication: $appointment->ant_dm_medication,
            antChronic: is_array($appointment->ant_chronic) ? array_values($appointment->ant_chronic) : [],
            antChronicOther: $appointment->ant_chronic_other,
            antObservations: $appointment->ant_observations,
            antFamily: is_array($appointment->ant_family) ? $appointment->ant_family : [],
            antFamilyOther: $appointment->ant_family_other,
            ros: is_array($appointment->ros) ? $appointment->ros : [],
            rosNotes: $appointment->ros_notes,
            vitalSigns: $appointment->vitalSigns !== null
                ? VitalSignResponseData::fromModel($appointment->vitalSigns)
                : null,
            diagnoses: $appointment->diagnoses
                ->map(fn (AppointmentDiagnosis $diagnosis): DiagnosisResponseData => DiagnosisResponseData::fromModel($diagnosis))
                ->values()
                ->all(),
            prescriptions: $appointment->prescriptions
                ->map(fn (Prescription $prescription): PrescriptionResponseData => PrescriptionResponseData::fromModel($prescription))
                ->values()
                ->all(),
            createdAt: $appointment->created_at?->toIso8601ZuluString(),
            updatedAt: $appointment->updated_at?->toIso8601ZuluString(),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'doctor_id' => $this->doctorId,
            'vital_signs_id' => $this->vitalSignsId,
            'appointment_date' => $this->appointmentDate,
            'status' => $this->status,
            'anamnesis' => $this->anamnesis,
            'physical_exam' => $this->physicalExam,
            'cie10_code' => $this->cie10Code,
            'cie10_description' => $this->cie10Description,
            'diagnosis_type' => $this->diagnosisType,
            'diagnosis_type_label' => $this->diagnosisTypeLabel,
            'ant_hta' => $this->antHta,
            'ant_hta_years' => $this->antHtaYears,
            'ant_hta_treatment' => $this->antHtaTreatment,
            'ant_hta_medication' => $this->antHtaMedication,
            'ant_dm' => $this->antDm,
            'ant_dm_years' => $this->antDmYears,
            'ant_dm_treatment' => $this->antDmTreatment,
            'ant_dm_medication' => $this->antDmMedication,
            'ant_chronic' => $this->antChronic,
            'ant_chronic_other' => $this->antChronicOther,
            'ant_observations' => $this->antObservations,
            'ant_family' => $this->antFamily,
            'ant_family_other' => $this->antFamilyOther,
            'ros' => $this->ros,
            'ros_notes' => $this->rosNotes,
            'vital_signs' => $this->vitalSigns?->toArray(),
            'diagnoses' => array_map(
                fn (DiagnosisResponseData $diagnosis): array => $diagnosis->toArray(),
                $this->diagnoses,
            ),
            'prescriptions' => array_map(
                fn (PrescriptionResponseData $prescription): array => $prescription->toArray(),
                $this->prescriptions,
            ),
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
