<?php

namespace App\Modules\Solicitudes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudNotificacion extends Model
{
    protected $table = 'solicitudes_notificaciones';

    public $timestamps = false;

    protected $fillable = [
        'solicitud_id',
        'correlation_id',
        'destinatario',
        'mensaje',
        'estado',
        'simulada_en',
    ];

    protected function casts(): array
    {
        return ['simulada_en' => 'immutable_datetime'];
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class);
    }
}
