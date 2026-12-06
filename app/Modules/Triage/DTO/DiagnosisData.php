<?php

namespace App\Modules\Triage\DTO;

final readonly class DiagnosisData
{
    public function __construct(
        public string $cie10Code,
        public string $diagnosisType,
        public bool $isPrimary = false,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            cie10Code: (string) $data['cie10_code'],
            diagnosisType: (string) $data['diagnosis_type'],
            isPrimary: (bool) ($data['is_primary'] ?? false),
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'cie10_code' => $this->cie10Code,
            'diagnosis_type' => $this->diagnosisType,
            'is_primary' => $this->isPrimary,
        ];
    }
}
