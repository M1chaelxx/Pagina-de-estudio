<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;
use Symfony\Component\Process\Process;

class ComprobarSeguridad extends Command
{
    protected $signature = 'estudio:comprobar-seguridad {--auditar : Revisa también las librerías contra vulnerabilidades conocidas (necesita internet)}';

    protected $description = 'Revisa la configuración y avisa de lo que sería inseguro al publicar el sitio. Ejecútalo en el servidor, antes de abrirlo al público.';

    private array $resultados = [];

    public function handle(): int
    {
        $this->line('<options=bold>Revisión de seguridad</>');
        $this->line('En tu computadora es normal ver varios ❌: son cosas que solo importan en el servidor real.');
        $this->newLine();

        $url = (string) config('app.url');
        $hostUrl = (string) parse_url($url, PHP_URL_HOST);
        $local = $hostUrl === '' || $hostUrl === 'localhost' || str_starts_with($hostUrl, '127.') || str_ends_with($hostUrl, '.test') || str_ends_with($hostUrl, '.local');

        $this->revisar('Entorno de producción', app()->environment('production'), 'APP_ENV debe ser "production" en el servidor.');
        $this->revisar('Modo de depuración apagado', ! config('app.debug'), 'APP_DEBUG debe ser "false": si no, los errores muestran datos internos.');
        $this->revisar('Clave de la aplicación definida', filled(config('app.key')), 'Falta APP_KEY (php artisan key:generate).');
        $this->revisar('Dirección del sitio con HTTPS', str_starts_with($url, 'https://') && ! $local, 'APP_URL debe ser la dirección real con https:// (de ahí salen los enlaces de los correos).');
        $this->revisar('Cookies solo por HTTPS', (bool) config('session.secure'), 'Agrega SESSION_SECURE_COOKIE=true en el .env.');
        $this->revisar('Correos reales configurados', ! in_array(config('mail.default'), ['log', 'array'], true), 'MAIL_MAILER sigue en "'.config('mail.default').'": los correos no salen (ver docs/CORREOS.md).');
        $this->revisar('Remitente propio', ! preg_match('/example\.|\.test$/', (string) config('mail.from.address')), 'MAIL_FROM_ADDRESS sigue con una dirección de ejemplo.', aviso: true);
        $this->revisar('Cola de trabajos real', config('queue.default') !== 'sync', 'QUEUE_CONNECTION=sync envía los avisos masivos dentro de la petición web; en el servidor usa "database" con un trabajador.', aviso: true);
        $this->revisar('Base de datos de servidor', config('database.default') !== 'sqlite', 'Se usa SQLite: sirve para pruebas, pero en producción conviene MySQL o PostgreSQL.', aviso: true);
        $this->revisar('Archivos en la nube', config('estudio.disco_archivos') !== 'local', 'Los documentos y videos se guardan en el servidor (ESTUDIO_DISCO_ARCHIVOS=local), sin respaldo.', aviso: true);
        $this->revisar('Firma de avisos de Mercado Pago', filled(config('estudio.mercadopago.webhook_secret')), 'Falta MERCADOPAGO_WEBHOOK_SECRET: sin eso cualquiera podría simular un pago.');
        $this->revisar('Credenciales de Mercado Pago', filled(config('estudio.mercadopago.access_token')), 'Falta MERCADOPAGO_ACCESS_TOKEN.', aviso: true);
        $this->revisar('Captcha (Turnstile) activo', filled(config('estudio.turnstile.site_key')) && filled(config('estudio.turnstile.secret_key')), 'Sin captcha, los robots pueden crear cuentas y mandar mensajes (TURNSTILE_SITE_KEY y TURNSTILE_SECRET_KEY).', aviso: true);
        $this->revisar('qpdf instalado (PDF de Word con marca de agua)', filled(config('estudio.qpdf')), 'Sin qpdf, muchos PDF hechos con Word no se pueden estampar y los alumnos los descargan sin marca. En el servidor: apt install qpdf y ESTUDIO_QPDF=qpdf.', aviso: true);
        $this->revisar('Cuentas de demostración eliminadas', $this->cuentasDeDemostracion() === [], 'Siguen activas cuentas con contraseña "password": '.implode(', ', $this->cuentasDeDemostracion()));

        if ($this->option('auditar')) {
            $this->revisar('Librerías sin vulnerabilidades conocidas', $this->auditoriaLimpia(), 'composer audit encontró avisos: ejecútalo para ver el detalle.');
        }

        $fallas = collect($this->resultados)->where('estado', 'falla')->count();
        $avisos = collect($this->resultados)->where('estado', 'aviso')->count();
        $this->newLine();

        if ($fallas === 0 && $avisos === 0) {
            $this->info('Todo en orden.');
        } else {
            $this->line("Resultado: <fg=red>{$fallas} problema(s)</>, <fg=yellow>{$avisos} aviso(s)</>.");
        }

        return $fallas === 0 ? self::SUCCESS : self::FAILURE;
    }

    private function revisar(string $nombre, bool $correcto, string $ayuda, bool $aviso = false): void
    {
        $estado = $correcto ? 'ok' : ($aviso ? 'aviso' : 'falla');
        $this->resultados[] = ['nombre' => $nombre, 'estado' => $estado];

        $this->line(match ($estado) {
            'ok' => "  ✅ {$nombre}",
            'aviso' => "  ⚠️  {$nombre}\n       <fg=yellow>{$ayuda}</>",
            'falla' => "  ❌ {$nombre}\n       <fg=red>{$ayuda}</>",
        });
    }

    /** Cuentas de las semillas de demostración que todavía tienen la contraseña "password". */
    private function cuentasDeDemostracion(): array
    {
        return User::whereIn('email', ['admin@estudiopro.test', 'profesor@estudiopro.test', 'alumno@estudiopro.test'])
            ->get()
            ->filter(fn (User $u) => Hash::check('password', $u->password))
            ->pluck('email')
            ->all();
    }

    private function auditoriaLimpia(): bool
    {
        $proceso = new Process(['composer', 'audit', '--locked', '--no-interaction'], base_path());
        $proceso->setTimeout(120);
        $proceso->run();

        return $proceso->isSuccessful();
    }
}
