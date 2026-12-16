<?php

namespace App\Http\Controllers;

use App\Exceptions\MercadoPagoException;
use App\Models\Plan;
use App\Services\MercadoPago;
use App\Services\SuscripcionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;

class SuscripcionController extends Controller
{
    public function __construct(private SuscripcionService $suscripciones) {}

    public function index(Request $request): View
    {
        $usuario = $request->user();
        $acceso = $usuario->estadoAcceso();
        $actual = $usuario->suscripciones()->with('plan')->whereIn('estado', ['activa', 'pausada', 'cancelada'])->orderByRaw('CASE WHEN acceso_hasta IS NULL THEN 1 ELSE 0 END')->orderByDesc('acceso_hasta')->orderByDesc('id')->first();

        return view('alumno.suscripcion', [
            'acceso' => $acceso,
            'actual' => $actual,
            'pagos' => $actual ? $actual->pagos()->get() : collect(),
            'planes' => Plan::activos()->get(),
            'puedeSuscribirse' => ! in_array($acceso['tipo'], ['equipo', 'suscripcion', 'sin_verificar'], true),
            'pagosHabilitados' => MercadoPago::configurado(),
            'diasDePrueba' => config('estudio.dias_de_prueba'),
        ]);
    }

    public function suscribir(Request $request, Plan $plan): RedirectResponse
    {
        abort_unless($plan->activo, 404);

        $usuario = $request->user();
        $tipo = $usuario->estadoAcceso()['tipo'];

        if ($tipo === 'equipo') {
            return back()->with('estado', 'Tu cuenta del equipo ya tiene acceso completo.');
        }

        if ($tipo === 'suscripcion') {
            return back()->with('estado', 'Ya tienes una suscripción activa.');
        }

        if (! MercadoPago::configurado()) {
            return back()->with('error', 'Los pagos todavía no están habilitados. Vuelve a intentarlo más adelante.');
        }

        try {
            return redirect()->away($this->suscripciones->iniciar($usuario, $plan));
        } catch (MercadoPagoException $e) {
            Log::error('No se pudo iniciar la suscripción: '.$e->getMessage(), ['user_id' => $usuario->id, 'plan' => $plan->clave]);

            return back()->with('error', 'No pudimos iniciar el pago en este momento. Inténtalo de nuevo en unos minutos.');
        }
    }

    /** A donde vuelve el alumno después de autorizar el pago en Mercado Pago. */
    public function retorno(Request $request): RedirectResponse
    {
        $suscripcion = $request->user()->suscripciones()
            ->whereNotNull('mp_preapproval_id')
            ->whereIn('estado', ['pendiente', 'activa', 'pausada'])
            ->latest('id')->first();

        if (! $suscripcion) {
            return redirect()->route('suscripcion');
        }

        try {
            $suscripcion = $this->suscripciones->sincronizar($suscripcion);
            $this->suscripciones->sincronizarPagos($suscripcion);
            $suscripcion->refresh();
        } catch (MercadoPagoException $e) {
            Log::warning('No se pudo confirmar la suscripción al volver: '.$e->getMessage(), ['suscripcion_id' => $suscripcion->id]);
        }

        return redirect()->route('suscripcion')->with(
            $suscripcion->estaActiva() ? 'estado' : 'aviso',
            $suscripcion->estaActiva()
                ? '¡Listo! Tu suscripción está activa.'
                : 'Estamos esperando la confirmación de Mercado Pago. En unos minutos verás aquí tu suscripción activa.',
        );
    }

    public function cancelar(Request $request): RedirectResponse
    {
        $suscripcion = $request->user()->suscripciones()->whereIn('estado', ['activa', 'pausada'])->latest('id')->first();

        if (! $suscripcion) {
            return redirect()->route('suscripcion')->with('aviso', 'No tienes una suscripción activa para cancelar.');
        }

        try {
            $suscripcion = $this->suscripciones->cancelar($suscripcion);
        } catch (MercadoPagoException $e) {
            Log::error('No se pudo cancelar la suscripción: '.$e->getMessage(), ['suscripcion_id' => $suscripcion->id]);

            return back()->with('error', 'No pudimos cancelar la suscripción en este momento. Inténtalo de nuevo en unos minutos; si sigue fallando, escríbenos desde Contacto y lo resolvemos.');
        }

        $hasta = $suscripcion->acceso_hasta?->translatedFormat('j \d\e F \d\e Y');

        return redirect()->route('suscripcion')->with('estado', $hasta
            ? "Cancelaste tu suscripción. No se te volverá a cobrar y conservas el acceso hasta el {$hasta}."
            : 'Cancelaste tu suscripción. No se te volverá a cobrar.');
    }
}
