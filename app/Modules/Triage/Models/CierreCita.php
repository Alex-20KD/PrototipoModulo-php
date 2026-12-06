<?php

namespace App\Modules\Triage\Models;

use Illuminate\Database\Eloquent\Model;

class CierreCita extends Model
{
    protected $table = 'cierres_cita';

    protected $dateFormat = 'Y-m-d H:i:s.u';

    public $timestamps = false;

    protected $fillable = [
        'appointment_id',
        'doctor_id',
        'user_id',
        'estado_anterior',
        'estado_nuevo',
        'completed_at',
        'correlation_id',
    ];

    protected function casts(): array
    {
        return ['completed_at' => 'immutable_datetime'];
    }
}
