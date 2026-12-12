<?php

namespace App\Modules\IntegrationDemo\Translators;

use App\Modules\IntegrationDemo\Contracts\TranslatorInterface;
use App\Modules\IntegrationDemo\DTOs\CanonicalVitalSignsDTO;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use SimpleXMLElement;

class XmlVitalSignsTranslator implements TranslatorInterface
{
    public function translate(string $payload): CanonicalVitalSignsDTO
    {
        // Desactivar entity loader externo para prevenir vulnerabilidades XXE
        libxml_use_internal_errors(true);
        try {
            $xml = simplexml_load_string(trim($payload), SimpleXMLElement::class, LIBXML_NONET);
        } catch (\Throwable $e) {
            $xml = false;
        }

        if ($xml === false) {
            $error = libxml_get_last_error();
            libxml_clear_errors();
            $msg = $error ? trim($error->message) : 'Sintaxis XML no válida';
            // Nota arquitectural: Mensaje derivado conceptualmente a Dead Letter Queue (DLQ) por fallo de parseo.
            throw new InvalidArgumentException("El cuerpo XML no tiene un formato válido: {$msg}");
        }

        // Estructura XML esperada (dialecto de monitor clínico tipo HL7 / dispositivo médico):
        // <clinicalObservation>
        //   <deviceReading>
        //     <vitals>
        //       <bp>120/80</bp>
        //       <pulse>78</pulse>
        //       <temp unit="C">36.5</temp>
        //       <weight>72.4</weight>
        //       <height>175.0</height>
        //       <respRate>16</respRate>
        //       <clinicalNote>Evaluación de rutina preoperatoria</clinicalNote>
        //       <observationDateTime>2026/10/25 15:00:00 -05:00</observationDateTime>
        //     </vitals>
        //   </deviceReading>
        // </clinicalObservation>

        $vitals = $xml->deviceReading->vitals ?? $xml->vitals ?? null;
        if (! $vitals) {
            throw new InvalidArgumentException("Estructura XML inválida: nodo '<vitals>' o '<deviceReading><vitals>' no encontrado.");
        }

        $requiredNodes = ['bp', 'pulse', 'temp', 'weight', 'height', 'respRate', 'clinicalNote', 'observationDateTime'];
        foreach ($requiredNodes as $node) {
            if (! isset($vitals->$node) || trim((string) $vitals->$node) === '') {
                throw new InvalidArgumentException("Etiqueta XML obligatoria faltante: '<{$node}>'");
            }
        }

        try {
            // Normalización de fecha local con zona horaria a Carbon UTC
            $recordedAt = Carbon::parse((string) $vitals->observationDateTime)->utc();
        } catch (\Throwable $e) {
            throw new InvalidArgumentException("Formato de fecha u hora inválido en XML: {$vitals->observationDateTime}");
        }

        return new CanonicalVitalSignsDTO(
            bloodPressure: (string) $vitals->bp,
            heartRate: (int) $vitals->pulse,
            temperature: (float) $vitals->temp,
            weightKg: (float) $vitals->weight,
            heightCm: (float) $vitals->height,
            respiratoryRate: (int) $vitals->respRate,
            reasonForConsultation: (string) $vitals->clinicalNote,
            recordedAt: $recordedAt,
            sourceFormat: 'XML'
        );
    }
}

