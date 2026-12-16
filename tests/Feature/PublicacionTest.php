<?php

namespace Tests\Feature;

use App\Models\User;
use App\Providers\AppServiceProvider;
use App\Services\Respaldos;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicacionTest extends TestCase
{
    use RefreshDatabase;

    private string $conexionOriginal;

    protected function setUp(): void
    {
        parent::setUp();
        $this->conexionOriginal = config('database.default');
    }

    protected function tearDown(): void
    {
        config(['database.default' => $this->conexionOriginal]); // para que la limpieza de la base de pruebas use la conexión correcta
        parent::tearDown();
    }

    // ---------- Estado del sitio ----------

    public function test_la_ruta_de_salud_responde_ok_sin_exponer_datos(): void
    {
        $this->getJson('/salud')->assertOk()->assertExactJson(['estado' => 'ok']);
    }

    public function test_la_ruta_de_salud_avisa_si_la_base_de_datos_no_responde(): void
    {
        DB::beforeExecuting(function (string $consulta) {
            if ($consulta === 'select 1') {
                throw new \RuntimeException('base de datos caída');
            }
        });

        $this->getJson('/salud')->assertStatus(503)->assertExactJson(['estado' => 'error']);
    }

    public function test_robots_oculta_las_zonas_privadas_y_anuncia_el_mapa_del_sitio(): void
    {
        config(['app.url' => 'https://tudominio.com.ar']);
        $robots = $this->get('/robots.txt')->assertOk()->getContent();

        foreach (['/admin', '/panel', '/suscripcion', '/documentos', '/foro', '/webhooks'] as $ruta) {
            $this->assertStringContainsString("Disallow: {$ruta}", $robots);
        }
        $this->assertStringContainsString('Sitemap: https://tudominio.com.ar/sitemap.xml', $robots);
    }

    // ---------- Primer administrador ----------

    public function test_se_crea_el_primer_administrador_desde_la_terminal(): void
    {
        $this->artisan('estudio:crear-admin', ['email' => 'duena@mail.com'])
            ->expectsQuestion('Nombre', 'Dueña del sitio')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres, la que escribas no se ve)', 'una-clave-muy-larga-1')
            ->expectsQuestion('Repite la contraseña', 'una-clave-muy-larga-1')
            ->expectsOutputToContain('ya puede ingresar como administrador')
            ->assertSuccessful();

        $admin = User::where('email', 'duena@mail.com')->firstOrFail();
        $this->assertTrue($admin->hasRole('admin'));
        $this->assertTrue($admin->hasVerifiedEmail());
        $this->assertTrue(Hash::check('una-clave-muy-larga-1', $admin->password));
        $this->assertDatabaseHas('planes', ['clave' => 'mensual']);
    }

    public function test_la_clave_del_administrador_debe_ser_larga_y_repetirse_igual(): void
    {
        $this->artisan('estudio:crear-admin', ['email' => 'a@mail.com'])
            ->expectsQuestion('Nombre', 'A')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres, la que escribas no se ve)', 'corta')
            ->expectsOutputToContain('12')
            ->assertFailed();

        $this->artisan('estudio:crear-admin', ['email' => 'a@mail.com'])
            ->expectsQuestion('Nombre', 'A')
            ->expectsQuestion('Contraseña (mínimo 12 caracteres, la que escribas no se ve)', 'una-clave-muy-larga-1')
            ->expectsQuestion('Repite la contraseña', 'otra-distinta-123')
            ->expectsOutputToContain('no coinciden')
            ->assertFailed();

        $this->assertSame(0, User::count());
    }

    public function test_una_cuenta_existente_se_convierte_en_administradora(): void
    {
        $this->seed(RoleSeeder::class);
        $alumno = User::factory()->create(['email' => 'ana@mail.com', 'email_verified_at' => null]);
        $alumno->assignRole('alumno');

        $this->artisan('estudio:crear-admin', ['email' => 'ana@mail.com'])->expectsOutputToContain('ahora es administradora')->assertSuccessful();

        $alumno->refresh();
        $this->assertTrue($alumno->hasRole('admin'));
        $this->assertFalse($alumno->hasRole('alumno'));
        $this->assertTrue($alumno->hasVerifiedEmail());
    }

    // ---------- Copias de seguridad ----------

    private function baseEnArchivo(): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'bd_').'.sqlite';
        file_put_contents($ruta, 'CONTENIDO-DE-LA-BASE');
        config(['database.default' => 'archivo', 'database.connections.archivo' => ['driver' => 'sqlite', 'database' => $ruta, 'prefix' => '']]);

        return $ruta;
    }

    public function test_el_respaldo_comprime_y_guarda_la_base(): void
    {
        Storage::fake('local');
        $origen = $this->baseEnArchivo();

        $ruta = app(Respaldos::class)->crear();

        $this->assertMatchesRegularExpression('#^respaldos/\d{4}/\d{2}/base-\d{4}-\d{2}-\d{2}_\d{6}\.sqlite\.gz$#', $ruta);
        Storage::disk('local')->assertExists($ruta);
        $this->assertSame('CONTENIDO-DE-LA-BASE', gzdecode(Storage::disk('local')->get($ruta)));
        unlink($origen);
    }

    public function test_el_comando_borra_los_respaldos_viejos_y_conserva_los_recientes(): void
    {
        Storage::fake('local');
        $origen = $this->baseEnArchivo();
        config(['estudio.respaldos.dias' => 14]);
        Storage::disk('local')->put('respaldos/2026/01/base-viejo.sqlite.gz', 'x');
        Storage::disk('local')->put('respaldos/2026/12/base-reciente.sqlite.gz', 'x');
        touch(Storage::disk('local')->path('respaldos/2026/01/base-viejo.sqlite.gz'), now()->subDays(30)->getTimestamp());

        $this->artisan('estudio:respaldar')->expectsOutputToContain('Respaldo guardado')->expectsOutputToContain('Se borraron 1')->assertSuccessful();

        Storage::disk('local')->assertMissing('respaldos/2026/01/base-viejo.sqlite.gz');
        Storage::disk('local')->assertExists('respaldos/2026/12/base-reciente.sqlite.gz');
        $this->assertCount(2, Storage::disk('local')->allFiles('respaldos'));
        unlink($origen);
    }

    public function test_el_respaldo_falla_con_un_mensaje_claro_si_no_se_puede(): void
    {
        Storage::fake('local');

        $this->artisan('estudio:respaldar')->expectsOutputToContain('no es un archivo')->assertFailed(); // la base de las pruebas está en memoria

        config(['database.default' => 'otra', 'database.connections.otra' => ['driver' => 'sqlsrv']]);
        $this->artisan('estudio:respaldar')->expectsOutputToContain('no soportado')->assertFailed();
    }

    // ---------- Detrás de un intermediario (Cloudflare, balanceador) ----------

    public function test_con_proxies_de_confianza_se_reconoce_el_https(): void
    {
        config(['estudio.proxies' => '*']);
        (new AppServiceProvider($this->app))->boot();

        $this->get('/ingresar', ['X-Forwarded-Proto' => 'https', 'X-Forwarded-Host' => 'x.test'])->assertOk();
        $solicitud = Request::create('/', 'GET', server: ['REMOTE_ADDR' => '10.0.0.5', 'HTTP_X_FORWARDED_PROTO' => 'https']);
        $respuesta = (new TrustProxies($this->app))->handle($solicitud, fn ($r) => response($r->isSecure() ? 'seguro' : 'inseguro'));

        $this->assertSame('seguro', $respuesta->getContent());
    }
}
