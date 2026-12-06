<?php

namespace App\Http\Controllers;

use App\Models\Leccion;
use App\Models\Materia;
use Illuminate\View\View;

class LeccionController extends Controller
{
    public function show(string $slug, int $leccion): View
    {
        $materia = Materia::where('publicada', true)->where('slug', $slug)->firstOrFail();
        $leccion = $materia->lecciones()->where('publicada', true)->where('id', $leccion)->firstOrFail();

        // Hasta la Etapa 7 (cobros), solo las clases gratuitas se ven completas.
        $abierta = $leccion->es_gratis;

        $ejercicios = $abierta ? $leccion->ejercicios()->where('publicado', true)->get() : collect();
        $siguientes = $materia->lecciones()->where('publicada', true)->get();

        return view('publico.leccion', compact('materia', 'leccion', 'abierta', 'ejercicios', 'siguientes'));
    }
}
