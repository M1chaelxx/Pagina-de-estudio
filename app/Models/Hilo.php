<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Una pregunta del foro de una materia (opcionalmente ligada a una clase). */
class Hilo extends Model
{
    use HasFactory;

    protected $table = 'foro_hilos';

    protected $fillable = ['materia_id', 'leccion_id', 'user_id', 'titulo', 'cuerpo', 'fijado', 'cerrado', 'oculto', 'solucion_id', 'resuelto_en', 'reportes', 'ultima_actividad_en'];

    protected function casts(): array
    {
        return [
            'fijado' => 'boolean', 'cerrado' => 'boolean', 'oculto' => 'boolean',
            'resuelto_en' => 'datetime', 'ultima_actividad_en' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(fn (Hilo $hilo) => $hilo->ultima_actividad_en ??= now());

        static::deleting(fn (Hilo $hilo) => ForoReporte::where('tipo', 'hilo')->where('objetivo_id', $hilo->id)->delete());
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    public function leccion(): BelongsTo
    {
        return $this->belongsTo(Leccion::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function respuestas(): HasMany
    {
        return $this->hasMany(Respuesta::class)->orderBy('id');
    }

    public function estaResuelto(): bool
    {
        return $this->solucion_id !== null;
    }

    /** Lo que ve un alumno: sin hilos ocultos. El equipo que modera ve todo. */
    public function scopeVisiblesPara(Builder $consulta, User $usuario, Materia $materia): Builder
    {
        return $usuario->puedeModerarForo($materia) ? $consulta : $consulta->where('oculto', false);
    }

    public function scopeGestionablePor(Builder $consulta, User $usuario): Builder
    {
        return $usuario->hasRole('admin')
            ? $consulta
            : $consulta->whereHas('materia', fn (Builder $q) => $q->where('profesor_id', $usuario->id));
    }
}
