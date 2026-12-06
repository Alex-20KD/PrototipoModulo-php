<?php

namespace App\Modules\Solicitudes\Controllers\Api;

use App\Modules\Solicitudes\Events\SolicitudCreada;
use App\Modules\Solicitudes\Models\Solicitud;
use App\Traits\ApiResponseTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SolicitudController
{
    use ApiResponseTrait;

    public function store(Request $request)
    {
        $validated = $request->validate([
            'asunto' => ['required', 'string', 'max:180'],
        ], [
            'asunto.required' => 'El asunto de la solicitud es obligatorio.',
            'asunto.string' => 'El asunto debe ser texto.',
            'asunto.max' => 'El asunto no puede superar 180 caracteres.',
        ]);

        $correlationId = (string) Str::uuid();

        $solicitud = DB::transaction(fn (): Solicitud => Solicitud::create([
            'asunto' => $validated['asunto'],
            'correlation_id' => $correlationId,
        ]));

        $fecha = now()->format('Y-m-d\TH:i:s.uP');

        event(new SolicitudCreada(
            solicitudId: $solicitud->id,
            fecha: $fecha,
            correlationId: $correlationId,
        ));

        return $this->created('Solicitud creada y procesada por sus consumidores', [
            'solicitud_id' => $solicitud->id,
            'asunto' => $solicitud->asunto,
            'fecha' => $fecha,
            'correlation_id' => $correlationId,
        ]);
    }

    public function seguimiento(string $correlationId)
    {
        $solicitud = Solicitud::with(['auditoria', 'notificacion'])
            ->where('correlation_id', $correlationId)
            ->firstOrFail();

        return $this->ok('Seguimiento de la solicitud', [
            'solicitud_id' => $solicitud->id,
            'asunto' => $solicitud->asunto,
            'fecha' => $solicitud->created_at->format('Y-m-d\TH:i:s.uP'),
            'correlation_id' => $solicitud->correlation_id,
            'reacciones' => [
                'auditoria' => $solicitud->auditoria,
                'notificacion_simulada' => $solicitud->notificacion,
            ],
        ]);
    }
}
