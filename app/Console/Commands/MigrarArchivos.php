<?php

namespace App\Console\Commands;

use App\Support\Archivos;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class MigrarArchivos extends Command
{
    protected $signature = 'estudio:migrar-archivos {--desde=local : Disco de origen}';

    protected $description = 'Copia los documentos y archivos de ejercicios del disco de origen al disco configurado (por ejemplo Cloudflare R2)';

    public function handle(): int
    {
        $origen = $this->option('desde');
        $destino = Archivos::disco();

        if ($origen === $destino) {
            $this->warn("El origen y el destino son el mismo disco (\"{$destino}\"). Cambia ESTUDIO_DISCO_ARCHIVOS en el .env o usa --desde.");

            return self::FAILURE;
        }

        $copiados = $existentes = 0;

        foreach (['ejercicios', 'documentos'] as $carpeta) {
            foreach (Storage::disk($origen)->allFiles($carpeta) as $ruta) {
                if (Storage::disk($destino)->exists($ruta)) {
                    $existentes++;

                    continue;
                }

                Storage::disk($destino)->writeStream($ruta, Storage::disk($origen)->readStream($ruta));
                $copiados++;
                $this->line("  ↑ {$ruta}");
            }
        }

        $this->info("Listo: {$copiados} archivos copiados a \"{$destino}\" ({$existentes} ya estaban).");
        $this->comment('Los archivos originales no se borran; puedes eliminarlos a mano cuando confirmes que todo funciona.');

        return self::SUCCESS;
    }
}
