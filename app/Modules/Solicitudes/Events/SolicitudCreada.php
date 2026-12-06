<?php

namespace App\Modules\Solicitudes\Events;

final class SolicitudCreada
{
    public function __construct(
        public readonly int $solicitudId,
        public readonly string $fecha,
        public readonly string $correlationId,
    ) {}
}
