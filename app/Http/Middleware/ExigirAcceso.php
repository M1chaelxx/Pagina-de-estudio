<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Deja pasar solo a quien tiene acceso al contenido completo; al resto lo lleva a "Mi suscripción". */
class ExigirAcceso
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && $usuario->tieneAcceso()) {
            return $next($request);
        }

        if ($usuario && $usuario->estadoAcceso()['tipo'] === 'sin_verificar') {
            return redirect()->route('verification.notice')->with('aviso', 'Confirma tu correo para entrar a esta sección.');
        }

        $aviso = $usuario && $usuario->estadoAcceso()['tipo'] === 'pago_pendiente'
            ? 'No pudimos confirmar tu último pago. Revisa tu suscripción para recuperar el acceso.'
            : ($request->routeIs('documentos.*') ? 'Los documentos son para suscriptores.' : ($request->routeIs('foro.*') ? 'El foro es para suscriptores.' : 'Esta sección es para suscriptores.')).' Tu prueba gratuita terminó o aún no tienes un plan.';

        return redirect()->route('suscripcion')->with('aviso', $aviso);
    }
}
