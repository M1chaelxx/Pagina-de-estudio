<?php

namespace App\Http\Controllers;

use App\Services\SubidaDeVideos;
use App\Support\Archivos;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

/** Pasos de la subida de videos desde el panel (solo administración y profesores). */
class SubidaVideoController extends Controller
{
    public function __construct(private SubidaDeVideos $subidas) {}

    public function iniciar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'tipo' => ['required', 'string', 'max:100'],
            'tamano' => ['required', 'integer', 'min:1'],
        ]);

        try {
            return response()->json($this->subidas->iniciar($datos['tipo'], (int) $datos['tamano']));
        } catch (InvalidArgumentException $e) {
            return response()->json(['mensaje' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['mensaje' => 'No se pudo preparar la subida. Revisa la conexión con Cloudflare R2.'], 502);
        }
    }

    public function parte(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'clave' => ['required', 'string', 'max:200'],
            'subida' => ['required', 'string', 'max:2048'],
            'numero' => ['required', 'integer', 'min:1', 'max:10000'],
        ]);

        return $this->protegido(fn () => ['url' => $this->subidas->firmarParte($datos['clave'], $datos['subida'], (int) $datos['numero'])]);
    }

    public function completar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'clave' => ['required', 'string', 'max:200'],
            'subida' => ['required', 'string', 'max:2048'],
            'partes' => ['required', 'array', 'min:1', 'max:10000'],
            'partes.*.numero' => ['required', 'integer', 'min:1', 'max:10000'],
            'partes.*.etag' => ['required', 'string', 'max:200'],
        ]);

        return $this->protegido(function () use ($datos) {
            $this->subidas->completar($datos['clave'], $datos['subida'], $datos['partes']);

            return ['ok' => true];
        });
    }

    public function abortar(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'clave' => ['required', 'string', 'max:200'],
            'subida' => ['required', 'string', 'max:2048'],
        ]);

        return $this->protegido(function () use ($datos) {
            $this->subidas->abortar($datos['clave'], $datos['subida']);

            return ['ok' => true];
        });
    }

    /** Respaldo para cuando los archivos se guardan en esta misma computadora (sin R2). */
    public function servidor(Request $request): JsonResponse
    {
        $request->validate([
            'video' => ['required', 'file', 'mimetypes:video/mp4,video/webm', 'max:'.(int) (config('estudio.video.tamano_maximo') / 1024)],
        ], ['video.*' => 'El video debe ser MP4 o WebM y no superar el tamaño máximo (revisa también los límites de subida de PHP).']);

        $archivo = $request->file('video');
        $extension = SubidaDeVideos::extension((string) $archivo->getMimeType());
        $clave = 'videos/'.Str::uuid().'.'.$extension;

        Archivos::almacen()->putFileAs('videos', $archivo, basename($clave));

        return response()->json(['clave' => $clave]);
    }

    private function protegido(callable $accion): JsonResponse
    {
        try {
            return response()->json($accion());
        } catch (InvalidArgumentException $e) {
            return response()->json(['mensaje' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['mensaje' => 'Falló la comunicación con Cloudflare R2. Inténtalo de nuevo.'], 502);
        }
    }
}
