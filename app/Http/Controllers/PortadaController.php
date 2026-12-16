<?php

namespace App\Http\Controllers;

use App\Models\Ejercicio;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\Plan;
use App\Models\User;
use Illuminate\View\View;

class PortadaController extends Controller
{
    public function __invoke(): View
    {
        $materias = Materia::where('publicada', true)
            ->withCount(['lecciones as lecciones_publicadas_count' => fn ($q) => $q->where('publicada', true)])
            ->orderBy('orden')
            ->get();

        $leccionesPublicadas = Leccion::where('publicada', true)->whereHas('materia', fn ($q) => $q->where('publicada', true));

        return view('portada', [
            'materias' => $materias,
            'totalClases' => (clone $leccionesPublicadas)->where(fn ($q) => $q->where(fn ($v) => $v->whereNotNull('video_archivo')->where('video_archivo', '!=', ''))->orWhere(fn ($v) => $v->whereNotNull('video_id')->where('video_id', '!=', '')))->count(),
            'totalEjercicios' => Ejercicio::where('publicado', true)->count(),
            'clasesGratis' => (clone $leccionesPublicadas)->where('es_gratis', true)->with('materia')->orderBy('orden')->get(),
            'profesores' => User::whereHas('roles', fn ($q) => $q->where('name', 'profesor'))->whereHas('materias', fn ($q) => $q->where('publicada', true))->get(),
            'planes' => Plan::activos()->get(),
            'diasDePrueba' => config('estudio.dias_de_prueba'),
        ]);
    }
}
