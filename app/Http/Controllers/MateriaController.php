<?php

namespace App\Http\Controllers;

use App\Models\Materia;
use App\Models\Progreso;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MateriaController extends Controller
{
    public function index(): View
    {
        $materias = Materia::where('publicada', true)
            ->with('profesor')
            ->withCount(['lecciones as lecciones_publicadas_count' => fn ($q) => $q->where('publicada', true)])
            ->orderBy('orden')
            ->get();

        return view('publico.materias-index', compact('materias'));
    }

    public function show(Request $request, string $slug): View
    {
        $materia = Materia::where('publicada', true)->where('slug', $slug)->with('profesor')->firstOrFail();
        $lecciones = $materia->lecciones()->where('publicada', true)->withCount(['ejercicios as ejercicios_publicados_count' => fn ($q) => $q->where('publicado', true)])->get();

        $completadas = $request->user()
            ? Progreso::where('user_id', $request->user()->id)->where('completada', true)->whereIn('leccion_id', $lecciones->pluck('id'))->pluck('leccion_id')
            : collect();

        $tieneAcceso = $request->user()?->tieneAcceso() ?? false;

        return view('publico.materia', compact('materia', 'lecciones', 'completadas', 'tieneAcceso'));
    }
}
