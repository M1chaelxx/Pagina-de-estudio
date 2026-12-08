<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Red de seguridad: cada hora se revisan las suscripciones contra Mercado Pago (necesita el programador de tareas activo en el servidor).
Schedule::command('estudio:sincronizar-suscripciones')->hourly()->withoutOverlapping();
