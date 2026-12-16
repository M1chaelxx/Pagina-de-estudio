<?php

namespace Tests\Feature;

use App\Filament\Resources\Leccions\Pages\CreateLeccion;
use App\Models\Documento;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\User;
use App\Support\Archivos;
use App\Support\VideoStream;
use Database\Seeders\RoleSeeder;
use Filament\Facades\Filament;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Mockery;
use Tests\TestCase;

class CloudflareTest extends TestCase
{
    use RefreshDatabase;

    private const VIDEO = '5d5bc37ffcf54c9b82e996823bffbb81';

    private $clavePrivada;

    private string $pem;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);

        $this->clavePrivada = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($this->clavePrivada, $pem);
        $this->pem = $pem;
    }

    private function configurarStream(?string $codigo = null): void
    {
        config([
            'estudio.stream.key_id' => 'clave-de-prueba',
            'estudio.stream.private_key' => base64_encode($this->pem),
            'estudio.stream.customer_code' => $codigo,
        ]);
    }

    private function leccion(array $extra = []): Leccion
    {
        $materia = Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐', 'publicada' => true]);

        return Leccion::create($extra + ['materia_id' => $materia->id, 'titulo' => 'Límites', 'publicada' => true, 'es_gratis' => true, 'video_id' => self::VIDEO]);
    }

    private function usuario(string $rol): User
    {
        $u = User::factory()->create();
        $u->assignRole($rol);

        return $u;
    }

    // ---------- Videos ----------

    public function test_el_token_esta_firmado_y_trae_los_datos_correctos(): void
    {
        $this->configurarStream();

        $token = VideoStream::token(self::VIDEO, 120);
        [$cabecera, $carga, $firma] = explode('.', $token);

        $decodificar = fn ($t) => json_decode(base64_decode(strtr($t, '-_', '+/')), true);
        $this->assertSame(['alg' => 'RS256', 'kid' => 'clave-de-prueba'], $decodificar($cabecera));

        $datos = $decodificar($carga);
        $this->assertSame(self::VIDEO, $datos['sub']);
        $this->assertSame('clave-de-prueba', $datos['kid']);
        $this->assertEqualsWithDelta(time() + 7200, $datos['exp'], 5);
        $this->assertLessThan(time(), $datos['nbf']);

        $publica = openssl_pkey_get_details($this->clavePrivada)['key'];
        $this->assertSame(1, openssl_verify($cabecera.'.'.$carga, base64_decode(strtr($firma, '-_', '+/')), $publica, OPENSSL_ALGO_SHA256));
    }

    public function test_la_url_del_reproductor(): void
    {
        $this->assertNull(VideoStream::urlReproductor(self::VIDEO), 'sin configurar no hay reproductor');

        $this->configurarStream();
        $this->assertStringStartsWith('https://iframe.videodelivery.net/', VideoStream::urlReproductor(self::VIDEO));
        $this->assertNull(VideoStream::urlReproductor('no-es-un-id'));
        $this->assertNull(VideoStream::urlReproductor(null));

        $this->configurarStream('abc123');
        $url = VideoStream::urlReproductor(self::VIDEO);
        $this->assertStringStartsWith('https://customer-abc123.cloudflarestream.com/', $url);
        $this->assertStringEndsWith('/iframe', $url);
    }

    public function test_la_clave_tambien_se_acepta_como_pem_directo(): void
    {
        config(['estudio.stream.key_id' => 'k', 'estudio.stream.private_key' => $this->pem]);

        $this->assertCount(3, explode('.', VideoStream::token(self::VIDEO)));
    }

    public function test_el_id_de_video_valido(): void
    {
        $this->assertTrue(VideoStream::idValido(self::VIDEO));
        $this->assertFalse(VideoStream::idValido('corto'));
        $this->assertFalse(VideoStream::idValido(self::VIDEO.'x'));
        $this->assertFalse(VideoStream::idValido(null));
    }

    public function test_la_clase_incrusta_el_video_firmado_para_quien_tiene_acceso(): void
    {
        $this->configurarStream();
        $leccion = $this->leccion();

        // Clase gratuita: la ve también un visitante.
        $this->get("/materias/mate/clases/{$leccion->id}")->assertOk()
            ->assertSee('<iframe', false)->assertSee('iframe.videodelivery.net', false)
            ->assertDontSee(self::VIDEO.'"', false);
    }

    public function test_una_clase_de_pago_no_filtra_el_video_a_visitantes(): void
    {
        $this->configurarStream();
        $leccion = $this->leccion(['es_gratis' => false]);

        $this->get("/materias/mate/clases/{$leccion->id}")->assertOk()
            ->assertDontSee('<iframe', false)->assertDontSee('videodelivery', false);

        $this->actingAs($this->usuario('alumno'))->get("/materias/mate/clases/{$leccion->id}")->assertSee('<iframe', false);
    }

    public function test_sin_stream_configurado_se_ve_el_aviso_y_solo_administracion_ve_el_detalle(): void
    {
        $leccion = $this->leccion();

        $this->get("/materias/mate/clases/{$leccion->id}")->assertOk()
            ->assertSee('estará disponible muy pronto')->assertDontSee('falta conectar Cloudflare Stream')->assertDontSee('<iframe', false);

        $this->actingAs($this->usuario('alumno'))->get("/materias/mate/clases/{$leccion->id}")->assertDontSee('falta conectar Cloudflare Stream');
        $this->actingAs($this->usuario('admin'))->get("/materias/mate/clases/{$leccion->id}")->assertSee('falta conectar Cloudflare Stream');
    }

    public function test_el_formulario_de_leccion_valida_el_id_del_video(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs($this->usuario('admin'));
        $materia = Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐']);

        Livewire::test(CreateLeccion::class)
            ->fillForm(['materia_id' => $materia->id, 'titulo' => 'X', 'orden' => 1, 'video_id' => 'esto-no-es-un-id'])
            ->call('create')
            ->assertHasFormErrors(['video_id']);

        Livewire::test(CreateLeccion::class)
            ->fillForm(['materia_id' => $materia->id, 'titulo' => 'Con video', 'orden' => 1, 'video_id' => self::VIDEO])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('lecciones', ['titulo' => 'Con video', 'video_id' => self::VIDEO]);
    }

    // ---------- Archivos ----------

    public function test_en_disco_local_la_descarga_es_directa(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('documentos/a.pdf', 'contenido');

        $respuesta = Archivos::responder('documentos/a.pdf', 'guía.pdf');

        $this->assertSame(200, $respuesta->getStatusCode());
        $this->assertStringContainsString('attachment', $respuesta->headers->get('content-disposition'));
    }

    public function test_en_la_nube_la_descarga_redirige_a_un_enlace_temporal(): void
    {
        $alumno = $this->usuario('alumno');
        $materia = Materia::create(['nombre' => 'Mate', 'slug' => 'mate', 'icono' => '📐', 'publicada' => true]);
        $doc = Documento::create(['materia_id' => $materia->id, 'titulo' => 'Guía', 'archivo' => 'documentos/a.pdf', 'nombre_original' => 'guía.pdf', 'publicado' => true, 'tamano' => 1, 'con_marca_agua' => false]);

        config(['estudio.disco_archivos' => 'r2']);
        $this->assertTrue(Archivos::esRemoto());

        $disco = Mockery::mock(FilesystemAdapter::class);
        $disco->shouldReceive('exists')->with('documentos/a.pdf')->andReturn(true);
        $disco->shouldReceive('temporaryUrl')->once()->withArgs(function ($ruta, $vence, $opciones) {
            return $ruta === 'documentos/a.pdf'
                && $vence->isFuture() && $vence->lte(now()->addMinutes(6))
                && str_contains($opciones['ResponseContentDisposition'], 'attachment');
        })->andReturn('https://archivos.r2.example/documentos/a.pdf?firma=1');
        Storage::shouldReceive('disk')->with('r2')->andReturn($disco);

        $this->actingAs($alumno)->get("/documentos/{$doc->id}/descargar")
            ->assertRedirect('https://archivos.r2.example/documentos/a.pdf?firma=1');
    }

    // ---------- Comandos ----------

    public function test_el_comando_crea_la_clave_de_stream(): void
    {
        Http::fake(['api.cloudflare.com/*' => Http::response(['success' => true, 'result' => ['id' => 'abc123', 'pem' => 'UEVNLUJBU0U2NA==']])]);

        $this->artisan('estudio:crear-clave-stream', ['--cuenta' => 'cuenta1', '--token' => 'token1'])
            ->expectsOutputToContain('CF_STREAM_KEY_ID=abc123')
            ->expectsOutputToContain('CF_STREAM_PRIVATE_KEY=UEVNLUJBU0U2NA==')
            ->assertSuccessful();

        Http::assertSent(fn ($r) => str_contains($r->url(), '/accounts/cuenta1/stream/keys') && $r->hasHeader('Authorization', 'Bearer token1'));
    }

    public function test_el_comando_explica_el_error_de_cloudflare(): void
    {
        Http::fake(['api.cloudflare.com/*' => Http::response(['success' => false, 'errors' => [['message' => 'Authentication error']]], 403)]);

        $this->artisan('estudio:crear-clave-stream', ['--cuenta' => 'x', '--token' => 'malo'])
            ->expectsOutputToContain('Authentication error')
            ->assertFailed();
    }

    public function test_el_comando_de_comprobacion(): void
    {
        Storage::fake('local');

        $this->artisan('estudio:comprobar-cloudflare')
            ->expectsOutputToContain('Se puede guardar, leer y borrar archivos')
            ->expectsOutputToContain('Sin configurar')
            ->assertSuccessful();

        $this->configurarStream();
        $this->artisan('estudio:comprobar-cloudflare')->expectsOutputToContain('La clave de firma es válida')->assertSuccessful();

        config(['estudio.stream.private_key' => base64_encode('clave-rota')]);
        $this->artisan('estudio:comprobar-cloudflare')->expectsOutputToContain('La clave de firma no sirve')->assertFailed();
    }

    public function test_migrar_archivos_copia_sin_pisar_lo_existente(): void
    {
        Storage::fake('local');
        Storage::fake('r2');
        config(['estudio.disco_archivos' => 'r2']);
        Storage::disk('local')->put('documentos/uno.pdf', 'uno');
        Storage::disk('local')->put('ejercicios/dos.pdf', 'dos');
        Storage::disk('r2')->put('documentos/uno.pdf', 'ya estaba');

        $this->artisan('estudio:migrar-archivos')->expectsOutputToContain('1 archivos copiados')->assertSuccessful();

        Storage::disk('r2')->assertExists('ejercicios/dos.pdf');
        $this->assertSame('ya estaba', Storage::disk('r2')->get('documentos/uno.pdf'));
        Storage::disk('local')->assertExists('documentos/uno.pdf');

        $this->artisan('estudio:migrar-archivos', ['--desde' => 'r2'])->assertFailed();
    }
}
