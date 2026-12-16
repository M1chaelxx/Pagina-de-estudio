<?php

namespace Tests\Feature;

use App\Filament\Resources\Leccions\Pages\CreateLeccion;
use App\Filament\Resources\MensajeContactos\Pages\ListMensajeContactos;
use App\Filament\Resources\Plans\Pages\EditPlan;
use App\Filament\Resources\Suscripcions\Pages\ListSuscripcions;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Widgets\Resumen;
use App\Models\Articulo;
use App\Models\Materia;
use App\Models\MensajeContacto;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Filament\Actions\DeleteAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** Hallazgos de la auditoría del panel (administración y profesores). */
class PanelAuditoriaTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PlanSeeder::class]);
        $this->admin = $this->usuario('admin');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->admin);
    }

    private function usuario(string $rol, array $extra = []): User
    {
        $u = User::factory()->create($extra);
        $u->assignRole($rol);

        return $u;
    }

    private function suscripcion(User $u, array $extra = []): Suscripcion
    {
        return Suscripcion::create($extra + ['user_id' => $u->id, 'plan_id' => Plan::first()->id, 'estado' => 'activa', 'mp_estado' => 'authorized', 'mp_preapproval_id' => 'pre-'.uniqid(), 'monto' => 5990, 'acceso_hasta' => now()->addDays(10)]);
    }

    public function test_el_escritorio_no_cuenta_como_activa_a_una_suscripcion_con_el_pago_vencido(): void
    {
        $this->suscripcion($this->usuario('alumno'));
        $this->suscripcion($this->usuario('alumno'), ['acceso_hasta' => now()->subDays(9)]);

        $this->assertSame(1, Suscripcion::alDia()->count());
        Livewire::test(Resumen::class)->assertSee('Con el pago al día');
    }

    public function test_la_lista_de_suscripciones_distingue_al_dia_de_vencidas(): void
    {
        $alDia = $this->suscripcion($this->usuario('alumno'));
        $vencida = $this->suscripcion($this->usuario('alumno'), ['acceso_hasta' => now()->subDays(9)]);

        Livewire::test(ListSuscripcions::class)
            ->assertCanSeeTableRecords([$alDia, $vencida])
            ->assertSee('Vencido')->assertSee('Al día')
            ->filterTable('vencidas')
            ->assertCanSeeTableRecords([$vencida])->assertCanNotSeeTableRecords([$alDia]);
    }

    public function test_no_se_puede_borrar_a_quien_tiene_suscripciones_ni_un_plan_en_uso(): void
    {
        $conCobros = $this->usuario('alumno');
        $suscripcion = $this->suscripcion($conCobros);
        $sinCobros = $this->usuario('alumno');

        Livewire::test(EditUser::class, ['record' => $conCobros->getKey()])->assertActionDisabled(DeleteAction::class);
        Livewire::test(EditUser::class, ['record' => $sinCobros->getKey()])->assertActionEnabled(DeleteAction::class);
        Livewire::test(EditPlan::class, ['record' => $suscripcion->plan_id])->assertActionDisabled(DeleteAction::class);

        $libre = Plan::create(['clave' => 'prueba', 'nombre' => 'Libre', 'precio' => 100, 'meses' => 1, 'activo' => false]);
        Livewire::test(EditPlan::class, ['record' => $libre->getKey()])->assertActionEnabled(DeleteAction::class);
    }

    public function test_un_alumno_creado_desde_el_panel_recibe_la_prueba_gratuita(): void
    {
        $rol = Role::where('name', 'alumno')->firstOrFail();

        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Nuevo', 'email' => 'nuevo@mail.com', 'password' => 'clave-segura-123', 'roles' => [$rol->id]])
            ->call('create')->assertHasNoFormErrors();

        $nuevo = User::where('email', 'nuevo@mail.com')->firstOrFail();
        $this->assertSame('prueba', $nuevo->estadoAcceso()['tipo']);
    }

    public function test_los_mensajes_de_contacto_se_responden_y_se_marcan_como_no_leidos(): void
    {
        $mensaje = MensajeContacto::create(['nombre' => 'Rosa', 'email' => 'rosa@example.com', 'mensaje' => 'Hola, tengo una consulta.', 'leido' => true]);

        Livewire::test(ListMensajeContactos::class)
            ->assertTableActionHasUrl('responder', 'mailto:rosa@example.com?subject='.rawurlencode('Re: tu mensaje en '.config('app.name')), $mensaje)
            ->callTableAction('no_leido', $mensaje);

        $this->assertFalse($mensaje->fresh()->leido);
    }

    public function test_el_aviso_que_no_se_envio_se_explica(): void
    {
        $materia = Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐', 'publicada' => false]);

        Livewire::test(CreateLeccion::class)
            ->fillForm(['materia_id' => $materia->id, 'titulo' => 'Clase', 'orden' => 1, 'publicada' => true, 'avisar_alumnos' => true])
            ->call('create')
            ->assertNotified('No se envió el aviso por correo');
    }

    public function test_un_articulo_publicado_sin_fecha_toma_la_de_hoy(): void
    {
        $articulo = Articulo::create(['titulo' => 'Hola', 'slug' => 'hola', 'extracto' => 'x', 'contenido' => 'contenido', 'publicado' => true]);

        $this->assertNotNull($articulo->fresh()->publicado_en);
    }

    public function test_el_aviso_de_acceso_dice_a_que_seccion_intentaba_entrar(): void
    {
        $sinAcceso = $this->usuario('alumno', ['trial_hasta' => now()->subDay()]);
        Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐', 'publicada' => true]);

        $this->actingAs($sinAcceso)->get('/documentos')->assertRedirect('/suscripcion')->assertSessionHas('aviso', fn ($m) => str_starts_with($m, 'Los documentos son para suscriptores.'));
        $this->get('/materias/mate/foro')->assertSessionHas('aviso', fn ($m) => str_starts_with($m, 'El foro es para suscriptores.'));
    }

    public function test_quien_nunca_tuvo_plan_ni_prueba_no_ve_que_su_acceso_termino(): void
    {
        $nunca = $this->usuario('alumno', ['trial_hasta' => null]);

        $this->actingAs($nunca)->get('/panel')->assertOk()->assertSee('Aún no tienes un plan.')->assertDontSee('terminó');
    }
}
