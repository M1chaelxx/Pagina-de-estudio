<?php

namespace Tests\Feature;

use App\Models\Materia;
use App\Models\User;
use App\Support\Tiempo;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ajustes que salieron de las pruebas de uso con personas simuladas. */
class MejorasDeUsoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PlanSeeder::class]);
    }

    private function alumno(array $extra = []): User
    {
        $u = User::factory()->create($extra);
        $u->assignRole('alumno');

        return $u;
    }

    public function test_la_portada_no_ofrece_registrarse_a_quien_ya_tiene_cuenta(): void
    {
        $this->get('/')->assertOk()->assertSee('Empezar 7 días gratis')->assertSee('Crear mi cuenta');

        $this->actingAs($this->alumno())->get('/')->assertOk()
            ->assertDontSee('Empezar 7 días gratis')->assertDontSee('Crear mi cuenta')->assertSee('Ir a mi panel');
    }

    public function test_la_portada_describe_bien_la_prueba_y_no_promete_un_chat_que_no_existe(): void
    {
        $this->get('/')->assertOk()->assertSee('Acceso a todo el contenido')->assertDontSee('1 clase abierta por materia')->assertDontSee('foro o el chat')->assertDontSee('Foro y chat');
    }

    public function test_la_pagina_de_suscripcion_explica_la_prueba_la_cancelacion_y_el_ahorro_anual(): void
    {
        $this->actingAs($this->alumno())->get('/suscripcion')->assertOk()
            ->assertSee('¿Cómo funciona?')->assertSee('no se cobra nada')->assertSee('conservas el acceso hasta el final del período ya pagado')
            ->assertSee('meses gratis');
    }

    public function test_las_paginas_de_quien_inicio_sesion_no_se_guardan_en_el_cache_del_navegador(): void
    {
        $this->actingAs($this->alumno())->get('/panel')->assertOk()->assertHeader('Cache-Control', 'no-store, private');

        $this->app['auth']->forgetGuards();
        $this->flushSession();
        $this->assertStringNotContainsString('no-store', (string) $this->get('/')->headers->get('Cache-Control'));
    }

    public function test_los_tiempos_recientes_dicen_justo_ahora(): void
    {
        $this->assertSame('justo ahora', Tiempo::hace(now()));
        $this->assertSame('justo ahora', Tiempo::hace(now()->subSeconds(30)));
        $this->assertSame('hace 5 minutos', Tiempo::hace(now()->subMinutes(5)));
    }

    public function test_los_errores_de_validacion_empiezan_con_mayuscula(): void
    {
        $this->post('/registro', ['name' => 'Ana', 'email' => 'ana@mail.com', 'password' => 'corta', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors('password');

        $this->assertMatchesRegularExpression('/^[A-ZÁÉÍÓÚ]/u', session('errors')->first('password'));
    }

    // ---------- Segunda ronda: diseño, accesibilidad y SEO ----------

    public function test_las_paginas_publicas_traen_titulo_con_marca_descripcion_icono_y_vista_previa(): void
    {
        config(['app.name' => 'Mi Plataforma']);

        $html = $this->get('/registro')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Crear cuenta · Mi Plataforma</title>', $html);
        $this->assertStringContainsString('name="description" content="Crea tu cuenta gratis', $html);
        $this->assertStringContainsString('rel="icon"', $html);
        $this->assertStringContainsString('property="og:image"', $html);
        $this->assertStringContainsString('rel="canonical"', $html);
        $this->assertStringContainsString('Saltar al contenido', $html);
        $this->assertFileExists(public_path('favicon.svg'));
        $this->assertFileExists(public_path('og-image.png'));
        $this->assertFileDoesNotExist(public_path('favicon.ico'));
    }

    public function test_las_zonas_privadas_no_se_indexan_y_las_de_estudio_no_llevan_adornos(): void
    {
        $this->get('/olvide-mi-clave')->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->get('/')->assertDontSee('noindex');

        $alumno = $this->alumno();
        $this->actingAs($alumno)->get('/panel')->assertSee('noindex', false)->assertDontSee('data-deco', false);
        $this->get('/materias')->assertSee('data-deco', false);
    }

    public function test_el_mapa_del_sitio_lista_lo_publico_y_no_lo_privado(): void
    {
        Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐', 'publicada' => true]);
        Materia::create(['nombre' => 'Oculta', 'slug' => 'oculta', 'icono' => '📐', 'publicada' => false]);

        $xml = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=utf-8')->getContent();

        $this->assertStringContainsString('/materias/mate</loc>', $xml);
        $this->assertStringNotContainsString('oculta', $xml);
        $this->assertStringNotContainsString('/admin', $xml);
        $this->assertStringNotContainsString('/panel', $xml);
    }

    public function test_el_registro_explica_la_oferta_y_el_correo_repetido_se_dice_bien(): void
    {
        $this->get('/registro')->assertSee('días gratis')->assertSee('sin tarjeta');

        $this->alumno(['email' => 'ana@mail.com']);
        $this->post('/registro', ['name' => 'Ana', 'email' => 'ana@mail.com', 'password' => 'clave-segura-123', 'password_confirmation' => 'clave-segura-123'])
            ->assertSessionHasErrors(['email' => 'Ese correo ya tiene una cuenta. Puedes ingresar o recuperar tu contraseña.']);
    }

    public function test_al_cerrar_sesion_se_avisa(): void
    {
        $this->actingAs($this->alumno())->post('/salir')->assertRedirect('/')->assertSessionHas('estado');
    }

    public function test_los_formularios_de_busqueda_tienen_etiqueta_para_lectores_de_pantalla(): void
    {
        Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐', 'publicada' => true]);
        $alumno = $this->alumno(['trial_hasta' => now()->addDays(3)]);

        $this->actingAs($alumno)->get('/materias/mate/foro')->assertSee('aria-label="Buscar en el foro"', false)->assertSee('aria-label="Filtrar por estado"', false);
        $this->get('/documentos')->assertSee('aria-label="Buscar documentos"', false);
    }
}
