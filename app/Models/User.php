<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    public function progresos(): HasMany
    {
        return $this->hasMany(Progreso::class);
    }

    /**
     * ¿Puede ver el contenido completo (clases de pago, ejercicios y documentos)?
     *
     * PROVISORIO: hasta la Etapa 7 (cobros), cualquier usuario con cuenta tiene acceso.
     * Después, el alumno necesitará una prueba gratuita o suscripción activa.
     */
    public function tieneAcceso(): bool
    {
        return $this->hasAnyRole(['admin', 'profesor', 'alumno']);
    }

    public function materias(): HasMany
    {
        return $this->hasMany(Materia::class, 'profesor_id');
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
            'password' => 'hashed',
        ];
    }
}
