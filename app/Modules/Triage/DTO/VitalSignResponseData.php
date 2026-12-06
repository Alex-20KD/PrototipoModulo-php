<?php

namespace App\Modules\Triage\DTO;

use App\Modules\Triage\Models\VitalSign;
use JsonSerializable;

final readonly class VitalSignResponseData implements JsonSerializable
{
    public function __construct(
        public int $id,
        public int $userId,
        public string $bloodPressure,
        public int $heartRate,
        public float $weightKg,
        public float $heightCm,
        public float $temperature,
        public int $respiratoryRate,
        public string $reasonForConsultation,
        public string $status,
        public ?string $createdAt,
        public ?string $updatedAt,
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
            createdAt: $vitalSign->created_at?->toIso8601ZuluString(),
            updatedAt: $vitalSign->updated_at?->toIso8601ZuluString(),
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

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }
}
