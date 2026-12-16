<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

abstract class Controller
{
    /** Un dato de texto de la dirección (?q=...), ignorando valores raros como listas. */
    protected function texto(Request $request, string $clave, int $maximo = 100): string
    {
        $valor = $request->query($clave);

        return is_string($valor) ? mb_substr(trim($valor), 0, $maximo) : '';
    }

    //
}
