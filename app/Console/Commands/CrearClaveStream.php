<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class CrearClaveStream extends Command
{
    protected $signature = 'estudio:crear-clave-stream {--cuenta= : ID de tu cuenta de Cloudflare} {--token= : Token de API con permiso Stream: Edit}';

    protected $description = 'Crea la clave de firma de Cloudflare Stream y muestra las líneas para pegar en el archivo .env';

    public function handle(): int
    {
        $cuenta = $this->option('cuenta') ?: $this->ask('ID de tu cuenta de Cloudflare');
        $token = $this->option('token') ?: $this->secret('Token de API de Cloudflare (no se muestra mientras lo escribes ni se guarda)');

        if (blank($cuenta) || blank($token)) {
            $this->error('Faltan datos: necesito el ID de cuenta y el token.');

            return self::FAILURE;
        }

        $respuesta = Http::withToken($token)->acceptJson()
            ->post("https://api.cloudflare.com/client/v4/accounts/{$cuenta}/stream/keys");

        if (! $respuesta->successful() || ! $respuesta->json('success')) {
            $mensaje = $respuesta->json('errors.0.message') ?? 'Cloudflare no aceptó la solicitud (revisa el ID de cuenta y los permisos del token).';
            $this->error('No se pudo crear la clave: '.$mensaje);

            return self::FAILURE;
        }

        $id = $respuesta->json('result.id');
        $pem = $respuesta->json('result.pem');

        $this->info('✔ Clave creada. Copia estas dos líneas al final de tu archivo .env:');
        $this->newLine();
        $this->line("CF_STREAM_KEY_ID={$id}");
        $this->line("CF_STREAM_PRIVATE_KEY={$pem}");
        $this->newLine();
        $this->warn('Guárdalas en un lugar seguro: la clave privada no se vuelve a mostrar y no debe compartirse.');

        return self::SUCCESS;
    }
}
