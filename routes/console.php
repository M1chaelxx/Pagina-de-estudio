<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Red de seguridad: cada hora se revisan las suscripciones contra Mercado Pago (necesita el programador de tareas activo en el servidor).
Schedule::command('estudio:sincronizar-suscripciones')->hourly()->withoutOverlapping();

// Recordatorio de fin de prueba: una vez al día, a la mañana (necesita el programador de tareas activo en el servidor).
Schedule::command('estudio:enviar-avisos')->dailyAt('09:00')->withoutOverlapping();

// Copia de seguridad de la base de datos todas las madrugadas (necesita el programador de tareas activo en el servidor).
Schedule::command('estudio:respaldar')->dailyAt('03:30')->withoutOverlapping();
