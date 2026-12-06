<?php

namespace App\Modules\Solicitudes\Listeners;

use App\Modules\Solicitudes\Events\SolicitudCreada;
use App\Modules\Solicitudes\Models\SolicitudNotificacion;
use Illuminate\Support\Facades\Log;

final class NotificarResponsable
{
    public function handle(SolicitudCreada $evento): void
    {
        SolicitudNotificacion::create([
            'solicitud_id' => $evento->solicitudId,
            'correlation_id' => $evento->correlationId,
            'destinatario' => 'responsable-demo',
            'mensaje' => 'Solicitud #'.$evento->solicitudId.' recibida.',
            'estado' => 'simulada',
            'simulada_en' => $evento->fecha,
        ]);

        Log::info('SOLICITUD_NOTIFICACION_SIMULADA', [
            'solicitud_id' => $evento->solicitudId,
            'fecha' => $evento->fecha,
            'correlation_id' => $evento->correlationId,
            'destinatario' => 'responsable-demo',
        ]);
    }
}
