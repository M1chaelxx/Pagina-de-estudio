<?php

namespace Tests\Feature;

use App\Filament\Resources\Plans\Pages\EditPlan;
use App\Filament\Widgets\Resumen;
use App\Models\Documento;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\Pago;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\User;
use App\Notifications\PagoAprobado;
use App\Notifications\PagoRechazado;
use App\Notifications\SuscripcionCancelada;
use App\Services\MercadoPago;
use App\Services\SuscripcionService;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Notifications\Events\NotificationSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\TestCase;

class CobrosTest extends TestCase
{
    use RefreshDatabase;

    private const SECRETO = 'secreto-de-prueba';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Http::preventStrayRequests();
        config([
            'estudio.mercadopago.access_token' => 'TEST-token-123',
            'estudio.mercadopago.webhook_secret' => self::SECRETO,
            'estudio.mercadopago.email_prueba' => null,
            'estudio.mercadopago.notification_url' => null,
        ]);
    }

    private function usuario(string $rol = 'alumno', array $extra = []): User
    {
        $u = User::factory()->create($extra);
        $u->assignRole($rol);

        return $u;
    }

    private function sinPrueba(array $extra = []): User
    {
        return $this->usuario('alumno', ['trial_hasta' => now()->subDay()] + $extra);
    }

    private function suscripcion(User $u, array $extra = []): Suscripcion
    {
        return Suscripcion::create($extra + [
            'user_id' => $u->id,
            'plan_id' => Plan::where('clave', 'mensual')->value('id'),
            'estado' => 'activa',
            'mp_estado' => 'authorized',
            'mp_preapproval_id' => 'pre-'.uniqid(),
            'monto' => 5990,
            'acceso_hasta' => now()->addDays(20),
        ]);
    }

    private function clasePaga(): Leccion
    {
        $materia = Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐', 'publicada' => true]);

        return Leccion::create(['materia_id' => $materia->id, 'titulo' => 'Clase de pago', 'descripcion' => 'Contenido exclusivo', 'publicada' => true, 'es_gratis' => false]);
    }

    private function firmar(string $dataId, string $idPeticion = 'req-1', ?int $ts = null): array
    {
        $ts ??= time() * 1000;
        $v1 = hash_hmac('sha256', 'id:'.strtolower($dataId).';request-id:'.$idPeticion.';ts:'.$ts.';', self::SECRETO);

        return ['x-signature' => "ts={$ts},v1={$v1}", 'x-request-id' => $idPeticion];
    }

    private function mpFalso(array $extra = []): void
    {
        Http::fake($extra + [
            'api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'authorized', 'next_payment_date' => now()->addMonth()->toIso8601String()]),
            'api.mercadopago.com/preapproval' => Http::response(['id' => 'pre-1', 'status' => 'pending', 'init_point' => 'https://www.mercadopago.com.ar/subscriptions/checkout?preapproval_id=pre-1']),
        ]);
    }

    // ---------- Prueba gratis y acceso ----------

    public function test_quien_se_registra_recibe_la_prueba_gratis(): void
    {
        $this->post('/registro', ['name' => 'Lucía', 'email' => 'lucia@mail.com', 'password' => 'clave-segura-123', 'password_confirmation' => 'clave-segura-123']);

        $usuario = User::where('email', 'lucia@mail.com')->firstOrFail();
        $this->assertEqualsWithDelta(now()->addDays(7)->timestamp, $usuario->trial_hasta->timestamp, 10);

        // La prueba se activa al confirmar el correo.
        $this->assertFalse($usuario->tieneAcceso());
        $this->assertSame('sin_verificar', $usuario->estadoAcceso()['tipo']);
        $usuario->markEmailAsVerified();
        $this->assertTrue($usuario->fresh()->tieneAcceso());
        $this->assertSame('prueba', $usuario->estadoAcceso()['tipo']);
    }

    public function test_al_terminar_la_prueba_se_bloquea_el_contenido_de_pago(): void
    {
        $leccion = $this->clasePaga();
        $alumno = $this->sinPrueba();

        $this->assertFalse($alumno->tieneAcceso());
        $this->actingAs($alumno)->get("/materias/mate/clases/{$leccion->id}")->assertOk()
            ->assertSee('Tu prueba gratuita terminó')->assertSee('Ver planes y suscribirme')->assertDontSee('Contenido exclusivo');

        $this->get('/documentos')->assertRedirect('/suscripcion')->assertSessionHas('aviso');
    }

    public function test_las_clases_gratuitas_siguen_abiertas_sin_acceso(): void
    {
        $leccion = $this->clasePaga();
        $leccion->update(['es_gratis' => true]);

        $this->actingAs($this->sinPrueba())->get("/materias/mate/clases/{$leccion->id}")->assertOk()->assertSee('Contenido exclusivo');
    }

    public function test_las_fuentes_de_acceso(): void
    {
        $this->assertSame('equipo', $this->usuario('admin')->estadoAcceso()['tipo']);
        $this->assertSame('equipo', $this->usuario('profesor')->estadoAcceso()['tipo']);
        $this->assertFalse(User::factory()->create()->tieneAcceso(), 'sin rol no hay acceso');

        $cortesia = $this->sinPrueba(['acceso_cortesia_hasta' => now()->addDays(3)]);
        $this->assertSame('cortesia', $cortesia->estadoAcceso()['tipo']);

        $activa = $this->sinPrueba();
        $this->suscripcion($activa);
        $this->assertSame('suscripcion', $activa->estadoAcceso()['tipo']);

        $cancelada = $this->sinPrueba();
        $this->suscripcion($cancelada, ['estado' => 'cancelada']);
        $this->assertSame('cancelada', $cancelada->estadoAcceso()['tipo']);
        $this->assertTrue($cancelada->tieneAcceso());

        $pausada = $this->sinPrueba();
        $this->suscripcion($pausada, ['estado' => 'pausada']);
        $this->assertTrue($pausada->tieneAcceso());
    }

    public function test_el_acceso_vencido_tiene_dias_de_gracia(): void
    {
        config(['estudio.dias_de_gracia' => 2]);

        $enGracia = $this->sinPrueba();
        $this->suscripcion($enGracia, ['acceso_hasta' => now()->subDay()]);
        $this->assertTrue($enGracia->tieneAcceso());

        $vencida = $this->sinPrueba();
        $this->suscripcion($vencida, ['acceso_hasta' => now()->subDays(3)]);
        $this->assertFalse($vencida->tieneAcceso());
        $this->assertSame('pago_pendiente', $vencida->estadoAcceso()['tipo']);

        $canceladaVencida = $this->sinPrueba();
        $this->suscripcion($canceladaVencida, ['estado' => 'cancelada', 'acceso_hasta' => now()->subDays(10)]);
        $this->assertSame('sin_acceso', $canceladaVencida->estadoAcceso()['tipo']);
    }

    // ---------- Crear la suscripción ----------

    public function test_suscribirse_crea_la_suscripcion_en_mercado_pago_y_redirige(): void
    {
        $this->mpFalso();
        $alumno = $this->usuario();

        $this->actingAs($alumno)->post('/suscripcion/mensual')
            ->assertRedirect('https://www.mercadopago.com.ar/subscriptions/checkout?preapproval_id=pre-1');

        $suscripcion = Suscripcion::firstOrFail();
        $this->assertSame('pendiente', $suscripcion->estado);
        $this->assertSame('pre-1', $suscripcion->mp_preapproval_id);
        $this->assertSame(5990, $suscripcion->monto);

        Http::assertSent(function ($r) use ($alumno, $suscripcion) {
            return $r->method() === 'POST' && str_ends_with($r->url(), '/preapproval')
                && $r->hasHeader('Authorization', 'Bearer TEST-token-123')
                && $r->hasHeader('X-Idempotency-Key', 'suscripcion-'.$suscripcion->id)
                && $r['payer_email'] === $alumno->email
                && $r['external_reference'] === (string) $suscripcion->id
                && $r['status'] === 'pending'
                && $r['back_url'] === route('suscripcion.retorno')
                && str_contains($r['reason'], 'Mensual')
                && $r['auto_recurring'] === ['frequency' => 1, 'frequency_type' => 'months', 'transaction_amount' => 5990, 'currency_id' => 'ARS'];
        });
    }

    public function test_el_plan_anual_se_cobra_cada_12_meses(): void
    {
        $this->mpFalso();

        $this->actingAs($this->usuario())->post('/suscripcion/anual')->assertRedirect();

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/preapproval')
            && $r['auto_recurring']['frequency'] === 12 && $r['auto_recurring']['transaction_amount'] === 59900);
    }

    public function test_en_pruebas_se_usa_el_correo_de_la_cuenta_compradora_de_prueba(): void
    {
        config(['estudio.mercadopago.email_prueba' => 'test_user_123@testuser.com', 'estudio.mercadopago.notification_url' => 'https://ejemplo.com/webhooks/mercadopago']);
        $this->mpFalso();

        $this->actingAs($this->usuario())->post('/suscripcion/mensual');

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/preapproval')
            && $r['payer_email'] === 'test_user_123@testuser.com' && $r['notification_url'] === 'https://ejemplo.com/webhooks/mercadopago');
    }

    public function test_si_mercado_pago_falla_no_queda_nada_a_medias(): void
    {
        Http::fake(['api.mercadopago.com/*' => Http::response(['message' => 'invalid'], 400)]);

        $this->actingAs($this->usuario())->post('/suscripcion/mensual')
            ->assertRedirect()->assertSessionHas('error');

        $this->assertDatabaseCount('suscripciones', 0);
    }

    public function test_sin_configurar_mercado_pago_no_se_intenta_cobrar(): void
    {
        config(['estudio.mercadopago.access_token' => null]);
        Http::fake();

        $this->actingAs($this->usuario())->post('/suscripcion/mensual')->assertSessionHas('error');

        Http::assertNothingSent();
        $this->assertDatabaseCount('suscripciones', 0);
    }

    public function test_reglas_al_suscribirse(): void
    {
        $this->mpFalso();
        Plan::where('clave', 'anual')->update(['activo' => false]);

        $this->post('/suscripcion/mensual')->assertRedirect('/ingresar');
        $this->actingAs($this->usuario())->post('/suscripcion/anual')->assertNotFound();
        $this->post('/suscripcion/no-existe')->assertNotFound();

        $conSuscripcion = $this->sinPrueba();
        $this->suscripcion($conSuscripcion);
        $this->actingAs($conSuscripcion)->post('/suscripcion/mensual')->assertSessionHas('estado');

        $this->actingAs($this->usuario('admin'))->post('/suscripcion/mensual')->assertSessionHas('estado');
        Http::assertNothingSent();
    }

    public function test_un_nuevo_intento_descarta_el_pendiente_anterior(): void
    {
        $n = 0;
        $this->mpFalso(['api.mercadopago.com/preapproval' => function () use (&$n) {
            $n++;

            return Http::response(['id' => "pre-{$n}", 'status' => 'pending', 'init_point' => "https://www.mercadopago.com.ar/checkout?preapproval_id=pre-{$n}"]);
        }]);
        $alumno = $this->usuario();
        $this->actingAs($alumno)->post('/suscripcion/mensual');
        $this->post('/suscripcion/anual');

        $this->assertSame(1, $alumno->suscripciones()->where('estado', 'pendiente')->count());
        $this->assertSame(1, $alumno->suscripciones()->where('estado', 'cancelada')->count());
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && $r['status'] === 'cancelled'); // la anterior también se cancela en Mercado Pago
    }

    public function test_cambiar_el_precio_del_plan_no_toca_a_los_que_ya_estan_suscriptos(): void
    {
        $alumno = $this->sinPrueba();
        $suscripcion = $this->suscripcion($alumno);

        Plan::where('clave', 'mensual')->update(['precio' => 9990]);

        $this->assertSame(5990, $suscripcion->fresh()->monto);
        $this->mpFalso();
        $this->actingAs($this->usuario())->post('/suscripcion/mensual');
        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/preapproval') && $r['auto_recurring']['transaction_amount'] === 9990);
    }

    // ---------- Volver de Mercado Pago ----------

    public function test_al_volver_se_confirma_la_suscripcion_y_los_pagos(): void
    {
        $proximo = now()->addMonth();
        $this->mpFalso([
            'api.mercadopago.com/authorized_payments/search*' => Http::response(['results' => [
                ['id' => 777, 'preapproval_id' => 'pre-1', 'status' => 'processed', 'transaction_amount' => 5990, 'payment' => ['id' => 5551, 'status' => 'approved'], 'debit_date' => now()->toIso8601String()],
            ]]),
            'api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'authorized', 'next_payment_date' => $proximo->toIso8601String()]),
        ]);
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['estado' => 'pendiente', 'mp_estado' => 'pending', 'mp_preapproval_id' => 'pre-1', 'acceso_hasta' => null]);

        $this->actingAs($alumno)->get('/suscripcion/retorno')->assertRedirect('/suscripcion')->assertSessionHas('estado');

        $s = $alumno->suscripciones()->firstOrFail();
        $this->assertSame('activa', $s->estado);
        $this->assertEqualsWithDelta($proximo->timestamp, $s->acceso_hasta->timestamp, 5);
        $this->assertDatabaseHas('pagos', ['mp_pago_autorizado_id' => '777', 'estado' => 'aprobado', 'monto' => 5990]);
        $this->assertTrue($alumno->fresh()->tieneAcceso());
    }

    public function test_si_aun_no_esta_confirmada_se_avisa_que_se_espere(): void
    {
        $this->mpFalso([
            'api.mercadopago.com/authorized_payments/search*' => Http::response(['results' => []]),
            'api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'pending']),
        ]);
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['estado' => 'pendiente', 'mp_estado' => 'pending', 'mp_preapproval_id' => 'pre-1', 'acceso_hasta' => null]);

        $this->actingAs($alumno)->get('/suscripcion/retorno')->assertSessionHas('aviso');
        $this->assertFalse($alumno->fresh()->tieneAcceso());
    }

    public function test_la_pantalla_de_retorno_no_falla_si_mercado_pago_no_responde(): void
    {
        Http::fake(['api.mercadopago.com/*' => Http::response([], 500)]);
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['estado' => 'pendiente', 'mp_preapproval_id' => 'pre-1', 'acceso_hasta' => null]);

        $this->actingAs($alumno)->get('/suscripcion/retorno')->assertRedirect('/suscripcion')->assertSessionHas('aviso');
    }

    public function test_si_se_cae_la_conexion_con_mercado_pago_el_sitio_responde_con_un_mensaje(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['estado' => 'pendiente', 'mp_preapproval_id' => 'pre-1', 'acceso_hasta' => null]);

        $this->actingAs($alumno)->get('/suscripcion/retorno')->assertRedirect('/suscripcion')->assertSessionHas('aviso');
        $this->post('/suscripcion/mensual')->assertSessionHas('error');
        $this->assertDatabaseCount('suscripciones', 1);
        $this->assertSame('pendiente', $alumno->suscripciones()->first()->estado, 'la pendiente que ya existía no se pierde');
    }

    // ---------- Sincronización ----------

    public function test_el_acceso_nunca_retrocede_al_sincronizar(): void
    {
        $this->mpFalso(['api.mercadopago.com/preapproval/*' => Http::response(['id' => 'x', 'status' => 'authorized', 'next_payment_date' => now()->addDays(5)->toIso8601String()])]);
        $alumno = $this->sinPrueba();
        $largo = now()->addDays(40);
        $s = $this->suscripcion($alumno, ['acceso_hasta' => $largo]);

        app(SuscripcionService::class)->sincronizar($s);

        $this->assertEqualsWithDelta($largo->timestamp, $s->fresh()->acceso_hasta->timestamp, 5);
    }

    public function test_traduccion_de_estados_de_mercado_pago(): void
    {
        $mp = 'pending';
        Http::fake(['api.mercadopago.com/preapproval/*' => function () use (&$mp) {
            return Http::response(['id' => 'x', 'status' => $mp]);
        }]);

        foreach (['paused' => 'pausada', 'cancelled' => 'cancelada', 'pending' => 'pendiente', 'authorized' => 'activa'] as $mp => $local) {
            $alumno = $this->sinPrueba();
            $s = $this->suscripcion($alumno, ['estado' => 'pendiente', 'acceso_hasta' => null]);

            app(SuscripcionService::class)->sincronizar($s);

            $this->assertSame($local, $s->fresh()->estado, "estado {$mp}");
        }
    }

    public function test_autorizada_sin_fecha_de_cobro_no_regala_acceso(): void
    {
        Http::fake(['api.mercadopago.com/preapproval/*' => Http::response(['id' => 'x', 'status' => 'authorized'])]);
        $alumno = $this->sinPrueba();
        $s = $this->suscripcion($alumno, ['estado' => 'pendiente', 'acceso_hasta' => null]);

        app(SuscripcionService::class)->sincronizar($s);

        $this->assertNull($s->fresh()->acceso_hasta);
        $this->assertFalse($alumno->fresh()->tieneAcceso());
    }

    // ---------- Cancelar ----------

    public function test_cancelar_conserva_el_acceso_hasta_la_fecha_pagada(): void
    {
        $this->mpFalso(['api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'cancelled'])]);
        $alumno = $this->sinPrueba();
        $pagadoHasta = now()->addDays(12);
        $this->suscripcion($alumno, ['mp_preapproval_id' => 'pre-1', 'acceso_hasta' => $pagadoHasta]);

        $this->actingAs($alumno)->post('/suscripcion/cancelar')->assertRedirect('/suscripcion')->assertSessionHas('estado');

        $s = $alumno->suscripciones()->firstOrFail();
        $this->assertSame('cancelada', $s->estado);
        $this->assertNotNull($s->cancelada_en);
        $this->assertEqualsWithDelta($pagadoHasta->timestamp, $s->acceso_hasta->timestamp, 5);
        $this->assertSame('cancelada', $alumno->fresh()->estadoAcceso()['tipo']);
        Http::assertSent(fn ($r) => $r->method() === 'PUT' && str_ends_with($r->url(), '/preapproval/pre-1') && $r['status'] === 'cancelled');
    }

    public function test_si_mercado_pago_falla_al_cancelar_sigue_activa(): void
    {
        Http::fake(['api.mercadopago.com/*' => Http::response([], 500)]);
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno);

        $this->actingAs($alumno)->post('/suscripcion/cancelar')->assertSessionHas('error');

        $this->assertSame('activa', $alumno->suscripciones()->first()->estado);
    }

    public function test_cancelar_sin_suscripcion_activa_avisa(): void
    {
        Http::fake();

        $this->actingAs($this->usuario())->post('/suscripcion/cancelar')->assertSessionHas('aviso');
        Http::assertNothingSent();
    }

    // ---------- Avisos (webhooks) ----------

    public function test_la_firma_del_aviso_se_valida_segun_mercado_pago(): void
    {
        $f = $this->firmar('ABC123', 'req-9', 1700000000000);

        $this->assertTrue(MercadoPago::firmaValida($f['x-signature'], 'req-9', 'ABC123', self::SECRETO));
        $this->assertTrue(MercadoPago::firmaValida($f['x-signature'], 'req-9', 'abc123', self::SECRETO), 'el id alfanumérico se pasa a minúsculas');
        $this->assertFalse(MercadoPago::firmaValida($f['x-signature'], 'otro-request', 'ABC123', self::SECRETO));
        $this->assertFalse(MercadoPago::firmaValida($f['x-signature'], 'req-9', 'OTRO', self::SECRETO));
        $this->assertFalse(MercadoPago::firmaValida($f['x-signature'], 'req-9', 'ABC123', 'otro-secreto'));
        $this->assertFalse(MercadoPago::firmaValida('basura', 'req-9', 'ABC123', self::SECRETO));
        $this->assertFalse(MercadoPago::firmaValida(null, 'req-9', 'ABC123', self::SECRETO));
        $this->assertFalse(MercadoPago::firmaValida($f['x-signature'], 'req-9', 'ABC123', ''));
    }

    public function test_un_aviso_sin_firma_valida_se_rechaza(): void
    {
        Http::fake();
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['mp_preapproval_id' => 'pre-1']);

        $this->postJson('/webhooks/mercadopago?data.id=pre-1&type=subscription_preapproval', ['type' => 'subscription_preapproval'])->assertStatus(401);
        $this->postJson('/webhooks/mercadopago?data.id=pre-1&type=subscription_preapproval', [], ['x-signature' => 'ts=1,v1=falso', 'x-request-id' => 'r'])->assertStatus(401);

        config(['estudio.mercadopago.webhook_secret' => null]);
        $this->postJson('/webhooks/mercadopago?data.id=pre-1', [], $this->firmar('pre-1'))->assertStatus(401);

        Http::assertNothingSent();
    }

    public function test_un_aviso_de_suscripcion_actualiza_su_estado(): void
    {
        $this->mpFalso(['api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'cancelled'])]);
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['mp_preapproval_id' => 'pre-1']);

        $this->postJson('/webhooks/mercadopago?data.id=pre-1&type=subscription_preapproval', ['type' => 'subscription_preapproval', 'data' => ['id' => 'pre-1']], $this->firmar('pre-1'))
            ->assertOk();

        $this->assertSame('cancelada', $alumno->suscripciones()->first()->estado);
    }

    public function test_un_aviso_de_cobro_registra_el_pago_y_extiende_el_acceso_sin_duplicar(): void
    {
        $fechaPago = now()->subHour();
        $this->mpFalso([
            'api.mercadopago.com/authorized_payments/*' => Http::response(['id' => 900, 'preapproval_id' => 'pre-1', 'status' => 'processed', 'transaction_amount' => 5990, 'payment' => ['id' => 4441, 'status' => 'approved', 'date_approved' => $fechaPago->toIso8601String()]]),
            'api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'authorized']),
        ]);
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['mp_preapproval_id' => 'pre-1', 'acceso_hasta' => now()->addDays(2)]);

        $url = '/webhooks/mercadopago?data.id=900&type=subscription_authorized_payment';
        $this->postJson($url, ['type' => 'subscription_authorized_payment'], $this->firmar('900'))->assertOk();
        $this->postJson($url, ['type' => 'subscription_authorized_payment'], $this->firmar('900'))->assertOk();

        $this->assertSame(1, Pago::count());
        $this->assertDatabaseHas('pagos', ['mp_pago_autorizado_id' => '900', 'mp_pago_id' => '4441', 'estado' => 'aprobado']);
        $this->assertEqualsWithDelta($fechaPago->copy()->addMonth()->timestamp, $alumno->suscripciones()->first()->acceso_hasta->timestamp, 5);
    }

    public function test_un_cobro_rechazado_no_extiende_el_acceso(): void
    {
        $this->mpFalso([
            'api.mercadopago.com/authorized_payments/*' => Http::response(['id' => 901, 'preapproval_id' => 'pre-1', 'status' => 'recycling', 'transaction_amount' => 5990, 'payment' => ['id' => 4442, 'status' => 'rejected']]),
            // Con un cobro rechazado, Mercado Pago programa el reintento para dentro de poco, no para el mes siguiente.
            'api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'authorized', 'next_payment_date' => now()->addDay()->toIso8601String()]),
        ]);
        $alumno = $this->sinPrueba();
        $original = now()->addDays(2);
        $this->suscripcion($alumno, ['mp_preapproval_id' => 'pre-1', 'acceso_hasta' => $original]);

        $this->postJson('/webhooks/mercadopago?data.id=901&type=subscription_authorized_payment', [], $this->firmar('901'))->assertOk();

        $this->assertDatabaseHas('pagos', ['mp_pago_autorizado_id' => '901', 'estado' => 'rechazado']);
        $this->assertEqualsWithDelta($original->timestamp, $alumno->suscripciones()->first()->acceso_hasta->timestamp, 5);
    }

    public function test_avisos_de_otros_tipos_se_ignoran(): void
    {
        Http::fake();
        $this->postJson('/webhooks/mercadopago?data.id=55&type=payment', [], $this->firmar('55'))->assertOk();
        $this->postJson('/webhooks/mercadopago?data.id=56', [], $this->firmar('56'))->assertOk();
        Http::assertNothingSent();
    }

    public function test_si_falla_la_consulta_a_mercado_pago_se_pide_reintentar(): void
    {
        Http::fake(['api.mercadopago.com/*' => Http::response([], 500)]);
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['mp_preapproval_id' => 'pre-1']);
        $this->postJson('/webhooks/mercadopago?data.id=pre-1&type=subscription_preapproval', [], $this->firmar('pre-1'))->assertStatus(500);
    }

    // ---------- Comando de sincronización ----------

    public function test_el_comando_sincroniza_las_suscripciones_vigentes(): void
    {
        $this->mpFalso([
            'api.mercadopago.com/authorized_payments/search*' => Http::response(['results' => []]),
            'api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'cancelled']),
        ]);
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['mp_preapproval_id' => 'pre-1']);

        $this->artisan('estudio:sincronizar-suscripciones')->expectsOutputToContain('1 suscripciones revisadas')->assertSuccessful();

        $this->assertSame('cancelada', $alumno->suscripciones()->first()->estado);
    }

    public function test_el_comando_sin_configurar_no_hace_nada(): void
    {
        config(['estudio.mercadopago.access_token' => null]);
        Http::fake();

        $this->artisan('estudio:sincronizar-suscripciones')->expectsOutputToContain('no está configurado')->assertSuccessful();
        Http::assertNothingSent();
    }

    // ---------- Comprobación de credenciales ----------

    public function test_el_comando_comprueba_el_token_sin_mostrarlo(): void
    {
        Http::fake(['api.mercadopago.com/users/me' => Http::response(['id' => 3918020988, 'nickname' => 'TESTUSER123', 'site_id' => 'MLA'])]);

        $this->artisan('estudio:comprobar-mercadopago')
            ->expectsOutputToContain('Token válido. Cuenta 3918020988')
            ->expectsOutputToContain('cuenta de PRUEBA')
            ->expectsOutputToContain('Falta MERCADOPAGO_EMAIL_PRUEBA')
            ->doesntExpectOutputToContain('TEST-token-123')
            ->assertSuccessful();

        Http::assertSent(fn ($r) => str_ends_with($r->url(), '/users/me') && $r->hasHeader('Authorization', 'Bearer TEST-token-123'));
    }

    public function test_el_comando_avisa_si_el_token_no_sirve_o_falta(): void
    {
        Http::fake(['api.mercadopago.com/*' => Http::response(['message' => 'invalid_token'], 401)]);
        $this->artisan('estudio:comprobar-mercadopago')->expectsOutputToContain('no aceptó el token')->assertFailed();

        config(['estudio.mercadopago.access_token' => null]);
        $this->artisan('estudio:comprobar-mercadopago')->expectsOutputToContain('Falta MERCADOPAGO_ACCESS_TOKEN')->assertFailed();
    }

    public function test_el_comando_avisa_si_hay_correo_de_prueba_con_una_cuenta_real(): void
    {
        config(['estudio.mercadopago.email_prueba' => 'test_user_1@testuser.com']);
        Http::fake(['api.mercadopago.com/users/me' => Http::response(['id' => 1, 'nickname' => 'MITIENDA', 'site_id' => 'MLA'])]);

        $this->artisan('estudio:comprobar-mercadopago')->expectsOutputToContain('cuenta REAL')->expectsOutputToContain('bórralo')->assertSuccessful();
    }

    // ---------- Pantallas ----------

    public function test_la_portada_muestra_los_planes_de_la_base_de_datos(): void
    {
        Plan::where('clave', 'mensual')->update(['precio' => 7500]);
        Plan::where('clave', 'anual')->update(['precio' => 75000]);

        $this->get('/')->assertSee('$7.500', false)->assertSee('$75.000', false)->assertSee('2 meses gratis');

        Plan::where('clave', 'anual')->update(['activo' => false]);
        $this->get('/')->assertDontSee('$75.000', false);
    }

    public function test_pantalla_mi_suscripcion_segun_el_estado(): void
    {
        $this->get('/suscripcion')->assertRedirect('/ingresar');

        $this->actingAs($this->usuario())->get('/suscripcion')->assertOk()->assertSee('Prueba gratuita')->assertSee('Suscribirme con Mercado Pago');

        $this->actingAs($this->sinPrueba())->get('/suscripcion')->assertSee('Tu prueba gratuita terminó')->assertSee('Elige un plan');

        $activa = $this->sinPrueba();
        $this->suscripcion($activa);
        $this->actingAs($activa)->get('/suscripcion')->assertSee('Suscripción activa')->assertSee('Cancelar suscripción')->assertDontSee('Suscribirme con Mercado Pago');

        $this->actingAs($this->usuario('admin'))->get('/suscripcion')->assertSee('Cuenta del equipo');
    }

    public function test_sin_credenciales_la_pantalla_avisa_que_los_pagos_no_estan_habilitados(): void
    {
        config(['estudio.mercadopago.access_token' => null]);

        $this->actingAs($this->usuario())->get('/suscripcion')->assertSee('Los pagos todavía no están habilitados')->assertDontSee('Suscribirme con Mercado Pago');
    }

    public function test_el_historial_de_pagos_se_ve_en_la_pantalla(): void
    {
        $alumno = $this->sinPrueba();
        $s = $this->suscripcion($alumno);
        Pago::create(['suscripcion_id' => $s->id, 'mp_pago_autorizado_id' => '1', 'monto' => 5990, 'estado' => 'aprobado', 'pagado_en' => now()]);
        Pago::create(['suscripcion_id' => $s->id, 'mp_pago_autorizado_id' => '2', 'monto' => 5990, 'estado' => 'rechazado', 'pagado_en' => now()->subMonth()]);

        $this->actingAs($alumno)->get('/suscripcion')->assertSee('Historial de pagos')->assertSee('Aprobado')->assertSee('Rechazado')->assertSee('$5.990', false);
    }

    public function test_el_panel_muestra_el_estado_de_acceso(): void
    {
        $this->actingAs($this->usuario())->get('/panel')->assertSee('Prueba gratuita')->assertSee('Ver planes');
        $this->actingAs($this->sinPrueba())->get('/panel')->assertSee('Tu acceso a las clases de pago terminó');
    }

    // ---------- Administración ----------

    public function test_el_admin_gestiona_planes_y_ve_cobros_y_el_profesor_no(): void
    {
        Filament::setCurrentPanel('admin');
        $alumno = $this->sinPrueba();
        $s = $this->suscripcion($alumno);
        Pago::create(['suscripcion_id' => $s->id, 'mp_pago_autorizado_id' => '1', 'monto' => 5990, 'estado' => 'aprobado', 'pagado_en' => now()]);

        $this->actingAs($this->usuario('profesor'));
        foreach (['planes', 'suscripciones', 'pagos'] as $seccion) {
            $this->get("/admin/{$seccion}")->assertForbidden();
        }

        $this->actingAs($this->usuario('admin'));
        $this->get('/admin/planes')->assertOk()->assertSee('Mensual');
        $this->get('/admin/suscripciones')->assertOk()->assertSee($alumno->name);
        $this->get("/admin/suscripciones/{$s->id}")->assertOk()->assertSee($alumno->email);
        $this->get('/admin/pagos')->assertOk()->assertSee('5.990');
        Livewire::test(Resumen::class)->assertSee('Suscripciones activas')->assertSee('Cobrado este mes')->assertSee('$5.990');
    }

    public function test_el_admin_cambia_el_precio_de_un_plan_desde_el_panel(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs($this->usuario('admin'));
        $plan = Plan::where('clave', 'mensual')->firstOrFail();

        Livewire::test(EditPlan::class, ['record' => $plan->id])
            ->fillForm(['precio' => 8200])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin/planes');

        $this->assertSame(8200, $plan->fresh()->precio);

        Livewire::test(EditPlan::class, ['record' => $plan->id])->fillForm(['precio' => 0])->call('save')->assertHasFormErrors(['precio']);
    }

    public function test_el_documento_de_un_alumno_sin_acceso_no_se_descarga(): void
    {
        $materia = Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐', 'publicada' => true]);
        $doc = Documento::create(['materia_id' => $materia->id, 'titulo' => 'Guía', 'archivo' => 'documentos/a.pdf', 'publicado' => true, 'tamano' => 1]);

        $this->actingAs($this->sinPrueba())->get("/documentos/{$doc->id}/descargar")->assertRedirect('/suscripcion');
    }

    // ---------- Correos de pagos ----------

    public function test_un_cobro_aprobado_avisa_por_correo_una_sola_vez(): void
    {
        Notification::fake();
        $this->mpFalso([
            'api.mercadopago.com/authorized_payments/*' => Http::response(['id' => 900, 'preapproval_id' => 'pre-1', 'status' => 'processed', 'transaction_amount' => 5990, 'payment' => ['id' => 4441, 'status' => 'approved', 'date_approved' => now()->toIso8601String()]]),
            'api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'authorized']),
        ]);
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['mp_preapproval_id' => 'pre-1']);

        $url = '/webhooks/mercadopago?data.id=900&type=subscription_authorized_payment';
        $this->postJson($url, [], $this->firmar('900'))->assertOk();
        $this->postJson($url, [], $this->firmar('900'))->assertOk(); // el aviso repetido no duplica el correo

        Notification::assertSentToTimes($alumno, PagoAprobado::class, 1);
        Notification::assertSentTo($alumno, PagoAprobado::class, fn ($n) => $n->primero === true && str_contains($n->toMail($alumno)->subject, 'activa'));
    }

    public function test_los_cobros_siguientes_se_avisan_como_renovacion(): void
    {
        Notification::fake();
        $this->mpFalso([
            'api.mercadopago.com/authorized_payments/*' => Http::response(['id' => 902, 'preapproval_id' => 'pre-1', 'status' => 'processed', 'transaction_amount' => 5990, 'payment' => ['id' => 4443, 'status' => 'approved', 'date_approved' => now()->toIso8601String()]]),
            'api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'authorized']),
        ]);
        $alumno = $this->sinPrueba();
        $s = $this->suscripcion($alumno, ['mp_preapproval_id' => 'pre-1']);
        Pago::create(['suscripcion_id' => $s->id, 'mp_pago_autorizado_id' => '800', 'monto' => 5990, 'estado' => 'aprobado', 'pagado_en' => now()->subMonth()]);

        $this->postJson('/webhooks/mercadopago?data.id=902&type=subscription_authorized_payment', [], $this->firmar('902'))->assertOk();

        Notification::assertSentTo($alumno, PagoAprobado::class, fn ($n) => $n->primero === false);
    }

    public function test_un_cobro_rechazado_avisa_por_correo(): void
    {
        Notification::fake();
        $this->mpFalso([
            'api.mercadopago.com/authorized_payments/*' => Http::response(['id' => 901, 'preapproval_id' => 'pre-1', 'status' => 'recycling', 'transaction_amount' => 5990, 'payment' => ['id' => 4442, 'status' => 'rejected']]),
            'api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'authorized', 'next_payment_date' => now()->addDay()->toIso8601String()]),
        ]);
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['mp_preapproval_id' => 'pre-1']);

        $url = '/webhooks/mercadopago?data.id=901&type=subscription_authorized_payment';
        $this->postJson($url, [], $this->firmar('901'))->assertOk();
        $this->postJson($url, [], $this->firmar('901'))->assertOk();

        Notification::assertSentToTimes($alumno, PagoRechazado::class, 1);
        Notification::assertNotSentTo($alumno, PagoAprobado::class);
    }

    public function test_cancelar_avisa_por_correo_con_la_fecha_de_acceso(): void
    {
        Notification::fake();
        $this->mpFalso(['api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'cancelled'])]);
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['mp_preapproval_id' => 'pre-1', 'acceso_hasta' => now()->addDays(12)]);

        $this->actingAs($alumno)->post('/suscripcion/cancelar')->assertRedirect('/suscripcion');

        Notification::assertSentToTimes($alumno, SuscripcionCancelada::class, 1);
        Notification::assertSentTo($alumno, SuscripcionCancelada::class, fn ($n) => str_contains(implode(' ', $n->toMail($alumno)->introLines), 'Mantienes el acceso'));
    }

    public function test_un_fallo_al_enviar_el_correo_no_rompe_el_registro_del_pago(): void
    {
        $this->mpFalso([
            'api.mercadopago.com/authorized_payments/*' => Http::response(['id' => 900, 'preapproval_id' => 'pre-1', 'status' => 'processed', 'transaction_amount' => 5990, 'payment' => ['id' => 4441, 'status' => 'approved', 'date_approved' => now()->toIso8601String()]]),
            'api.mercadopago.com/preapproval/*' => Http::response(['id' => 'pre-1', 'status' => 'authorized']),
        ]);
        $intentos = 0;
        Event::listen(NotificationSending::class, function () use (&$intentos) {
            $intentos++;
            throw new \RuntimeException('SMTP caído');
        });
        $alumno = $this->sinPrueba();
        $this->suscripcion($alumno, ['mp_preapproval_id' => 'pre-1']);

        $this->postJson('/webhooks/mercadopago?data.id=900&type=subscription_authorized_payment', [], $this->firmar('900'))->assertOk();

        $this->assertSame(1, $intentos); // sí se intentó enviar
        $this->assertDatabaseHas('pagos', ['mp_pago_autorizado_id' => '900', 'estado' => 'aprobado']);
    }
}
