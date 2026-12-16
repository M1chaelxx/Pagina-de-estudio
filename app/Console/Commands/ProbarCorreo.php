<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

class ProbarCorreo extends Command
{
    protected $signature = 'estudio:probar-correo {destino : Correo al que enviar la prueba}';

    protected $description = 'Envía un correo de prueba para comprobar la configuración (MAIL_* del archivo .env)';

    public function handle(): int
    {
        $destino = $this->argument('destino');
        $this->line('Servicio de correo: <info>'.config('mail.default').'</info> · remitente: <info>'.config('mail.from.address').'</info>');

        if (config('mail.default') === 'log') {
            $this->warn('MAIL_MAILER=log: el correo no sale de verdad, se guarda en storage/logs/laravel.log. Para enviar de verdad configura un servicio SMTP (docs/CORREOS.md).');
        }

        try {
            Mail::raw('Si lees esto, el envío de correos de '.config('app.name').' funciona.', fn ($m) => $m->to($destino)->subject('Prueba de correo · '.config('app.name')));
        } catch (Throwable $e) {
            $this->error('No se pudo enviar: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->info("Correo de prueba enviado a {$destino}.");

        return self::SUCCESS;
    }
}
