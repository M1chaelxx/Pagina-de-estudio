<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MensajeContacto extends Model
{
    protected $table = 'mensajes_contacto';

    protected $fillable = ['nombre', 'email', 'mensaje', 'leido'];

    protected function casts(): array
    {
        return ['leido' => 'boolean'];
    }
}
