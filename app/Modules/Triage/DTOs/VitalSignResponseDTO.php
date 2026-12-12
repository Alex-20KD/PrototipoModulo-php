<?php

namespace App\Modules\Triage\DTOs;

use App\Modules\Triage\Models\VitalSign;

/**
 * DTO de salida para el registro de signos vitales.
 *
 * Serializa el modelo VitalSign al contrato de respuesta compartido por los
 * clientes web y móvil: claves snake_case, números tipados y fechas ISO-8601
 * en UTC (sufijo Z).
 */
final class VitalSignResponseDTO
{
    public function __construct(
        public readonly int $id,
        public readonly int $userId,
        public readonly string $bloodPressure,
        public readonly int $heartRate,
        public readonly float $weightKg,
        public readonly float $heightCm,
        public readonly float $temperature,
        public readonly int $respiratoryRate,
        public readonly string $reasonForConsultation,
        public readonly string $status,
        public readonly string $createdAt,
        public readonly string $updatedAt,
    ) {}

    public static function fromModel(VitalSign $vitalSign): self
    {
        return new self(
            id: (int) $vitalSign->id,
            userId: (int) $vitalSign->user_id,
            bloodPressure: (string) $vitalSign->blood_pressure,
            heartRate: (int) $vitalSign->heart_rate,
            weightKg: (float) $vitalSign->weight_kg,
            heightCm: (float) $vitalSign->height_cm,
            temperature: (float) $vitalSign->temperature,
            respiratoryRate: (int) $vitalSign->respiratory_rate,
            reasonForConsultation: (string) $vitalSign->reason_for_consultation,
            status: (string) $vitalSign->status,
            createdAt: $vitalSign->created_at?->toIso8601ZuluString() ?? '',
            updatedAt: $vitalSign->updated_at?->toIso8601ZuluString() ?? '',
        );
    }

    /**
     * Representación del contrato de respuesta (claves snake_case).
     *
     * @return array<string, int|float|string>
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'blood_pressure' => $this->bloodPressure,
            'heart_rate' => $this->heartRate,
            'weight_kg' => $this->weightKg,
            'height_cm' => $this->heightCm,
            'temperature' => $this->temperature,
            'respiratory_rate' => $this->respiratoryRate,
            'reason_for_consultation' => $this->reasonForConsultation,
            'status' => $this->status,
            'created_at' => $this->createdAt,
            'updated_at' => $this->updatedAt,
        ];
    }
}
