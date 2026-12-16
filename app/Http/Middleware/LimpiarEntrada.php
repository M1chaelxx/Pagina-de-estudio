<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Quita los caracteres nulos (\0) de lo que llega por formularios y direcciones: no sirven para nada legítimo y rompen bases de datos. */
class LimpiarEntrada
{
    public function handle(Request $request, Closure $next): Response
    {
        $limpiar = function (array $datos) use (&$limpiar): array {
            foreach ($datos as $clave => $valor) {
                $datos[$clave] = is_array($valor) ? $limpiar($valor) : (is_string($valor) ? str_replace("\0", '', $valor) : $valor);
            }

            return $datos;
        };

        $request->query->replace($limpiar($request->query->all()));
        $request->request->replace($limpiar($request->request->all()));

        return $next($request);
    }
}
