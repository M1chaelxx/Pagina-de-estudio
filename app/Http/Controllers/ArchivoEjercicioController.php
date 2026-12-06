<?php

namespace App\Http\Controllers;

use App\Models\Ejercicio;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ArchivoEjercicioController extends Controller
{
    public function __invoke(Request $request, Ejercicio $ejercicio, int $indice): StreamedResponse
    {
        $leccion = $ejercicio->leccion;

        abort_unless($ejercicio->publicado && $leccion?->publicada && $leccion->materia?->publicada, 404);
        abort_unless($leccion->estaAbiertaPara($request->user()), 403);

        $ruta = ($ejercicio->archivos ?? [])[$indice] ?? null;
        abort_unless($ruta && Storage::disk('local')->exists($ruta), 404);

        return Storage::disk('local')->download($ruta, $ejercicio->nombreArchivo($ruta));
    }
}
