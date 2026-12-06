<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Leccion extends Model
{
    use HasFactory;

    protected $table = 'lecciones';

    protected $fillable = ['materia_id', 'titulo', 'descripcion', 'orden', 'video_id', 'duracion_minutos', 'es_gratis', 'publicada'];

    protected function casts(): array
    {
        return ['es_gratis' => 'boolean', 'publicada' => 'boolean'];
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    public function progresos(): HasMany
    {
        return $this->hasMany(Progreso::class);
    }

    /** Una clase se ve completa si es gratuita o si el usuario tiene acceso. */
    public function estaAbiertaPara(?User $usuario): bool
    {
        return $this->es_gratis || ($usuario?->tieneAcceso() ?? false);
    }

    public function ejercicios(): HasMany
    {
        return $this->hasMany(Ejercicio::class)->orderBy('orden');
    }

    public function scopeGestionablePor(Builder $consulta, User $usuario): Builder
    {
        return $usuario->hasRole('admin')
            ? $consulta
            : $consulta->whereHas('materia', fn (Builder $q) => $q->where('profesor_id', $usuario->id));
    }
}
