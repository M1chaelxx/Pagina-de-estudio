<?php

namespace App\Http\Controllers;

use App\Models\ForoReporte;
use App\Models\Hilo;
use App\Models\Materia;
use App\Models\Respuesta;
use App\Notifications\RespuestaEnForo;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ForoController extends Controller
{
    private function materia(string $slug): Materia
    {
        return Materia::where('publicada', true)->where('slug', $slug)->firstOrFail();
    }

    private function hiloDe(Request $request, Materia $materia, int $id): Hilo
    {
        $hilo = Hilo::where('materia_id', $materia->id)->findOrFail($id);
        abort_if($hilo->oculto && ! $request->user()->puedeModerarForo($materia), 404);

        return $hilo;
    }

    private function exigirParticipar(Request $request): void
    {
        abort_if($request->user()->foro_silenciado, 403, 'Tu cuenta no puede publicar en el foro. Escríbenos desde Contacto si crees que es un error.');
    }

    // ---------- Lectura ----------

    public function index(Request $request, string $slug): View
    {
        $materia = $this->materia($slug);
        $usuario = $request->user();
        $moderador = $usuario->puedeModerarForo($materia);
        $buscar = $this->texto($request, 'q');
        $estado = $this->texto($request, 'estado', 20);
        $leccionId = is_string($request->query('leccion')) ? ((int) $request->query('leccion') ?: null) : null;

        $hilos = Hilo::where('materia_id', $materia->id)
            ->visiblesPara($usuario, $materia)
            ->with(['autor:id,name', 'leccion:id,titulo'])
            ->withCount(['respuestas as respuestas_visibles_count' => fn ($q) => $q->where('oculta', false)])
            ->when($buscar !== '', fn ($q) => $q->where(fn ($w) => $w->where('titulo', 'like', "%{$buscar}%")->orWhere('cuerpo', 'like', "%{$buscar}%")))
            ->when($estado === 'resueltas', fn ($q) => $q->whereNotNull('solucion_id'))
            ->when($estado === 'sin_resolver', fn ($q) => $q->whereNull('solucion_id'))
            ->when($estado === 'sin_respuestas', fn ($q) => $q->whereDoesntHave('respuestas', fn ($r) => $r->where('oculta', false)))
            ->when($leccionId, fn ($q) => $q->where('leccion_id', $leccionId))
            ->orderByDesc('fijado')->orderByDesc('ultima_actividad_en')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        $lecciones = $materia->lecciones()->where('publicada', true)->get(['id', 'titulo']);

        return view('foro.index', compact('materia', 'hilos', 'lecciones', 'buscar', 'estado', 'leccionId', 'moderador'));
    }

    public function show(Request $request, string $slug, int $hilo): View
    {
        $materia = $this->materia($slug);
        $hilo = $this->hiloDe($request, $materia, $hilo)->load(['autor:id,name', 'leccion:id,titulo']);
        $moderador = $request->user()->puedeModerarForo($materia);

        $respuestas = $hilo->respuestas()
            ->when(! $moderador, fn ($q) => $q->where('oculta', false))
            ->with('autor.roles:id,name')
            ->get();

        $reportadas = ForoReporte::where('user_id', $request->user()->id)->get()->groupBy('tipo')->map(fn ($g) => $g->pluck('objetivo_id'));

        return view('foro.hilo', compact('materia', 'hilo', 'respuestas', 'moderador', 'reportadas'));
    }

    // ---------- Preguntar y responder ----------

    public function create(Request $request, string $slug): View|RedirectResponse
    {
        $materia = $this->materia($slug);

        if ($request->user()->foro_silenciado) {
            return redirect()->route('foro.index', $materia->slug)->with('aviso', 'Tu cuenta no puede publicar en el foro, pero puedes leerlo. Si crees que es un error, escríbenos desde Contacto.');
        }

        $lecciones = $materia->lecciones()->where('publicada', true)->get(['id', 'titulo']);
        $leccionId = $lecciones->contains('id', $request->integer('leccion')) ? $request->integer('leccion') : null;

        return view('foro.crear', compact('materia', 'lecciones', 'leccionId'));
    }

    public function store(Request $request, string $slug): RedirectResponse
    {
        $materia = $this->materia($slug);
        $this->exigirParticipar($request);

        $datos = $request->validate([
            'titulo' => ['required', 'string', 'min:5', 'max:150'],
            'cuerpo' => ['required', 'string', 'min:10', 'max:5000'],
            'leccion_id' => ['nullable', Rule::exists('lecciones', 'id')->where('materia_id', $materia->id)->where('publicada', true)],
        ], [
            'titulo.min' => 'El título es muy corto: cuenta en pocas palabras de qué trata tu duda.',
            'cuerpo.min' => 'Cuéntanos un poco más sobre tu duda (mínimo 10 caracteres).',
        ]);

        $hilo = Hilo::create([
            'materia_id' => $materia->id,
            'leccion_id' => $datos['leccion_id'] ?? null,
            'user_id' => $request->user()->id,
            'titulo' => trim($datos['titulo']),
            'cuerpo' => trim($datos['cuerpo']),
            'ultima_actividad_en' => now(),
        ]);

        return redirect()->route('foro.hilo', [$materia->slug, $hilo])->with('estado', 'Tu pregunta quedó publicada.');
    }

    public function responder(Request $request, string $slug, int $hilo): RedirectResponse
    {
        $materia = $this->materia($slug);
        $hilo = $this->hiloDe($request, $materia, $hilo);
        $this->exigirParticipar($request);
        abort_if($hilo->cerrado && ! $request->user()->puedeModerarForo($materia), 403, 'Esta pregunta está cerrada y ya no admite respuestas.');

        $datos = $request->validate(['cuerpo' => ['required', 'string', 'min:2', 'max:5000']]);

        $respuesta = $hilo->respuestas()->create(['user_id' => $request->user()->id, 'cuerpo' => trim($datos['cuerpo'])]);
        $hilo->forceFill(['ultima_actividad_en' => now()])->save();

        // Se le avisa por correo a quien preguntó (si no es la misma persona y acepta avisos).
        $autor = $hilo->autor;

        if ($autor && $autor->id !== $request->user()->id && $autor->aceptaAvisos() && ! $hilo->oculto) {
            $autor->notify(new RespuestaEnForo($respuesta->setRelation('hilo', $hilo->load('materia'))->setRelation('autor', $request->user())));
        }

        return redirect(route('foro.hilo', [$materia->slug, $hilo]).'#respuesta-'.$respuesta->id)->with('estado', 'Tu respuesta quedó publicada.');
    }

    // ---------- Acciones sobre una respuesta ----------

    /** Marca (o desmarca) la respuesta que resolvió la duda. Puede hacerlo quien preguntó o el equipo. */
    public function solucion(Request $request, Respuesta $respuesta): RedirectResponse
    {
        $hilo = $respuesta->hilo;
        $materia = $this->materiaDe($hilo);
        $usuario = $request->user();

        abort_unless($hilo->user_id === $usuario->id || $usuario->puedeModerarForo($materia), 403);
        abort_if($respuesta->oculta, 404);

        if ($hilo->solucion_id === $respuesta->id) {
            $hilo->update(['solucion_id' => null, 'resuelto_en' => null]);
            $mensaje = 'Quitaste la marca de solución.';
        } else {
            $hilo->update(['solucion_id' => $respuesta->id, 'resuelto_en' => now()]);
            $mensaje = '¡Pregunta marcada como resuelta!';
        }

        return back()->with('estado', $mensaje);
    }

    public function ocultarRespuesta(Request $request, Respuesta $respuesta): RedirectResponse
    {
        abort_unless($request->user()->puedeModerarForo($this->materiaDe($respuesta->hilo)), 403);

        $respuesta->update(['oculta' => ! $respuesta->oculta, 'reportes' => 0]);
        ForoReporte::where('tipo', 'respuesta')->where('objetivo_id', $respuesta->id)->delete();

        // Una respuesta oculta no puede seguir siendo la solución.
        if ($respuesta->oculta && $respuesta->hilo->solucion_id === $respuesta->id) {
            $respuesta->hilo->update(['solucion_id' => null, 'resuelto_en' => null]);
        }

        return back()->with('estado', $respuesta->oculta ? 'Respuesta ocultada.' : 'Respuesta visible de nuevo.');
    }

    public function eliminarRespuesta(Request $request, Respuesta $respuesta): RedirectResponse
    {
        $usuario = $request->user();
        abort_unless($respuesta->user_id === $usuario->id || $usuario->puedeModerarForo($this->materiaDe($respuesta->hilo)), 403);

        $respuesta->delete();

        return back()->with('estado', 'Respuesta eliminada.');
    }

    // ---------- Acciones sobre una pregunta ----------

    public function fijar(Request $request, Hilo $hilo): RedirectResponse
    {
        return $this->alternar($request, $hilo, 'fijado', 'Pregunta fijada arriba del foro.', 'Pregunta desfijada.');
    }

    public function cerrar(Request $request, Hilo $hilo): RedirectResponse
    {
        return $this->alternar($request, $hilo, 'cerrado', 'Pregunta cerrada: ya no admite respuestas.', 'Pregunta reabierta.');
    }

    public function ocultar(Request $request, Hilo $hilo): RedirectResponse
    {
        $respuesta = $this->alternar($request, $hilo, 'oculto', 'Pregunta ocultada para los alumnos.', 'Pregunta visible de nuevo.');
        $hilo->update(['reportes' => 0]);
        ForoReporte::where('tipo', 'hilo')->where('objetivo_id', $hilo->id)->delete();

        return $respuesta;
    }

    public function eliminar(Request $request, Hilo $hilo): RedirectResponse
    {
        $materia = $this->materiaDe($hilo);
        $usuario = $request->user();
        $moderador = $usuario->puedeModerarForo($materia);

        // El autor solo puede borrar su pregunta mientras nadie le haya respondido.
        abort_unless($moderador || ($hilo->user_id === $usuario->id && ! $hilo->respuestas()->exists()), 403);

        $hilo->delete();

        return redirect()->route('foro.index', $materia->slug)->with('estado', 'Pregunta eliminada.');
    }

    // ---------- Reportes ----------

    public function reportarHilo(Request $request, Hilo $hilo): RedirectResponse
    {
        abort_if($hilo->oculto, 404);

        return $this->reportar($request, 'hilo', $hilo, $hilo->user_id);
    }

    public function reportarRespuesta(Request $request, Respuesta $respuesta): RedirectResponse
    {
        abort_if($respuesta->oculta, 404);

        return $this->reportar($request, 'respuesta', $respuesta, $respuesta->user_id);
    }

    private function reportar(Request $request, string $tipo, Hilo|Respuesta $objetivo, int $autorId): RedirectResponse
    {
        abort_if($autorId === $request->user()->id, 403, 'No puedes reportar tu propia publicación.');

        $reporte = ForoReporte::firstOrCreate(['user_id' => $request->user()->id, 'tipo' => $tipo, 'objetivo_id' => $objetivo->id]);

        if ($reporte->wasRecentlyCreated) {
            $objetivo->increment('reportes');
        }

        return back()->with('estado', 'Gracias por avisar: el equipo lo va a revisar.');
    }

    // ---------- Apoyo ----------

    private function alternar(Request $request, Hilo $hilo, string $campo, string $siActivo, string $siInactivo): RedirectResponse
    {
        abort_unless($request->user()->puedeModerarForo($this->materiaDe($hilo)), 403);

        $hilo->update([$campo => ! $hilo->{$campo}]);

        return back()->with('estado', $hilo->{$campo} ? $siActivo : $siInactivo);
    }

    private function materiaDe(Hilo $hilo): Materia
    {
        return $hilo->materia;
    }
}
