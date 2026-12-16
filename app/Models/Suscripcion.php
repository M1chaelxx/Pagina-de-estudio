<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Suscripcion extends Model
{
    protected $table = 'suscripciones';

    protected $fillable = [
        'user_id', 'plan_id', 'mp_preapproval_id', 'estado', 'mp_estado', 'monto',
        'acceso_hasta', 'proximo_cobro', 'cancelada_en',
    ];

    protected function casts(): array
    {
        return ['acceso_hasta' => 'datetime', 'proximo_cobro' => 'datetime', 'cancelada_en' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class)->orderByDesc('pagado_en');
    }

    public function estaActiva(): bool
    {
        return $this->estado === 'activa';
    }

    /** ¿Sigue dando acceso? Si está pagada hasta una fecha futura (más los días de gracia). */
    /** Suscripciones activas cuyo pago está al día (con los días de gracia). */
    public function scopeAlDia(Builder $consulta): Builder
    {
        return $consulta->where('estado', 'activa')->where('acceso_hasta', '>=', now()->subDays((int) config('estudio.dias_de_gracia', 2)));
    }

    public function daAcceso(): bool
    {
        return $this->acceso_hasta !== null
            && $this->acceso_hasta->copy()->addDays((int) config('estudio.dias_de_gracia', 2))->isFuture();
    }
}
