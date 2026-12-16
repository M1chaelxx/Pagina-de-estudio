<?php

namespace App\Services;

use App\Models\Leccion;
use App\Models\User;
use App\Notifications\NuevaClase;

class AvisoNuevaClase
{
    /** Cuántos alumnos recibirían hoy el aviso de una clase nueva. */
    public static function destinatarios(): int
    {
        $total = 0;

        User::role('alumno')->whereNotNull('email_verified_at')->where('avisos_por_correo', true)
            ->chunkById(200, function ($alumnos) use (&$total) {
                $total += $alumnos->filter(fn (User $alumno) => $alumno->tieneAcceso())->count();
            });

        return $total;
    }

    /** Avisa por correo de una clase recién publicada. Solo una vez por clase. Devuelve a cuántos alumnos se les avisó. */
    public function enviar(Leccion $leccion): int
    {
        $leccion->loadMissing('materia');

        if (! $leccion->publicada || ! $leccion->materia?->publicada || $leccion->aviso_enviado_en !== null) {
            return 0;
        }

        // Se marca antes de enviar para que un doble clic no duplique los correos.
        $leccion->forceFill(['aviso_enviado_en' => now()])->saveQuietly();

        $enviados = 0;

        User::role('alumno')->whereNotNull('email_verified_at')->where('avisos_por_correo', true)
            ->chunkById(200, function ($alumnos) use ($leccion, &$enviados) {
                foreach ($alumnos as $alumno) {
                    if ($alumno->tieneAcceso()) {
                        $alumno->notify(new NuevaClase($leccion));
                        $enviados++;
                    }
                }
            });

        return $enviados;
    }
}
