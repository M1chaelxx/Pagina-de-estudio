<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\Materia;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeguridadTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function alumno(array $extra = []): User
    {
        $u = User::factory()->create($extra);
        $u->assignRole('alumno');

        return $u;
    }

    // ---------- Cabeceras ----------

    public function test_las_respuestas_llevan_cabeceras_de_seguridad(): void
    {
        $this->get('/')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Permissions-Policy')
            ->assertHeader('Content-Security-Policy')
            ->assertHeaderMissing('Strict-Transport-Security')
            ->assertHeaderMissing('X-Powered-By');

        $this->get('/ingresar')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $this->get('/no-existe')->assertNotFound()->assertHeader('X-Content-Type-Options', 'nosniff');
    }

    public function test_el_panel_y_los_formularios_siguen_funcionando_con_la_politica_de_contenido(): void
    {
        $respuesta = $this->get('/ingresar');

        $this->assertStringNotContainsString('default-src', $respuesta->headers->get('Content-Security-Policy'));
        $this->assertStringContainsString("frame-ancestors 'self'", $respuesta->headers->get('Content-Security-Policy'));
    }

    public function test_en_produccion_con_https_se_pide_siempre_https(): void
    {
        $this->app['env'] = 'production';

        $this->get('https://pagina-de-estudio.test/')->assertHeader('Strict-Transport-Security', 'max-age=31536000');
    }

    // ---------- Ingreso ----------

    public function test_el_ingreso_se_bloquea_tras_cinco_intentos_fallidos_con_el_mismo_correo(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class); // se prueba solo el límite por correo, no el de la ruta
        $usuario = $this->alumno(['email' => 'ana@mail.com', 'password' => 'clave-correcta-123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/ingresar', ['email' => 'ana@mail.com', 'password' => 'mala'])->assertSessionHasErrors('email');
        }

        // Aun con la contraseña correcta, queda bloqueado un momento.
        $this->post('/ingresar', ['email' => 'ana@mail.com', 'password' => 'clave-correcta-123'])
            ->assertSessionHasErrors('email');
        $this->assertStringStartsWith('Demasiados intentos. Espera', session('errors')->first('email'));
        $this->assertGuest();

        // Otro correo no se ve afectado, y pasado el tiempo se puede volver a intentar.
        $otro = $this->alumno(['email' => 'beto@mail.com', 'password' => 'otra-clave-123']);
        $this->post('/ingresar', ['email' => 'beto@mail.com', 'password' => 'otra-clave-123'])->assertRedirect('/panel');
        $this->post('/salir');
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        $this->travel(61)->seconds();
        $this->post('/ingresar', ['email' => 'ana@mail.com', 'password' => 'clave-correcta-123'])->assertRedirect('/panel');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_un_ingreso_correcto_borra_los_intentos_fallidos(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->alumno(['email' => 'ana@mail.com', 'password' => 'clave-correcta-123']);

        for ($i = 0; $i < 4; $i++) {
            $this->post('/ingresar', ['email' => 'ana@mail.com', 'password' => 'mala']);
        }
        $this->post('/ingresar', ['email' => 'ana@mail.com', 'password' => 'clave-correcta-123'])->assertRedirect('/panel');
        $this->post('/salir');
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        for ($i = 0; $i < 4; $i++) {
            $this->post('/ingresar', ['email' => 'ana@mail.com', 'password' => 'mala'])->assertSessionHasErrors('email');
        }
        $this->post('/ingresar', ['email' => 'ana@mail.com', 'password' => 'clave-correcta-123'])->assertRedirect('/panel');
    }

    public function test_el_mensaje_de_error_no_dice_si_el_correo_existe(): void
    {
        $this->alumno(['email' => 'ana@mail.com']);

        $existente = $this->post('/ingresar', ['email' => 'ana@mail.com', 'password' => 'mala'])->assertSessionHasErrors('email');
        $inexistente = $this->post('/ingresar', ['email' => 'nadie@mail.com', 'password' => 'mala'])->assertSessionHasErrors('email');

        $this->assertSame(session('errors')->first('email'), trans('auth.failed'));
        $this->assertSame($existente->baseResponse->getSession()->get('errors')->first('email'), $inexistente->baseResponse->getSession()->get('errors')->first('email'));
    }

    // ---------- Recuperar contraseña ----------

    public function test_recuperar_contrasena_responde_igual_exista_o_no_el_correo(): void
    {
        Notification::fake();
        $usuario = $this->alumno(['email' => 'ana@mail.com']);

        $a = $this->post('/olvide-mi-clave', ['email' => 'ana@mail.com'])->assertSessionHasNoErrors()->assertSessionHas('estado');
        $b = $this->post('/olvide-mi-clave', ['email' => 'nadie@mail.com'])->assertSessionHasNoErrors()->assertSessionHas('estado');
        $c = $this->post('/olvide-mi-clave', ['email' => 'ana@mail.com'])->assertSessionHasNoErrors(); // segundo pedido seguido (limitado)

        $this->assertSame(session('estado'), $a->baseResponse->getSession()->get('estado'));
        Notification::assertSentToTimes($usuario, ResetPassword::class, 1);
        Notification::assertCount(1);
    }

    // ---------- Descargas ----------

    public function test_las_descargas_tienen_limite_de_pedidos(): void
    {
        Storage::fake('local');
        $materia = Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐', 'publicada' => true]);
        Storage::disk('local')->put('documentos/a.docx', 'x');
        $doc = Documento::create(['materia_id' => $materia->id, 'titulo' => 'D', 'archivo' => 'documentos/a.docx', 'nombre_original' => 'a.docx', 'publicado' => true]);
        $this->actingAs($this->alumno());

        for ($i = 0; $i < 60; $i++) {
            $this->get("/documentos/{$doc->id}/descargar")->assertOk();
        }

        $this->get("/documentos/{$doc->id}/descargar")->assertStatus(429);
    }

    // ---------- Captcha (Turnstile) ----------

    private function activarTurnstile(): void
    {
        config(['estudio.turnstile.site_key' => 'clave-publica', 'estudio.turnstile.secret_key' => 'clave-secreta']);
        Http::preventStrayRequests();
    }

    private function datosDeRegistro(array $extra = []): array
    {
        return $extra + ['name' => 'Lucía', 'email' => 'lucia@mail.com', 'password' => 'clave-segura-123', 'password_confirmation' => 'clave-segura-123'];
    }

    public function test_sin_claves_el_captcha_no_aparece_ni_se_exige(): void
    {
        $this->get('/registro')->assertOk()->assertDontSee('cf-turnstile');
        $this->post('/registro', $this->datosDeRegistro())->assertSessionHasNoErrors();
    }

    public function test_con_claves_el_captcha_aparece_en_registro_contacto_y_recuperar(): void
    {
        $this->activarTurnstile();

        foreach (['/registro', '/contacto', '/olvide-mi-clave'] as $ruta) {
            $this->get($ruta)->assertOk()->assertSee('cf-turnstile', false)->assertSee('clave-publica', false);
        }
    }

    public function test_el_registro_exige_el_captcha_y_lo_valida_con_cloudflare(): void
    {
        $this->activarTurnstile();
        Http::fake(['challenges.cloudflare.com/*' => Http::sequence()->push(['success' => false])->push(['success' => true])]);

        $this->post('/registro', $this->datosDeRegistro())->assertSessionHasErrors(['cf-turnstile-response' => 'Confirma que no eres un robot.']);
        $this->post('/registro', $this->datosDeRegistro(['cf-turnstile-response' => 'mal']))->assertSessionHasErrors('cf-turnstile-response');
        $this->assertSame(0, User::count());

        $this->post('/registro', $this->datosDeRegistro(['cf-turnstile-response' => 'bien']))->assertSessionHasNoErrors()->assertRedirect('/verificar-correo');
        $this->assertSame(1, User::count());

        Http::assertSent(fn ($r) => $r->url() === 'https://challenges.cloudflare.com/turnstile/v0/siteverify' && $r['secret'] === 'clave-secreta' && $r['response'] === 'bien');
    }

    public function test_si_cloudflare_no_responde_no_se_deja_pasar(): void
    {
        $this->activarTurnstile();
        Http::fake(fn () => throw new ConnectionException('sin conexión'));

        $this->post('/registro', $this->datosDeRegistro(['cf-turnstile-response' => 'x']))->assertSessionHasErrors('cf-turnstile-response');
        $this->assertSame(0, User::count());
    }

    public function test_el_formulario_de_contacto_tambien_exige_el_captcha(): void
    {
        $this->activarTurnstile();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true])]);

        $datos = ['nombre' => 'Ana', 'email' => 'ana@mail.com', 'mensaje' => 'Hola, tengo una consulta.'];

        $this->post('/contacto', $datos)->assertSessionHasErrors('cf-turnstile-response');
        $this->post('/contacto', $datos + ['cf-turnstile-response' => 'ok'])->assertSessionHasNoErrors();
    }

    // ---------- Comando de revisión ----------

    public function test_el_comando_de_seguridad_detecta_la_configuracion_insegura(): void
    {
        config(['app.debug' => true]);

        $this->artisan('estudio:comprobar-seguridad')
            ->expectsOutputToContain('Modo de depuración apagado')
            ->expectsOutputToContain('APP_DEBUG debe ser "false"')
            ->assertFailed();
    }

    public function test_el_comando_de_seguridad_pasa_con_una_configuracion_de_produccion(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => false, 'app.url' => 'https://miplataforma.com.ar', 'session.secure' => true,
            'mail.default' => 'smtp', 'mail.from.address' => 'no-responder@miplataforma.com.ar',
            'queue.default' => 'database', 'estudio.disco_archivos' => 'r2',
            'estudio.mercadopago.webhook_secret' => 'secreto', 'estudio.mercadopago.access_token' => 'APP_USR-x',
            'estudio.turnstile.site_key' => 'a', 'estudio.turnstile.secret_key' => 'b',
        ]);

        // Solo queda el aviso de SQLite (las pruebas usan esa base): sin problemas graves.
        $this->artisan('estudio:comprobar-seguridad')->expectsOutputToContain('0 problema(s)')->assertSuccessful();
    }

    public function test_el_comando_avisa_de_cuentas_de_demostracion_con_la_clave_por_defecto(): void
    {
        $demo = User::factory()->create(['email' => 'admin@estudiopro.test', 'password' => 'password']);
        $seguro = User::factory()->create(['email' => 'profesor@estudiopro.test', 'password' => 'una-clave-larga-y-unica']);

        $this->artisan('estudio:comprobar-seguridad')
            ->expectsOutputToContain('admin@estudiopro.test')
            ->doesntExpectOutputToContain('profesor@estudiopro.test')
            ->assertFailed();
    }

    protected function tearDown(): void
    {
        RateLimiter::clear('x');
        parent::tearDown();
    }
}
