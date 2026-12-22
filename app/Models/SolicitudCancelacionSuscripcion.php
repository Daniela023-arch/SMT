<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SolicitudCancelacionSuscripcion extends CentralModel
{
    protected $table = 'solicitudes_cancelacion_suscripcion';

    protected $fillable = ['suscripcion_id', 'tenant_id', 'solicitada_por', 'solicitada_at', 'estado', 'atendida_por', 'atendida_at'];

    protected function casts(): array
    {
        return ['solicitada_at' => 'datetime', 'atendida_at' => 'datetime'];
    }

    public function suscripcion(): BelongsTo { return $this->belongsTo(SuscripcionTenant::class, 'suscripcion_id'); }
    public function tenant(): BelongsTo { return $this->belongsTo(Tenant::class, 'tenant_id'); }
}
