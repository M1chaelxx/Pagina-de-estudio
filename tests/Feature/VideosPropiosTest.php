<?php

namespace Tests\Feature;

use App\Filament\Resources\Leccions\Pages\CreateLeccion;
use App\Filament\Resources\Leccions\Pages\EditLeccion;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\User;
use App\Services\SubidaDeVideos;
use Aws\Result;
use Aws\S3\S3Client;
use Database\Seeders\RoleSeeder;
use GuzzleHttp\Promise\Create;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class VideosPropiosTest extends TestCase
{
    use RefreshDatabase;

    private const CLAVE = 'videos/0b9f6a3e-1d2c-4b5a-8e7f-123456789abc.mp4';

    private array $historial = [];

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

    private function leccion(array $extra = []): Leccion
    {
        $materia = Materia::firstOrCreate(['slug' => 'mate'], ['nombre' => 'Mate', 'icono' => '📐', 'publicada' => true]);

        return Leccion::create($extra + ['materia_id' => $materia->id, 'titulo' => 'Límites', 'publicada' => true, 'es_gratis' => true]);
    }

    /** Configura un disco "r2" en la nube con claves falsas (las firmas se calculan sin conectarse). */
    private function nube(): void
    {
        config([
            'estudio.disco_archivos' => 'r2',
            'filesystems.disks.r2' => [
                'driver' => 's3', 'key' => 'clave', 'secret' => 'secreto', 'region' => 'auto', 'bucket' => 'estudio',
                'endpoint' => 'https://cuenta.r2.cloudflarestorage.com', 'use_path_style_endpoint' => true, 'throw' => true,
            ],
        ]);
        app('filesystem')->forgetDisk('r2');
    }

    private function clienteSimulado(array $respuestas): S3Client
    {
        return new S3Client([
            'version' => 'latest', 'region' => 'auto', 'endpoint' => 'https://cuenta.r2.cloudflarestorage.com',
            'use_path_style_endpoint' => true, 'credentials' => ['key' => 'k', 'secret' => 's'],
            'handler' => function ($comando) use (&$respuestas) {
                $this->historial[] = [$comando->getName(), $comando->toArray()];

                return Create::promiseFor(array_shift($respuestas) ?? new Result([]));
            },
        ]);
    }

    // ---------- Servicio ----------

    public function test_solo_se_aceptan_claves_de_video_propias(): void
    {
        $this->assertTrue(SubidaDeVideos::claveValida(self::CLAVE));
        $this->assertTrue(SubidaDeVideos::claveValida('videos/0b9f6a3e-1d2c-4b5a-8e7f-123456789abc.webm'));

        foreach (['documentos/a.pdf', 'videos/../.env', 'videos/x.mp4', 'videos/0b9f6a3e-1d2c-4b5a-8e7f-123456789abc.exe', '', null] as $mala) {
            $this->assertFalse(SubidaDeVideos::claveValida($mala), (string) $mala);
        }
    }

    public function test_hasta_100_mb_se_sube_en_un_solo_envio_con_enlace_firmado(): void
    {
        $this->nube();

        $plan = app(SubidaDeVideos::class)->iniciar('video/mp4', 50 * 1048576);

        $this->assertSame('simple', $plan['modo']);
        $this->assertTrue(SubidaDeVideos::claveValida($plan['clave']));
        $this->assertStringStartsWith('https://cuenta.r2.cloudflarestorage.com/estudio/'.$plan['clave'], $plan['url']);
        $this->assertStringContainsString('X-Amz-Signature=', $plan['url']);
        $this->assertStringContainsString('X-Amz-Expires=10800', $plan['url']);
    }

    public function test_un_video_grande_se_sube_por_partes(): void
    {
        $this->nube();
        $servicio = new SubidaDeVideos($this->clienteSimulado([new Result(['UploadId' => 'subida-1'])]));

        $plan = $servicio->iniciar('video/webm', 700 * 1048576);

        $this->assertSame('partes', $plan['modo']);
        $this->assertSame('subida-1', $plan['subida']);
        $this->assertSame(16 * 1048576, $plan['tamano_parte']);
        $this->assertSame(44, $plan['total_partes']); // 700 MB / 16 MB, redondeado hacia arriba
        $this->assertStringEndsWith('.webm', $plan['clave']);
        $this->assertSame('CreateMultipartUpload', $this->historial[0][0]);
        $this->assertSame('video/webm', $this->historial[0][1]['ContentType']);

        $url = $servicio->firmarParte($plan['clave'], 'subida-1', 3);
        $this->assertStringContainsString('partNumber=3', $url);
        $this->assertStringContainsString('uploadId=subida-1', $url);
    }

    public function test_al_completar_las_partes_se_envian_ordenadas(): void
    {
        $this->nube();
        $servicio = new SubidaDeVideos($this->clienteSimulado([new Result([])]));

        $servicio->completar(self::CLAVE, 'subida-1', [['numero' => 2, 'etag' => '"b"'], ['numero' => 1, 'etag' => '"a"']]);

        [$nombre, $datos] = $this->historial[0];
        $this->assertSame('CompleteMultipartUpload', $nombre);
        $this->assertSame([['PartNumber' => 1, 'ETag' => '"a"'], ['PartNumber' => 2, 'ETag' => '"b"']], $datos['MultipartUpload']['Parts']);
    }

    public function test_rechaza_tipos_y_tamanos_invalidos_y_claves_ajenas(): void
    {
        $this->nube();
        $servicio = app(SubidaDeVideos::class);

        foreach ([['video/avi', 1000], ['video/mp4', 0], ['video/mp4', 4 * 1073741824]] as [$tipo, $tamano]) {
            try {
                $servicio->iniciar($tipo, $tamano);
                $this->fail("Debió rechazar $tipo / $tamano");
            } catch (InvalidArgumentException $e) {
                $this->assertNotEmpty($e->getMessage());
            }
        }

        $this->expectException(InvalidArgumentException::class);
        $servicio->firmarParte('documentos/secreto.pdf', 'x', 1);
    }

    public function test_el_enlace_de_reproduccion_dura_dos_horas(): void
    {
        $this->nube();

        $url = app(SubidaDeVideos::class)->urlReproduccion(self::CLAVE);

        $this->assertStringContainsString('X-Amz-Expires=7200', $url);
        $this->assertStringContainsString(self::CLAVE, $url);
    }

    public function test_con_archivos_locales_la_subida_pasa_por_el_servidor(): void
    {
        $plan = app(SubidaDeVideos::class)->iniciar('video/mp4', 1000);

        $this->assertSame('servidor', $plan['modo']);
    }

    // ---------- Rutas de subida ----------

    public function test_solo_el_equipo_puede_subir_videos(): void
    {
        $datos = ['tipo' => 'video/mp4', 'tamano' => 1000];

        $this->postJson('/videos/subida', $datos)->assertUnauthorized();

        $this->actingAs($this->usuario('alumno'))->postJson('/videos/subida', $datos)->assertForbidden();
        $this->postJson('/videos/subida/servidor')->assertForbidden();

        $this->actingAs($this->usuario('profesor'))->postJson('/videos/subida', $datos)->assertOk()->assertJsonPath('modo', 'servidor');
        $this->actingAs($this->usuario('admin'))->postJson('/videos/subida', $datos)->assertOk();
    }

    public function test_la_ruta_de_inicio_valida_los_datos(): void
    {
        $this->actingAs($this->usuario('admin'));

        $this->postJson('/videos/subida', ['tipo' => 'video/avi', 'tamano' => 1000])->assertStatus(422)->assertJsonStructure(['mensaje']);
        $this->postJson('/videos/subida', [])->assertStatus(422);
        $this->postJson('/videos/subida/parte', ['clave' => 'documentos/x.pdf', 'subida' => 'a', 'numero' => 1])->assertStatus(422)->assertJsonStructure(['mensaje']);
    }

    public function test_subida_local_guarda_el_video_y_rechaza_otros_archivos(): void
    {
        Storage::fake('local');
        $this->actingAs($this->usuario('profesor'));

        $respuesta = $this->postJson('/videos/subida/servidor', ['video' => UploadedFile::fake()->create('clase.mp4', 500, 'video/mp4')])->assertOk();

        $clave = $respuesta->json('clave');
        $this->assertTrue(SubidaDeVideos::claveValida($clave));
        Storage::disk('local')->assertExists($clave);

        $this->postJson('/videos/subida/servidor', ['video' => UploadedFile::fake()->create('virus.exe', 10, 'application/x-msdownload')])->assertStatus(422);
        $this->postJson('/videos/subida/servidor', ['video' => UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf')])->assertStatus(422);
    }

    // ---------- Reproducción ----------

    public function test_el_video_local_solo_lo_ve_quien_tiene_acceso(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(self::CLAVE, 'bytes-del-video');
        $gratis = $this->leccion(['video_archivo' => self::CLAVE, 'es_gratis' => true]);
        $paga = $this->leccion(['video_archivo' => self::CLAVE, 'es_gratis' => false, 'titulo' => 'De pago']);

        $this->get(route('lecciones.video', $gratis))->assertOk()->assertHeader('content-type', 'video/mp4');
        $this->get(route('lecciones.video', $paga))->assertForbidden();
        $vencido = User::factory()->create(['trial_hasta' => now()->subDay()]);
        $vencido->assignRole('alumno');
        $this->actingAs($vencido)->get(route('lecciones.video', $paga))->assertForbidden();

        $suscriptor = User::factory()->create(['trial_hasta' => now()->subDay(), 'acceso_cortesia_hasta' => now()->addDay()]);
        $suscriptor->assignRole('alumno');
        $this->actingAs($suscriptor)->get(route('lecciones.video', $paga))->assertOk();
    }

    public function test_no_se_entrega_video_de_clases_sin_publicar_o_sin_archivo(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(self::CLAVE, 'x');
        $this->actingAs($this->usuario('admin'));

        $this->get(route('lecciones.video', $this->leccion(['video_archivo' => self::CLAVE, 'publicada' => false])))->assertNotFound();
        $this->get(route('lecciones.video', $this->leccion(['video_archivo' => null, 'titulo' => 'Sin video'])))->assertNotFound();
        $this->get(route('lecciones.video', $this->leccion(['video_archivo' => 'videos/0b9f6a3e-1d2c-4b5a-8e7f-123456789000.mp4', 'titulo' => 'Archivo perdido'])))->assertNotFound();
    }

    public function test_en_la_nube_se_redirige_a_un_enlace_temporal(): void
    {
        $this->nube();
        $leccion = $this->leccion(['video_archivo' => self::CLAVE]);
        $this->mock(SubidaDeVideos::class, function ($m) {
            $m->shouldReceive('existe')->andReturn(true);
            $m->shouldReceive('urlReproduccion')->with(self::CLAVE)->andReturn('https://r2.test/video?firma=1');
        });

        $this->get(route('lecciones.video', $leccion))->assertRedirect('https://r2.test/video?firma=1');
    }

    // ---------- Página de la clase ----------

    public function test_la_clase_muestra_el_reproductor_propio_con_enlace_temporal_en_la_nube(): void
    {
        $this->nube();
        $leccion = $this->leccion(['video_archivo' => self::CLAVE]);
        $this->mock(SubidaDeVideos::class, function ($m) {
            $m->shouldReceive('existe')->andReturn(true);
            $m->shouldReceive('urlReproduccion')->andReturn('https://r2.test/video?firma=1');
        });

        $this->get(route('lecciones.show', ['slug' => 'mate', 'leccion' => $leccion->id]))
            ->assertOk()
            ->assertSee('<video', false)
            ->assertSee('https://r2.test/video?firma=1', false)
            ->assertDontSee('<iframe', false);
    }

    public function test_la_clase_cerrada_no_filtra_el_enlace_del_video(): void
    {
        $this->nube();
        $leccion = $this->leccion(['video_archivo' => self::CLAVE, 'es_gratis' => false]);
        $this->mock(SubidaDeVideos::class, function ($m) {
            $m->shouldReceive('urlReproduccion')->never();
        });

        $this->get(route('lecciones.show', ['slug' => 'mate', 'leccion' => $leccion->id]))
            ->assertOk()
            ->assertDontSee('<video', false)
            ->assertDontSee(self::CLAVE, false);
    }

    public function test_en_disco_local_el_reproductor_apunta_a_la_ruta_del_sitio(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(self::CLAVE, 'x');
        $leccion = $this->leccion(['video_archivo' => self::CLAVE]);

        $this->get(route('lecciones.show', ['slug' => 'mate', 'leccion' => $leccion->id]))
            ->assertOk()
            ->assertSee('<video', false)
            ->assertSee(route('lecciones.video', $leccion), false);
    }

    public function test_el_video_propio_tiene_prioridad_sobre_el_de_stream(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(self::CLAVE, 'x');
        $leccion = $this->leccion(['video_archivo' => self::CLAVE, 'video_id' => '5d5bc37ffcf54c9b82e996823bffbb81']);

        $this->get(route('lecciones.show', ['slug' => 'mate', 'leccion' => $leccion->id]))
            ->assertSee('<video', false)
            ->assertDontSee('<iframe', false);
    }

    public function test_el_alumno_ve_su_nombre_flotando_sobre_el_video_y_el_visitante_no(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(self::CLAVE, 'x');
        $leccion = $this->leccion(['video_archivo' => self::CLAVE]);
        $url = route('lecciones.show', ['slug' => 'mate', 'leccion' => $leccion->id]);

        $this->get($url)->assertOk()->assertDontSee('id="marca-video"', false);

        $alumno = User::factory()->create(['name' => 'Ana <b>Gómez</b>']);
        $alumno->assignRole('alumno');

        $this->actingAs($alumno)->get($url)
            ->assertOk()
            ->assertSee('id="marca-video"', false)
            ->assertSee('Ana &lt;b&gt;Gómez&lt;/b&gt;', false); // el nombre se escapa: no se puede inyectar HTML
    }

    // ---------- Panel ----------

    public function test_el_panel_guarda_un_video_subido_y_rechaza_claves_inventadas(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put(self::CLAVE, 'x');
        $this->actingAs($this->usuario('admin'));
        $materia = Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐']);

        Livewire::test(CreateLeccion::class)
            ->fillForm(['materia_id' => $materia->id, 'titulo' => 'Mala', 'orden' => 1, 'video_archivo' => 'documentos/secreto.pdf'])
            ->call('create')
            ->assertHasFormErrors(['video_archivo']);

        Livewire::test(CreateLeccion::class)
            ->fillForm(['materia_id' => $materia->id, 'titulo' => 'Inexistente', 'orden' => 1, 'video_archivo' => 'videos/0b9f6a3e-1d2c-4b5a-8e7f-123456789000.mp4'])
            ->call('create')
            ->assertHasFormErrors(['video_archivo']);

        Livewire::test(CreateLeccion::class)
            ->fillForm(['materia_id' => $materia->id, 'titulo' => 'Buena', 'orden' => 1, 'video_archivo' => self::CLAVE, 'video_nombre' => 'clase.mp4', 'video_tamano' => 12345])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('lecciones', ['titulo' => 'Buena', 'video_archivo' => self::CLAVE, 'video_nombre' => 'clase.mp4', 'video_tamano' => 12345]);

        // El mismo archivo no puede asignarse a otra clase.
        Livewire::test(CreateLeccion::class)
            ->fillForm(['materia_id' => $materia->id, 'titulo' => 'Copia', 'orden' => 2, 'video_archivo' => self::CLAVE])
            ->call('create')
            ->assertHasFormErrors(['video_archivo']);
    }

    public function test_editar_otros_datos_no_vuelve_a_exigir_el_archivo(): void
    {
        Storage::fake('local'); // el archivo ya no está, pero la clase no cambió de video
        $this->actingAs($this->usuario('admin'));
        $leccion = $this->leccion(['video_archivo' => self::CLAVE]);

        Livewire::test(EditLeccion::class, ['record' => $leccion->getKey()])
            ->fillForm(['titulo' => 'Nuevo título'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Nuevo título', $leccion->fresh()->titulo);
    }

    // ---------- Limpieza de archivos ----------

    public function test_al_cambiar_o_quitar_o_borrar_la_clase_se_borra_el_archivo_viejo(): void
    {
        Storage::fake('local');
        $otra = 'videos/11111111-1d2c-4b5a-8e7f-123456789abc.mp4';
        Storage::disk('local')->put(self::CLAVE, 'a');
        Storage::disk('local')->put($otra, 'b');
        $leccion = $this->leccion(['video_archivo' => self::CLAVE]);

        $leccion->update(['video_archivo' => $otra]);
        Storage::disk('local')->assertMissing(self::CLAVE);
        Storage::disk('local')->assertExists($otra);

        $leccion->update(['titulo' => 'Solo cambia el título']);
        Storage::disk('local')->assertExists($otra);

        $leccion->delete();
        Storage::disk('local')->assertMissing($otra);
    }

    public function test_el_comando_de_limpieza_solo_borra_videos_viejos_y_sin_uso(): void
    {
        Storage::fake('local');
        $viejo = 'videos/22222222-1d2c-4b5a-8e7f-123456789abc.mp4';
        $reciente = 'videos/33333333-1d2c-4b5a-8e7f-123456789abc.mp4';
        Storage::disk('local')->put(self::CLAVE, 'en uso');
        Storage::disk('local')->put($viejo, 'huerfano');
        Storage::disk('local')->put($reciente, 'recien subido');
        touch(Storage::disk('local')->path(self::CLAVE), now()->subDays(3)->getTimestamp());
        touch(Storage::disk('local')->path($viejo), now()->subDays(3)->getTimestamp());
        $this->leccion(['video_archivo' => self::CLAVE]);

        $this->artisan('estudio:limpiar-videos')->expectsOutputToContain('1 videos huérfanos')->assertSuccessful();
        Storage::disk('local')->assertExists($viejo);

        $this->artisan('estudio:limpiar-videos', ['--borrar' => true])->assertSuccessful();
        Storage::disk('local')->assertMissing($viejo);
        Storage::disk('local')->assertExists(self::CLAVE);
        Storage::disk('local')->assertExists($reciente);
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }
}
