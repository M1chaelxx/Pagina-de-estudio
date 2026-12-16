<?php

namespace App\Models;

use App\Services\SubidaDeVideos;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Leccion extends Model
{
    use HasFactory;

    protected $table = 'lecciones';

    protected $fillable = ['materia_id', 'titulo', 'descripcion', 'orden', 'video_id', 'video_archivo', 'video_nombre', 'video_tamano', 'duracion_minutos', 'es_gratis', 'publicada', 'aviso_enviado_en'];

    protected static function booted(): void
    {
        // Al cambiar, quitar o eliminar el video propio se borra el archivo viejo para no acumular basura (y costo).
        static::updated(function (Leccion $leccion) {
            if ($leccion->wasChanged('video_archivo')) {
                app(SubidaDeVideos::class)->borrar($leccion->getOriginal('video_archivo'));
            }
        });

        static::deleted(fn (Leccion $leccion) => app(SubidaDeVideos::class)->borrar($leccion->video_archivo));
    }

    protected function casts(): array
    {
        return ['es_gratis' => 'boolean', 'publicada' => 'boolean', 'aviso_enviado_en' => 'datetime'];
    }

    public function materia(): BelongsTo
    {
        return $this->belongsTo(Materia::class);
    }

    public function progresos(): HasMany
    {
        return $this->hasMany(Progreso::class);
    }

    public function tieneVideoPropio(): bool
    {
        return filled($this->video_archivo);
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

    /** Clases sin video propio ni de Cloudflare Stream. */
    public function scopeSinVideo(Builder $consulta): Builder
    {
        return $consulta->where(fn (Builder $q) => $q->whereNull('video_archivo')->orWhere('video_archivo', ''))
            ->where(fn (Builder $q) => $q->whereNull('video_id')->orWhere('video_id', ''));
    }

    public function scopeGestionablePor(Builder $consulta, User $usuario): Builder
    {
        return $usuario->hasRole('admin')
            ? $consulta
            : $consulta->whereHas('materia', fn (Builder $q) => $q->where('profesor_id', $usuario->id));
    }
}
