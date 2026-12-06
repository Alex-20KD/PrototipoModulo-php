<?php

namespace App\Modules\Triage\Listeners;

use App\Modules\Triage\Events\CitaCompletada;
use App\Modules\Triage\Models\CierreCita;
use Illuminate\Support\Facades\Log;

final class RegistrarCierreCita
{
    public function handle(CitaCompletada $evento): void
    {
        CierreCita::create([
            'appointment_id' => $evento->appointmentId,
            'doctor_id' => $evento->doctorId,
            'user_id' => $evento->userId,
            'estado_anterior' => $evento->estadoAnterior,
            'estado_nuevo' => $evento->estadoNuevo,
            'completed_at' => $evento->completedAt,
            'correlation_id' => $evento->correlationId,
        ]);

        Log::info('CITA_CERRADA', [
            'appointment_id' => $evento->appointmentId,
            'doctor_id' => $evento->doctorId,
            'user_id' => $evento->userId,
            'estado_anterior' => $evento->estadoAnterior,
            'estado_nuevo' => $evento->estadoNuevo,
            'completed_at' => $evento->completedAt,
            'correlation_id' => $evento->correlationId,
        ]);
    }
}
