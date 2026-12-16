<?php

namespace App\Services;

use App\Support\Archivos;
use Aws\S3\S3Client;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/**
 * Prepara la subida de videos propios. El navegador sube el archivo DIRECTO a R2 con enlaces firmados
 * (el video no pasa por nuestro servidor). Hasta 100 MB: un solo envío. Más grande: por partes.
 */
class SubidaDeVideos
{
    public function __construct(private ?S3Client $cliente = null) {}

    /** Las únicas claves aceptadas para un video: evita apuntar a cualquier otro archivo del bucket. */
    public static function claveValida(?string $clave): bool
    {
        return is_string($clave) && preg_match('#^videos/[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\.(mp4|webm)$#', $clave) === 1;
    }

    public static function extension(string $tipo): ?string
    {
        return config('estudio.video.tipos')[strtolower($tipo)] ?? null;
    }

    /** ¿Los videos se guardan en la nube (R2)? Si no, se suben pasando por el servidor. */
    public function esRemoto(): bool
    {
        return Archivos::esRemoto();
    }

    /**
     * Comienza una subida. Devuelve el plan que sigue el navegador:
     *  modo "servidor": subir a nuestro servidor (disco local); "simple": un envío a la URL firmada;
     *  "partes": varios envíos (uno por parte) más un cierre.
     */
    public function iniciar(string $tipo, int $tamano): array
    {
        $extension = self::extension($tipo);

        if (! $extension) {
            throw new InvalidArgumentException('Solo se aceptan videos MP4 o WebM.');
        }

        if ($tamano < 1 || $tamano > config('estudio.video.tamano_maximo')) {
            throw new InvalidArgumentException('El video supera el tamaño máximo permitido ('.round(config('estudio.video.tamano_maximo') / 1073741824, 1).' GB).');
        }

        $clave = 'videos/'.Str::uuid().'.'.$extension;

        if (! $this->esRemoto()) {
            return ['modo' => 'servidor', 'clave' => $clave];
        }

        if ($tamano <= config('estudio.video.umbral_partes')) {
            return [
                'modo' => 'simple',
                'clave' => $clave,
                'url' => $this->firmar('PutObject', ['Key' => $clave]),
            ];
        }

        $tamanoParte = (int) config('estudio.video.tamano_parte');

        $inicio = $this->cliente()->createMultipartUpload([
            'Bucket' => $this->bucket(),
            'Key' => $clave,
            'ContentType' => $tipo,
        ]);

        return [
            'modo' => 'partes',
            'clave' => $clave,
            'subida' => $inicio['UploadId'],
            'tamano_parte' => $tamanoParte,
            'total_partes' => (int) ceil($tamano / $tamanoParte),
        ];
    }

    public function firmarParte(string $clave, string $subida, int $numero): string
    {
        $this->exigirClave($clave);

        return $this->firmar('UploadPart', ['Key' => $clave, 'UploadId' => $subida, 'PartNumber' => $numero]);
    }

    /** Cierra la subida por partes. $partes: [['numero' => 1, 'etag' => '"abc"'], ...] */
    public function completar(string $clave, string $subida, array $partes): void
    {
        $this->exigirClave($clave);

        $lista = collect($partes)
            ->map(fn ($parte) => ['PartNumber' => (int) $parte['numero'], 'ETag' => (string) $parte['etag']])
            ->sortBy('PartNumber')
            ->values()
            ->all();

        $this->cliente()->completeMultipartUpload([
            'Bucket' => $this->bucket(),
            'Key' => $clave,
            'UploadId' => $subida,
            'MultipartUpload' => ['Parts' => $lista],
        ]);
    }

    /** Cancela una subida por partes para no dejar basura (y costo) en el bucket. */
    public function abortar(string $clave, string $subida): void
    {
        $this->exigirClave($clave);

        try {
            $this->cliente()->abortMultipartUpload(['Bucket' => $this->bucket(), 'Key' => $clave, 'UploadId' => $subida]);
        } catch (Throwable $e) {
            report($e);
        }
    }

    public function existe(string $clave): bool
    {
        return self::claveValida($clave) && Archivos::almacen()->exists($clave);
    }

    /** Enlace temporal para ver el video (solo para quien ya pasó el control de acceso). */
    public function urlReproduccion(string $clave): string
    {
        return Archivos::almacen()->temporaryUrl($clave, now()->addMinutes((int) config('estudio.video.minutos_de_validez', 120)));
    }

    /** Borra el archivo (sin fallar si no estaba). */
    public function borrar(?string $clave): void
    {
        if (! self::claveValida($clave)) {
            return;
        }

        try {
            Archivos::almacen()->delete($clave);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function exigirClave(string $clave): void
    {
        if (! self::claveValida($clave)) {
            throw new InvalidArgumentException('Clave de video inválida.');
        }
    }

    private function firmar(string $operacion, array $datos): string
    {
        $comando = $this->cliente()->getCommand($operacion, ['Bucket' => $this->bucket()] + $datos);

        return (string) $this->cliente()
            ->createPresignedRequest($comando, now()->addMinutes(180))
            ->getUri();
    }

    private function bucket(): string
    {
        return (string) config('filesystems.disks.'.Archivos::disco().'.bucket');
    }

    private function cliente(): S3Client
    {
        return $this->cliente ??= Archivos::almacen()->getClient();
    }
}
