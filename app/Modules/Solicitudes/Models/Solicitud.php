<?php

namespace App\Modules\Solicitudes\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Solicitud extends Model
{
    protected $table = 'solicitudes';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    protected $fillable = [
        'asunto',
        'correlation_id',
    ];

    public function auditoria(): HasOne
    {
        return $this->hasOne(SolicitudAuditoria::class);
    }

    public function notificacion(): HasOne
    {
        return $this->hasOne(SolicitudNotificacion::class);
    }
}
