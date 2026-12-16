<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
    }

    private function usuarioConRol(string $rol): User
    {
        $usuario = User::factory()->create();
        $usuario->assignRole($rol);

        return $usuario;
    }

    public function test_se_pueden_ver_las_pantallas_publicas(): void
    {
        $this->get('/registro')->assertOk()->assertSee('Crear cuenta');
        $this->get('/ingresar')->assertOk()->assertSee('Ingresar');
        $this->get('/olvide-mi-clave')->assertOk();
    }

    public function test_el_registro_crea_un_alumno_y_lo_loguea(): void
    {
        $this->post('/registro', [
            'name' => 'Lucía Fernández',
            'email' => 'lucia@mail.com',
            'password' => 'clave-segura-123',
            'password_confirmation' => 'clave-segura-123',
        ])->assertRedirect('/verificar-correo');

        $usuario = User::where('email', 'lucia@mail.com')->firstOrFail();
        $this->assertTrue($usuario->hasRole('alumno'));
        $this->assertFalse($usuario->hasVerifiedEmail());
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_el_registro_valida_los_datos_en_espanol(): void
    {
        $this->post('/registro', ['name' => '', 'email' => 'no-es-email', 'password' => '123'])
            ->assertSessionHasErrors(['name', 'email', 'password']);

        $this->assertGuest();
        $this->assertSame('El campo nombre es obligatorio.', __('validation.required', ['attribute' => 'nombre']));
    }

    public function test_no_se_puede_registrar_un_correo_repetido(): void
    {
        User::factory()->create(['email' => 'repetido@mail.com']);

        $this->post('/registro', [
            'name' => 'Otro', 'email' => 'repetido@mail.com',
            'password' => 'clave-segura-123', 'password_confirmation' => 'clave-segura-123',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_correcto_e_incorrecto(): void
    {
        $usuario = User::factory()->create(['password' => 'clave-segura-123']);

        $this->post('/ingresar', ['email' => $usuario->email, 'password' => 'mala'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->post('/ingresar', ['email' => $usuario->email, 'password' => 'clave-segura-123'])
            ->assertRedirect('/panel');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_cerrar_sesion(): void
    {
        $this->actingAs($this->usuarioConRol('alumno'))->post('/salir')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_el_panel_exige_iniciar_sesion(): void
    {
        $this->get('/panel')->assertRedirect('/ingresar');
        $this->actingAs($this->usuarioConRol('alumno'))->get('/panel')->assertOk()->assertSee('Alumno');
    }

    public function test_solo_admin_y_profesor_entran_al_panel_de_administracion(): void
    {
        $this->get('/admin')->assertRedirect('/ingresar');
        $this->actingAs($this->usuarioConRol('alumno'))->get('/admin')
            ->assertForbidden()->assertSee('No tienes permiso');
        $this->actingAs($this->usuarioConRol('profesor'))->get('/admin')->assertOk();
        $this->actingAs($this->usuarioConRol('admin'))->get('/admin')->assertOk();
    }

    public function test_un_usuario_logueado_no_ve_login_ni_registro(): void
    {
        $this->actingAs($this->usuarioConRol('alumno'));
        $this->get('/ingresar')->assertRedirect('/panel');
        $this->get('/registro')->assertRedirect('/panel');
    }

    public function test_recuperar_contrasena(): void
    {
        Notification::fake();
        $usuario = User::factory()->create();

        $this->post('/olvide-mi-clave', ['email' => $usuario->email])->assertSessionHas('estado');
        Notification::assertSentTo($usuario, ResetPassword::class);

        $token = Password::createToken($usuario);
        $this->post('/restablecer-clave', [
            'token' => $token, 'email' => $usuario->email,
            'password' => 'nueva-clave-456', 'password_confirmation' => 'nueva-clave-456',
        ])->assertRedirect('/ingresar');

        $this->post('/ingresar', ['email' => $usuario->email, 'password' => 'nueva-clave-456'])
            ->assertRedirect('/panel');
    }

    public function test_el_correo_de_recuperacion_esta_en_espanol(): void
    {
        $usuario = User::factory()->create();
        $correo = (new ResetPassword('token-de-prueba'))->toMail($usuario);
        $texto = $correo->subject.' '.implode(' ', $correo->introLines).' '.$correo->actionText;

        $this->assertStringContainsString('Restablece tu contraseña', $texto);
        $this->assertStringContainsString('Restablecer contraseña', $texto);
    }

    public function test_la_pagina_inexistente_muestra_el_error_en_espanol(): void
    {
        $this->get('/no-existe')->assertNotFound()->assertSee('No encontramos esa página');
    }

    public function test_un_alumno_no_termina_en_administracion_por_un_enlace_guardado(): void
    {
        $alumno = $this->usuarioConRol('alumno');
        $alumno->update(['password' => 'clave-segura-123']);

        // Alguien pidió /admin sin sesión (por ejemplo, justo después de salir): el sitio recuerda ese destino.
        $this->get('/admin')->assertRedirect('/ingresar');

        $this->post('/ingresar', ['email' => $alumno->email, 'password' => 'clave-segura-123'])->assertRedirect('/panel');
    }

    public function test_el_admin_si_vuelve_a_administracion_cuando_la_habia_pedido(): void
    {
        $admin = $this->usuarioConRol('admin');
        $admin->update(['password' => 'clave-segura-123']);

        $this->get('/admin')->assertRedirect('/ingresar');

        $this->post('/ingresar', ['email' => $admin->email, 'password' => 'clave-segura-123'])->assertRedirectContains('/admin');
    }

    public function test_el_destino_guardado_se_usa_una_sola_vez(): void
    {
        $alumno = $this->usuarioConRol('alumno');
        $alumno->update(['password' => 'clave-segura-123']);

        $this->get('/documentos')->assertRedirect('/ingresar');
        $this->post('/ingresar', ['email' => $alumno->email, 'password' => 'clave-segura-123'])->assertRedirectContains('/documentos');

        $this->post('/salir');
        $this->post('/ingresar', ['email' => $alumno->email, 'password' => 'clave-segura-123'])->assertRedirect('/panel');
    }

    public function test_existen_los_tres_roles(): void
    {
        foreach (['admin', 'profesor', 'alumno'] as $rol) {
            $this->assertDatabaseHas('roles', ['name' => $rol]);
        }
    }
}
