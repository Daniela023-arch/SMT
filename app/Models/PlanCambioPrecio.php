<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class PlanCambioPrecio extends CentralModel
{
    protected $table = 'plan_cambios_precio';

    protected $fillable = ['plan_id', 'precio_anterior', 'precio_nuevo', 'moneda', 'estado', 'paypal_confirmado_at', 'paypal_modo', 'paypal_plan_id'];

    protected function casts(): array
    {
        return ['precio_anterior' => 'decimal:2', 'precio_nuevo' => 'decimal:2', 'paypal_confirmado_at' => 'datetime'];
    }

    public function avisos(): HasMany
    {
        return $this->hasMany(PlanCambioAviso::class, 'cambio_id');
    }
}
