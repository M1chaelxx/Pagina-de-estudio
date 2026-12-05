<?php

namespace Database\Seeders;

use App\Models\Ejercicio;
use App\Models\Leccion;
use App\Models\Materia;
use App\Models\User;
use Illuminate\Database\Seeder;

/** Contenido de ejemplo. Solo se carga en el entorno local. */
class ContenidoDemoSeeder extends Seeder
{
    public function run(): void
    {
        $profesor = User::where('email', 'profesor@estudiopro.test')->first();

        $materias = [
            ['Matemática I', 'matematica-i', '📐', true, ['Introducción a los límites', 'Límites laterales', 'Derivada: definición', 'Regla de la cadena']],
            ['Física', 'fisica', '⚛️', true, ['Cinemática: posición y velocidad', 'Movimiento uniforme']],
            ['Química', 'quimica', '🧪', true, ['La tabla periódica', 'Enlaces químicos']],
            ['Programación', 'programacion', '💻', false, ['Primeros pasos con variables']],
        ];

        foreach ($materias as $i => [$nombre, $slug, $icono, $publicada, $lecciones]) {
            $materia = Materia::firstOrCreate(['slug' => $slug], [
                'profesor_id' => $profesor?->id,
                'nombre' => $nombre,
                'icono' => $icono,
                'descripcion' => "Curso de {$nombre} con clases en video y ejercicios.",
                'publicada' => $publicada,
                'orden' => $i + 1,
            ]);

            foreach ($lecciones as $n => $titulo) {
                $leccion = Leccion::firstOrCreate(
                    ['materia_id' => $materia->id, 'titulo' => $titulo],
                    ['orden' => $n + 1, 'duracion_minutos' => 12 + $n * 3, 'es_gratis' => $n === 0, 'publicada' => $publicada],
                );

                Ejercicio::firstOrCreate(
                    ['leccion_id' => $leccion->id, 'titulo' => "Práctica: {$titulo}"],
                    ['enunciado' => '<p>Resuelve los ejercicios del archivo adjunto y compara con las soluciones.</p>', 'dificultad' => 'media', 'publicado' => $publicada],
                );
            }
        }
    }
}
