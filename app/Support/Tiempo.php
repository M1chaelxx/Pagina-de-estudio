<?php

namespace App\Support;

use Illuminate\Support\Carbon;

class Tiempo
{
    /** «hace 5 minutos», pero «justo ahora» si pasó menos de un minuto (en vez de «hace 0 segundos»). */
    public static function hace(Carbon $fecha): string
    {
        return $fecha->diffInSeconds(now(), false) < 60 && $fecha->diffInSeconds(now(), false) > -60 ? 'justo ahora' : $fecha->diffForHumans();
    }
}
