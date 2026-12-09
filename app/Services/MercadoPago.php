<?php

namespace App\Services;

use App\Exceptions\MercadoPagoException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Cliente mínimo de la API de suscripciones de Mercado Pago (https://www.mercadopago.com.ar/developers). */
class MercadoPago
{
    public static function configurado(): bool
    {
        return filled(config('estudio.mercadopago.access_token'));
    }

    /** Crea una suscripción sin plan asociado, pendiente de que el alumno la autorice en Mercado Pago. */
    public function crearSuscripcion(array $datos, string $claveIdempotencia): array
    {
        return $this->ejecutar(fn (PendingRequest $c) => $c->withHeaders(['X-Idempotency-Key' => $claveIdempotencia])->post('/preapproval', $datos));
    }

    /** Datos de la cuenta dueña del token. Sirve para comprobar que las credenciales son válidas. */
    public function cuenta(): array
    {
        return $this->ejecutar(fn (PendingRequest $c) => $c->get('/users/me'));
    }

    public function obtenerSuscripcion(string $id): array
    {
        return $this->ejecutar(fn (PendingRequest $c) => $c->get('/preapproval/'.urlencode($id)));
    }

    public function cancelarSuscripcion(string $id): array
    {
        return $this->ejecutar(fn (PendingRequest $c) => $c->put('/preapproval/'.urlencode($id), ['status' => 'cancelled']));
    }

    public function obtenerPagoAutorizado(string $id): array
    {
        return $this->ejecutar(fn (PendingRequest $c) => $c->get('/authorized_payments/'.urlencode($id)));
    }

    /** Pagos (cuotas) de una suscripción. */
    public function pagosDeSuscripcion(string $preapprovalId): array
    {
        return $this->ejecutar(fn (PendingRequest $c) => $c->get('/authorized_payments/search', ['preapproval_id' => $preapprovalId]))['results'] ?? [];
    }

    /**
     * Valida la firma de un aviso (webhook) según la documentación de Mercado Pago:
     * HMAC-SHA256 de "id:[data.id];request-id:[x-request-id];ts:[ts];" con la clave secreta.
     */
    public static function firmaValida(?string $encabezadoFirma, ?string $idPeticion, ?string $dataId, ?string $secreto): bool
    {
        if (blank($encabezadoFirma) || blank($secreto) || blank($dataId)) {
            return false;
        }

        $partes = [];
        foreach (explode(',', $encabezadoFirma) as $trozo) {
            [$clave, $valor] = array_pad(explode('=', trim($trozo), 2), 2, null);
            $partes[trim((string) $clave)] = trim((string) $valor);
        }

        if (blank($partes['ts'] ?? null) || blank($partes['v1'] ?? null)) {
            return false;
        }

        $manifiesto = 'id:'.strtolower($dataId).';request-id:'.$idPeticion.';ts:'.$partes['ts'].';';

        return hash_equals(hash_hmac('sha256', $manifiesto, $secreto), strtolower($partes['v1']));
    }

    private function cliente(): PendingRequest
    {
        if (! self::configurado()) {
            throw new MercadoPagoException('Mercado Pago no está configurado (falta MERCADOPAGO_ACCESS_TOKEN en el .env).');
        }

        return Http::baseUrl(rtrim(config('estudio.mercadopago.base_url'), '/'))
            ->withToken(config('estudio.mercadopago.access_token'))
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    /** Ejecuta una llamada y convierte cualquier falla (incluida la de conexión) en MercadoPagoException. */
    private function ejecutar(callable $llamada): array
    {
        try {
            return $this->resultado($llamada($this->cliente()));
        } catch (ConnectionException $e) {
            throw new MercadoPagoException('No se pudo conectar con Mercado Pago: '.$e->getMessage(), 0, $e);
        }
    }

    private function resultado(Response $respuesta): array
    {
        if (! $respuesta->successful()) {
            $detalle = $respuesta->json('message') ?? $respuesta->json('error') ?? 'respuesta inesperada';
            throw new MercadoPagoException("Mercado Pago respondió {$respuesta->status()}: {$detalle}");
        }

        return $respuesta->json() ?? [];
    }
}
