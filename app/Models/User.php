<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'trial_hasta', 'acceso_cortesia_hasta', 'foro_silenciado'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public function progresos(): HasMany
    {
        return $this->hasMany(Progreso::class);
    }

    public function suscripciones(): HasMany
    {
        return $this->hasMany(Suscripcion::class);
    }

    /**
     * Cómo tiene acceso al contenido completo (clases de pago, ejercicios y documentos).
     *
     * tipo: equipo (admin/profesor), suscripcion, cancelada (pagada hasta una fecha), cortesia,
     *       prueba, pago_pendiente (suscripción sin pago vigente) o sin_acceso.
     *
     * @return array{tipo: string, activo: bool, hasta: ?Carbon, suscripcion: ?Suscripcion}
     */
    public function estadoAcceso(): array
    {
        $resultado = fn (string $tipo, bool $activo, $hasta = null, ?Suscripcion $s = null) => [
            'tipo' => $tipo, 'activo' => $activo, 'hasta' => $hasta, 'suscripcion' => $s,
        ];

        if ($this->hasAnyRole(['admin', 'profesor'])) {
            return $resultado('equipo', true);
        }

        if (! $this->hasRole('alumno')) {
            return $resultado('sin_acceso', false);
        }

        $suscripcion = $this->suscripciones()
            ->whereIn('estado', ['activa', 'pausada', 'cancelada'])
            ->orderByRaw('CASE WHEN acceso_hasta IS NULL THEN 1 ELSE 0 END')->orderByDesc('acceso_hasta')->orderByDesc('id')
            ->first();

        if ($suscripcion?->daAcceso()) {
            return $resultado($suscripcion->estaActiva() ? 'suscripcion' : 'cancelada', true, $suscripcion->acceso_hasta, $suscripcion);
        }

        if ($this->acceso_cortesia_hasta?->isFuture()) {
            return $resultado('cortesia', true, $this->acceso_cortesia_hasta);
        }

        if ($this->trial_hasta?->isFuture()) {
            return $resultado('prueba', true, $this->trial_hasta);
        }

        return $resultado($suscripcion?->estaActiva() ? 'pago_pendiente' : 'sin_acceso', false, $suscripcion?->acceso_hasta ?? $this->trial_hasta, $suscripcion);
    }

    /** ¿Puede ver el contenido completo? Ver estadoAcceso(). */
    public function tieneAcceso(): bool
    {
        return $this->estadoAcceso()['activo'];
    }

    public function materias(): HasMany
    {
        return $this->hasMany(Materia::class, 'profesor_id');
    }

    /** El admin modera todo el foro; el profesor, el de sus materias. */
    public function puedeModerarForo(Materia $materia): bool
    {
        return $this->hasRole('admin') || ($this->hasRole('profesor') && $materia->profesor_id === $this->id);
    }

    /** Solo admin y profesor entran al panel de administración. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->hasAnyRole(['admin', 'profesor']);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'trial_hasta' => 'datetime',
            'acceso_cortesia_hasta' => 'datetime',
            'password' => 'hashed',
            'foro_silenciado' => 'boolean',
        ];
    }
}
