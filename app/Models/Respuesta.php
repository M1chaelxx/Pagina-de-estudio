<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Respuesta extends Model
{
    use HasFactory;

    protected $table = 'foro_respuestas';

    protected $fillable = ['hilo_id', 'user_id', 'cuerpo', 'oculta', 'reportes'];

    protected function casts(): array
    {
        return ['oculta' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::deleting(function (Respuesta $respuesta) {
            ForoReporte::where('tipo', 'respuesta')->where('objetivo_id', $respuesta->id)->delete();

            // Si era la solución, el hilo vuelve a quedar sin resolver.
            Hilo::where('id', $respuesta->hilo_id)->where('solucion_id', $respuesta->id)->update(['solucion_id' => null, 'resuelto_en' => null]);
        });
    }

    public function hilo(): BelongsTo
    {
        return $this->belongsTo(Hilo::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeGestionablePor(Builder $consulta, User $usuario): Builder
    {
        return $usuario->hasRole('admin')
            ? $consulta
            : $consulta->whereHas('hilo.materia', fn (Builder $q) => $q->where('profesor_id', $usuario->id));
    }
}
