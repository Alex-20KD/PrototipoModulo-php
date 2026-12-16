<?php

namespace App\Modules\Triage\DTO;

use App\Modules\Triage\Support\ClinicalSections;
use Illuminate\Http\Request;
use JsonSerializable;

final readonly class ClinicalAttentionData implements JsonSerializable
{
    /**
     * @param  DiagnosisData[]  $diagnoses
     * @param  string[]  $antChronic
     * @param  array<string, string>  $antFamily
     * @param  array<string, string>  $ros
     * @param  PrescriptionData[]  $prescriptions
     */
    public function __construct(
        public string $anamnesis,
        public ?string $physicalExam,
        public array $diagnoses,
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
        public array $prescriptions,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $diagnoses = array_map(
            fn (array $diagnosis): DiagnosisData => DiagnosisData::fromArray($diagnosis),
            $data['diagnoses'] ?? [],
        );

        $prescriptions = array_map(
            fn (array $prescription): PrescriptionData => PrescriptionData::fromArray($prescription),
            is_array($data['prescriptions'] ?? null) ? $data['prescriptions'] : [],
        );

        return new self(
            anamnesis: (string) $data['anamnesis'],
            physicalExam: self::nullableString($data['physical_exam'] ?? null),
            diagnoses: $diagnoses,
            antHta: (bool) ($data['ant_hta'] ?? false),
            antHtaYears: self::nullableInt($data['ant_hta_years'] ?? null),
            antHtaTreatment: (bool) ($data['ant_hta_treatment'] ?? false),
            antHtaMedication: self::nullableString($data['ant_hta_medication'] ?? null),
            antDm: (bool) ($data['ant_dm'] ?? false),
            antDmYears: self::nullableInt($data['ant_dm_years'] ?? null),
            antDmTreatment: (bool) ($data['ant_dm_treatment'] ?? false),
            antDmMedication: self::nullableString($data['ant_dm_medication'] ?? null),
            antChronic: is_array($data['ant_chronic'] ?? null)
                ? array_values(array_map('strval', $data['ant_chronic']))
                : [],
            antChronicOther: self::nullableString($data['ant_chronic_other'] ?? null),
            antObservations: self::nullableString($data['ant_observations'] ?? null),
            antFamily: ClinicalSections::filterFamily($data['ant_family'] ?? null),
            antFamilyOther: self::nullableString($data['ant_family_other'] ?? null),
            ros: ClinicalSections::filterRos($data['ros'] ?? null),
            rosNotes: self::nullableString($data['ros_notes'] ?? null),
            prescriptions: $prescriptions,
        );
    }

    public static function fromRequest(Request $request): self
    {
        return self::fromArray($request->validated());
    }

    public static function fromJson(string $json): self
    {
        /** @var array<string, mixed> $data */
        $data = json_decode($json, true, 512, JSON_THROW_ON_ERROR);

        return self::fromArray($data);
    }

    /**
     * @return array<string, mixed>
     */
    public function appointmentAttributes(): array
    {
        return [
            'anamnesis' => $this->anamnesis,
            'physical_exam' => $this->physicalExam,
            'ant_hta' => $this->antHta,
            'ant_hta_years' => $this->antHta ? $this->antHtaYears : null,
            'ant_hta_treatment' => $this->antHta ? $this->antHtaTreatment : false,
            'ant_hta_medication' => $this->antHta && $this->antHtaTreatment ? $this->antHtaMedication : null,
            'ant_dm' => $this->antDm,
            'ant_dm_years' => $this->antDm ? $this->antDmYears : null,
            'ant_dm_treatment' => $this->antDm ? $this->antDmTreatment : false,
            'ant_dm_medication' => $this->antDm && $this->antDmTreatment ? $this->antDmMedication : null,
            'ant_chronic' => $this->antChronic,
            'ant_chronic_other' => in_array('otra', $this->antChronic, true) ? $this->antChronicOther : null,
            'ant_observations' => $this->antObservations,
            'ant_family' => $this->antFamily !== [] ? $this->antFamily : null,
            'ant_family_other' => $this->antFamilyOther,
            'ros' => $this->ros !== [] ? $this->ros : null,
            'ros_notes' => $this->rosNotes,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'anamnesis' => $this->anamnesis,
            'physical_exam' => $this->physicalExam,
            'diagnoses' => array_map(
                fn (DiagnosisData $diagnosis): array => $diagnosis->toArray(),
                $this->diagnoses,
            ),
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
            'prescriptions' => array_map(
                fn (PrescriptionData $prescription): array => $prescription->toArray(),
                $this->prescriptions,
            ),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    private static function nullableString(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : (string) $value;
    }

    private static function nullableInt(mixed $value): ?int
    {
        return $value === null || $value === '' ? null : (int) $value;
    }
}
