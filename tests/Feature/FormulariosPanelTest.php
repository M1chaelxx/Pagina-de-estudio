<?php

namespace Tests\Feature;

use App\Filament\Resources\Documentos\Pages\CreateDocumento;
use App\Filament\Resources\Ejercicios\Pages\CreateEjercicio;
use App\Filament\Resources\Ejercicios\Pages\EditEjercicio;
use App\Filament\Resources\Leccions\Pages\CreateLeccion;
use App\Filament\Resources\Leccions\Pages\EditLeccion;
use App\Filament\Resources\Materias\Pages\CreateMateria;
use App\Filament\Resources\Materias\Pages\EditMateria;
use App\Models\Documento;
use App\Models\Ejercicio;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Estas pruebas abren y usan los selectores de los formularios del panel
 * (elegir profesor, materia, lección), que es donde fallaba antes.
 */
class FormulariosPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Filament::setCurrentPanel('admin');
    }

    private function usuario(string $rol): User
    {
        $u = User::factory()->create();
        $u->assignRole($rol);

        return $u;
    }

    private function materia(User $profesor, string $nombre = 'Matemática'): Materia
    {
        return Materia::create(['profesor_id' => $profesor->id, 'nombre' => $nombre, 'slug' => str($nombre)->slug().'-'.$profesor->id]);
    }

    private function select($pagina, string $campo, array $parametros = [], array $datos = []): Select
    {
        $componente = Livewire::test($pagina, $parametros);

        if ($datos) {
            $componente->fillForm($datos);
        }

        return collect($componente->instance()->form->getFlatComponents())
            ->first(fn ($c) => $c instanceof Select && $c->getName() === $campo);
    }

    public function test_el_selector_de_profesor_lista_solo_profesores(): void
    {
        $this->actingAs($this->usuario('admin'));
        $profe = $this->usuario('profesor');
        $this->usuario('alumno');

        $select = $this->select(CreateMateria::class, 'profesor_id');

        $this->assertSame([$profe->id => $profe->name], $select->getOptions());
        $this->assertSame([$profe->id => $profe->name], $select->getSearchResults(substr($profe->name, 0, 3)));
    }

    public function test_el_selector_de_materia_respeta_los_permisos(): void
    {
        $profA = $this->usuario('profesor');
        $profB = $this->usuario('profesor');
        $a = $this->materia($profA, 'Materia A');
        $b = $this->materia($profB, 'Materia B');

        $this->actingAs($profA);
        $this->assertSame([$a->id => 'Materia A'], $this->select(CreateLeccion::class, 'materia_id')->getOptions());
        $this->assertSame([$a->id => 'Materia A'], $this->select(CreateDocumento::class, 'materia_id')->getOptions());

        $this->actingAs($this->usuario('admin'));
        $this->assertCount(2, $this->select(CreateLeccion::class, 'materia_id')->getOptions());
    }

    public function test_el_selector_de_leccion_funciona_al_crear_un_ejercicio(): void
    {
        $prof = $this->usuario('profesor');
        $materia = $this->materia($prof);
        $otra = $this->materia($prof, 'Otra materia');
        $leccion = Leccion::create(['materia_id' => $materia->id, 'titulo' => 'Clase 1']);
        Leccion::create(['materia_id' => $otra->id, 'titulo' => 'Clase de otra materia']);

        $this->actingAs($prof);

        // Sin materia elegida no se ofrece ninguna lección.
        $this->assertSame([], $this->select(CreateEjercicio::class, 'leccion_id')->getOptions());
        // Con la materia elegida, solo las lecciones de esa materia.
        $this->assertSame([$leccion->id => 'Clase 1'], $this->select(CreateEjercicio::class, 'leccion_id', [], ['materia_id' => $materia->id])->getOptions());
        // Un profesor no ve las materias de otros.
        $ajena = $this->materia($this->usuario('profesor'), 'Ajena');
        $this->assertArrayNotHasKey($ajena->id, $this->select(CreateEjercicio::class, 'materia_id')->getOptions());
    }

    public function test_se_pueden_abrir_las_pantallas_de_edicion_con_materia_elegida(): void
    {
        $this->actingAs($admin = $this->usuario('admin'));
        $materia = $this->materia($this->usuario('profesor'));
        $leccion = Leccion::create(['materia_id' => $materia->id, 'titulo' => 'Clase 1']);
        $ejercicio = Ejercicio::create(['leccion_id' => $leccion->id, 'titulo' => 'Ej 1']);
        $documento = Documento::create(['materia_id' => $materia->id, 'titulo' => 'Doc', 'archivo' => 'documentos/x.pdf']);

        $this->get("/admin/materias/{$materia->id}/edit")->assertOk();
        $this->get("/admin/lecciones/{$leccion->id}/edit")->assertOk()->assertSee('Matemática');
        $this->get("/admin/ejercicios/{$ejercicio->id}/edit")->assertOk()->assertSee('Clase 1')->assertSee('Matemática');
        $this->get("/admin/documentos/{$documento->id}/edit")->assertOk()->assertSee('Matemática');
    }

    public function test_crear_una_materia_guarda_y_vuelve_al_listado(): void
    {
        $this->actingAs($this->usuario('admin'));
        $profe = $this->usuario('profesor');

        Livewire::test(CreateMateria::class)
            ->fillForm(['nombre' => 'Física', 'slug' => 'fisica', 'profesor_id' => $profe->id, 'icono' => '⚛️', 'orden' => 2, 'publicada' => true])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin/materias');

        $this->assertDatabaseHas('materias', ['slug' => 'fisica', 'profesor_id' => $profe->id, 'publicada' => true]);
    }

    public function test_un_profesor_crea_materias_a_su_nombre(): void
    {
        $profe = $this->usuario('profesor');
        $this->actingAs($profe);

        Livewire::test(CreateMateria::class)
            ->fillForm(['nombre' => 'Química', 'slug' => 'quimica', 'icono' => '🧪', 'orden' => 1])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('materias', ['slug' => 'quimica', 'profesor_id' => $profe->id]);
    }

    public function test_crear_leccion_y_ejercicio_vuelve_al_listado(): void
    {
        $prof = $this->usuario('profesor');
        $materia = $this->materia($prof);
        $this->actingAs($prof);

        Livewire::test(CreateLeccion::class)
            ->fillForm(['materia_id' => $materia->id, 'titulo' => 'Clase 1', 'orden' => 1])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin/lecciones');

        $leccion = Leccion::firstOrFail();

        Livewire::test(CreateEjercicio::class)
            ->fillForm(['materia_id' => $materia->id, 'leccion_id' => $leccion->id, 'titulo' => 'Práctica 1', 'dificultad' => 'media', 'orden' => 1])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin/ejercicios');

        Livewire::test(EditEjercicio::class, ['record' => Ejercicio::firstOrFail()->id])
            ->fillForm(['titulo' => 'Práctica 1 (revisada)'])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertRedirect('/admin/ejercicios');

        $this->assertDatabaseHas('ejercicios', ['titulo' => 'Práctica 1 (revisada)']);
    }

    public function test_un_profesor_no_puede_asignar_la_leccion_a_una_materia_ajena(): void
    {
        $profA = $this->usuario('profesor');
        $ajena = $this->materia($this->usuario('profesor'), 'Ajena');
        $this->actingAs($profA);

        Livewire::test(CreateLeccion::class)
            ->fillForm(['materia_id' => $ajena->id, 'titulo' => 'Intento', 'orden' => 1])
            ->call('create')
            ->assertHasFormErrors(['materia_id']);

        $this->assertDatabaseCount('lecciones', 0);
    }

    public function test_el_orden_no_puede_ser_negativo(): void
    {
        $prof = $this->usuario('profesor');
        $materia = $this->materia($prof);
        $this->actingAs($prof);

        Livewire::test(CreateMateria::class)
            ->fillForm(['nombre' => 'X', 'slug' => 'x', 'icono' => '📚', 'orden' => -1])
            ->call('create')
            ->assertHasFormErrors(['orden']);

        Livewire::test(CreateLeccion::class)
            ->fillForm(['materia_id' => $materia->id, 'titulo' => 'X', 'orden' => -1])
            ->call('create')
            ->assertHasFormErrors(['orden']);

        $leccion = Leccion::create(['materia_id' => $materia->id, 'titulo' => 'Clase']);
        Livewire::test(CreateEjercicio::class)
            ->fillForm(['materia_id' => $materia->id, 'leccion_id' => $leccion->id, 'titulo' => 'X', 'dificultad' => 'media', 'orden' => -5])
            ->call('create')
            ->assertHasFormErrors(['orden']);
    }

    public function test_se_suben_documentos_y_archivos_de_ejercicios(): void
    {
        Storage::fake('local');
        $prof = $this->usuario('profesor');
        $materia = $this->materia($prof);
        $leccion = Leccion::create(['materia_id' => $materia->id, 'titulo' => 'Clase']);
        $this->actingAs($prof);

        Livewire::test(CreateDocumento::class)
            ->fillForm([
                'materia_id' => $materia->id,
                'titulo' => 'Guía',
                'archivo' => UploadedFile::fake()->createWithContent('guia.pdf', str_repeat('a', 2048)),
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $documento = Documento::firstOrFail();
        Storage::disk('local')->assertExists($documento->archivo);
        $this->assertSame('guia.pdf', $documento->nombre_original);
        $this->assertGreaterThan(0, $documento->tamano);

        Livewire::test(CreateEjercicio::class)
            ->fillForm([
                'materia_id' => $materia->id,
                'leccion_id' => $leccion->id,
                'titulo' => 'Con archivos',
                'dificultad' => 'facil',
                'orden' => 1,
                'archivos' => [
                    UploadedFile::fake()->create('enunciado.pdf', 80, 'application/pdf'),
                    UploadedFile::fake()->image('diagrama.png', 200, 120),
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $ejercicio = Ejercicio::firstOrFail();
        $this->assertCount(2, $ejercicio->archivos);
        foreach ($ejercicio->archivos as $ruta) {
            Storage::disk('local')->assertExists($ruta);
        }
        $this->assertSame(['enunciado.pdf', 'diagrama.png'], array_map(fn ($r) => $ejercicio->nombreArchivo($r), $ejercicio->archivos));
    }
}
