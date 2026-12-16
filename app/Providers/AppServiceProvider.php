<?php

namespace App\Providers;

use App\Support\Correo;
use App\Support\EnlacesCorreo;
use Filament\Pages\Page;
use Filament\Tables\Table;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Detrás de Cloudflare o de un balanceador, para que el sitio sepa que la visita llegó por HTTPS.
        if (filled(config('estudio.proxies'))) {
            TrustProxies::at(config('estudio.proxies') === '*' ? '*' : array_map('trim', explode(',', (string) config('estudio.proxies'))));
        }

        // Cada ruta tiene su propio contador de pedidos (con "throttle:N,M" todas compartían uno solo).
        $porPersona = fn ($r) => $r->user()?->getAuthIdentifier() ?: $r->ip();
        foreach ([
            'salud' => [60, 1], 'contacto' => [5, 1], 'registro' => [10, 1], 'ingreso' => [6, 1], 'olvido' => [6, 1],
            'verificar' => [20, 1], 'baja-avisos' => [20, 1], 'reenviar-correo' => [3, 1], 'video' => [240, 1],
            'descargas' => [60, 1], 'archivos-ejercicio' => [60, 1], 'foro-pregunta' => [6, 10], 'foro-respuesta' => [20, 10],
            'foro-acciones' => [60, 1], 'subida-video' => [120, 1], 'suscribir' => [10, 1],
        ] as $nombre => [$maximo, $minutos]) {
            RateLimiter::for($nombre, fn ($r) => Limit::perMinutes($minutos, $maximo)->by($nombre.'|'.$porPersona($r)));
        }

        // Los números de las direcciones tienen que ser razonables: evita errores con valores absurdos.
        foreach (['leccion', 'hilo', 'id', 'usuario', 'indice', 'ejercicio', 'documento', 'respuesta'] as $parametro) {
            Route::pattern($parametro, '[0-9]{1,9}');
        }

        // Contraseñas: al menos 8 caracteres con letras y números; en producción también se descartan las que aparecen en filtraciones conocidas.
        Password::defaults(fn () => Password::min(8)->letters()->numbers()->when(app()->isProduction(), fn ($regla) => $regla->uncompromised()));

        // Tablas del panel: mismos criterios en todas.
        Table::configureUsing(fn (Table $table) => $table
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->persistSearchInSession()
            ->persistSortInSession());

        // Correo de recuperación de contraseña: en español y con el enlace siempre en la dirección configurada del sitio.
        ResetPassword::toMailUsing(function ($usuario, string $token) {
            $url = EnlacesCorreo::url('password.reset', ['token' => $token, 'email' => $usuario->getEmailForPasswordReset()]);
            $minutos = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            return (new MailMessage)
                ->subject('Restablece tu contraseña')
                ->greeting('Hola, '.Correo::texto($usuario->name))
                ->line('Recibimos un pedido para restablecer la contraseña de tu cuenta.')
                ->action('Restablecer contraseña', $url)
                ->line("El enlace vence en {$minutos} minutos. Si no fuiste tú, ignora este mensaje: tu contraseña no cambia.")
                ->salutation('Saludos, equipo de '.config('app.name'));
        });

        // Los botones Guardar / Cancelar quedan siempre visibles en formularios largos.
        Page::stickyFormActions();
    }
}
