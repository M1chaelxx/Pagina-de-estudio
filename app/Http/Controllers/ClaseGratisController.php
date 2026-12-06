<?php

namespace App\Http\Controllers;

use App\Models\Leccion;
use Illuminate\View\View;

class ClaseGratisController extends Controller
{
    public function __invoke(): View
    {
        $clases = Leccion::where('publicada', true)
            ->where('es_gratis', true)
            ->whereHas('materia', fn ($q) => $q->where('publicada', true))
            ->with('materia')
            ->get()
            ->sortBy(fn ($l) => $l->materia->orden);

        return view('publico.clase-gratis', compact('clases'));
    }
}
