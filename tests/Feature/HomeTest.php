<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeTest extends TestCase
{
    use RefreshDatabase;

    public function test_la_portada_carga_correctamente(): void
    {
        $this->get('/')->assertOk()->assertSee('Aprende a tu ritmo')->assertSee('Probar gratis');
    }

    public function test_idioma_y_zona_horaria_de_argentina(): void
    {
        $this->assertSame('es', config('app.locale'));
        $this->assertSame('America/Argentina/Buenos_Aires', config('app.timezone'));
    }
}
