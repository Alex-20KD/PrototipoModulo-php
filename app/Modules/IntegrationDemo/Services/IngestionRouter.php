<?php

namespace App\Modules\IntegrationDemo\Services;

use App\Modules\IntegrationDemo\Contracts\TranslatorInterface;
use App\Modules\IntegrationDemo\Translators\CsvVitalSignsTranslator;
use App\Modules\IntegrationDemo\Translators\JsonVitalSignsTranslator;
use App\Modules\IntegrationDemo\Translators\XmlVitalSignsTranslator;
use Illuminate\Http\Request;
use InvalidArgumentException;

/**
 * Patrón Content-Based Router (EIP)
 *
 * Examina los metadatos del mensaje entrante (Content-Type o parámetro explícito de formato)
 * y enruta el payload al Traductor (Message Translator) especializado correspondiente.
 */
class IngestionRouter
{
    /**
     * @var array<string, class-string<TranslatorInterface>>
     */
    protected array $translators = [
        'json' => JsonVitalSignsTranslator::class,
        'xml' => XmlVitalSignsTranslator::class,
        'csv' => CsvVitalSignsTranslator::class,
    ];

    /**
     * Resuelve el traductor apropiado a partir de la petición HTTP.
     *
     * @throws InvalidArgumentException Si el formato es desconocido o no soportado.
     */
    public function resolve(Request $request): TranslatorInterface
    {
        $format = $this->detectFormat($request);

        if (! isset($this->translators[$format])) {
            // Nota arquitectural: Un mensaje con formato no enrutable
            // se dirigiría conceptualmente al Dead Letter Channel (DLQ).
            $supported = implode(', ', array_keys($this->translators));
            throw new InvalidArgumentException("Formato no soportado o desconocido: '{$format}'. Formatos permitidos: [{$supported}].");
        }

        $translatorClass = $this->translators[$format];

        return new $translatorClass;
    }

    /**
     * Detecta el formato basándose en Content-Type o parámetro 'format'.
     */
    protected function detectFormat(Request $request): string
    {
        // 1. Si viene como parámetro explícito en la query o en la URL
        if ($request->has('format')) {
            return strtolower(trim((string) $request->query('format')));
        }

        // 2. Basado en la cabecera Content-Type
        $contentType = strtolower((string) $request->header('Content-Type', ''));

        if (str_contains($contentType, 'application/json')) {
            return 'json';
        }

        if (str_contains($contentType, 'application/xml') || str_contains($contentType, 'text/xml')) {
            return 'xml';
        }

        if (str_contains($contentType, 'text/csv') || str_contains($contentType, 'application/csv')) {
            return 'csv';
        }

        // 3. Inspección heurística del contenido inicial si no hay header específico
        $body = trim($request->getContent());
        if (str_starts_with($body, '{') || str_starts_with($body, '[')) {
            return 'json';
        }
        if (str_starts_with($body, '<')) {
            return 'xml';
        }

        return 'unknown';
    }
}
