<?php

namespace App\Support;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Acceso único al disco donde se guardan los archivos privados (local o Cloudflare R2). */
class Archivos
{
    public static function disco(): string
    {
        return config('estudio.disco_archivos', 'local');
    }

    public static function almacen(): Filesystem
    {
        return Storage::disk(self::disco());
    }

    /** ¿El disco está en la nube (permite enlaces temporales)? */
    public static function esRemoto(): bool
    {
        return config('filesystems.disks.'.self::disco().'.driver') === 's3';
    }

    /** Entrega un archivo para descargar: enlace temporal si está en la nube, o descarga directa si es local. */
    public static function responder(string $ruta, string $nombre): StreamedResponse|RedirectResponse
    {
        if (self::esRemoto()) {
            $disposicion = HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $nombre, Str::ascii($nombre));

            return redirect()->away(self::almacen()->temporaryUrl($ruta, now()->addMinutes(5), [
                'ResponseContentDisposition' => $disposicion,
            ]));
        }

        return self::almacen()->download($ruta, $nombre);
    }
}
