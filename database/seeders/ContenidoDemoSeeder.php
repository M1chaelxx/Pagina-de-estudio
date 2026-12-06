<?php

namespace Database\Seeders;

use App\Models\Articulo;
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

        $articulos = [
            ['Cómo entender los límites sin memorizar', 'como-entender-limites', 'Matemática', 'Un enfoque visual para no perderte entre las fórmulas.',
                '<h2>Empieza por la idea</h2><p>Un límite describe a qué valor <strong>se acerca</strong> una función. Dibujar la gráfica ayuda mucho.</p><ul><li>Acércate por la izquierda.</li><li>Acércate por la derecha.</li><li>Compara los dos resultados.</li></ul>'],
            ['7 hábitos para estudiar mejor en poco tiempo', 'habitos-para-estudiar', 'Técnicas de estudio', 'Pomodoro, repaso espaciado y más.',
                '<p>Estudiar más horas no siempre es estudiar mejor. Prueba sesiones cortas con descansos y repasa a los 1, 3 y 7 días.</p>'],
            ['Cómo organizar tu semana antes de un parcial', 'organizar-semana-parcial', 'Exámenes', 'Un plan de 7 días para llegar tranquilo.',
                '<p>Reparte los temas por día, deja el último para repasar y duerme bien la noche anterior.</p>'],
        ];

        foreach ($articulos as $n => [$titulo, $slug, $categoria, $extracto, $contenido]) {
            Articulo::firstOrCreate(['slug' => $slug], [
                'titulo' => $titulo, 'categoria' => $categoria, 'extracto' => $extracto, 'contenido' => $contenido,
                'publicado' => true, 'publicado_en' => now()->subDays(3 + $n * 5),
            ]);
        }
    }
}
