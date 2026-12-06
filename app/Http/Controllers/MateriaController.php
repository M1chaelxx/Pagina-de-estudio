<?php

namespace App\Http\Controllers;

use App\Models\Materia;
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

    public function show(string $slug): View
    {
        $materia = Materia::where('publicada', true)->where('slug', $slug)->with('profesor')->firstOrFail();
        $lecciones = $materia->lecciones()->where('publicada', true)->withCount(['ejercicios as ejercicios_publicados_count' => fn ($q) => $q->where('publicado', true)])->get();

        return view('publico.materia', compact('materia', 'lecciones'));
    }
}
