<?php

namespace Tests\Feature;

use App\Models\Documento;
use App\Models\Materia;
use App\Models\User;
use App\Support\Pdf\MarcaDeAgua;
use App\Support\Pdf\MarcaDeAguaException;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MarcaDeAguaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RoleSeeder::class);
        Storage::fake('local');
    }

    private function fixture(string $nombre): string
    {
        return file_get_contents(base_path("tests/Fixtures/{$nombre}.pdf"));
    }

    private function texto(string $pdf): string
    {
        if (! trim((string) shell_exec('which pdftotext 2>/dev/null'))) {
            $this->markTestSkipped('pdftotext no está instalado.');
        }

        $archivo = tempnam(sys_get_temp_dir(), 'pdf');
        file_put_contents($archivo, $pdf);
        $salida = (string) shell_exec('pdftotext '.escapeshellarg($archivo).' - 2>/dev/null');
        unlink($archivo);

        return $salida;
    }

    private function paginas(string $pdf): int
    {
        return preg_match_all('#/Type\s*/Page\b#', $pdf);
    }

    private function documento(array $extra = []): Documento
    {
        $materia = Materia::firstOrCreate(['slug' => 'mate'], ['nombre' => 'Mate', 'icono' => '📐', 'publicada' => true]);

        return Documento::create($extra + ['materia_id' => $materia->id, 'titulo' => 'Guía', 'archivo' => 'documentos/guia.pdf', 'nombre_original' => 'guia.pdf', 'publicado' => true]);
    }

    private function alumno(): User
    {
        $u = User::factory()->create(['name' => 'Ana Gómez']);
        $u->assignRole('alumno');

        return $u;
    }

    // ---------- Servicio ----------

    public function test_estampa_todas_las_paginas_con_el_nombre_y_la_fecha(): void
    {
        $original = $this->fixture('plano');
        $resultado = app(MarcaDeAgua::class)->estampar($original, 'Ñandú Pérez', Carbon::parse('2026-12-16'));

        $this->assertStringStartsWith('%PDF', $resultado);
        $this->assertSame($this->paginas($original), $this->paginas($resultado));

        $texto = $this->texto($resultado);
        $this->assertStringContainsString('Guía de límites', $texto);       // el contenido original se conserva
        $this->assertStringContainsString('Descargado por Ñandú Pérez el 16/12/2026', $texto);
        $this->assertStringContainsString('16/12/2026', $texto);
    }

    public function test_un_nombre_larguisimo_no_rompe_la_marca(): void
    {
        $resultado = app(MarcaDeAgua::class)->estampar($this->fixture('plano'), str_repeat('Nombre Muy Largo ', 12), now());

        $this->assertSame(2, $this->paginas($resultado));
    }

    public function test_un_archivo_que_no_es_pdf_se_rechaza(): void
    {
        $this->expectException(MarcaDeAguaException::class);

        app(MarcaDeAgua::class)->estampar('esto no es un pdf', 'Ana', now());
    }

    public function test_un_pdf_cifrado_se_rechaza_sin_romper_nada(): void
    {
        $this->expectException(MarcaDeAguaException::class);

        app(MarcaDeAgua::class)->estampar($this->fixture('cifrado'), 'Ana', now());
    }

    public function test_pdf_con_compresion_moderna_falla_sin_qpdf(): void
    {
        config(['estudio.qpdf' => null]);

        $this->expectException(MarcaDeAguaException::class);

        app(MarcaDeAgua::class)->estampar($this->fixture('comprimido'), 'Ana', now());
    }

    public function test_pdf_con_compresion_moderna_se_estampa_con_qpdf(): void
    {
        $qpdf = trim((string) shell_exec('which qpdf 2>/dev/null'));
        $qpdf !== '' || $this->markTestSkipped('qpdf no está instalado.');
        config(['estudio.qpdf' => $qpdf]);

        $resultado = app(MarcaDeAgua::class)->estampar($this->fixture('comprimido'), 'Ana Gómez', Carbon::parse('2026-12-16'));

        $this->assertSame(2, $this->paginas($resultado));
        $this->assertStringContainsString('Descargado por Ana Gómez', $this->texto($resultado));
    }

    // ---------- Descarga ----------

    public function test_el_alumno_descarga_el_pdf_estampado_con_su_nombre(): void
    {
        Storage::disk('local')->put('documentos/guia.pdf', $this->fixture('plano'));
        $doc = $this->documento();

        $respuesta = $this->actingAs($this->alumno())->get("/documentos/{$doc->id}/descargar")->assertOk()->assertDownload('guia.pdf');

        $this->assertStringContainsString('Descargado por Ana Gómez', $this->texto($respuesta->streamedContent()));
        $this->assertNotSame($this->fixture('plano'), $respuesta->streamedContent());
    }

    public function test_con_el_interruptor_apagado_se_entrega_el_original(): void
    {
        Storage::disk('local')->put('documentos/guia.pdf', $this->fixture('plano'));
        $doc = $this->documento(['con_marca_agua' => false]);

        $respuesta = $this->actingAs($this->alumno())->get("/documentos/{$doc->id}/descargar")->assertOk();

        $this->assertSame($this->fixture('plano'), $respuesta->streamedContent());
        $this->assertNull($doc->fresh()->marca_agua_ok);
    }

    public function test_los_archivos_que_no_son_pdf_no_se_estampan(): void
    {
        Storage::disk('local')->put('documentos/hoja.xlsx', 'contenido excel');
        $doc = $this->documento(['archivo' => 'documentos/hoja.xlsx', 'nombre_original' => 'hoja.xlsx']);

        $respuesta = $this->actingAs($this->alumno())->get("/documentos/{$doc->id}/descargar")->assertOk();

        $this->assertSame('contenido excel', $respuesta->streamedContent());
        $this->assertNull($doc->fresh()->marca_agua_ok);
    }

    public function test_si_no_se_puede_estampar_se_entrega_el_original_y_se_marca_en_el_panel(): void
    {
        Storage::disk('local')->put('documentos/guia.pdf', $this->fixture('cifrado'));
        $doc = $this->documento();

        $respuesta = $this->actingAs($this->alumno())->get("/documentos/{$doc->id}/descargar")->assertOk();

        $this->assertSame($this->fixture('cifrado'), $respuesta->streamedContent());
        $this->assertFalse($doc->fresh()->marca_agua_ok);
    }

    // ---------- Comprobación al guardar ----------

    public function test_al_guardar_se_comprueba_si_el_pdf_se_puede_estampar(): void
    {
        Storage::disk('local')->put('documentos/guia.pdf', $this->fixture('plano'));
        Storage::disk('local')->put('documentos/mala.pdf', $this->fixture('cifrado'));
        Storage::disk('local')->put('documentos/hoja.xlsx', 'x');

        $this->assertTrue($this->documento()->fresh()->marca_agua_ok);
        $this->assertFalse($this->documento(['archivo' => 'documentos/mala.pdf'])->fresh()->marca_agua_ok);
        $this->assertNull($this->documento(['archivo' => 'documentos/hoja.xlsx'])->fresh()->marca_agua_ok);
        $this->assertNull($this->documento(['con_marca_agua' => false])->fresh()->marca_agua_ok);
    }

    public function test_los_documentos_nuevos_llevan_marca_de_agua_por_defecto(): void
    {
        $this->assertTrue($this->documento()->fresh()->con_marca_agua);
    }
}
