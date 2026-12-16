<?php

namespace Tests\Feature;

use App\Models\Hilo;
use App\Models\Materia;
use App\Models\MensajeContacto;
use App\Models\Respuesta;
use App\Models\User;
use App\Notifications\RespuestaEnForo;
use App\Notifications\VerificarCorreo;
use App\Support\Correo;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Hallazgos de la auditoría de seguridad con usuarios simulados. */
class SeguridadRondaDosTest extends TestCase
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

    public function test_cada_ruta_cuenta_sus_pedidos_por_separado(): void
    {
        $alumno = $this->alumno();
        $this->actingAs($alumno);

        // Mirar muchas veces el estado del sitio no gasta el cupo de otras acciones.
        for ($i = 0; $i < 10; $i++) {
            $this->get('/salud')->assertOk();
        }

        $materia = Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐', 'publicada' => true]);
        for ($i = 0; $i < 6; $i++) {
            $this->post('/materias/mate/foro', ['titulo' => "Pregunta número {$i}", 'cuerpo' => 'Una duda lo bastante larga'])->assertRedirect();
        }
        $this->post('/materias/mate/foro', ['titulo' => 'Pregunta número 7', 'cuerpo' => 'Una duda lo bastante larga'])->assertStatus(429); // el límite propio sí funciona
        $this->get('/panel')->assertOk();
        $this->assertSame(6, Hilo::count());
    }

    public function test_los_nombres_no_pueden_colar_enlaces_en_los_correos(): void
    {
        $this->assertSame('\\[clic\\]\\(https://malo.test\\)', Correo::texto('[clic](https://malo.test)'));

        $autor = $this->alumno();
        $malicioso = $this->alumno(['name' => '[Tu pago fue rechazado, haz clic aquí](https://evil.test/pago)']);
        $materia = Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐', 'publicada' => true]);
        $hilo = Hilo::create(['materia_id' => $materia->id, 'user_id' => $autor->id, 'titulo' => 'Duda [con](https://x.test) enlace', 'cuerpo' => 'Texto de la duda larga']);
        $respuesta = Respuesta::create(['hilo_id' => $hilo->id, 'user_id' => $malicioso->id, 'cuerpo' => 'Mira [esto](https://evil.test)']);

        $mensaje = (new RespuestaEnForo($respuesta->load('hilo.materia', 'autor')))->toMail($autor);
        $html = (string) $mensaje->render();

        $this->assertStringNotContainsString('href="https://evil.test', $html);
        $this->assertStringNotContainsString('href="https://x.test', $html);

        $verificacion = (string) (new VerificarCorreo)->toMail($malicioso)->render();
        $this->assertStringNotContainsString('href="https://evil.test', $verificacion);
    }

    public function test_las_contrasenas_debiles_se_rechazan_al_registrarse(): void
    {
        foreach (['password', 'aaaaaaaa', '12345678', 'abc'] as $clave) {
            $this->post('/registro', ['name' => 'Ana', 'email' => 'ana@mail.com', 'password' => $clave, 'password_confirmation' => $clave])->assertSessionHasErrors('password');
        }

        $this->post('/registro', ['name' => 'Ana', 'email' => 'ana@mail.com', 'password' => 'clave-segura-123', 'password_confirmation' => 'clave-segura-123'])->assertSessionHasNoErrors();
    }

    public function test_los_parametros_raros_no_provocan_errores_500(): void
    {
        $alumno = $this->alumno();
        $materia = Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐', 'publicada' => true]);
        $this->actingAs($alumno);

        foreach (['/documentos?q[]=a', '/materias/mate/foro?q[]=a', '/materias/mate/foro?estado[]=a&leccion[]=1', '/materias/mate/foro?leccion=abc'] as $ruta) {
            $this->get($ruta)->assertOk();
        }

        foreach (['/materias/mate/clases/99999999999999999999', '/clases/99999999999999999999/video', '/materias/mate/foro/99999999999999999999'] as $ruta) {
            $this->get($ruta)->assertNotFound();
        }
    }

    public function test_se_quitan_los_caracteres_nulos_de_los_formularios(): void
    {
        $this->post('/contacto', ['nombre' => "Ana\0 Gómez", 'email' => 'ana@mail.com', 'mensaje' => "Hola\0 necesito ayuda con algo"])->assertSessionHasNoErrors();

        $mensaje = MensajeContacto::firstOrFail();
        $this->assertSame('Ana Gómez', $mensaje->nombre);
        $this->assertStringNotContainsString("\0", $mensaje->mensaje);
    }

    public function test_la_pagina_de_estado_por_defecto_de_laravel_ya_no_existe(): void
    {
        $this->get('/up')->assertNotFound();
        $this->get('/salud')->assertOk();
    }

    public function test_un_archivo_demasiado_grande_se_explica_en_espanol(): void
    {
        $this->assertStringContainsString('pesa más de lo que permite el servidor', trans('validation.uploaded', ['attribute' => 'archivo']));
    }
}
