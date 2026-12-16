<?php

namespace App\Support\Pdf;

use Carbon\CarbonInterface;
use setasign\Fpdi\PdfParser\StreamReader;
use Symfony\Component\Process\Process;
use Throwable;

/**
 * Estampa en cada página de un PDF el nombre de quien lo descarga y la fecha.
 * Los PDF con compresión moderna (muchos de Word) los lee con qpdf si está instalado.
 */
class MarcaDeAgua
{
    /** Devuelve el PDF estampado o lanza MarcaDeAguaException si no se puede (PDF cifrado, dañado o no soportado). */
    public function estampar(string $pdf, string $nombre, CarbonInterface $fecha): string
    {
        if (! str_starts_with(ltrim(substr($pdf, 0, 1024)), '%PDF')) {
            throw new MarcaDeAguaException('El archivo no es un PDF.');
        }

        try {
            return $this->construir($pdf, $nombre, $fecha);
        } catch (Throwable $primero) {
            $simplificado = $this->simplificarConQpdf($pdf);

            if ($simplificado === null) {
                throw new MarcaDeAguaException($this->explicar($primero), 0, $primero);
            }

            try {
                return $this->construir($simplificado, $nombre, $fecha);
            } catch (Throwable $segundo) {
                throw new MarcaDeAguaException($this->explicar($segundo), 0, $segundo);
            }
        }
    }

    private function construir(string $pdf, string $nombre, CarbonInterface $fecha): string
    {
        $doc = new PdfConTransparencia;
        $doc->SetAutoPageBreak(false);
        $doc->SetCreator('Plataforma de estudio');
        $paginas = $doc->setSourceFile(StreamReader::createByString($pdf));

        if ($paginas < 1) {
            throw new MarcaDeAguaException('El PDF no tiene páginas.');
        }

        $nombre = trim($nombre);
        $diagonal = $this->aLatin1(mb_strtoupper($nombre));
        $pie = $this->aLatin1('Descargado por '.$nombre.' el '.$fecha->format('d/m/Y'));
        $fechaTexto = $fecha->format('d/m/Y');

        for ($i = 1; $i <= $paginas; $i++) {
            $plantilla = $doc->importPage($i);
            $tamano = $doc->getTemplateSize($plantilla);
            $ancho = $tamano['width'];
            $alto = $tamano['height'];

            $doc->AddPage($ancho > $alto ? 'L' : 'P', [$ancho, $alto]);
            $doc->useTemplate($plantilla);

            // Marca diagonal grande y muy tenue (nombre y fecha) al centro.
            $doc->SetTextColor(120, 120, 120);
            $diagonalLongitud = hypot($ancho, $alto) * 0.7;
            $tamanoLetra = 42;
            $doc->SetFont('Helvetica', 'B', $tamanoLetra);

            while ($tamanoLetra > 10 && $doc->GetStringWidth($diagonal) > $diagonalLongitud) {
                $tamanoLetra -= 2;
                $doc->SetFont('Helvetica', 'B', $tamanoLetra);
            }

            $angulo = rad2deg(atan2($alto, $ancho)) * 0.85;
            $doc->textoGirado($diagonal, $ancho / 2, $alto / 2, $angulo, 0.14);
            $doc->SetFont('Helvetica', '', max(10, $tamanoLetra * 0.45));
            $desplazamiento = $tamanoLetra * 0.3528 * 0.95; // por debajo del nombre, en la dirección perpendicular al texto
            $doc->textoGirado($fechaTexto, $ancho / 2 + sin(deg2rad($angulo)) * $desplazamiento, $alto / 2 + cos(deg2rad($angulo)) * $desplazamiento, $angulo, 0.14);

            // Línea discreta al pie.
            $doc->SetFont('Helvetica', '', 7);
            $doc->SetTextColor(90, 90, 90);
            $doc->textoGirado($pie, $ancho / 2, $alto - 5, 0, 0.6);
        }

        return $doc->Output('S');
    }

    /** Reescribe el PDF con una estructura simple que el lector gratuito sí entiende (si hay qpdf). */
    private function simplificarConQpdf(string $pdf): ?string
    {
        $binario = config('estudio.qpdf');

        if (! $binario) {
            return null;
        }

        $entrada = tempnam(sys_get_temp_dir(), 'pdf_in_');
        $salida = tempnam(sys_get_temp_dir(), 'pdf_out_');

        try {
            file_put_contents($entrada, $pdf);
            $proceso = new Process([$binario, '--object-streams=disable', $entrada, $salida]);
            $proceso->setTimeout(60);
            $proceso->run();

            // qpdf devuelve 3 cuando solo hay advertencias: el archivo igual sirve.
            if (! in_array($proceso->getExitCode(), [0, 3], true) || filesize($salida) === 0) {
                return null;
            }

            return file_get_contents($salida);
        } catch (Throwable) {
            return null;
        } finally {
            @unlink($entrada);
            @unlink($salida);
        }
    }

    private function explicar(Throwable $e): string
    {
        return 'No se pudo estampar el PDF: '.$e->getMessage();
    }

    private function aLatin1(string $texto): string
    {
        $convertido = @iconv('UTF-8', 'windows-1252//TRANSLIT//IGNORE', $texto);

        return $convertido === false ? mb_convert_encoding($texto, 'ISO-8859-1', 'UTF-8') : $convertido;
    }
}
