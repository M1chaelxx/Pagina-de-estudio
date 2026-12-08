<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/** Crea los planes iniciales (solo si no existen). Los precios se editan después desde el panel. */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $datos = [
            'mensual' => ['nombre' => 'Mensual', 'meses' => 1, 'orden' => 1],
            'anual' => ['nombre' => 'Anual', 'meses' => 12, 'orden' => 2],
        ];

        foreach ($datos as $clave => $d) {
            Plan::firstOrCreate(['clave' => $clave], $d + [
                'precio' => config("estudio.planes.{$clave}.precio"),
                'activo' => true,
            ]);
        }
    }
}
