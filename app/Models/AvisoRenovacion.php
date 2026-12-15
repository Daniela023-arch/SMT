<?php

namespace App\Models;

class AvisoRenovacion extends CentralModel
{
    protected $table = 'avisos_renovacion';

    protected $fillable = ['suscripcion_id', 'fecha_cobro', 'email', 'estado', 'intentos', 'enviado_at'];

    protected function casts(): array
    {
        return ['fecha_cobro' => 'datetime', 'enviado_at' => 'datetime'];
    }
}
