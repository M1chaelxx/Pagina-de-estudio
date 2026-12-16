<?php

namespace App\Http\Controllers;

use App\Models\Leccion;
use App\Services\SubidaDeVideos;
use App\Support\Archivos;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Entrega el video propio de una clase, solo a quien puede verla. */
class VideoLeccionController extends Controller
{
    public function __invoke(Request $request, SubidaDeVideos $subidas, Leccion $leccion): RedirectResponse|BinaryFileResponse
    {
        abort_unless($leccion->publicada && $leccion->materia?->publicada, 404);
        abort_unless($leccion->estaAbiertaPara($request->user()), 403);
        abort_unless($subidas->existe((string) $leccion->video_archivo), 404);

        if (Archivos::esRemoto()) {
            return redirect()->away($subidas->urlReproduccion($leccion->video_archivo));
        }

        $tipo = str_ends_with($leccion->video_archivo, '.webm') ? 'video/webm' : 'video/mp4';

        return response()->file(Archivos::almacen()->path($leccion->video_archivo), [
            'Content-Type' => $tipo,
            'Cache-Control' => 'private, max-age=0',
        ]);
    }
}
