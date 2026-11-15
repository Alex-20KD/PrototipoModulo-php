<?php

namespace App\Modules\Triage\DTO;

use App\Modules\Triage\Models\AppointmentDiagnosis;
use JsonSerializable;

final readonly class DiagnosisResponseData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public string $cie10Code,
        public string $cie10Description,
        public string $diagnosisType,
        public bool $isPrimary,
    ) {}

    public static function fromModel(AppointmentDiagnosis $diagnosis): self
    {
        return new self(
            id: (int) $diagnosis->id,
            cie10Code: (string) $diagnosis->cie10_code,
            cie10Description: (string) $diagnosis->cie10_description,
            diagnosisType: (string) $diagnosis->diagnosis_type,
            isPrimary: (bool) $diagnosis->is_primary,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'cie10_code' => $this->cie10Code,
            'cie10_description' => $this->cie10Description,
            'diagnosis_type' => $this->diagnosisType,
            'is_primary' => $this->isPrimary,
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
