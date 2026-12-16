<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Cabeceras que le piden al navegador protegerse (no cambian lo que se ve). */
class CabecerasDeSeguridad
{
    public function handle(Request $request, Closure $next): Response
    {
        $respuesta = $next($request);

        $cabeceras = [
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=()',
            // Sin "default-src" a propósito (el panel y el sitio usan scripts propios en la página): solo cierra lo seguro.
            'Content-Security-Policy' => "frame-ancestors 'self'; base-uri 'self'; object-src 'none'; form-action 'self'",
        ];

        // Solo con HTTPS: obliga al navegador a usar siempre la versión segura del sitio.
        if ($request->isSecure() && app()->environment('production')) {
            $cabeceras['Strict-Transport-Security'] = 'max-age=31536000';
        }

        foreach ($cabeceras as $nombre => $valor) {
            $respuesta->headers->set($nombre, $valor, false);
        }

        // Las páginas de quien inició sesión no se guardan en el caché del navegador: al cerrar sesión y volver atrás no se ven.
        if ($request->user() && str_contains((string) $respuesta->headers->get('Content-Type'), 'text/html')) {
            $respuesta->headers->set('Cache-Control', 'no-store, private');
        }

        header_remove('X-Powered-By');
        $respuesta->headers->remove('X-Powered-By');

        return $respuesta;
    }
}
