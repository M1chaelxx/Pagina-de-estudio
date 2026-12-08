<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Pago extends Model
{
    protected $table = 'pagos';

    protected $fillable = ['suscripcion_id', 'mp_pago_autorizado_id', 'mp_pago_id', 'monto', 'estado', 'pagado_en'];

    protected function casts(): array
    {
        return ['pagado_en' => 'datetime'];
    }

    public function suscripcion(): BelongsTo
    {
        return $this->belongsTo(Suscripcion::class);
    }
}
