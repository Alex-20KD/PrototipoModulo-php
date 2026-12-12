<?php

namespace App\Modules\IntegrationDemo\Contracts;

use App\Modules\IntegrationDemo\DTOs\CanonicalVitalSignsDTO;

interface TranslatorInterface
{
    /**
     * Traduce el payload recibido de un formato específico al modelo canónico.
     */
    public function translate(string $payload): CanonicalVitalSignsDTO;
}
