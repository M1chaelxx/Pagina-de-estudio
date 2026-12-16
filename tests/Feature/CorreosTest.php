<?php

namespace Tests\Feature;

use App\Filament\Resources\Leccions\Pages\CreateLeccion;
use App\Filament\Resources\Leccions\Pages\EditLeccion;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Hilo;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\Respuesta;
use App\Models\User;
use App\Notifications\FinDePrueba;
use App\Notifications\NuevaClase;
use App\Notifications\RespuestaEnForo;
use App\Notifications\VerificarCorreo;
use App\Services\AvisoNuevaClase;
use App\Support\EnlacesCorreo;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CorreosTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        config(['app.url' => 'https://estudio.example']);
    }

    private function alumno(array $extra = []): User
    {
        $u = User::factory()->create($extra);
        $u->assignRole('alumno');

        return $u;
    }

    private function sinConfirmar(array $extra = []): User
    {
        return $this->alumno($extra + ['email_verified_at' => null, 'trial_hasta' => now()->addDays(7)]);
    }

    private function materia(): Materia
    {
        return Materia::create(['nombre' => 'Matemática', 'slug' => 'matematica', 'icono' => '📐', 'publicada' => true]);
    }

    // ---------- Confirmar el correo ----------

    public function test_el_registro_envia_el_correo_de_confirmacion_y_lleva_a_la_pantalla_de_aviso(): void
    {
        Notification::fake();

        $this->post('/registro', ['name' => 'Lucía', 'email' => 'lucia@mail.com', 'password' => 'clave-segura-123', 'password_confirmation' => 'clave-segura-123'])
            ->assertRedirect('/verificar-correo');

        $usuario = User::where('email', 'lucia@mail.com')->firstOrFail();
        Notification::assertSentToTimes($usuario, VerificarCorreo::class, 1);
        $this->get('/verificar-correo')->assertOk()->assertSee('lucia@mail.com');
    }

    public function test_el_enlace_del_correo_usa_la_direccion_configurada_y_no_la_de_la_peticion(): void
    {
        Notification::fake();

        $this->withServerVariables(['HTTP_HOST' => 'sitio-falso.test'])
            ->post('/registro', ['name' => 'Lucía', 'email' => 'lucia@mail.com', 'password' => 'clave-segura-123', 'password_confirmation' => 'clave-segura-123']);

        $usuario = User::where('email', 'lucia@mail.com')->firstOrFail();
        Notification::assertSentTo($usuario, VerificarCorreo::class, function ($notificacion) use ($usuario) {
            $enlace = $notificacion->toMail($usuario)->actionUrl;
            $this->assertStringStartsWith('https://estudio.example/verificar-correo/', $enlace);
            $this->assertStringNotContainsString('sitio-falso', $enlace);

            return true;
        });
    }

    public function test_el_enlace_de_recuperar_contrasena_tambien_usa_la_direccion_configurada(): void
    {
        Notification::fake();
        $usuario = $this->alumno();

        $this->withServerVariables(['HTTP_HOST' => 'sitio-falso.test'])->post('/olvide-mi-clave', ['email' => $usuario->email]);

        Notification::assertSentTo($usuario, ResetPassword::class, function ($notificacion) use ($usuario) {
            $mensaje = $notificacion->toMail($usuario);
            $this->assertStringStartsWith('https://estudio.example/restablecer-clave/', $mensaje->actionUrl);
            $this->assertSame('Restablece tu contraseña', $mensaje->subject);

            return true;
        });
    }

    public function test_sin_confirmar_el_correo_no_hay_acceso(): void
    {
        $usuario = $this->sinConfirmar();
        $leccion = Leccion::create(['materia_id' => $this->materia()->id, 'titulo' => 'De pago', 'publicada' => true, 'es_gratis' => false]);

        $this->assertSame('sin_verificar', $usuario->estadoAcceso()['tipo']);
        $this->assertFalse($usuario->tieneAcceso());

        $this->actingAs($usuario);
        $this->get('/materias/matematica/foro')->assertRedirect('/verificar-correo');
        $this->get('/documentos')->assertRedirect('/verificar-correo');
        $this->get('/materias/matematica/clases/'.$leccion->id)->assertOk()->assertSee('Confirma tu correo para ver esta clase');
        $this->get('/panel')->assertOk()->assertSee('Confirma tu correo');
        $this->get('/suscripcion')->assertOk()->assertSee('Falta confirmar tu correo');
        $this->post('/suscripcion/mensual')->assertRedirect('/verificar-correo');
    }

    public function test_el_enlace_firmado_confirma_el_correo_y_empieza_la_prueba(): void
    {
        $usuario = $this->sinConfirmar(['trial_hasta' => now()->addDay()]);
        $enlace = EnlacesCorreo::firmado('verification.verify', ['id' => $usuario->id, 'hash' => sha1($usuario->email)], now()->addDay());

        $this->actingAs($usuario)->get($enlace)->assertRedirect('/panel')->assertSessionHas('estado');

        $usuario->refresh();
        $this->assertTrue($usuario->hasVerifiedEmail());
        $this->assertEqualsWithDelta(now()->addDays(7)->timestamp, $usuario->trial_hasta->timestamp, 10);
        $this->assertSame('prueba', $usuario->estadoAcceso()['tipo']);
    }

    public function test_el_enlace_funciona_desde_otro_navegador_sin_sesion(): void
    {
        $usuario = $this->sinConfirmar();
        $enlace = EnlacesCorreo::firmado('verification.verify', ['id' => $usuario->id, 'hash' => sha1($usuario->email)], now()->addDay());

        $this->get($enlace)->assertRedirect('/ingresar');

        $this->assertTrue($usuario->fresh()->hasVerifiedEmail());
    }

    public function test_enlaces_alterados_o_vencidos_no_sirven(): void
    {
        $usuario = $this->sinConfirmar();
        $otro = $this->sinConfirmar();
        $valido = EnlacesCorreo::firmado('verification.verify', ['id' => $usuario->id, 'hash' => sha1($usuario->email)], now()->addDay());

        $this->get(str_replace((string) $usuario->id, (string) $otro->id, $valido))->assertForbidden();           // firma de otro
        $this->get('/verificar-correo/'.$usuario->id.'/'.sha1($usuario->email))->assertForbidden();                 // sin firma
        $this->get(EnlacesCorreo::firmado('verification.verify', ['id' => $usuario->id, 'hash' => sha1('otro@mail.com')], now()->addDay()))->assertForbidden(); // hash equivocado

        $this->travel(2)->days();
        $this->get($valido)->assertForbidden();                                                                       // vencido

        $this->assertFalse($usuario->fresh()->hasVerifiedEmail());
        $this->assertFalse($otro->fresh()->hasVerifiedEmail());
    }

    public function test_se_puede_reenviar_el_correo_pero_no_en_exceso(): void
    {
        Notification::fake();
        $usuario = $this->sinConfirmar();
        $this->actingAs($usuario);

        for ($i = 0; $i < 3; $i++) {
            $this->post('/verificar-correo/reenviar')->assertRedirect()->assertSessionHas('estado');
        }
        $this->post('/verificar-correo/reenviar')->assertStatus(429);

        Notification::assertSentToTimes($usuario, VerificarCorreo::class, 3);
    }

    public function test_quien_ya_confirmo_no_ve_la_pantalla_de_aviso(): void
    {
        $this->actingAs($this->alumno())->get('/verificar-correo')->assertRedirect('/panel');
    }

    // ---------- Fin de prueba ----------

    public function test_el_recordatorio_de_fin_de_prueba_se_envia_una_sola_vez_a_quien_corresponde(): void
    {
        Notification::fake();
        $porVencer = $this->alumno(['trial_hasta' => now()->addDay()]);
        $lejos = $this->alumno(['trial_hasta' => now()->addDays(5)]);
        $yaVencida = $this->alumno(['trial_hasta' => now()->subDay()]);
        $sinAvisos = $this->alumno(['trial_hasta' => now()->addDay(), 'avisos_por_correo' => false]);
        $sinConfirmar = $this->sinConfirmar(['trial_hasta' => now()->addDay()]);
        $conCortesia = $this->alumno(['trial_hasta' => now()->addDay(), 'acceso_cortesia_hasta' => now()->addMonth()]);

        $this->artisan('estudio:enviar-avisos')->expectsOutputToContain('enviados: 1')->assertSuccessful();
        $this->artisan('estudio:enviar-avisos')->expectsOutputToContain('enviados: 0')->assertSuccessful();

        Notification::assertSentToTimes($porVencer, FinDePrueba::class, 1);
        foreach ([$lejos, $yaVencida, $sinAvisos, $sinConfirmar, $conCortesia] as $otro) {
            Notification::assertNotSentTo($otro, FinDePrueba::class);
        }
    }

    // ---------- Nueva clase ----------

    public function test_el_aviso_de_nueva_clase_llega_a_los_alumnos_con_acceso_y_una_sola_vez(): void
    {
        Notification::fake();
        $conAcceso = $this->alumno();
        $sinAvisos = $this->alumno(['avisos_por_correo' => false]);
        $sinAcceso = $this->alumno(['trial_hasta' => now()->subDay()]);
        $sinConfirmar = $this->sinConfirmar();
        $leccion = Leccion::create(['materia_id' => $this->materia()->id, 'titulo' => 'Derivadas', 'publicada' => true]);

        $this->assertSame(1, app(AvisoNuevaClase::class)->enviar($leccion));
        $this->assertSame(0, app(AvisoNuevaClase::class)->enviar($leccion->fresh())); // ya se avisó

        Notification::assertSentToTimes($conAcceso, NuevaClase::class, 1);
        foreach ([$sinAvisos, $sinAcceso, $sinConfirmar] as $otro) {
            Notification::assertNotSentTo($otro, NuevaClase::class);
        }
    }

    public function test_una_clase_sin_publicar_no_se_avisa(): void
    {
        Notification::fake();
        $this->alumno();
        $leccion = Leccion::create(['materia_id' => $this->materia()->id, 'titulo' => 'Borrador', 'publicada' => false]);

        $this->assertSame(0, app(AvisoNuevaClase::class)->enviar($leccion));
        $this->assertNull($leccion->fresh()->aviso_enviado_en);
        Notification::assertNothingSent();
    }

    public function test_el_panel_avisa_al_publicar_si_se_deja_marcado(): void
    {
        Notification::fake();
        $alumno = $this->alumno();
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $materia = $this->materia();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        Livewire::test(CreateLeccion::class)
            ->fillForm(['materia_id' => $materia->id, 'titulo' => 'Sin aviso', 'orden' => 1, 'publicada' => true, 'avisar_alumnos' => false])
            ->call('create')->assertHasNoFormErrors();
        Notification::assertNothingSent();

        Livewire::test(CreateLeccion::class)
            ->fillForm(['materia_id' => $materia->id, 'titulo' => 'Con aviso', 'orden' => 2, 'publicada' => true, 'avisar_alumnos' => true])
            ->call('create')->assertHasNoFormErrors();
        Notification::assertSentTo($alumno, NuevaClase::class, fn ($n) => $n->leccion->titulo === 'Con aviso');

        // Guardar de nuevo la misma clase no repite el correo.
        $leccion = Leccion::where('titulo', 'Con aviso')->firstOrFail();
        Livewire::test(EditLeccion::class, ['record' => $leccion->getKey()])->call('save');
        Notification::assertSentToTimes($alumno, NuevaClase::class, 1);
    }

    // ---------- Foro ----------

    public function test_el_foro_avisa_a_quien_pregunto_cuando_le_responden(): void
    {
        Notification::fake();
        $autor = $this->alumno();
        $otro = $this->alumno();
        $materia = $this->materia();
        $hilo = Hilo::create(['materia_id' => $materia->id, 'user_id' => $autor->id, 'titulo' => 'Mi duda', 'cuerpo' => 'Texto de la duda larga']);

        $this->actingAs($otro)->post("/materias/matematica/foro/{$hilo->id}/respuestas", ['cuerpo' => 'Mira esto'])->assertRedirect();
        Notification::assertSentToTimes($autor, RespuestaEnForo::class, 1);

        // Responderse a uno mismo no genera correo.
        $this->actingAs($autor)->post("/materias/matematica/foro/{$hilo->id}/respuestas", ['cuerpo' => 'Gracias, ya lo vi']);
        Notification::assertSentToTimes($autor, RespuestaEnForo::class, 1);
        Notification::assertNotSentTo($otro, RespuestaEnForo::class);
    }

    public function test_quien_no_quiere_avisos_no_recibe_los_del_foro(): void
    {
        Notification::fake();
        $autor = $this->alumno(['avisos_por_correo' => false]);
        $hilo = Hilo::create(['materia_id' => $this->materia()->id, 'user_id' => $autor->id, 'titulo' => 'Mi duda', 'cuerpo' => 'Texto de la duda larga']);

        $this->actingAs($this->alumno())->post("/materias/matematica/foro/{$hilo->id}/respuestas", ['cuerpo' => 'Mira esto']);

        Notification::assertNothingSent();
    }

    public function test_el_correo_del_foro_enlaza_a_la_respuesta(): void
    {
        $autor = $this->alumno();
        $hilo = Hilo::create(['materia_id' => $this->materia()->id, 'user_id' => $autor->id, 'titulo' => 'Mi duda', 'cuerpo' => 'Texto de la duda larga']);
        $respuesta = Respuesta::create(['hilo_id' => $hilo->id, 'user_id' => $this->alumno(['name' => 'Beto'])->id, 'cuerpo' => "Línea 1\nLínea 2"]);

        $mensaje = (new RespuestaEnForo($respuesta->load('hilo.materia', 'autor')))->toMail($autor);

        $this->assertSame("https://estudio.example/materias/matematica/foro/{$hilo->id}#respuesta-{$respuesta->id}", $mensaje->actionUrl);
        $this->assertStringContainsString('Beto', implode(' ', $mensaje->introLines));
        $this->assertStringContainsString('Dejar de recibir avisos', (string) $mensaje->salutation);
        $this->assertStringContainsString('https://estudio.example/avisos/baja/'.$autor->id.'?', (string) $mensaje->salutation);
    }

    // ---------- Preferencias y baja ----------

    public function test_el_enlace_de_baja_funciona_sin_sesion_y_solo_si_esta_firmado(): void
    {
        $usuario = $this->alumno();

        $this->get('/avisos/baja/'.$usuario->id)->assertForbidden();
        $this->assertTrue($usuario->fresh()->avisos_por_correo);

        $this->get(EnlacesCorreo::bajaDeAvisos($usuario->id))->assertOk()->assertSee('no te escribiremos más');
        $this->assertFalse($usuario->fresh()->avisos_por_correo);
    }

    public function test_desde_mi_panel_se_activan_y_desactivan_los_avisos(): void
    {
        $usuario = $this->alumno();

        $this->actingAs($usuario)->get('/panel')->assertOk()->assertSee('Avisos por correo');
        $this->post('/panel/avisos', [])->assertRedirect(); // casilla desmarcada
        $this->assertFalse($usuario->fresh()->avisos_por_correo);

        $this->post('/panel/avisos', ['avisos_por_correo' => '1']);
        $this->assertTrue($usuario->fresh()->avisos_por_correo);
    }

    public function test_los_correos_de_cuenta_se_envian_aunque_se_hayan_desactivado_los_avisos(): void
    {
        Notification::fake();
        $usuario = $this->sinConfirmar(['avisos_por_correo' => false]);

        $usuario->sendEmailVerificationNotification();

        Notification::assertSentTo($usuario, VerificarCorreo::class);
    }

    public function test_las_cuentas_creadas_desde_el_panel_ya_vienen_confirmadas(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);

        $rol = Role::where('name', 'alumno')->firstOrFail();
        Livewire::test(CreateUser::class)
            ->fillForm(['name' => 'Nuevo', 'email' => 'nuevo@mail.com', 'password' => 'clave-segura-123', 'roles' => [$rol->id]])
            ->call('create')->assertHasNoFormErrors();

        $this->assertTrue(User::where('email', 'nuevo@mail.com')->firstOrFail()->hasVerifiedEmail());
    }
}
