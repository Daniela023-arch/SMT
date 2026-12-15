<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int         $id
 * @property int|null    $tenant_id
 * @property int|null    $usuario_solicitante_id
 * @property int         $tipo_inventario_id
 * @property int|null    $plan_suscripcion_id
 * @property string      $nombre_negocio
 * @property string      $email_contacto
 * @property string      $estado
 * @property string|null $observaciones
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class SolicitudInventario extends CentralModel
{
    protected $table = 'solicitudes_inventario';

    protected $fillable = [
        'tenant_id',
        'usuario_solicitante_id',
        'tipo_inventario_id',
        'plan_suscripcion_id',
        'nombre_negocio',
        'email_contacto',
        'estado',
        'observaciones',
        'terminos_version',
        'terminos_aceptados_at',
        'terminos_aceptados_por',
        'terminos_aceptados_email',
    ];

    // ─── Relaciones ───────────────────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function usuarioSolicitante(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_solicitante_id');
    }

    public function tipoInventario(): BelongsTo
    {
        return $this->belongsTo(TipoInventario::class, 'tipo_inventario_id');
    }

    public function planSuscripcion(): BelongsTo
    {
        return $this->belongsTo(PlanSuscripcion::class, 'plan_suscripcion_id');
    }
}
