<?php

namespace App\Modules\IntegrationDemo\Translators;

use App\Modules\IntegrationDemo\Contracts\TranslatorInterface;
use App\Modules\IntegrationDemo\DTOs\CanonicalVitalSignsDTO;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use JsonException;

class JsonVitalSignsTranslator implements TranslatorInterface
{
    public function translate(string $payload): CanonicalVitalSignsDTO
    {
        try {
            $data = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            // Nota arquitectural: En una arquitectura EIP completa, los mensajes corruptos
            // se derivarían a un Dead Letter Channel (Dead Letter Queue - DLQ) para inspección manual.
            throw new InvalidArgumentException("El cuerpo JSON no tiene un formato válido: {$e->getMessage()}");
        }

        if (! is_array($data)) {
            throw new InvalidArgumentException('El payload JSON debe ser un objeto.');
        }

        // Validación de campos obligatorios en el dialecto JSON (camelCase de aplicación moderna)
        $required = ['bloodPressure', 'heartRate', 'temperature', 'weightKg', 'heightCm', 'respiratoryRate', 'reason', 'timestamp'];
        foreach ($required as $field) {
            if (! isset($data[$field])) {
                throw new InvalidArgumentException("Campo obligatorio faltante en payload JSON: '{$field}'");
            }
        }

        try {
            // Normalización de fecha a Carbon UTC (soporta timestamps epoch en segundos o milisegundos)
            $recordedAt = is_numeric($data['timestamp'])
                ? Carbon::createFromTimestampUTC((int) ($data['timestamp'] > 9999999999 ? $data['timestamp'] / 1000 : $data['timestamp']))
                : Carbon::parse($data['timestamp'])->utc();
        } catch (\Throwable $e) {
            throw new InvalidArgumentException("Formato de fecha inválido en JSON: {$data['timestamp']}");
        }

        return new CanonicalVitalSignsDTO(
            bloodPressure: (string) $data['bloodPressure'],
            heartRate: (int) $data['heartRate'],
            temperature: (float) $data['temperature'],
            weightKg: (float) $data['weightKg'],
            heightCm: (float) $data['heightCm'],
            respiratoryRate: (int) $data['respiratoryRate'],
            reasonForConsultation: (string) $data['reason'],
            recordedAt: $recordedAt,
            sourceFormat: 'JSON'
        );
    }
}
