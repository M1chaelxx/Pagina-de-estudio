<?php

namespace App\Console\Commands;

use App\Services\Respaldos;
use Illuminate\Console\Command;
use Throwable;

class Respaldar extends Command
{
    protected $signature = 'estudio:respaldar';

    protected $description = 'Guarda una copia comprimida de la base de datos y borra las más viejas';

    public function handle(Respaldos $respaldos): int
    {
        try {
            $ruta = $respaldos->crear();
        } catch (Throwable $e) {
            $this->error($e->getMessage());
            report($e);

            return self::FAILURE;
        }

        $borrados = $respaldos->limpiar((int) config('estudio.respaldos.dias'));
        $this->info("Respaldo guardado en «{$respaldos->disco()}»: {$ruta}");

        if ($borrados > 0) {
            $this->line("Se borraron {$borrados} respaldos de más de ".config('estudio.respaldos.dias').' días.');
        }

        return self::SUCCESS;
    }
}
