<?php

namespace App\Modules\Triage\Events;

final class CitaCompletada
{
    public function __construct(
        public readonly int $appointmentId,
        public readonly int $doctorId,
        public readonly int $userId,
        public readonly string $estadoAnterior,
        public readonly string $estadoNuevo,
        public readonly string $completedAt,
        public readonly string $correlationId,
    ) {}
}
