<?php

namespace App\Support;

/** Ayudas para armar correos con datos escritos por usuarios. */
class Correo
{
    /**
     * Escapa el formato Markdown de un texto ajeno (nombres, títulos, mensajes) antes de ponerlo en un correo.
     * Sin esto, alguien podría llamarse «[Pagá aquí](https://sitio-malo)» y el correo saldría con un enlace trucho.
     */
    public static function texto(?string $texto): string
    {
        return preg_replace('/([\\\\`*_\[\]()<>#|~])/', '\\\\$1', (string) $texto);
    }
}
