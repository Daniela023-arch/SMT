<?php

namespace App\Models;

class PlanCambioAviso extends CentralModel
{
    protected $table = 'plan_cambio_avisos';

    protected $fillable = ['cambio_id', 'suscripcion_id', 'email', 'estado', 'intentos', 'enviado_at'];

    protected function casts(): array
    {
        return ['intentos' => 'integer', 'enviado_at' => 'datetime'];
    }
}
