<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\Ejercicio;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\Progreso;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ZonaAlumnoTest extends TestCase
{
    use RefreshDatabase;

    private User $alumno;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        $this->alumno = User::factory()->create();
        $this->alumno->assignRole('alumno');
    }

    private function materia(string $nombre = 'Matemática I', bool $publicada = true): Materia
    {
        return Materia::create(['nombre' => $nombre, 'slug' => str($nombre)->slug(), 'icono' => '📐', 'publicada' => $publicada]);
    }

    private function leccion(Materia $m, string $titulo, array $extra = []): Leccion
    {
        return Leccion::create($extra + ['materia_id' => $m->id, 'titulo' => $titulo, 'publicada' => true, 'orden' => Leccion::count() + 1]);
    }

    private function url(Leccion $l): string
    {
        return "/materias/{$l->materia->slug}/clases/{$l->id}";
    }

    public function test_el_panel_exige_sesion_y_muestra_las_materias_con_progreso_en_cero(): void
    {
        $this->get('/panel')->assertRedirect('/ingresar');

        $m = $this->materia();
        $this->leccion($m, 'Límites');
        $this->leccion($m, 'Derivadas');

        $this->actingAs($this->alumno)->get('/panel')->assertOk()
            ->assertSee('Mis materias')->assertSee('Matemática I')->assertSee('Sin empezar')
            ->assertSee('Continuar donde dejaste')->assertSee('Límites');
    }

    public function test_el_alumno_ve_completa_una_clase_de_pago_y_el_visitante_no(): void
    {
        $leccion = $this->leccion($this->materia(), 'Clase de pago', ['es_gratis' => false, 'descripcion' => 'Contenido exclusivo']);

        $this->get($this->url($leccion))->assertOk()->assertSee('Esta clase es para suscriptores')->assertDontSee('Contenido exclusivo');
        $this->actingAs($this->alumno)->get($this->url($leccion))->assertOk()->assertSee('Contenido exclusivo')->assertDontSee('Esta clase es para suscriptores');
    }

    public function test_al_abrir_una_clase_se_registra_y_el_panel_ofrece_continuarla(): void
    {
        $m = $this->materia();
        $uno = $this->leccion($m, 'Primera');
        $dos = $this->leccion($m, 'Segunda');

        $this->actingAs($this->alumno)->get($this->url($dos))->assertOk();

        $this->assertDatabaseHas('progresos', ['user_id' => $this->alumno->id, 'leccion_id' => $dos->id, 'completada' => false]);
        $this->get('/panel')->assertSee('Continuar donde dejaste')->assertSee('Segunda');
    }

    public function test_marcar_una_clase_como_completada_y_desmarcarla(): void
    {
        $m = $this->materia();
        $uno = $this->leccion($m, 'Primera');
        $this->leccion($m, 'Segunda');
        $this->actingAs($this->alumno);

        $this->post($this->url($uno).'/completar')->assertRedirect()->assertSessionHas('clase_completada');
        $this->assertDatabaseHas('progresos', ['leccion_id' => $uno->id, 'completada' => true]);

        $this->get('/panel')->assertSee('1 de 2 clases')->assertSee('50%');
        $this->get('/materias/matematica-i')->assertSee('Completada');

        $this->post($this->url($uno).'/completar')->assertRedirect();
        $this->assertDatabaseHas('progresos', ['leccion_id' => $uno->id, 'completada' => false]);
        $this->assertDatabaseCount('progresos', 1);
    }

    public function test_solo_se_puede_completar_con_sesion_y_con_acceso(): void
    {
        $leccion = $this->leccion($this->materia(), 'Primera');

        $this->post($this->url($leccion).'/completar')->assertRedirect('/ingresar');

        $sinRol = User::factory()->create();
        $this->actingAs($sinRol)->post($this->url($leccion).'/completar')->assertForbidden();
    }

    public function test_los_archivos_de_ejercicios_se_descargan_solo_con_sesion(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ejercicios/practica__ab12cd.pdf', 'contenido del pdf');

        $leccion = $this->leccion($this->materia(), 'Con archivo', ['es_gratis' => true]);
        $ejercicio = Ejercicio::create(['leccion_id' => $leccion->id, 'titulo' => 'Práctica', 'publicado' => true, 'archivos' => ['ejercicios/practica__ab12cd.pdf']]);

        $this->get($this->url($leccion))->assertSee('Ingresa para descargar')->assertSee('practica.pdf');
        $this->get("/ejercicios/{$ejercicio->id}/archivos/0")->assertRedirect('/ingresar');

        $this->actingAs($this->alumno);
        $this->get($this->url($leccion))->assertSee("/ejercicios/{$ejercicio->id}/archivos/0", false);
        $this->get("/ejercicios/{$ejercicio->id}/archivos/0")->assertOk()->assertDownload('practica.pdf');
        $this->get("/ejercicios/{$ejercicio->id}/archivos/5")->assertNotFound();
    }

    public function test_no_se_descargan_archivos_de_ejercicios_no_publicados(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ejercicios/a__ab12cd.pdf', 'x');
        $leccion = $this->leccion($this->materia(), 'Clase');
        $oculto = Ejercicio::create(['leccion_id' => $leccion->id, 'titulo' => 'Oculto', 'publicado' => false, 'archivos' => ['ejercicios/a__ab12cd.pdf']]);

        $this->actingAs($this->alumno)->get("/ejercicios/{$oculto->id}/archivos/0")->assertNotFound();
    }

    public function test_documentos_listado_busqueda_y_descarga(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('documentos/guia.pdf', 'pdf');
        $m = $this->materia();
        $visible = Documento::create(['materia_id' => $m->id, 'titulo' => 'Guía de fórmulas', 'archivo' => 'documentos/guia.pdf', 'nombre_original' => 'guia.pdf', 'publicado' => true]);
        $borrador = Documento::create(['materia_id' => $m->id, 'titulo' => 'Documento interno', 'archivo' => 'documentos/guia.pdf', 'publicado' => false]);
        $deMateriaOculta = Documento::create(['materia_id' => $this->materia('Oculta', false)->id, 'titulo' => 'De materia oculta', 'archivo' => 'documentos/guia.pdf', 'publicado' => true]);

        $this->get('/documentos')->assertRedirect('/ingresar');
        $this->get("/documentos/{$visible->id}/descargar")->assertRedirect('/ingresar');

        $this->actingAs($this->alumno);
        $this->get('/documentos')->assertOk()->assertSee('Guía de fórmulas')->assertDontSee('Documento interno')->assertDontSee('De materia oculta');
        $this->get('/documentos?q=fórmulas')->assertSee('Guía de fórmulas');
        $this->get('/documentos?q=inexistente')->assertSee('No encontramos documentos');

        $this->get("/documentos/{$visible->id}/descargar")->assertOk()->assertDownload('guia.pdf');
        $this->get("/documentos/{$borrador->id}/descargar")->assertNotFound();
        $this->get("/documentos/{$deMateriaOculta->id}/descargar")->assertNotFound();
    }

    public function test_el_nombre_legible_del_archivo_quita_el_sufijo_aleatorio(): void
    {
        $e = new Ejercicio();
        $this->assertSame('practica-neumatica.png', $e->nombreArchivo('ejercicios/practica-neumatica__Ab3dE9.png'));
        $this->assertSame('sin-sufijo.pdf', $e->nombreArchivo('ejercicios/sin-sufijo.pdf'));
    }

    public function test_el_alumno_ve_el_menu_propio_y_el_visitante_el_publico(): void
    {
        $this->get('/')->assertSee('Cómo funciona')->assertSee('Probar gratis');
        $this->actingAs($this->alumno)->get('/panel')->assertSee(route('documentos.index'), false)->assertDontSee('Cómo funciona');
    }

    public function test_admin_y_profesor_van_directo_a_administracion_desde_mi_panel(): void
    {
        foreach (['admin', 'profesor'] as $rol) {
            $u = User::factory()->create();
            $u->assignRole($rol);
            $this->actingAs($u)->get('/panel')->assertRedirect('/admin');
            $this->get('/documentos')->assertOk()->assertSee('Administración');
        }
    }
}
