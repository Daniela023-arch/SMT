<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int         $id
 * @property string      $nombre
 * @property float       $precio
 * @property string      $moneda
 * @property string      $periodicidad
 * @property int|null    $limite_usuarios
 * @property int|null    $limite_productos
 * @property bool        $activo
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class PlanSuscripcion extends CentralModel
{
    protected $table = 'planes_suscripcion';

    protected $fillable = [
        'nombre',
        'precio',
        'moneda',
        'periodicidad',
        'limite_sucursales',
        'limite_usuarios',
        'limite_productos',
        'activo',
        'paypal_sandbox_product_id',
        'paypal_sandbox_plan_id',
        'paypal_sandbox_fingerprint',
        'paypal_live_product_id',
        'paypal_live_plan_id',
        'paypal_live_fingerprint',
    ];

    protected function casts(): array
    {
        return [
            'precio'           => 'decimal:2',
            'activo'           => 'boolean',
            'limite_sucursales' => 'integer',
            'limite_usuarios'  => 'integer',
            'limite_productos' => 'integer',
        ];
    }

    /** Planes vigentes que pueden ofrecerse a nuevas solicitudes. */
    public function scopeOfertables(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where('activo', true)
            ->whereRaw('LOWER(TRIM(nombre)) NOT IN (?, ?, ?)', ['mensual', 'trimestral', 'anual']);
    }

    // ─── Relaciones ───────────────────────────────────────────────────────────

    public function suscripciones(): HasMany
    {
        return $this->hasMany(SuscripcionTenant::class, 'plan_id');
    }
}
