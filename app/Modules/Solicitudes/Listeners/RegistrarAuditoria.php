<?php

namespace App\Modules\Solicitudes\Listeners;

use App\Modules\Solicitudes\Events\SolicitudCreada;
use App\Modules\Solicitudes\Models\SolicitudAuditoria;
use Illuminate\Support\Facades\Log;

final class RegistrarAuditoria
{
    public function handle(SolicitudCreada $evento): void
    {
        SolicitudAuditoria::create([
            'solicitud_id' => $evento->solicitudId,
            'correlation_id' => $evento->correlationId,
            'accion' => 'SolicitudCreada',
            'registrado_en' => $evento->fecha,
        ]);

        Log::info('SOLICITUD_AUDITADA', [
            'solicitud_id' => $evento->solicitudId,
            'fecha' => $evento->fecha,
            'correlation_id' => $evento->correlationId,
        ]);
    }
}
