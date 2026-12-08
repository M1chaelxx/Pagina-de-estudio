<?php

namespace App\Http\Controllers;

use App\Models\Suscripcion;
use App\Services\MercadoPago;
use App\Services\SuscripcionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/** Recibe los avisos de Mercado Pago. Nunca se confía en el contenido: siempre se vuelve a consultar su API. */
class MercadoPagoWebhookController extends Controller
{
    public function __invoke(Request $request, SuscripcionService $servicio): Response
    {
        $dataId = $this->dataId($request);

        if (! MercadoPago::firmaValida(
            $request->header('x-signature'),
            $request->header('x-request-id'),
            $dataId,
            config('estudio.mercadopago.webhook_secret'),
        )) {
            Log::warning('Aviso de Mercado Pago con firma inválida o sin configurar.', ['ip' => $request->ip()]);

            return response('Firma inválida', 401);
        }

        $tipo = $request->input('type') ?? $request->query('type') ?? $request->query('topic');

        try {
            match ($tipo) {
                'subscription_preapproval' => $this->suscripcion($servicio, $dataId),
                'subscription_authorized_payment' => $this->pago($servicio, $dataId),
                default => null, // otros avisos no nos interesan: se responde 200 para que no los reenvíe
            };
        } catch (Throwable $e) {
            Log::error('Error al procesar un aviso de Mercado Pago: '.$e->getMessage(), ['tipo' => $tipo, 'id' => $dataId]);

            return response('Error', 500); // Mercado Pago reintenta
        }

        return response('OK', 200);
    }

    private function suscripcion(SuscripcionService $servicio, string $preapprovalId): void
    {
        if ($suscripcion = Suscripcion::where('mp_preapproval_id', $preapprovalId)->first()) {
            $servicio->sincronizar($suscripcion);
        }
    }

    private function pago(SuscripcionService $servicio, string $pagoAutorizadoId): void
    {
        if ($pago = $servicio->sincronizarPago($pagoAutorizadoId)) {
            $servicio->sincronizar($pago->suscripcion);
        }
    }

    /** PHP convierte "data.id" en "data_id" en la consulta, así que se lee a mano. */
    private function dataId(Request $request): ?string
    {
        foreach (explode('&', (string) $request->server('QUERY_STRING')) as $par) {
            [$clave, $valor] = array_pad(explode('=', $par, 2), 2, null);
            if (urldecode((string) $clave) === 'data.id' && filled($valor)) {
                return urldecode($valor);
            }
        }

        $valor = $request->query('data_id') ?? $request->input('data.id');

        return filled($valor) ? (string) $valor : null;
    }
}
