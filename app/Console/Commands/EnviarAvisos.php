<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\FinDePrueba;
use Illuminate\Console\Command;

class EnviarAvisos extends Command
{
    protected $signature = 'estudio:enviar-avisos';

    protected $description = 'Envía los avisos programados: recordatorio de que la prueba gratuita termina en 2 días';

    public function handle(): int
    {
        $enviados = 0;

        User::role('alumno')
            ->whereNotNull('email_verified_at')
            ->where('avisos_por_correo', true)
            ->whereNull('aviso_fin_prueba_en')
            ->whereBetween('trial_hasta', [now(), now()->addDays(2)])
            ->chunkById(200, function ($alumnos) use (&$enviados) {
                foreach ($alumnos as $alumno) {
                    // Solo a quien sigue en prueba: no a quien ya se suscribió o tiene acceso de cortesía.
                    if ($alumno->estadoAcceso()['tipo'] !== 'prueba') {
                        continue;
                    }

                    $alumno->notify(new FinDePrueba);
                    $alumno->forceFill(['aviso_fin_prueba_en' => now()])->save();
                    $enviados++;
                }
            });

        $this->info("Avisos de fin de prueba enviados: {$enviados}.");

        return self::SUCCESS;
    }
}
