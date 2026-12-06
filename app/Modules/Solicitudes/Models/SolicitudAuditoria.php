<?php

namespace App\Modules\Solicitudes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudAuditoria extends Model
{
    protected $table = 'solicitudes_auditoria';

    public $timestamps = false;

    protected $fillable = [
        'solicitud_id',
        'correlation_id',
        'accion',
        'registrado_en',
    ];

    protected function casts(): array
    {
        return ['registrado_en' => 'immutable_datetime'];
    }

    public function solicitud(): BelongsTo
    {
        return $this->belongsTo(Solicitud::class);
    }
}
