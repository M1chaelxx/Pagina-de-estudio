<?php

namespace App\Support\Pdf;

use setasign\Fpdi\Fpdi;

/** FPDI con soporte para texto girado y semitransparente (para la marca de agua). */
class PdfConTransparencia extends Fpdi
{
    /** @var array<int, array{parms: array, n?: int}> */
    protected $extgstates = [];

    /** Texto semitransparente con centro en ($x, $y) (en mm) y giro en grados. */
    public function textoGirado(string $texto, float $x, float $y, float $angulo, float $opacidad): void
    {
        $gs = $this->agregarEstadoGrafico(['ca' => $opacidad, 'CA' => $opacidad, 'BM' => '/Normal']);

        $ancho = $this->GetStringWidth($texto);
        $rad = deg2rad($angulo);
        $c = cos($rad);
        $s = sin($rad);
        $cx = $x * $this->k;
        $cy = ($this->h - $y) * $this->k;

        $this->_out('q');
        $this->_out(sprintf('/GS%d gs', $gs));
        $this->_out($this->TextColor);
        $this->_out(sprintf('%.5F %.5F %.5F %.5F %.2F %.2F cm', $c, $s, -$s, $c, $cx, $cy));
        $this->_out(sprintf(
            'BT /F%d %.2F Tf %.2F %.2F Td (%s) Tj ET',
            $this->CurrentFont['i'], $this->FontSizePt, -$ancho * $this->k / 2, -$this->FontSizePt * 0.35, $this->_escape($texto)
        ));
        $this->_out('Q');
    }

    protected function agregarEstadoGrafico(array $parametros): int
    {
        $n = count($this->extgstates) + 1;
        $this->extgstates[$n]['parms'] = $parametros;

        return $n;
    }

    protected function _enddoc()
    {
        if (! empty($this->extgstates) && $this->PDFVersion < '1.4') {
            $this->PDFVersion = '1.4';
        }

        parent::_enddoc();
    }

    protected function _putextgstates()
    {
        foreach ($this->extgstates as $i => $estado) {
            $this->_newobj();
            $this->extgstates[$i]['n'] = $this->n;
            $this->_put('<</Type /ExtGState');
            $this->_put(sprintf('/ca %.3F', $estado['parms']['ca']));
            $this->_put(sprintf('/CA %.3F', $estado['parms']['CA']));
            $this->_put('/BM '.$estado['parms']['BM']);
            $this->_put('>>');
            $this->_put('endobj');
        }
    }

    protected function _putresourcedict()
    {
        parent::_putresourcedict();
        $this->_put('/ExtGState <<');
        foreach ($this->extgstates as $i => $estado) {
            $this->_put('/GS'.$i.' '.$estado['n'].' 0 R');
        }
        $this->_put('>>');
    }

    protected function _putresources()
    {
        $this->_putextgstates();
        parent::_putresources();
    }
}
