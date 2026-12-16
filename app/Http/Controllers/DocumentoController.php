<?php

namespace App\Http\Controllers;

use App\Models\Documento;
use App\Support\Archivos;
use App\Support\Pdf\MarcaDeAgua;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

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

    public function descargar(Request $request, Documento $documento, MarcaDeAgua $marca): StreamedResponse|RedirectResponse
    {
        abort_unless($request->user()->tieneAcceso(), 403);
        abort_unless($documento->publicado && $documento->materia?->publicada, 404);
        abort_unless(Archivos::almacen()->exists($documento->archivo), 404);

        $nombre = $documento->nombre_original ?? basename($documento->archivo);

        if ($documento->llevaMarcaDeAgua()) {
            try {
                $pdf = $marca->estampar(Archivos::almacen()->get($documento->archivo), $request->user()->name, now());

                return response()->streamDownload(fn () => print ($pdf), $nombre, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store']);
            } catch (Throwable $e) {
                // Si no se puede estampar se entrega el original y el panel lo marca como "No se pudo estampar".
                report($e);
                $documento->forceFill(['marca_agua_ok' => false])->saveQuietly();
            }
        }

        return Archivos::responder($documento->archivo, $nombre);
    }
}
