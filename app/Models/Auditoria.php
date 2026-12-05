<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Auditoria extends TenantModel
{
    public $timestamps = false;

    protected $table = 'auditoria';

    protected $fillable = [
        'tenant_id',
        'usuario_id',
        'usuario_nombre_snapshot',
        'establecimiento_id',
        'accion',
        'entidad',
        'entidad_id',
        'datos_anteriores',
        'datos_nuevos',
        'ip',
        'agente_usuario',
    ];

    protected function casts(): array
    {
        return [
            'datos_anteriores' => 'array',
            'datos_nuevos' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(app(\App\Services\TenantConnectionContext::class)->userModelClass(), 'usuario_id');
    }
}
