<?php

namespace Tests\Feature;

use App\Filament\Resources\Hilos\Pages\ListHilos;
use App\Filament\Resources\Respuestas\Pages\ListRespuestas;
use App\Models\ForoReporte;
use App\Models\Hilo;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\Respuesta;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ForoTest extends TestCase
{
    use RefreshDatabase;

    private Materia $materia;

    private User $profesor;

    private User $alumno;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->profesor = $this->usuario('profesor', ['name' => 'Profe Marta']);
        $this->alumno = $this->usuario('alumno', ['name' => 'Ana Alumna']);
        $this->materia = Materia::create(['nombre' => 'Matemática I', 'slug' => 'matematica-i', 'icono' => '📐', 'publicada' => true, 'profesor_id' => $this->profesor->id]);
    }

    private function usuario(string $rol, array $extra = []): User
    {
        $u = User::factory()->create($extra);
        $u->assignRole($rol);

        return $u;
    }

    private function hilo(?User $autor = null, array $extra = []): Hilo
    {
        return Hilo::create($extra + [
            'materia_id' => $this->materia->id,
            'user_id' => ($autor ?? $this->alumno)->id,
            'titulo' => '¿Cómo se resuelve este límite?',
            'cuerpo' => 'No entiendo el paso del desarrollo.',
        ]);
    }

    private function respuesta(Hilo $hilo, ?User $autor = null, array $extra = []): Respuesta
    {
        return Respuesta::create($extra + ['hilo_id' => $hilo->id, 'user_id' => ($autor ?? $this->profesor)->id, 'cuerpo' => 'Usa L\'Hôpital.']);
    }

    private function url(string $extra = ''): string
    {
        return '/materias/matematica-i/foro'.$extra;
    }

    // ---------- Acceso ----------

    public function test_solo_entran_al_foro_los_usuarios_con_acceso(): void
    {
        $this->get($this->url())->assertRedirect('/ingresar');

        $sinAcceso = $this->usuario('alumno', ['trial_hasta' => now()->subDay()]);
        $this->actingAs($sinAcceso)->get($this->url())->assertRedirect('/suscripcion');

        $this->actingAs($this->alumno)->get($this->url())->assertOk()->assertSee('Foro de Matemática I');
    }

    public function test_el_foro_de_una_materia_sin_publicar_no_existe(): void
    {
        $this->materia->update(['publicada' => false]);

        $this->actingAs($this->alumno)->get($this->url())->assertNotFound();
    }

    // ---------- Preguntar ----------

    public function test_un_alumno_publica_una_pregunta_y_la_ve_publicada(): void
    {
        $leccion = Leccion::create(['materia_id' => $this->materia->id, 'titulo' => 'Límites', 'publicada' => true]);

        $this->actingAs($this->alumno)->post($this->url(), ['titulo' => 'Duda con límites', 'cuerpo' => 'No entiendo el paso 2.', 'leccion_id' => $leccion->id])
            ->assertRedirect();

        $hilo = Hilo::firstOrFail();
        $this->assertSame($this->alumno->id, $hilo->user_id);
        $this->assertSame($leccion->id, $hilo->leccion_id);

        $this->actingAs($this->alumno)->get($this->url())->assertSee('Duda con límites')->assertSee('Límites');
        $this->get($this->url("/{$hilo->id}"))->assertOk()->assertSee('No entiendo el paso 2.');
    }

    public function test_la_pregunta_se_valida(): void
    {
        $this->actingAs($this->alumno);
        $otra = Materia::create(['nombre' => 'Física', 'slug' => 'fisica', 'icono' => '⚛', 'publicada' => true]);
        $ajena = Leccion::create(['materia_id' => $otra->id, 'titulo' => 'Otra', 'publicada' => true]);

        $this->post($this->url(), ['titulo' => 'x', 'cuerpo' => 'corto'])->assertSessionHasErrors(['titulo', 'cuerpo']);
        $this->post($this->url(), ['titulo' => str_repeat('a', 151), 'cuerpo' => str_repeat('b', 5001)])->assertSessionHasErrors(['titulo', 'cuerpo']);
        $this->post($this->url(), ['titulo' => 'Título válido', 'cuerpo' => 'Cuerpo válido largo', 'leccion_id' => $ajena->id])->assertSessionHasErrors('leccion_id');
        $this->assertSame(0, Hilo::count());
    }

    public function test_un_usuario_silenciado_no_puede_publicar(): void
    {
        $this->alumno->update(['foro_silenciado' => true]);
        $hilo = $this->hilo($this->usuario('alumno'));

        $this->actingAs($this->alumno)->get($this->url('/nueva'))->assertRedirect($this->url())->assertSessionHas('aviso');
        $this->get($this->url())->assertOk()->assertDontSee('Hacer una pregunta')->assertSee('solo puede leer el foro');
        $this->post($this->url(), ['titulo' => 'Hola mundo', 'cuerpo' => 'Texto suficientemente largo'])->assertForbidden();
        $this->post($this->url("/{$hilo->id}/respuestas"), ['cuerpo' => 'Respuesta'])->assertForbidden();
        $this->get($this->url("/{$hilo->id}"))->assertOk()->assertSee('no puede publicar'); // sí puede leer
    }

    public function test_el_texto_se_muestra_escapado(): void
    {
        $hilo = $this->hilo(null, ['titulo' => 'Hola <script>alert(1)</script>', 'cuerpo' => '<img src=x onerror=alert(2)>']);

        $html = $this->actingAs($this->alumno)->get($this->url("/{$hilo->id}"))->assertOk()->getContent();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringNotContainsString('<img src=x', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(2)&gt;', $html);
    }

    public function test_una_pregunta_de_otra_materia_no_se_abre_con_el_slug_equivocado(): void
    {
        Materia::create(['nombre' => 'Física', 'slug' => 'fisica', 'icono' => '⚛', 'publicada' => true]);
        $hilo = $this->hilo();

        $this->actingAs($this->alumno)->get("/materias/fisica/foro/{$hilo->id}")->assertNotFound();
    }

    // ---------- Responder ----------

    public function test_se_responde_y_la_pregunta_sube_en_el_listado(): void
    {
        $vieja = $this->hilo(null, ['titulo' => 'Pregunta vieja', 'ultima_actividad_en' => now()->subDays(3)]);
        $this->hilo(null, ['titulo' => 'Pregunta nueva', 'ultima_actividad_en' => now()->subDay()]);

        $this->actingAs($this->profesor)->post($this->url("/{$vieja->id}/respuestas"), ['cuerpo' => 'Mira el ejemplo 3.'])->assertRedirect();

        $this->assertSame(1, $vieja->respuestas()->count());
        $this->actingAs($this->alumno)->get($this->url())->assertSeeInOrder(['Pregunta vieja', 'Pregunta nueva']);
        $this->get($this->url("/{$vieja->id}"))->assertSee('Equipo docente')->assertSee('Mira el ejemplo 3.');
    }

    public function test_una_pregunta_cerrada_solo_admite_respuestas_del_equipo(): void
    {
        $hilo = $this->hilo(null, ['cerrado' => true]);

        $this->actingAs($this->alumno)->post($this->url("/{$hilo->id}/respuestas"), ['cuerpo' => 'Yo también'])->assertForbidden();
        $this->actingAs($this->profesor)->post($this->url("/{$hilo->id}/respuestas"), ['cuerpo' => 'Cierro con esto'])->assertRedirect();
        $this->assertSame(1, $hilo->respuestas()->count());
    }

    // ---------- Solución ----------

    public function test_quien_pregunto_marca_la_solucion_y_otros_no_pueden(): void
    {
        $hilo = $this->hilo();
        $respuesta = $this->respuesta($hilo);
        $intruso = $this->usuario('alumno');

        $this->actingAs($intruso)->post("/foro/respuestas/{$respuesta->id}/solucion")->assertForbidden();

        $this->actingAs($this->alumno)->post("/foro/respuestas/{$respuesta->id}/solucion")->assertRedirect();
        $this->assertTrue($hilo->fresh()->estaResuelto());
        $this->assertNotNull($hilo->fresh()->resuelto_en);
        $this->get($this->url())->assertSee('Resuelta');

        $this->post("/foro/respuestas/{$respuesta->id}/solucion"); // de nuevo: se quita
        $this->assertFalse($hilo->fresh()->estaResuelto());
    }

    public function test_el_profesor_de_la_materia_tambien_puede_marcar_la_solucion(): void
    {
        $hilo = $this->hilo();
        $respuesta = $this->respuesta($hilo, $this->usuario('alumno'));

        $this->actingAs($this->profesor)->post("/foro/respuestas/{$respuesta->id}/solucion")->assertRedirect();

        $this->assertSame($respuesta->id, $hilo->fresh()->solucion_id);
    }

    public function test_si_se_borra_u_oculta_la_solucion_la_pregunta_deja_de_estar_resuelta(): void
    {
        $hilo = $this->hilo();
        $a = $this->respuesta($hilo);
        $b = $this->respuesta($hilo);

        $hilo->update(['solucion_id' => $a->id, 'resuelto_en' => now()]);
        $this->actingAs($this->profesor)->post("/foro/respuestas/{$a->id}/ocultar");
        $this->assertFalse($hilo->fresh()->estaResuelto());

        $hilo->update(['solucion_id' => $b->id, 'resuelto_en' => now()]);
        $b->delete();
        $this->assertFalse($hilo->fresh()->estaResuelto());
    }

    public function test_una_respuesta_oculta_no_puede_ser_la_solucion(): void
    {
        $hilo = $this->hilo();
        $respuesta = $this->respuesta($hilo, null, ['oculta' => true]);

        $this->actingAs($this->alumno)->post("/foro/respuestas/{$respuesta->id}/solucion")->assertNotFound();
    }

    // ---------- Moderación ----------

    public function test_solo_el_equipo_de_la_materia_modera(): void
    {
        $hilo = $this->hilo();
        $otroProfesor = $this->usuario('profesor');
        $admin = $this->usuario('admin');

        foreach (['fijar', 'cerrar', 'ocultar'] as $accion) {
            $this->actingAs($this->alumno)->post("/foro/hilos/{$hilo->id}/{$accion}")->assertForbidden();
            $this->actingAs($otroProfesor)->post("/foro/hilos/{$hilo->id}/{$accion}")->assertForbidden();
        }

        $this->actingAs($this->profesor)->post("/foro/hilos/{$hilo->id}/fijar")->assertRedirect();
        $this->actingAs($admin)->post("/foro/hilos/{$hilo->id}/cerrar")->assertRedirect();

        $hilo->refresh();
        $this->assertTrue($hilo->fijado);
        $this->assertTrue($hilo->cerrado);
    }

    public function test_una_pregunta_oculta_solo_la_ve_el_equipo(): void
    {
        $hilo = $this->hilo(null, ['titulo' => 'Pregunta polémica', 'oculto' => true]);
        $otroAlumno = $this->usuario('alumno');

        $this->actingAs($otroAlumno)->get($this->url())->assertDontSee('Pregunta polémica');
        $this->get($this->url("/{$hilo->id}"))->assertNotFound();
        $this->post($this->url("/{$hilo->id}/respuestas"), ['cuerpo' => 'Hola'])->assertNotFound();

        $this->actingAs($this->profesor)->get($this->url())->assertSee('Pregunta polémica')->assertSee('Oculta');
        $this->get($this->url("/{$hilo->id}"))->assertOk();
    }

    public function test_una_respuesta_oculta_solo_la_ve_el_equipo(): void
    {
        $hilo = $this->hilo();
        $this->respuesta($hilo, null, ['cuerpo' => 'Respuesta tóxica', 'oculta' => true]);

        $this->actingAs($this->alumno)->get($this->url("/{$hilo->id}"))->assertDontSee('Respuesta tóxica');
        $this->actingAs($this->profesor)->get($this->url("/{$hilo->id}"))->assertSee('Respuesta tóxica');
    }

    // ---------- Borrar ----------

    public function test_el_autor_borra_su_pregunta_solo_si_nadie_respondio(): void
    {
        $sinRespuestas = $this->hilo();
        $conRespuestas = $this->hilo();
        $this->respuesta($conRespuestas);

        $this->actingAs($this->alumno)->delete("/foro/hilos/{$sinRespuestas->id}")->assertRedirect();
        $this->assertNull(Hilo::find($sinRespuestas->id));

        $this->delete("/foro/hilos/{$conRespuestas->id}")->assertForbidden();
        $this->actingAs($this->profesor)->delete("/foro/hilos/{$conRespuestas->id}")->assertRedirect();
        $this->assertNull(Hilo::find($conRespuestas->id));
        $this->assertSame(0, Respuesta::count());
    }

    public function test_cada_uno_borra_solo_sus_respuestas(): void
    {
        $hilo = $this->hilo();
        $mia = $this->respuesta($hilo, $this->alumno);
        $ajena = $this->respuesta($hilo, $this->usuario('alumno'));

        $this->actingAs($this->alumno)->delete("/foro/respuestas/{$ajena->id}")->assertForbidden();
        $this->delete("/foro/respuestas/{$mia->id}")->assertRedirect();
        $this->assertNull(Respuesta::find($mia->id));

        $this->actingAs($this->profesor)->delete("/foro/respuestas/{$ajena->id}")->assertRedirect();
        $this->assertSame(0, Respuesta::count());
    }

    // ---------- Reportes ----------

    public function test_los_reportes_cuentan_una_vez_por_persona_y_no_se_reporta_lo_propio(): void
    {
        $hilo = $this->hilo();
        $otro = $this->usuario('alumno');

        $this->actingAs($this->alumno)->post("/foro/hilos/{$hilo->id}/reportar")->assertForbidden();

        $this->actingAs($otro)->post("/foro/hilos/{$hilo->id}/reportar")->assertRedirect();
        $this->post("/foro/hilos/{$hilo->id}/reportar")->assertRedirect(); // duplicado
        $this->assertSame(1, $hilo->fresh()->reportes);

        $this->actingAs($this->usuario('alumno'))->post("/foro/hilos/{$hilo->id}/reportar");
        $this->assertSame(2, $hilo->fresh()->reportes);

        // El equipo ve el contador y, al ocultar, se limpian los reportes.
        $this->actingAs($this->profesor)->get($this->url("/{$hilo->id}"))->assertSee('2 reportes');
        $this->post("/foro/hilos/{$hilo->id}/ocultar");
        $this->assertSame(0, $hilo->fresh()->reportes);
        $this->assertSame(0, ForoReporte::count());
    }

    public function test_tambien_se_reportan_respuestas(): void
    {
        $hilo = $this->hilo();
        $respuesta = $this->respuesta($hilo);

        $this->actingAs($this->alumno)->post("/foro/respuestas/{$respuesta->id}/reportar")->assertRedirect();

        $this->assertSame(1, $respuesta->fresh()->reportes);
    }

    // ---------- Listado ----------

    public function test_el_listado_filtra_busca_y_pone_las_fijadas_primero(): void
    {
        $this->hilo(null, ['titulo' => 'Derivadas del seno']);
        $resuelta = $this->hilo(null, ['titulo' => 'Integral por partes']);
        $resuelta->update(['solucion_id' => $this->respuesta($resuelta)->id]);
        $this->hilo(null, ['titulo' => 'Aviso importante', 'fijado' => true, 'ultima_actividad_en' => now()->subYear()]);

        $this->actingAs($this->alumno);
        $this->get($this->url())->assertSeeInOrder(['Aviso importante', 'Derivadas del seno']);
        $this->get($this->url('?q=integral'))->assertSee('Integral por partes')->assertDontSee('Derivadas del seno');
        $this->get($this->url('?estado=resueltas'))->assertSee('Integral por partes')->assertDontSee('Derivadas del seno');
        $this->get($this->url('?estado=sin_respuestas'))->assertSee('Derivadas del seno')->assertDontSee('Integral por partes');
    }

    // ---------- Enlaces desde el resto del sitio ----------

    public function test_la_materia_y_la_clase_enlazan_al_foro(): void
    {
        $leccion = Leccion::create(['materia_id' => $this->materia->id, 'titulo' => 'Límites', 'publicada' => true, 'es_gratis' => true]);
        $this->hilo(null, ['leccion_id' => $leccion->id]);

        $this->get('/materias/matematica-i')->assertDontSee('Foro de la materia');

        $this->actingAs($this->alumno);
        $this->get('/materias/matematica-i')->assertSee('Foro de la materia');
        $this->get("/materias/matematica-i/clases/{$leccion->id}")->assertSee('Dudas de esta clase')->assertSee('1 pregunta');

        $sinAcceso = $this->usuario('alumno', ['trial_hasta' => now()->subDay()]);
        $this->actingAs($sinAcceso)->get("/materias/matematica-i/clases/{$leccion->id}")->assertDontSee('Dudas de esta clase');
    }

    // ---------- Panel ----------

    public function test_el_panel_muestra_a_cada_profesor_solo_el_foro_de_sus_materias(): void
    {
        $otraMateria = Materia::create(['nombre' => 'Física', 'slug' => 'fisica', 'icono' => '⚛', 'publicada' => true, 'profesor_id' => $this->usuario('profesor')->id]);
        $mio = $this->hilo();
        $ajeno = Hilo::create(['materia_id' => $otraMateria->id, 'user_id' => $this->alumno->id, 'titulo' => 'Duda de física', 'cuerpo' => 'Texto de la duda']);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->profesor);

        Livewire::test(ListHilos::class)->assertCanSeeTableRecords([$mio])->assertCanNotSeeTableRecords([$ajeno]);
        Livewire::test(ListRespuestas::class)->assertSuccessful();
    }

    public function test_el_panel_permite_fijar_ocultar_y_descartar_reportes(): void
    {
        $hilo = $this->hilo(null, ['reportes' => 3]);
        ForoReporte::create(['user_id' => $this->alumno->id, 'tipo' => 'hilo', 'objetivo_id' => $hilo->id]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->profesor);

        Livewire::test(ListHilos::class)->callTableAction('fijar', $hilo);
        $this->assertTrue($hilo->fresh()->fijado);

        Livewire::test(ListHilos::class)->callTableAction('descartar', $hilo);
        $this->assertSame(0, $hilo->fresh()->reportes);

        Livewire::test(ListHilos::class)->callTableAction('ocultar', $hilo);
        $this->assertTrue($hilo->fresh()->oculto);
    }

    public function test_el_panel_modera_respuestas(): void
    {
        $hilo = $this->hilo();
        $respuesta = $this->respuesta($hilo, $this->alumno, ['reportes' => 2]);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($this->profesor);

        Livewire::test(ListRespuestas::class)->assertCanSeeTableRecords([$respuesta])->callTableAction('ocultar', $respuesta);

        $this->assertTrue($respuesta->fresh()->oculta);
        $this->assertSame(0, $respuesta->fresh()->reportes);
    }
}
