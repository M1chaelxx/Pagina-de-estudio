<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\Ejercicio;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PanelAdministracionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function usuario(string $rol): User
    {
        $u = User::factory()->create();
        $u->assignRole($rol);

        return $u;
    }

    private function contenidoDe(User $profesor): array
    {
        $materia = Materia::create(['profesor_id' => $profesor->id, 'nombre' => 'Mate '.$profesor->id, 'slug' => 'mate-'.$profesor->id]);
        $leccion = Leccion::create(['materia_id' => $materia->id, 'titulo' => 'Clase de '.$profesor->id]);
        $ejercicio = Ejercicio::create(['leccion_id' => $leccion->id, 'titulo' => 'Ejercicio de '.$profesor->id]);
        $documento = Documento::create(['materia_id' => $materia->id, 'titulo' => 'Doc de '.$profesor->id, 'archivo' => 'documentos/x.pdf']);

        return compact('materia', 'leccion', 'ejercicio', 'documento');
    }

    public function test_el_admin_ve_todas_las_secciones(): void
    {
        $admin = $this->usuario('admin');
        $this->actingAs($admin);

        foreach (['/admin', '/admin/materias', '/admin/lecciones', '/admin/ejercicios', '/admin/documentos', '/admin/usuarios'] as $ruta) {
            $this->get($ruta)->assertOk();
        }
    }

    public function test_el_profesor_no_gestiona_usuarios(): void
    {
        $this->actingAs($this->usuario('profesor'));

        $this->get('/admin/materias')->assertOk();
        $this->get('/admin/usuarios')->assertForbidden();
    }

    public function test_los_formularios_de_creacion_cargan(): void
    {
        $this->actingAs($this->usuario('admin'));

        foreach (['materias', 'lecciones', 'ejercicios', 'documentos', 'usuarios'] as $seccion) {
            $this->get("/admin/{$seccion}/create")->assertOk();
        }
    }

    public function test_el_profesor_solo_ve_su_propio_contenido(): void
    {
        $profA = $this->usuario('profesor');
        $profB = $this->usuario('profesor');
        $a = $this->contenidoDe($profA);
        $b = $this->contenidoDe($profB);

        $this->actingAs($profA);
        $this->assertSame([$a['materia']->id], Materia::gestionablePor($profA)->pluck('id')->all());
        $this->assertSame([$a['leccion']->id], Leccion::gestionablePor($profA)->pluck('id')->all());
        $this->assertSame([$a['ejercicio']->id], Ejercicio::gestionablePor($profA)->pluck('id')->all());
        $this->assertSame([$a['documento']->id], Documento::gestionablePor($profA)->pluck('id')->all());

        $this->get('/admin/materias')->assertOk()->assertSee('Mate '.$profA->id)->assertDontSee('Mate '.$profB->id);
        $this->get("/admin/materias/{$b['materia']->id}/edit")->assertNotFound();
        $this->get("/admin/lecciones/{$b['leccion']->id}/edit")->assertNotFound();
    }

    public function test_el_admin_gestiona_el_contenido_de_todos(): void
    {
        $admin = $this->usuario('admin');
        $this->contenidoDe($this->usuario('profesor'));
        $this->contenidoDe($this->usuario('profesor'));

        $this->assertSame(2, Materia::gestionablePor($admin)->count());
    }

    public function test_al_borrar_una_materia_se_borran_sus_lecciones_y_ejercicios(): void
    {
        $datos = $this->contenidoDe($this->usuario('profesor'));

        $datos['materia']->delete();

        $this->assertDatabaseCount('lecciones', 0);
        $this->assertDatabaseCount('ejercicios', 0);
        $this->assertDatabaseCount('documentos', 0);
    }
}
