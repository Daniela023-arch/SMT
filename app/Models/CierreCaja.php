<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CierreCaja extends TenantModel
{
    protected $table = 'cierres_caja';

    protected $fillable = [
        'tenant_id', 'establecimiento_id', 'almacen_id', 'usuario_id',
        'fecha_inicio', 'fecha_fin', 'efectivo_esperado', 'efectivo_contado', 'diferencia', 'notas',
    ];

    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'efectivo_esperado' => 'decimal:2',
            'efectivo_contado' => 'decimal:2',
            'diferencia' => 'decimal:2',
        ];
    }

    public function almacen(): BelongsTo { return $this->belongsTo(Almacen::class); }
    public function establecimiento(): BelongsTo { return $this->belongsTo(Establecimiento::class); }
    public function usuario(): BelongsTo { return $this->belongsTo(app(\App\Services\TenantConnectionContext::class)->userModelClass(), 'usuario_id'); }
}
