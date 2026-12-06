<?php

namespace App\Console\Commands;

use App\Support\Archivos;
use App\Support\VideoStream;
use Illuminate\Console\Command;
use Throwable;

class ComprobarCloudflare extends Command
{
    protected $signature = 'estudio:comprobar-cloudflare';

    protected $description = 'Comprueba que el almacenamiento de archivos y los videos de Cloudflare estén bien configurados';

    public function handle(): int
    {
        $fallos = 0;

        // ---- Archivos
        $disco = Archivos::disco();
        $this->line("Archivos: disco \"{$disco}\"".(Archivos::esRemoto() ? ' (Cloudflare R2)' : ' (en esta computadora)'));

        try {
            $ruta = 'comprobacion/prueba-'.uniqid().'.txt';
            Archivos::almacen()->put($ruta, 'ok');
            $leido = Archivos::almacen()->get($ruta);
            Archivos::almacen()->delete($ruta);

            if ($leido !== 'ok') {
                throw new \RuntimeException('el archivo leído no coincide con el escrito');
            }
            $this->info('  ✔ Se puede guardar, leer y borrar archivos.');
        } catch (Throwable $e) {
            $fallos++;
            $this->error('  ✘ No se pudo usar el almacenamiento: '.$e->getMessage());
        }

        // ---- Videos
        $this->line('Videos: Cloudflare Stream');

        if (! VideoStream::configurado()) {
            $this->warn('  – Sin configurar (CF_STREAM_KEY_ID y CF_STREAM_PRIVATE_KEY). Las clases muestran "video disponible muy pronto".');
        } else {
            try {
                $token = VideoStream::token(str_repeat('a', 32), 5);
                $this->info('  ✔ La clave de firma es válida ('.strlen($token).' caracteres de token de prueba).');
            } catch (Throwable $e) {
                $fallos++;
                $this->error('  ✘ La clave de firma no sirve: '.$e->getMessage());
            }
        }

        return $fallos ? self::FAILURE : self::SUCCESS;
    }
}
