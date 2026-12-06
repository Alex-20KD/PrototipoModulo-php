<?php

namespace App\Providers;

use App\Modules\Solicitudes\Events\SolicitudCreada;
use App\Modules\Solicitudes\Listeners\NotificarResponsable;
use App\Modules\Solicitudes\Listeners\RegistrarAuditoria;
use App\Modules\Triage\Events\CitaCompletada;
use App\Modules\Triage\Listeners\RegistrarCierreCita;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Event::listen(CitaCompletada::class, RegistrarCierreCita::class);
        Event::listen(SolicitudCreada::class, RegistrarAuditoria::class);
        Event::listen(SolicitudCreada::class, NotificarResponsable::class);

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
    }
}
