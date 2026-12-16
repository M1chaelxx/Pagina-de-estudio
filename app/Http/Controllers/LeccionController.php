<?php

namespace App\Http\Controllers;

use App\Models\Hilo;
use App\Models\Materia;
use App\Models\Progreso;
use App\Services\SubidaDeVideos;
use App\Support\Archivos;
use App\Support\VideoStream;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LeccionController extends Controller
{
    public function show(Request $request, string $slug, int $leccion): View
    {
        $materia = Materia::where('publicada', true)->where('slug', $slug)->firstOrFail();
        $leccion = $materia->lecciones()->where('publicada', true)->where('id', $leccion)->firstOrFail();

        $usuario = $request->user();
        $acceso = $usuario?->estadoAcceso();
        $tieneAcceso = $acceso['activo'] ?? false;
        $abierta = $leccion->es_gratis || $tieneAcceso;

        $ejercicios = $abierta ? $leccion->ejercicios()->where('publicado', true)->get() : collect();
        $clases = $materia->lecciones()->where('publicada', true)->get();

        $completadas = collect();
        $completada = false;

        if ($usuario) {
            $completadas = Progreso::where('user_id', $usuario->id)->where('completada', true)->whereIn('leccion_id', $clases->pluck('id'))->pluck('leccion_id');
            $completada = $completadas->contains($leccion->id);

            if ($abierta) {
                Progreso::updateOrCreate(
                    ['user_id' => $usuario->id, 'leccion_id' => $leccion->id],
                    ['ultima_vista_en' => now()],
                );
            }
        }

        $posicion = $clases->search(fn ($c) => $c->id === $leccion->id);
        $siguiente = $clases->get($posicion + 1);

        // El enlace del video se firma solo para quien puede ver la clase y vence en unas horas.
        // Si la clase tiene video propio se usa ese; si no, el de Cloudflare Stream (opcional).
        $urlVideoPropio = null;

        if ($abierta && $leccion->tieneVideoPropio()) {
            $subidas = app(SubidaDeVideos::class);

            if ($subidas->existe($leccion->video_archivo)) {
                $urlVideoPropio = Archivos::esRemoto() ? $subidas->urlReproduccion($leccion->video_archivo) : route('lecciones.video', $leccion);
            }
        }

        $urlVideo = $abierta && ! $leccion->tieneVideoPropio() ? VideoStream::urlReproductor($leccion->video_id) : null;
        $videoPendiente = $abierta && ! $leccion->tieneVideoPropio() && filled($leccion->video_id) && ! $urlVideo;

        $dudas = $tieneAcceso ? Hilo::where('leccion_id', $leccion->id)->where('oculto', false)->count() : 0;

        return view('publico.leccion', compact('dudas', 'materia', 'leccion', 'abierta', 'ejercicios', 'clases', 'completadas', 'completada', 'siguiente', 'urlVideo', 'urlVideoPropio', 'videoPendiente', 'acceso', 'tieneAcceso'));
    }

    public function completar(Request $request, string $slug, int $leccion): RedirectResponse
    {
        $materia = Materia::where('publicada', true)->where('slug', $slug)->firstOrFail();
        $leccion = $materia->lecciones()->where('publicada', true)->where('id', $leccion)->firstOrFail();

        abort_unless($leccion->estaAbiertaPara($request->user()), 403);

        $progreso = Progreso::firstOrNew(['user_id' => $request->user()->id, 'leccion_id' => $leccion->id]);
        $terminar = ! $progreso->completada;

        $progreso->fill([
            'completada' => $terminar,
            'completada_en' => $terminar ? now() : null,
            'ultima_vista_en' => now(),
        ])->save();

        return back()->with($terminar ? 'clase_completada' : 'estado', $terminar ? true : 'Quitaste la marca de completada.');
    }
}
