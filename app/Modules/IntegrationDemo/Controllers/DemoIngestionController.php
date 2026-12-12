<?php

namespace App\Modules\IntegrationDemo\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\IntegrationDemo\Services\IngestionRouter;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class DemoIngestionController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        protected IngestionRouter $router
    ) {}

    /**
     * Endpoint de demostración: Content-Based Router + Message Translators + Canonical Data Model.
     *
     * Recibe payloads en JSON, XML o CSV y devuelve siempre el modelo canónico unificado.
     */
    public function ingest(Request $request): JsonResponse
    {
        $payload = $request->getContent();

        if (trim($payload) === '') {
            return $this->error(
                'El cuerpo de la petición está vacío. Debe enviar un payload en formato JSON, XML o CSV.',
                400
            );
        }

        try {
            // 1. Router basado en contenido selecciona el traductor
            $translator = $this->router->resolve($request);

            // 2. Traductor parsea el dialecto de origen y normaliza al DTO Canónico
            $canonicalDTO = $translator->translate($payload);

            // 3. Respuesta uniforme canónica mediante ApiResponseTrait
            return $this->ok(
                'Datos de signos vitales traducidos y normalizados con éxito al modelo canónico',
                $canonicalDTO->toArray()
            );
        } catch (InvalidArgumentException $e) {
            // En caso de formato desconocido, campos faltantes o datos mal formados,
            // se responde con error descriptivo y código 422 Unprocessable Entity
            return $this->error(
                'Fallo en la traducción/normalización del payload: '.$e->getMessage(),
                422,
                [
                    'error_type' => 'TranslationValidationError',
                    'note' => 'En arquitectura EIP de producción, este mensaje se derivaría a Dead Letter Queue (DLQ) para auditoría.',
                ]
            );
        } catch (\Throwable $e) {
            return $this->error(
                'Error inesperado al procesar el mensaje: '.$e->getMessage(),
                500
            );
        }
    }
}

