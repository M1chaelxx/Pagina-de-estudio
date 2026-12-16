<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\Ejercicio;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\Plan;
use App\Models\Suscripcion;
use App\Models\User;
use Database\Seeders\PlanSeeder;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Revisión de permisos: quién puede ver qué. Cada tipo de visitante contra cada pieza de contenido de pago.
 */
class AccesoContenidoTest extends TestCase
{
    use RefreshDatabase;

    private const VIDEO = 'videos/0b9f6a3e-1d2c-4b5a-8e7f-123456789abc.mp4';

    private Materia $materia;

    private Leccion $paga;

    private Leccion $gratis;

    private Ejercicio $ejercicio;

    private Documento $documento;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RoleSeeder::class, PlanSeeder::class]);
        Storage::fake('local');

        $profesor = $this->usuario('profesor');
        $this->materia = Materia::create(['nombre' => 'Matemática', 'slug' => 'matematica', 'icono' => '📐', 'publicada' => true, 'profesor_id' => $profesor->id]);

        Storage::disk('local')->put(self::VIDEO, 'bytes');
        Storage::disk('local')->put('ejercicios/guia.pdf', 'pdf');
        Storage::disk('local')->put('documentos/apunte.docx', 'doc');

        $this->paga = Leccion::create(['materia_id' => $this->materia->id, 'titulo' => 'Clase de pago', 'descripcion' => 'SECRETO-DESCRIPCION', 'publicada' => true, 'es_gratis' => false, 'video_archivo' => self::VIDEO]);
        $this->gratis = Leccion::create(['materia_id' => $this->materia->id, 'titulo' => 'Clase gratis', 'descripcion' => 'PUBLICO-DESCRIPCION', 'publicada' => true, 'es_gratis' => true, 'video_archivo' => self::VIDEO]);
        $this->ejercicio = Ejercicio::create(['leccion_id' => $this->paga->id, 'titulo' => 'SECRETO-EJERCICIO', 'enunciado' => 'SECRETO-ENUNCIADO', 'archivos' => ['ejercicios/guia.pdf'], 'publicado' => true]);
        $this->documento = Documento::create(['materia_id' => $this->materia->id, 'titulo' => 'SECRETO-DOCUMENTO', 'archivo' => 'documentos/apunte.docx', 'nombre_original' => 'apunte.docx', 'publicado' => true, 'con_marca_agua' => false]);
    }

    private function usuario(string $rol, array $extra = []): User
    {
        $u = User::factory()->create($extra);
        $u->assignRole($rol);

        return $u;
    }

    /** Un usuario de cada tipo de acceso: [tipo => ¿debe ver el contenido de pago?] */
    private function perfiles(): array
    {
        $suscriptor = $this->usuario('alumno', ['trial_hasta' => now()->subDay()]);
        Suscripcion::create(['user_id' => $suscriptor->id, 'plan_id' => Plan::first()->id, 'estado' => 'activa', 'mp_estado' => 'authorized', 'mp_preapproval_id' => 'pre-1', 'monto' => 5990, 'acceso_hasta' => now()->addDays(10)]);

        $cancelada = $this->usuario('alumno', ['trial_hasta' => now()->subDay()]);
        Suscripcion::create(['user_id' => $cancelada->id, 'plan_id' => Plan::first()->id, 'estado' => 'cancelada', 'mp_estado' => 'cancelled', 'mp_preapproval_id' => 'pre-2', 'monto' => 5990, 'acceso_hasta' => now()->addDays(5)]);

        $impaga = $this->usuario('alumno', ['trial_hasta' => now()->subDay()]);
        Suscripcion::create(['user_id' => $impaga->id, 'plan_id' => Plan::first()->id, 'estado' => 'activa', 'mp_estado' => 'authorized', 'mp_preapproval_id' => 'pre-3', 'monto' => 5990, 'acceso_hasta' => now()->subDays(10)]);

        $vencida = $this->usuario('alumno', ['trial_hasta' => now()->subDay()]);
        $canceladaVencida = $this->usuario('alumno', ['trial_hasta' => now()->subDay()]);
        Suscripcion::create(['user_id' => $canceladaVencida->id, 'plan_id' => Plan::first()->id, 'estado' => 'cancelada', 'mp_estado' => 'cancelled', 'mp_preapproval_id' => 'pre-4', 'monto' => 5990, 'acceso_hasta' => now()->subDays(5)]);

        return [
            'visitante' => [null, false],
            'sin confirmar el correo' => [$this->usuario('alumno', ['email_verified_at' => null, 'trial_hasta' => now()->addDays(7)]), false],
            'prueba vencida' => [$vencida, false],
            'suscripción impaga' => [$impaga, false],
            'cancelada y vencida' => [$canceladaVencida, false],
            'prueba vigente' => [$this->usuario('alumno', ['trial_hasta' => now()->addDays(3)]), true],
            'suscripción activa' => [$suscriptor, true],
            'cancelada con acceso pagado' => [$cancelada, true],
            'cortesía' => [$this->usuario('alumno', ['trial_hasta' => now()->subDay(), 'acceso_cortesia_hasta' => now()->addDays(3)]), true],
            'profesor' => [$this->usuario('profesor'), true],
            'administración' => [$this->usuario('admin'), true],
        ];
    }

    private function como(?User $usuario): self
    {
        $this->app['auth']->forgetGuards();
        $this->flushSession();

        return $usuario ? $this->actingAs($usuario) : $this;
    }

    public function test_el_contenido_de_pago_solo_lo_ve_quien_tiene_acceso(): void
    {
        foreach ($this->perfiles() as $nombre => [$usuario, $debeVer]) {
            $paginaDePago = $this->como($usuario)->get("/materias/matematica/clases/{$this->paga->id}")->assertOk();
            $html = $paginaDePago->getContent();
            $this->assertSame($debeVer, str_contains($html, 'SECRETO-DESCRIPCION'), "descripción de la clase de pago — {$nombre}");
            $this->assertSame($debeVer, str_contains($html, 'SECRETO-EJERCICIO'), "ejercicios — {$nombre}");
            $this->assertSame($debeVer, str_contains($html, '<video'), "reproductor — {$nombre}");
            $this->assertStringNotContainsString(self::VIDEO, $html, "la ruta interna del video no debe verse nunca — {$nombre}");

            $this->como($usuario)->get("/clases/{$this->paga->id}/video")->assertStatus($debeVer ? 200 : ($usuario ? 403 : 403));
            $this->como($usuario)->get("/ejercicios/{$this->ejercicio->id}/archivos/0")->assertStatus($debeVer ? 200 : ($usuario ? 403 : 302));
        }
    }

    public function test_los_documentos_y_el_foro_solo_son_para_quien_tiene_acceso(): void
    {
        foreach ($this->perfiles() as $nombre => [$usuario, $debeVer]) {
            $documentos = $this->como($usuario)->get('/documentos');
            $descarga = $this->como($usuario)->get("/documentos/{$this->documento->id}/descargar");
            $foro = $this->como($usuario)->get('/materias/matematica/foro');

            if ($debeVer) {
                $documentos->assertOk()->assertSee('SECRETO-DOCUMENTO');
                $descarga->assertOk();
                $foro->assertOk();
            } else {
                foreach ([$documentos, $descarga, $foro] as $respuesta) {
                    $this->assertTrue($respuesta->isRedirect(), "debe redirigir — {$nombre}");
                    $this->assertNotSame(200, $respuesta->status(), $nombre);
                }
                $this->assertStringNotContainsString('SECRETO-DOCUMENTO', $documentos->getContent());
            }
        }
    }

    public function test_la_clase_gratis_se_ve_para_todos_con_o_sin_cuenta(): void
    {
        foreach ($this->perfiles() as $nombre => [$usuario]) {
            $this->como($usuario)->get("/materias/matematica/clases/{$this->gratis->id}")->assertOk()->assertSee('PUBLICO-DESCRIPCION')->assertSee('<video', false);
            $this->como($usuario)->get("/clases/{$this->gratis->id}/video")->assertOk();
        }
    }

    public function test_el_contenido_sin_publicar_no_se_ve_ni_con_acceso_completo_de_alumno(): void
    {
        $alumno = $this->usuario('alumno', ['trial_hasta' => now()->addDays(3)]);
        $borrador = Leccion::create(['materia_id' => $this->materia->id, 'titulo' => 'Borrador', 'publicada' => false, 'video_archivo' => self::VIDEO]);
        $ejercicioOculto = Ejercicio::create(['leccion_id' => $this->gratis->id, 'titulo' => 'EJERCICIO-OCULTO', 'archivos' => ['ejercicios/guia.pdf'], 'publicado' => false]);
        $this->materia->update(['publicada' => false]);

        $this->actingAs($alumno);
        $this->get("/materias/matematica/clases/{$this->paga->id}")->assertNotFound();
        $this->get("/clases/{$borrador->id}/video")->assertNotFound();
        $this->get("/clases/{$this->paga->id}/video")->assertNotFound();
        $this->get("/ejercicios/{$this->ejercicio->id}/archivos/0")->assertNotFound();
        $this->get("/ejercicios/{$ejercicioOculto->id}/archivos/0")->assertNotFound();
        $this->get("/documentos/{$this->documento->id}/descargar")->assertNotFound();
        $this->get('/materias/matematica/foro')->assertNotFound();
    }

    public function test_un_alumno_no_entra_al_panel_de_administracion_ni_a_subir_videos(): void
    {
        $alumno = $this->usuario('alumno', ['trial_hasta' => now()->addDays(3)]);

        $this->actingAs($alumno);
        foreach (['/admin', '/admin/lecciones', '/admin/documentos', '/admin/usuarios', '/admin/pagos', '/admin/foro/preguntas'] as $ruta) {
            $this->get($ruta)->assertForbidden();
        }
        $this->postJson('/videos/subida', ['tipo' => 'video/mp4', 'tamano' => 1000])->assertForbidden();
    }

    public function test_un_profesor_no_entra_a_cobros_ni_usuarios(): void
    {
        $this->actingAs($this->usuario('profesor'));

        foreach (['/admin/planes', '/admin/suscripciones', '/admin/pagos', '/admin/usuarios', '/admin/mensajes'] as $ruta) {
            $this->get($ruta)->assertForbidden();
        }
    }
}
