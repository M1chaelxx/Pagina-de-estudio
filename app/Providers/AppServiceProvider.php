<?php

namespace App\Providers;

use App\Support\EnlacesCorreo;
use Filament\Pages\Page;
use Filament\Tables\Table;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\ServiceProvider;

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

        // Tablas del panel: mismos criterios en todas.
        Table::configureUsing(fn (Table $table) => $table
            ->paginationPageOptions([10, 25, 50])
            ->defaultPaginationPageOption(25)
            ->persistFiltersInSession()
            ->persistSearchInSession()
            ->persistSortInSession());

        // Correo de recuperación de contraseña: en español y con el enlace siempre en la dirección configurada del sitio.
        ResetPassword::toMailUsing(function ($usuario, string $token) {
            $url = EnlacesCorreo::url('password.reset', ['token' => $token, 'email' => $usuario->getEmailForPasswordReset()]);
            $minutos = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.expire', 60);

            return (new MailMessage)
                ->subject('Restablece tu contraseña')
                ->greeting('Hola, '.$usuario->name)
                ->line('Recibimos un pedido para restablecer la contraseña de tu cuenta.')
                ->action('Restablecer contraseña', $url)
                ->line("El enlace vence en {$minutos} minutos. Si no fuiste tú, ignora este mensaje: tu contraseña no cambia.")
                ->salutation('Saludos, equipo de '.config('app.name'));
        });

        // Los botones Guardar / Cancelar quedan siempre visibles en formularios largos.
        Page::stickyFormActions();
    }
}
