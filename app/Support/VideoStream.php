<?php

namespace App\Support;

use RuntimeException;

/**
 * Enlaces firmados de Cloudflare Stream.
 * El video debe tener activada la opción "Require signed URLs"; sin un token válido no se reproduce.
 */
class VideoStream
{
    public static function configurado(): bool
    {
        return filled(config('estudio.stream.key_id')) && filled(config('estudio.stream.private_key'));
    }

    /** Un ID de video de Stream son 32 caracteres hexadecimales. */
    public static function idValido(?string $id): bool
    {
        return is_string($id) && preg_match('/^[a-f0-9]{32}$/i', $id) === 1;
    }

    public static function token(string $videoId, ?int $minutos = null): string
    {
        $kid = (string) config('estudio.stream.key_id');
        $minutos ??= (int) config('estudio.stream.minutos_de_validez', 120);
        $ahora = time();

        $cabecera = self::base64Url(json_encode(['alg' => 'RS256', 'kid' => $kid]));
        $carga = self::base64Url(json_encode([
            'sub' => $videoId,
            'kid' => $kid,
            'nbf' => $ahora - 60,
            'exp' => $ahora + $minutos * 60,
        ]));

        $firmado = openssl_sign($cabecera.'.'.$carga, $firma, self::clavePrivada(), OPENSSL_ALGO_SHA256);

        if (! $firmado) {
            throw new RuntimeException('No se pudo firmar el enlace del video. Revisa CF_STREAM_PRIVATE_KEY.');
        }

        return $cabecera.'.'.$carga.'.'.self::base64Url($firma);
    }

    /** Dirección del reproductor listo para incrustar, o null si Stream no está configurado. */
    public static function urlReproductor(?string $videoId): ?string
    {
        if (! self::configurado() || ! self::idValido($videoId)) {
            return null;
        }

        $token = self::token($videoId);
        $codigo = config('estudio.stream.customer_code');

        return filled($codigo)
            ? "https://customer-{$codigo}.cloudflarestream.com/{$token}/iframe"
            : "https://iframe.videodelivery.net/{$token}";
    }

    /** Acepta la clave tal como la entrega Cloudflare (PEM en base64) o el PEM directo. */
    private static function clavePrivada(): string
    {
        $valor = trim((string) config('estudio.stream.private_key'));

        return str_contains($valor, 'BEGIN') ? str_replace('\n', "\n", $valor) : (string) base64_decode($valor, true);
    }

    private static function base64Url(string $datos): string
    {
        return rtrim(strtr(base64_encode($datos), '+/', '-_'), '=');
    }
}
