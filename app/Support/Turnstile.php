<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Http;
use Throwable;

/** Captcha de Cloudflare (Turnstile). Si no hay claves en el .env, queda apagado y no estorba. */
class Turnstile
{
    public static function activo(): bool
    {
        return filled(config('estudio.turnstile.site_key')) && filled(config('estudio.turnstile.secret_key'));
    }

    /** Reglas para el campo del formulario (vacías si el captcha está apagado). */
    public static function reglas(): array
    {
        return self::activo() ? ['required', self::regla()] : [];
    }

    public static function mensajes(): array
    {
        return ['cf-turnstile-response.required' => 'Confirma que no eres un robot.'];
    }

    private static function regla(): Closure
    {
        return function (string $atributo, $valor, Closure $falla) {
            try {
                $respuesta = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('estudio.turnstile.secret_key'),
                    'response' => $valor,
                    'remoteip' => request()->ip(),
                ]);

                if ($respuesta->json('success') !== true) {
                    $falla('No pudimos verificar que eres una persona. Inténtalo de nuevo.');
                }
            } catch (Throwable) {
                $falla('No pudimos completar la verificación anti-robots. Inténtalo de nuevo en un momento.');
            }
        };
    }
}
