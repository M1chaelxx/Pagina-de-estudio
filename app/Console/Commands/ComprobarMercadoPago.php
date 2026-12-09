<?php

namespace App\Console\Commands;

use App\Exceptions\MercadoPagoException;
use App\Services\MercadoPago;
use Illuminate\Console\Command;

class ComprobarMercadoPago extends Command
{
    protected $signature = 'estudio:comprobar-mercadopago';

    protected $description = 'Comprueba que las claves de Mercado Pago del .env sean válidas (no hace ningún cobro)';

    public function handle(MercadoPago $mp): int
    {
        if (! MercadoPago::configurado()) {
            $this->error('Falta MERCADOPAGO_ACCESS_TOKEN en el .env (o ejecuta php artisan config:clear después de editarlo).');

            return self::FAILURE;
        }

        try {
            $cuenta = $mp->cuenta();
        } catch (MercadoPagoException $e) {
            $this->error('✘ Mercado Pago no aceptó el token: '.$e->getMessage());
            $this->line('Revisa que lo copiaste completo, sin comillas ni espacios, y que sea el de la sección "Credenciales de prueba".');

            return self::FAILURE;
        }

        $nombre = $cuenta['nickname'] ?? $cuenta['email'] ?? 'sin nombre';
        $this->info("✔ Token válido. Cuenta {$cuenta['id']} ({$nombre}), país {$cuenta['site_id']}.");

        if (($cuenta['site_id'] ?? null) !== 'MLA') {
            $this->warn('Esta cuenta no figura como de Argentina (se esperaba MLA).');
        }

        $esDePrueba = str_starts_with(strtoupper((string) ($cuenta['nickname'] ?? '')), 'TESTUSER');
        $this->line($esDePrueba ? 'Es una cuenta de PRUEBA: no se mueve dinero real.' : 'Es una cuenta REAL: los pagos mueven dinero de verdad.');

        if ($esDePrueba && blank(config('estudio.mercadopago.email_prueba'))) {
            $this->warn('Falta MERCADOPAGO_EMAIL_PRUEBA (correo de la cuenta compradora de prueba).');
        }

        if (! $esDePrueba && filled(config('estudio.mercadopago.email_prueba'))) {
            $this->warn('Tienes MERCADOPAGO_EMAIL_PRUEBA con una cuenta real: bórralo, reemplazaría el correo de tus alumnos.');
        }

        $this->line(filled(config('estudio.mercadopago.webhook_secret'))
            ? 'Clave secreta de avisos (webhooks): configurada.'
            : 'Clave secreta de avisos (webhooks): sin configurar (es normal mientras pruebas en tu computadora).');

        return self::SUCCESS;
    }
}
