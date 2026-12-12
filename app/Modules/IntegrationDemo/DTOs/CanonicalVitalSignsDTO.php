<?php

namespace App\Modules\IntegrationDemo\DTOs;

use Illuminate\Support\Carbon;

class CanonicalVitalSignsDTO
{
    public function __construct(
        public readonly string $bloodPressure,
        public readonly int $heartRate,
        public readonly float $temperature,
        public readonly float $weightKg,
        public readonly float $heightCm,
        public readonly int $respiratoryRate,
        public readonly string $reasonForConsultation,
        public readonly Carbon $recordedAt,
        public readonly string $sourceFormat
    ) {}

    /**
     * Serializa el DTO al formato canónico estándar normalizado:
     * - Claves en snake_case
     * - Fechas en estándar ISO-8601 UTC (Zulu)
     * - Números flotantes con tipado estricto
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'blood_pressure' => $this->bloodPressure,
            'heart_rate' => $this->heartRate,
            'temperature' => (float) $this->temperature,
            'weight_kg' => (float) $this->weightKg,
            'height_cm' => (float) $this->heightCm,
            'respiratory_rate' => $this->respiratoryRate,
            'reason_for_consultation' => $this->reasonForConsultation,
            'recorded_at' => $this->recordedAt->toIso8601ZuluString(),
            'source_format' => $this->sourceFormat,
            'processed_by' => 'CanonicalVitalSignsTranslator',
        ];
    }
}
