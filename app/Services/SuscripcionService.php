<?php

namespace App\Services;

use App\Exceptions\MercadoPagoException;
use App\Models\Pago;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\User;
use App\Notifications\PagoAprobado;
use App\Notifications\PagoRechazado;
use App\Notifications\SuscripcionCancelada;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class SuscripcionService
{
    public function __construct(private MercadoPago $mp) {}

    /** Crea la suscripción y devuelve la dirección de Mercado Pago donde el alumno la autoriza. */
    public function iniciar(User $usuario, Plan $plan): string
    {
        $suscripcion = Suscripcion::create([
            'user_id' => $usuario->id,
            'plan_id' => $plan->id,
            'estado' => 'pendiente',
            'monto' => $plan->precio,
        ]);

        $datos = [
            'reason' => 'Suscripción '.$plan->nombre.' · '.config('app.name'),
            'external_reference' => (string) $suscripcion->id,
            'payer_email' => config('estudio.mercadopago.email_prueba') ?: $usuario->email,
            'back_url' => route('suscripcion.retorno'),
            'status' => 'pending',
            'auto_recurring' => [
                'frequency' => $plan->meses,
                'frequency_type' => 'months',
                'transaction_amount' => $plan->precio,
                'currency_id' => 'ARS',
            ],
        ];

        if (filled(config('estudio.mercadopago.notification_url'))) {
            $datos['notification_url'] = config('estudio.mercadopago.notification_url');
        }

        try {
            $respuesta = $this->mp->crearSuscripcion($datos, 'suscripcion-'.$suscripcion->id);
        } catch (MercadoPagoException $e) {
            $suscripcion->delete();
            throw $e;
        }

        if (blank($respuesta['init_point'] ?? null) || blank($respuesta['id'] ?? null)) {
            $suscripcion->delete();
            throw new MercadoPagoException('Mercado Pago no devolvió la dirección para autorizar la suscripción.');
        }

        $suscripcion->update(['mp_preapproval_id' => $respuesta['id'], 'mp_estado' => $respuesta['status'] ?? 'pending']);

        $this->descartarPendientesAnteriores($usuario, $suscripcion);

        return $respuesta['init_point'];
    }

    /** Las suscripciones que quedaron a medias se descartan, también en Mercado Pago, para no cobrar dos veces. */
    private function descartarPendientesAnteriores(User $usuario, Suscripcion $nueva): void
    {
        $usuario->suscripciones()->where('estado', 'pendiente')->where('id', '!=', $nueva->id)->each(function (Suscripcion $vieja) {
            if (filled($vieja->mp_preapproval_id)) {
                try {
                    $this->mp->cancelarSuscripcion($vieja->mp_preapproval_id);
                } catch (MercadoPagoException $e) {
                    Log::warning('No se pudo cancelar en Mercado Pago una suscripción pendiente descartada: '.$e->getMessage(), ['suscripcion_id' => $vieja->id]);
                }
            }

            $vieja->update(['estado' => 'cancelada', 'cancelada_en' => now()]);
        });
    }

    /** Trae el estado real desde Mercado Pago y lo copia a la base de datos. */
    public function sincronizar(Suscripcion $suscripcion): Suscripcion
    {
        if (blank($suscripcion->mp_preapproval_id)) {
            return $suscripcion;
        }

        $datos = $this->mp->obtenerSuscripcion($suscripcion->mp_preapproval_id);

        $estado = match ($datos['status'] ?? null) {
            'authorized' => 'activa',
            'paused' => 'pausada',
            'cancelled' => 'cancelada',
            default => 'pendiente',
        };

        $cambios = ['estado' => $estado, 'mp_estado' => $datos['status'] ?? null];

        $proximo = $this->fecha($datos['next_payment_date'] ?? null);
        $cambios['proximo_cobro'] = $estado === 'activa' ? $proximo : null;

        // El acceso nunca retrocede: solo se extiende hasta la fecha del próximo cobro.
        if ($estado === 'activa' && $proximo && ($suscripcion->acceso_hasta === null || $proximo->gt($suscripcion->acceso_hasta))) {
            $cambios['acceso_hasta'] = $proximo;
        }

        if ($estado === 'cancelada' && $suscripcion->cancelada_en === null) {
            $cambios['cancelada_en'] = now();
        }

        $estabaVigente = in_array($suscripcion->estado, ['activa', 'pausada'], true);
        $suscripcion->update($cambios);

        if ($estabaVigente && $estado === 'cancelada') {
            $this->avisar($suscripcion->user, new SuscripcionCancelada($suscripcion));
        }

        return $suscripcion->refresh();
    }

    /** Registra un cobro (cuota) informado por Mercado Pago. Se puede repetir sin duplicar. */
    public function sincronizarPago(string $pagoAutorizadoId): ?Pago
    {
        $datos = $this->mp->obtenerPagoAutorizado($pagoAutorizadoId);

        return $this->guardarPago($datos);
    }

    /** Descarga todos los cobros de una suscripción y recalcula el acceso. */
    public function sincronizarPagos(Suscripcion $suscripcion): void
    {
        if (blank($suscripcion->mp_preapproval_id)) {
            return;
        }

        foreach ($this->mp->pagosDeSuscripcion($suscripcion->mp_preapproval_id) as $datos) {
            $datos['preapproval_id'] ??= $suscripcion->mp_preapproval_id;
            $this->guardarPago($datos);
        }
    }

    public function cancelar(Suscripcion $suscripcion): Suscripcion
    {
        if (filled($suscripcion->mp_preapproval_id)) {
            $this->mp->cancelarSuscripcion($suscripcion->mp_preapproval_id);
        }

        return $this->sincronizarOCancelarLocal($suscripcion);
    }

    private function sincronizarOCancelarLocal(Suscripcion $suscripcion): Suscripcion
    {
        $suscripcion = $this->sincronizar($suscripcion);

        if ($suscripcion->estado !== 'cancelada') {
            $estabaVigente = in_array($suscripcion->estado, ['activa', 'pausada'], true);
            $suscripcion->update(['estado' => 'cancelada', 'cancelada_en' => now(), 'proximo_cobro' => null]);

            if ($estabaVigente) {
                $this->avisar($suscripcion->user, new SuscripcionCancelada($suscripcion));
            }
        }

        return $suscripcion->refresh();
    }

    private function guardarPago(array $datos): ?Pago
    {
        $suscripcion = Suscripcion::where('mp_preapproval_id', $datos['preapproval_id'] ?? null)->first();

        if (! $suscripcion || blank($datos['id'] ?? null)) {
            return null;
        }

        $estadoPago = $datos['payment']['status'] ?? null;
        $estado = match (true) {
            $estadoPago === 'approved' => 'aprobado',
            in_array($estadoPago, ['rejected', 'cancelled'], true) || ($datos['status'] ?? null) === 'cancelled' => 'rechazado',
            default => 'pendiente',
        };

        $fecha = $this->fecha($datos['payment']['date_approved'] ?? null)
            ?? $this->fecha($datos['debit_date'] ?? null)
            ?? $this->fecha($datos['last_modified'] ?? null)
            ?? $this->fecha($datos['date_created'] ?? null)
            ?? now();

        $estadoAnterior = Pago::where('mp_pago_autorizado_id', (string) $datos['id'])->value('estado');

        $pago = DB::transaction(function () use ($suscripcion, $datos, $estado, $fecha) {
            $pago = Pago::updateOrCreate(
                ['mp_pago_autorizado_id' => (string) $datos['id']],
                [
                    'suscripcion_id' => $suscripcion->id,
                    'mp_pago_id' => isset($datos['payment']['id']) ? (string) $datos['payment']['id'] : null,
                    'monto' => (int) round($datos['transaction_amount'] ?? $datos['payment']['transaction_amount'] ?? $suscripcion->monto),
                    'estado' => $estado,
                    'pagado_en' => $fecha,
                ],
            );

            if ($estado === 'aprobado') {
                $hasta = $fecha->copy()->addMonthsNoOverflow($suscripcion->plan->meses);

                if ($suscripcion->acceso_hasta === null || $hasta->gt($suscripcion->acceso_hasta)) {
                    $suscripcion->update(['acceso_hasta' => $hasta]);
                }
            }

            return $pago;
        });

        if ($estado !== $estadoAnterior) {
            $primero = $estado === 'aprobado' && ! Pago::where('suscripcion_id', $suscripcion->id)->where('estado', 'aprobado')->whereKeyNot($pago->id)->exists();
            $this->avisar($suscripcion->user, match ($estado) {
                'aprobado' => new PagoAprobado($pago->load('suscripcion.plan'), $primero),
                'rechazado' => new PagoRechazado($pago),
                default => null,
            });
        }

        return $pago;
    }

    /** Un fallo al mandar el correo nunca debe romper el registro de un pago. */
    private function avisar(?User $usuario, ?Notification $aviso): void
    {
        if (! $usuario || ! $aviso) {
            return;
        }

        try {
            $usuario->notify($aviso);
        } catch (Throwable $e) {
            report($e);
        }
    }

    private function fecha(?string $valor): ?Carbon
    {
        return filled($valor) ? Carbon::parse($valor) : null;
    }
}
