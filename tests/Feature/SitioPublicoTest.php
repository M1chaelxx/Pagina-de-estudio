<?php

namespace Tests\Feature;

use App\Mail\ContactoRecibido;
use App\Models\Articulo;
use App\Models\Ejercicio;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\MensajeContacto;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class SitioPublicoTest extends TestCase
{
    use RefreshDatabase;

    private function materia(array $extra = []): Materia
    {
        return Materia::create($extra + ['nombre' => 'Matemática I', 'slug' => 'matematica-i', 'icono' => '📐', 'publicada' => true]);
    }

    private function leccion(Materia $materia, array $extra = []): Leccion
    {
        return Leccion::create($extra + ['materia_id' => $materia->id, 'titulo' => 'Límites', 'publicada' => true]);
    }

    public function test_la_portada_muestra_todas_las_secciones_aun_sin_contenido(): void
    {
        $this->get('/')->assertOk()
            ->assertSee('Todo lo que necesitas para aprobar')
            ->assertSee('Materias disponibles')
            ->assertSee('¿Cómo funciona?')
            ->assertSee('Plan de apoyo')
            ->assertSee('Elige tu plan')
            ->assertSee('$5.990', false)
            ->assertSee('Preguntas frecuentes')
            ->assertSee('Muy pronto vas a encontrar');
    }

    public function test_la_portada_lista_solo_materias_publicadas_y_cifras_reales(): void
    {
        $visible = $this->materia();
        $this->materia(['nombre' => 'Borrador', 'slug' => 'borrador', 'publicada' => false]);
        $leccion = $this->leccion($visible, ['es_gratis' => true, 'video_id' => '5d5bc37ffcf54c9b82e996823bffbb81']);
        Ejercicio::create(['leccion_id' => $leccion->id, 'titulo' => 'Práctica', 'publicado' => true]);

        $this->get('/')->assertOk()
            ->assertSee('Matemática I')
            ->assertDontSee('Borrador')
            ->assertSee('clases en video')
            ->assertSee('Clase gratis');
    }

    public function test_el_menu_tiene_los_enlaces_principales(): void
    {
        $this->get('/')
            ->assertSee(route('materias.index'), false)
            ->assertSee(route('clase-gratis'), false)
            ->assertSee(route('blog.index'), false)
            ->assertSee(route('contacto'), false)
            ->assertSee(route('login'), false);
    }

    public function test_las_materias_publicadas_se_ven_y_las_borradores_no(): void
    {
        $this->materia();
        $this->materia(['nombre' => 'Oculta', 'slug' => 'oculta', 'publicada' => false]);

        $this->get('/materias')->assertOk()->assertSee('Matemática I')->assertDontSee('Oculta');
        $this->get('/materias/matematica-i')->assertOk()->assertSee('Matemática I');
        $this->get('/materias/oculta')->assertNotFound();
        $this->get('/materias/no-existe')->assertNotFound();
    }

    public function test_una_clase_gratis_se_ve_completa(): void
    {
        $materia = $this->materia();
        $leccion = $this->leccion($materia, ['es_gratis' => true, 'descripcion' => 'Vemos qué es un límite.']);
        Ejercicio::create(['leccion_id' => $leccion->id, 'titulo' => 'Práctica 1', 'enunciado' => '<p>Calcula el límite.</p>', 'publicado' => true]);
        Ejercicio::create(['leccion_id' => $leccion->id, 'titulo' => 'Borrador', 'publicado' => false]);

        $this->get("/materias/matematica-i/clases/{$leccion->id}")->assertOk()
            ->assertSee('Vemos qué es un límite.')
            ->assertSee('Práctica 1')
            ->assertSee('Calcula el límite.')
            ->assertDontSee('Esta clase es para suscriptores')
            ->assertDontSee('Borrador');
    }

    public function test_una_clase_paga_aparece_bloqueada_y_no_filtra_su_contenido(): void
    {
        $materia = $this->materia();
        $leccion = $this->leccion($materia, ['es_gratis' => false, 'descripcion' => 'Contenido secreto']);
        Ejercicio::create(['leccion_id' => $leccion->id, 'titulo' => 'Ejercicio secreto', 'publicado' => true]);

        $this->get("/materias/matematica-i/clases/{$leccion->id}")->assertOk()
            ->assertSee('Esta clase es para suscriptores')
            ->assertSee('Desbloquear todo')
            ->assertDontSee('Contenido secreto')
            ->assertDontSee('Ejercicio secreto');
    }

    public function test_las_clases_no_publicadas_o_de_otra_materia_dan_404(): void
    {
        $materia = $this->materia();
        $otra = $this->materia(['nombre' => 'Física', 'slug' => 'fisica']);
        $borrador = $this->leccion($materia, ['publicada' => false]);
        $deOtra = $this->leccion($otra, ['titulo' => 'Cinemática']);

        $this->get("/materias/matematica-i/clases/{$borrador->id}")->assertNotFound();
        $this->get("/materias/matematica-i/clases/{$deOtra->id}")->assertNotFound();
    }

    public function test_la_pagina_de_clases_gratis_lista_solo_las_gratuitas_publicadas(): void
    {
        $materia = $this->materia();
        $this->leccion($materia, ['titulo' => 'Abierta', 'es_gratis' => true]);
        $this->leccion($materia, ['titulo' => 'De pago', 'es_gratis' => false]);
        $this->leccion($materia, ['titulo' => 'Gratis borrador', 'es_gratis' => true, 'publicada' => false]);

        $this->get('/clase-gratis')->assertOk()->assertSee('Abierta')->assertDontSee('De pago')->assertDontSee('Gratis borrador');
    }

    public function test_el_blog_muestra_solo_articulos_publicados(): void
    {
        Articulo::create(['titulo' => 'Cómo estudiar', 'slug' => 'como-estudiar', 'contenido' => null, 'categoria' => 'Técnicas', 'publicado' => true, 'publicado_en' => now()->subDay()]);
        Articulo::create(['titulo' => 'Borrador oculto', 'slug' => 'borrador', 'publicado' => false]);
        Articulo::create(['titulo' => 'Futuro', 'slug' => 'futuro', 'publicado' => true, 'publicado_en' => now()->addWeek()]);

        $this->get('/blog')->assertOk()->assertSee('Cómo estudiar')->assertDontSee('Borrador oculto')->assertDontSee('Futuro');
        $this->get('/blog?categoria=Técnicas')->assertOk()->assertSee('Cómo estudiar');
        $this->get('/blog/como-estudiar')->assertOk()->assertSee('Cómo estudiar');
        $this->get('/blog/borrador')->assertNotFound();
        $this->get('/blog/futuro')->assertNotFound();
    }

    public function test_el_contacto_guarda_el_mensaje_y_avisa_por_correo(): void
    {
        Mail::fake();

        $this->get('/contacto')->assertOk()->assertSee('Enviar mensaje');

        $this->post('/contacto', ['nombre' => 'Lucía', 'email' => 'lucia@mail.com', 'mensaje' => 'Hola, tengo una consulta sobre los planes.'])
            ->assertRedirect('/contacto')->assertSessionHas('estado');

        $this->assertDatabaseHas('mensajes_contacto', ['email' => 'lucia@mail.com', 'leido' => false]);
        Mail::assertSent(ContactoRecibido::class, fn ($m) => $m->hasTo(config('estudio.email_contacto')));
    }

    public function test_el_contacto_valida_y_frena_a_los_robots(): void
    {
        Mail::fake();

        $this->post('/contacto', ['nombre' => '', 'email' => 'mal', 'mensaje' => 'corto'])
            ->assertSessionHasErrors(['nombre', 'email', 'mensaje']);

        $this->post('/contacto', ['nombre' => 'Robot', 'email' => 'bot@mail.com', 'mensaje' => 'Compra pastillas baratas ya', 'sitio_web' => 'http://spam.com'])
            ->assertSessionHasErrors('sitio_web');

        $this->assertSame(0, MensajeContacto::count());
        Mail::assertNothingSent();
    }

    public function test_el_admin_gestiona_blog_y_mensajes_y_el_profesor_no(): void
    {
        $this->seed(RoleSeeder::class);
        $mensaje = MensajeContacto::create(['nombre' => 'Ana', 'email' => 'ana@mail.com', 'mensaje' => 'Consulta de prueba larga']);
        $articulo = Articulo::create(['titulo' => 'Uno', 'slug' => 'uno']);

        $profe = User::factory()->create();
        $profe->assignRole('profesor');
        $this->actingAs($profe);
        $this->get('/admin/articulos')->assertForbidden();
        $this->get('/admin/mensajes')->assertForbidden();

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);
        $this->get('/admin/articulos')->assertOk();
        $this->get('/admin/articulos/create')->assertOk();
        $this->get("/admin/articulos/{$articulo->id}/edit")->assertOk();
        $this->get('/admin/mensajes')->assertOk()->assertSee('Ana');
        $this->get("/admin/mensajes/{$mensaje->id}")->assertOk()->assertSee('Consulta de prueba larga');
        $this->assertTrue($mensaje->fresh()->leido);
    }
}
