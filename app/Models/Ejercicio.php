<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ejercicio extends Model
{
    use HasFactory;

    protected $table = 'ejercicios';

    protected $fillable = ['leccion_id', 'titulo', 'enunciado', 'dificultad', 'archivos', 'orden', 'publicado'];

    protected function casts(): array
    {
        return ['archivos' => 'array', 'publicado' => 'boolean'];
    }

    public function leccion(): BelongsTo
    {
        return $this->belongsTo(Leccion::class);
    }

    /** Nombre legible de un archivo adjunto (sin el sufijo aleatorio con el que se guarda). */
    public function nombreArchivo(string $ruta): string
    {
        return preg_replace('/__[A-Za-z0-9]{6}(\.[^.]+)$/', '$1', basename($ruta));
    }

    public function scopeGestionablePor(Builder $consulta, User $usuario): Builder
    {
        return $usuario->hasRole('admin')
            ? $consulta
            : $consulta->whereHas('leccion.materia', fn (Builder $q) => $q->where('profesor_id', $usuario->id));
    }
}
