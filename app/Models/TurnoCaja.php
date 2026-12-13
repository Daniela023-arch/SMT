<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TurnoCaja extends TenantModel
{
    protected $table = 'turnos_caja';

    protected $hidden = ['carrito_pausado'];

    protected $fillable = [
        'tenant_id', 'establecimiento_id', 'almacen_id', 'usuario_id', 'fondo_inicial',
        'estado', 'iniciada_at', 'cerrada_at',
    ];

    protected function casts(): array
    {
        return [
            'fondo_inicial' => 'decimal:2',
            'iniciada_at' => 'datetime',
            'cerrada_at' => 'datetime',
            'pausada_at' => 'datetime',
            'carrito_pausado' => 'array',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(app(\App\Services\TenantConnectionContext::class)->userModelClass(), 'usuario_id');
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class, 'almacen_id');
    }

    public function solicitudesCierre(): HasMany
    {
        return $this->hasMany(SolicitudCierreCaja::class, 'turno_caja_id');
    }
}
