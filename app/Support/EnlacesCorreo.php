<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Facades\URL;

/**
 * Enlaces para los correos. Siempre usan la dirección del sitio configurada (APP_URL), nunca la que
 * llegó en la petición: así nadie puede fabricar un enlace que apunte a otro dominio.
 */
class EnlacesCorreo
{
    private static function base(): string
    {
        return rtrim((string) config('app.url'), '/');
    }

    public static function url(string $ruta, array $parametros = []): string
    {
        return self::base().route($ruta, $parametros, absolute: false);
    }

    /** Enlace firmado (relativo: la firma no depende del dominio). Verificar con el middleware signed:relative. */
    public static function firmado(string $ruta, array $parametros = [], ?DateTimeInterface $vence = null): string
    {
        $relativo = $vence
            ? URL::temporarySignedRoute($ruta, $vence, $parametros, absolute: false)
            : URL::signedRoute($ruta, $parametros, absolute: false);

        return self::base().$relativo;
    }

    public static function bajaDeAvisos(int $usuarioId): string
    {
        return self::firmado('avisos.baja', ['usuario' => $usuarioId]);
    }
}
