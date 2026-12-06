<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use App\Support\Archivos;

class Documento extends Model
{
    use HasFactory;

    protected $table = 'documentos';

    protected $fillable = ['materia_id', 'titulo', 'descripcion', 'archivo', 'nombre_original', 'tamano', 'publicado'];

    protected static function booted(): void
    {
        static::saving(function (self $documento) {
            if ($documento->isDirty('archivo') && Archivos::almacen()->exists($documento->archivo)) {
                $documento->tamano = Archivos::almacen()->size($documento->archivo);
            }
        });
    }

    protected function casts(): array
    {
        return ['publicado' => 'boolean'];
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    public function scopeGestionablePor(Builder $consulta, User $usuario): Builder
    {
        return $usuario->hasRole('admin')
            ? $consulta
            : $consulta->whereHas('materia', fn (Builder $q) => $q->where('profesor_id', $usuario->id));
    }
}
