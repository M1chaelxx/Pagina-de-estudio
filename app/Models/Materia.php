<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Materia extends Model
{
    use HasFactory;

    protected $table = 'materias';

    protected $fillable = ['profesor_id', 'nombre', 'slug', 'descripcion', 'icono', 'publicada', 'orden'];

    protected function casts(): array
    {
        return ['publicada' => 'boolean'];
    }

    public function profesor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'profesor_id');
    }

    public function lecciones(): HasMany
    {
        return $this->hasMany(Leccion::class)->orderBy('orden');
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class);
    }

    /** El admin gestiona todo; el profesor, solo sus materias. */
    public function scopeGestionablePor(Builder $consulta, User $usuario): Builder
    {
        return $usuario->hasRole('admin') ? $consulta : $consulta->where('profesor_id', $usuario->id);
    }
}
