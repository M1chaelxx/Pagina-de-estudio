<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ForoReporte extends Model
{
    protected $table = 'foro_reportes';

    protected $fillable = ['user_id', 'tipo', 'objetivo_id'];
}
