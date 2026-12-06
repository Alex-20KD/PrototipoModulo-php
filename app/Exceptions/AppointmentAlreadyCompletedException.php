<?php

namespace App\Exceptions;

use Exception;

class AppointmentAlreadyCompletedException extends Exception
{
    public static function forAppointment(int $appointmentId): self
    {
        return new self("La cita {$appointmentId} ya fue completada y no puede modificarse.");
    }
}
