<?php

namespace App\Http\Controllers;

use App\Models\Documento;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\Progreso;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class PanelController extends Controller
{
    public function __invoke(): View|RedirectResponse
    {
        $usuario = auth()->user();

        // Quien administra el sitio trabaja en el panel de administración, no en la vista de estudio.
        if ($usuario->hasAnyRole(['admin', 'profesor'])) {
            return redirect('/admin');
        }

        $materias = Materia::where('publicada', true)
            ->withCount(['lecciones as total_clases' => fn ($q) => $q->where('publicada', true)])
            ->orderBy('orden')
            ->get();

        $completadasPorMateria = Progreso::where('user_id', $usuario->id)
            ->where('completada', true)
            ->whereHas('leccion', fn ($q) => $q->where('publicada', true))
            ->with('leccion:id,materia_id')
            ->get()
            ->groupBy(fn ($p) => $p->leccion->materia_id)
            ->map->count();

        $materias->each(function (Materia $m) use ($completadasPorMateria) {
            $m->clases_completadas = (int) ($completadasPorMateria[$m->id] ?? 0);
            $m->porcentaje = $m->total_clases ? (int) round($m->clases_completadas / $m->total_clases * 100) : 0;
        });

        return view('panel', [
            'materias' => $materias,
            'continuar' => $usuario->tieneAcceso() ? $this->claseParaContinuar($usuario->id, $materias) : null,
            'documentos' => $usuario->tieneAcceso()
                ? Documento::where('publicado', true)->whereHas('materia', fn ($q) => $q->where('publicada', true))->with('materia')->latest()->take(5)->get()
                : collect(),
        ]);
    }

    /** La última clase que miró sin terminar o, si no hay, la primera pendiente. */
    private function claseParaContinuar(int $usuarioId, $materias): ?Leccion
    {
        $publicada = fn ($q) => $q->where('publicada', true)->whereHas('materia', fn ($m) => $m->where('publicada', true));

        $ultima = Progreso::where('user_id', $usuarioId)
            ->where('completada', false)
            ->whereNotNull('ultima_vista_en')
            ->whereHas('leccion', $publicada)
            ->orderByDesc('ultima_vista_en')
            ->with('leccion.materia')
            ->first();

        if ($ultima) {
            return $ultima->leccion;
        }

        $hechas = Progreso::where('user_id', $usuarioId)->where('completada', true)->pluck('leccion_id');

        foreach ($materias as $materia) {
            $pendiente = $materia->lecciones()->where('publicada', true)->whereNotIn('id', $hechas)->first();
            if ($pendiente) {
                return $pendiente->setRelation('materia', $materia);
            }
        }

        return null;
    }
}
