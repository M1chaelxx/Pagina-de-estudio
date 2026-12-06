<?php

namespace App\Http\Controllers;

use App\Models\Documento;
use App\Models\Materia;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentoController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()->tieneAcceso(), 403);

        $buscar = trim((string) $request->query('q'));

        $documentos = Documento::where('publicado', true)
            ->whereHas('materia', fn ($q) => $q->where('publicada', true))
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w->where('titulo', 'like', "%{$buscar}%")->orWhere('descripcion', 'like', "%{$buscar}%")))
            ->with('materia')
            ->orderBy('materia_id')->orderBy('titulo')
            ->get()
            ->groupBy(fn ($d) => $d->materia->nombre);

        return view('alumno.documentos', compact('documentos', 'buscar'));
    }

    public function descargar(Request $request, Documento $documento): StreamedResponse
    {
        abort_unless($request->user()->tieneAcceso(), 403);
        abort_unless($documento->publicado && $documento->materia?->publicada, 404);
        abort_unless(Storage::disk('local')->exists($documento->archivo), 404);

        return Storage::disk('local')->download($documento->archivo, $documento->nombre_original ?? basename($documento->archivo));
    }
}
