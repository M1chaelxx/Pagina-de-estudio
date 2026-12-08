<?php

namespace App\Console\Commands;

use App\Models\Suscripcion;
use App\Services\MercadoPago;
use App\Services\SuscripcionService;
use Illuminate\Console\Command;
use Throwable;

class SincronizarSuscripciones extends Command
{
    protected $signature = 'estudio:sincronizar-suscripciones';

    protected $description = 'Consulta a Mercado Pago el estado y los cobros de las suscripciones (red de seguridad por si falla algún aviso)';

    public function handle(SuscripcionService $servicio): int
    {
        if (! MercadoPago::configurado()) {
            $this->warn('Mercado Pago no está configurado (falta MERCADOPAGO_ACCESS_TOKEN). No hay nada que sincronizar.');

            return self::SUCCESS;
        }

        $revisadas = $errores = 0;

        Suscripcion::whereNotNull('mp_preapproval_id')
            ->where(fn ($q) => $q->whereIn('estado', ['activa', 'pausada'])->orWhere(fn ($p) => $p->where('estado', 'pendiente')->where('created_at', '>=', now()->subDays(7))))
            ->each(function (Suscripcion $suscripcion) use ($servicio, &$revisadas, &$errores) {
                try {
                    $servicio->sincronizar($suscripcion);
                    $servicio->sincronizarPagos($suscripcion->refresh());
                    $revisadas++;
                } catch (Throwable $e) {
                    $errores++;
                    $this->error("Suscripción {$suscripcion->id}: {$e->getMessage()}");
                }
            });

        $this->info("Listo: {$revisadas} suscripciones revisadas, {$errores} con error.");

        return $errores ? self::FAILURE : self::SUCCESS;
    }
}
