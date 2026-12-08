<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudCierreCaja extends TenantModel
{
    protected $table = 'solicitudes_cierre_caja';

    protected $fillable = [
        'tenant_id', 'turno_caja_id', 'solicitado_por', 'revisado_por', 'ventas_confirmadas',
        'importe_ventas', 'ventas_canceladas', 'importe_cancelado', 'pagos_por_metodo',
        'total_esperado', 'total_contado', 'diferencia', 'estado', 'solicitada_at',
        'revisada_at', 'motivo_rechazo',
    ];

    protected function casts(): array
    {
        return [
            'pagos_por_metodo' => 'array',
            'importe_ventas' => 'decimal:2',
            'importe_cancelado' => 'decimal:2',
            'total_esperado' => 'decimal:2',
            'total_contado' => 'decimal:2',
            'diferencia' => 'decimal:2',
            'solicitada_at' => 'datetime',
            'revisada_at' => 'datetime',
        ];
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(TurnoCaja::class, 'turno_caja_id');
    }

    public function solicitante(): BelongsTo
    {
        return $this->belongsTo(app(\App\Services\TenantConnectionContext::class)->userModelClass(), 'solicitado_por');
    }

    public function revisor(): BelongsTo
    {
        return $this->belongsTo(app(\App\Services\TenantConnectionContext::class)->userModelClass(), 'revisado_por');
    }
}
