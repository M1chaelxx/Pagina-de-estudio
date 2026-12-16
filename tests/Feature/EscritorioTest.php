<?php

namespace Tests\Feature;

use App\Filament\Widgets\Atencion;
use App\Filament\Widgets\Bienvenida;
use App\Filament\Widgets\CobradoPorMes;
use App\Filament\Widgets\NuevosAlumnos;
use App\Filament\Widgets\PreguntasPendientes;
use App\Filament\Widgets\Resumen;
use App\Filament\Widgets\UltimosPagos;
use App\Models\Documento;
use App\Models\Hilo;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\MensajeContacto;
use App\Models\Respuesta;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EscritorioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function usuario(string $rol, array $extra = []): User
    {
        $u = User::factory()->create($extra);
        $u->assignRole($rol);

        return $u;
    }

    private function materia(string $nombre, ?User $profesor = null): Materia
    {
        return Materia::create(['nombre' => $nombre, 'slug' => str($nombre)->slug(), 'icono' => '📘', 'publicada' => true, 'profesor_id' => $profesor?->id]);
    }

    public function test_el_escritorio_carga_para_admin_y_profesor(): void
    {
        $this->actingAs($this->usuario('admin'))->get('/admin')->assertOk()->assertSee('Escritorio');
        $this->actingAs($this->usuario('profesor'))->get('/admin')->assertOk();
    }

    public function test_los_widgets_del_negocio_son_solo_para_el_admin(): void
    {
        $this->actingAs($this->usuario('profesor'));
        foreach ([Resumen::class, NuevosAlumnos::class, CobradoPorMes::class, UltimosPagos::class] as $widget) {
            $this->assertFalse($widget::canView(), $widget);
        }

        $this->actingAs($this->usuario('admin'));
        foreach ([Resumen::class, NuevosAlumnos::class, CobradoPorMes::class, UltimosPagos::class] as $widget) {
            $this->assertTrue($widget::canView(), $widget);
        }

        Livewire::test(NuevosAlumnos::class)->assertSuccessful();
        Livewire::test(CobradoPorMes::class)->assertSuccessful();
        Livewire::test(UltimosPagos::class)->assertSuccessful();
    }

    public function test_el_saludo_usa_el_primer_nombre_sin_titulos(): void
    {
        $this->actingAs($this->usuario('profesor', ['name' => 'Prof. Carlos Díaz']));

        Livewire::test(Bienvenida::class)->assertSee('Carlos')->assertDontSee('Prof.,')->assertSee('Nueva lección')->assertDontSee('Nueva materia');

        $this->actingAs($this->usuario('admin', ['name' => 'María Pérez']));
        Livewire::test(Bienvenida::class)->assertSee('María')->assertSee('Nueva materia');
    }

    public function test_sin_pendientes_muestra_todo_al_dia(): void
    {
        $this->actingAs($this->usuario('admin'));

        Livewire::test(Atencion::class)->assertSee('Todo al día');
    }

    public function test_atencion_lista_lo_pendiente_con_enlaces_a_la_lista_filtrada(): void
    {
        $admin = $this->usuario('admin');
        $alumno = $this->usuario('alumno');
        $materia = $this->materia('Matemática');
        $hilo = Hilo::create(['materia_id' => $materia->id, 'user_id' => $alumno->id, 'titulo' => 'Duda', 'cuerpo' => 'Texto de la duda', 'reportes' => 2]);
        $respondido = Hilo::create(['materia_id' => $materia->id, 'user_id' => $alumno->id, 'titulo' => 'Otra', 'cuerpo' => 'Texto de la duda']);
        Respuesta::create(['hilo_id' => $respondido->id, 'user_id' => $admin->id, 'cuerpo' => 'Respuesta', 'reportes' => 1]);
        Leccion::create(['materia_id' => $materia->id, 'titulo' => 'Sin video', 'publicada' => true]);
        MensajeContacto::create(['nombre' => 'Ana', 'email' => 'ana@example.com', 'asunto' => 'Hola', 'mensaje' => 'Consulta', 'leido' => false]);
        $doc = Documento::create(['materia_id' => $materia->id, 'titulo' => 'Doc', 'archivo' => 'documentos/x.pdf']);
        Documento::whereKey($doc->id)->update(['marca_agua_ok' => false]);

        $this->actingAs($admin);

        Livewire::test(Atencion::class)
            ->assertSee('1 pregunta del foro reportada')
            ->assertSee('1 respuesta del foro reportada')
            ->assertSee('1 pregunta sin responder')
            ->assertSee('1 lección publicada sin video')
            ->assertSee('1 mensaje de contacto sin leer')
            ->assertSee('1 PDF que no se pudo estampar')
            ->assertSee('filters%5Breportadas%5D%5BisActive%5D=1', false);
    }

    public function test_atencion_de_un_profesor_solo_cuenta_lo_de_sus_materias(): void
    {
        $profesor = $this->usuario('profesor');
        $alumno = $this->usuario('alumno');
        $mia = $this->materia('Mía', $profesor);
        $ajena = $this->materia('Ajena', $this->usuario('profesor'));
        Hilo::create(['materia_id' => $mia->id, 'user_id' => $alumno->id, 'titulo' => 'Mía', 'cuerpo' => 'Texto de la duda']);
        Hilo::create(['materia_id' => $ajena->id, 'user_id' => $alumno->id, 'titulo' => 'Ajena', 'cuerpo' => 'Texto de la duda', 'reportes' => 5]);
        MensajeContacto::create(['nombre' => 'Ana', 'email' => 'ana@example.com', 'asunto' => 'Hola', 'mensaje' => 'Consulta', 'leido' => false]);

        $this->actingAs($profesor);

        Livewire::test(Atencion::class)
            ->assertSee('1 pregunta sin responder')
            ->assertDontSee('reportada')
            ->assertDontSee('mensaje de contacto');

        Livewire::test(PreguntasPendientes::class)->assertSee('Mía')->assertDontSee('Ajena');
    }

    public function test_los_enlaces_con_filtro_abren_las_listas(): void
    {
        $this->actingAs($this->usuario('admin'));

        foreach (['lecciones?filters[sin_video][isActive]=1', 'documentos?filters[sin_estampar][isActive]=1', 'foro/preguntas?filters[reportadas][isActive]=1', 'foro/preguntas?filters[sin_respuestas][isActive]=1', 'foro/respuestas?filters[reportadas][isActive]=1'] as $ruta) {
            $this->get('/admin/'.$ruta)->assertOk();
        }
    }

    public function test_sin_video_considera_el_video_propio_y_el_de_stream(): void
    {
        $materia = $this->materia('Mate');
        $propio = Leccion::create(['materia_id' => $materia->id, 'titulo' => 'Propio', 'video_archivo' => 'videos/0b9f6a3e-1d2c-4b5a-8e7f-123456789abc.mp4']);
        $stream = Leccion::create(['materia_id' => $materia->id, 'titulo' => 'Stream', 'video_id' => '5d5bc37ffcf54c9b82e996823bffbb81']);
        $vacia = Leccion::create(['materia_id' => $materia->id, 'titulo' => 'Vacía', 'video_id' => '']);
        $nula = Leccion::create(['materia_id' => $materia->id, 'titulo' => 'Nula']);

        $this->assertEqualsCanonicalizing([$vacia->id, $nula->id], Leccion::sinVideo()->pluck('id')->all());
    }

    public function test_mi_panel_avisa_al_equipo_de_lo_pendiente(): void
    {
        $profesor = $this->usuario('profesor');
        $materia = $this->materia('Mate', $profesor);
        Hilo::create(['materia_id' => $materia->id, 'user_id' => $this->usuario('alumno')->id, 'titulo' => 'Duda', 'cuerpo' => 'Texto de la duda', 'reportes' => 1]);

        $this->actingAs($profesor)->get('/panel')->assertOk()->assertSee('1 pregunta sin responder')->assertSee('1 reporte');

        $this->actingAs($this->usuario('alumno'))->get('/panel')->assertOk()->assertDontSee('sin responder');
    }
}
