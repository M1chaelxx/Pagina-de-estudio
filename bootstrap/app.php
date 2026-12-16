<?php

use App\Http\Middleware\CabecerasDeSeguridad;
use App\Http\Middleware\ExigirAcceso;
use App\Http\Middleware\LimpiarEntrada;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('panel'));

        // Los avisos de Mercado Pago no llevan token CSRF: se validan con su firma.
        $middleware->preventRequestForgery(except: ['webhooks/*']);

        // Solo se atiende con la dirección configurada (APP_URL): evita que alguien fabrique enlaces con otro dominio. No aplica en tu computadora.
        $middleware->trustHosts(at: fn () => array_values(array_filter([
            parse_url((string) config('app.url'), PHP_URL_HOST),
            ...array_map('trim', explode(',', (string) config('estudio.hosts_extra'))),
        ])), subdomains: false);

        $middleware->append(LimpiarEntrada::class);
        $middleware->append(CabecerasDeSeguridad::class); // global: también cubre el panel, Livewire y las páginas de error

        $middleware->alias([
            'acceso' => ExigirAcceso::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
