<?php

namespace App\Modules\Triage\DTOs;

/**
 * DTO de entrada para el registro de signos vitales.
 *
 * Deserializa el arreglo ya validado por StoreVitalSignApiRequest y lo
 * convierte en un objeto tipado. De esta forma el controlador no manipula
 * arreglos sueltos y el contrato de entrada queda explícito.
 */
final class VitalSignRequestDTO
{
    public function __construct(
        public readonly int $userId,
        public readonly string $bloodPressure,
        public readonly int $heartRate,
        public readonly float $weightKg,
        public readonly float $heightCm,
        public readonly float $temperature,
        public readonly int $respiratoryRate,
        public readonly string $reasonForConsultation,
    ) {}

    /**
     * Deserializa el resultado de $request->validated().
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            userId: (int) $data['user_id'],
            bloodPressure: (string) $data['blood_pressure'],
            heartRate: (int) $data['heart_rate'],
            weightKg: (float) $data['weight_kg'],
            heightCm: (float) $data['height_cm'],
            temperature: (float) $data['temperature'],
            respiratoryRate: (int) $data['respiratory_rate'],
            reasonForConsultation: (string) $data['reason_for_consultation'],
        );
    }

    /**
     * Serializa el DTO a los atributos persistibles del modelo VitalSign.
     *
     * @return array<string, int|float|string>
     */
    public function toModelAttributes(string $status = 'pending'): array
    {
        return [
            'user_id' => $this->userId,
            'blood_pressure' => $this->bloodPressure,
            'heart_rate' => $this->heartRate,
            'weight_kg' => $this->weightKg,
            'height_cm' => $this->heightCm,
            'temperature' => $this->temperature,
            'respiratory_rate' => $this->respiratoryRate,
            'reason_for_consultation' => $this->reasonForConsultation,
            'status' => $status,
        ];
    }

    /**
     * Representación del contrato de solicitud (claves snake_case).
     *
     * @return array<string, int|float|string>
     */
    public function toArray(): array
    {
        return [
            'user_id' => $this->userId,
            'blood_pressure' => $this->bloodPressure,
            'heart_rate' => $this->heartRate,
            'weight_kg' => $this->weightKg,
            'height_cm' => $this->heightCm,
            'temperature' => $this->temperature,
            'respiratory_rate' => $this->respiratoryRate,
            'reason_for_consultation' => $this->reasonForConsultation,
        ];
    }
}
