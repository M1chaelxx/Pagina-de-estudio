<?php

namespace App\Console\Commands;

use App\Models\Leccion;
use App\Support\Archivos;
use Illuminate\Console\Command;

class LimpiarVideos extends Command
{
    protected $signature = 'estudio:limpiar-videos {--borrar : Borra de verdad los videos huérfanos (sin esta opción solo los lista)}';

    protected $description = 'Busca videos subidos que ninguna clase usa (por ejemplo, subidas que no se guardaron) y, con --borrar, los elimina';

    public function handle(): int
    {
        $enUso = Leccion::whereNotNull('video_archivo')->pluck('video_archivo')->all();
        $limite = now()->subDay()->getTimestamp(); // no se toca nada subido en las últimas 24 h: puede estar por guardarse
        $huerfanos = 0;

        foreach (Archivos::almacen()->files('videos') as $ruta) {
            if (in_array($ruta, $enUso, true) || Archivos::almacen()->lastModified($ruta) > $limite) {
                continue;
            }

            $huerfanos++;
            $peso = round(Archivos::almacen()->size($ruta) / 1048576, 1);

            if ($this->option('borrar')) {
                Archivos::almacen()->delete($ruta);
                $this->line("  🗑  {$ruta} ({$peso} MB)");
            } else {
                $this->line("  ?  {$ruta} ({$peso} MB)");
            }
        }

        $this->info($huerfanos === 0
            ? 'No hay videos huérfanos.'
            : ($this->option('borrar') ? "Se borraron {$huerfanos} videos huérfanos." : "Hay {$huerfanos} videos huérfanos. Ejecuta de nuevo con --borrar para eliminarlos."));

        return self::SUCCESS;
    }
}
