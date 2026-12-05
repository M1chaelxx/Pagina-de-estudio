<?php

namespace Tests\Feature;

use Tests\TestCase;

class HomeTest extends TestCase
{
    public function test_la_portada_carga_correctamente(): void
    {
        $this->get('/')->assertOk()->assertSee('Etapa 1 completa')->assertSee('Crear cuenta');
    }

    public function test_idioma_y_zona_horaria_de_argentina(): void
    {
        $this->assertSame('es', config('app.locale'));
        $this->assertSame('America/Argentina/Buenos_Aires', config('app.timezone'));
    }
}
