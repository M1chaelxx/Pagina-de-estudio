<?php

namespace App\Models;

use Filament\Forms\Components\RichEditor\RichContentRenderer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Articulo extends Model
{
    use HasFactory;

    protected $table = 'articulos';

    protected $fillable = ['titulo', 'slug', 'extracto', 'contenido', 'categoria', 'publicado', 'publicado_en'];

    protected function casts(): array
    {
        return ['publicado' => 'boolean', 'publicado_en' => 'datetime'];
    }

    /** Artículos visibles al público: publicados y con fecha ya cumplida. */
    public function scopeVisibles(Builder $consulta): Builder
    {
        return $consulta->where('publicado', true)
            ->where(fn (Builder $q) => $q->whereNull('publicado_en')->orWhere('publicado_en', '<=', now()));
    }

    public function contenidoHtml(): string
    {
        return filled($this->contenido) ? RichContentRenderer::make($this->contenido)->toHtml() : '';
    }
}
