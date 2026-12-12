<?php

namespace App\Modules\IntegrationDemo\Translators;

use App\Modules\IntegrationDemo\Contracts\TranslatorInterface;
use App\Modules\IntegrationDemo\DTOs\CanonicalVitalSignsDTO;
use Illuminate\Support\Carbon;
use InvalidArgumentException;

class CsvVitalSignsTranslator implements TranslatorInterface
{
    public function translate(string $payload): CanonicalVitalSignsDTO
    {
        $lines = preg_split('/\r\n|\r|\n/', trim($payload));
        $lines = array_values(array_filter($lines, fn ($l) => trim($l) !== ''));

        if (count($lines) < 2) {
            // Nota arquitectural: Mensajes sin cabecera y datos se derivarían a Dead Letter Queue (DLQ).
            throw new InvalidArgumentException('El archivo CSV debe contener al menos una fila de cabeceras y una fila de datos.');
        }

        // Dialecto CSV de exportación de tensiómetro / equipo portátil:
        // presion_art,frec_card,temperatura_c,peso,estatura,frec_resp,motivo_atencion,fecha_registro
        $headers = str_getcsv(trim($lines[0]));
        $headers = array_map(fn ($h) => trim(strtolower($h)), $headers);

        $row = str_getcsv(trim($lines[1]));
        if (count($headers) !== count($row)) {
            throw new InvalidArgumentException('Inconsistencia en CSV: el número de columnas ('.count($row).') no coincide con las cabeceras ('.count($headers).').');
        }

        $data = array_combine($headers, $row);

        $requiredHeaders = [
            'presion_art',
            'frec_card',
            'temperatura_c',
            'peso',
            'estatura',
            'frec_resp',
            'motivo_atencion',
            'fecha_registro',
        ];

        foreach ($requiredHeaders as $req) {
            if (! array_key_exists($req, $data) || trim($data[$req]) === '') {
                throw new InvalidArgumentException("Columna CSV obligatoria faltante o vacía: '{$req}'");
            }
        }

        try {
            // Formato de fecha típico de CSV exportado en español: '25-10-2026 15:00:00' o '2026-10-25 15:00:00'
            $recordedAt = Carbon::parse($data['fecha_registro'], 'America/Guayaquil')->utc();
        } catch (\Throwable $e) {
            throw new InvalidArgumentException("Formato de fecha inválido en CSV: {$data['fecha_registro']}");
        }

        return new CanonicalVitalSignsDTO(
            bloodPressure: trim($data['presion_art']),
            heartRate: (int) trim($data['frec_card']),
            temperature: (float) trim($data['temperatura_c']),
            weightKg: (float) trim($data['peso']),
            heightCm: (float) trim($data['estatura']),
            respiratoryRate: (int) trim($data['frec_resp']),
            reasonForConsultation: trim($data['motivo_atencion']),
            recordedAt: $recordedAt,
            sourceFormat: 'CSV'
        );
    }
}
