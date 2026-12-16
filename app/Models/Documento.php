<?php

namespace App\Models;

use App\Support\Archivos;
use App\Support\Pdf\MarcaDeAgua;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Throwable;

class Documento extends Model
{
    use HasFactory;

    protected $table = 'documentos';

    protected $attributes = ['con_marca_agua' => true];

    protected $fillable = ['materia_id', 'titulo', 'descripcion', 'archivo', 'nombre_original', 'tamano', 'publicado', 'con_marca_agua', 'marca_agua_ok'];

    protected static function booted(): void
    {
        static::saving(function (self $documento) {
            if ($documento->isDirty('archivo') && Archivos::almacen()->exists($documento->archivo)) {
                $documento->tamano = Archivos::almacen()->size($documento->archivo);
            }

            // Al subir o cambiar un PDF se comprueba de inmediato si se puede estampar, para avisar en el panel.
            if ($documento->isDirty(['archivo', 'con_marca_agua'])) {
                $documento->marca_agua_ok = $documento->llevaMarcaDeAgua() ? self::comprobarMarca($documento->archivo) : null;
            }
        });
    }

    private static function comprobarMarca(string $ruta): ?bool
    {
        try {
            if (! Archivos::almacen()->exists($ruta)) {
                return null;
            }

            app(MarcaDeAgua::class)->estampar(Archivos::almacen()->get($ruta), 'Prueba', now());

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    protected function casts(): array
    {
        return ['publicado' => 'boolean', 'con_marca_agua' => 'boolean', 'marca_agua_ok' => 'boolean'];
    }

    public function esPdf(): bool
    {
        return strtolower(pathinfo((string) $this->archivo, PATHINFO_EXTENSION)) === 'pdf';
    }

    /** ¿Se estampa con el nombre del alumno al descargarlo? Solo PDF y con el interruptor activado. */
    public function llevaMarcaDeAgua(): bool
    {
        return $this->con_marca_agua && $this->esPdf();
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
