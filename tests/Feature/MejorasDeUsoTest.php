<?php

namespace Tests\Feature;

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
}
