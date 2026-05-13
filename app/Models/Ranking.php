<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ranking extends Model
{
    protected $fillable = [
        'nombre',
        'intentos',
        'puntos',
    ];
}
