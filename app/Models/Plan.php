<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Plan extends Model
{
    protected $table = 'planes';

    protected $fillable = ['clave', 'nombre', 'precio', 'meses', 'activo', 'orden'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class);
    }

    public function scopeActivos(Builder $consulta): Builder
    {
        return $consulta->where('activo', true)->orderBy('orden');
    }

    public function precioFormateado(): string
    {
        return '$'.number_format($this->precio, 0, ',', '.');
    }

    public function periodo(): string
    {
        return $this->meses === 12 ? 'año' : ($this->meses === 1 ? 'mes' : "{$this->meses} meses");
    }
}
