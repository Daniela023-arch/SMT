<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * @property int   $id
 * @property int   $tenant_id
 * @property int   $producto_id
 * @property int   $ubicacion_id
 * @property int|null $lote_id
 * @property float $cantidad
 * @property \Illuminate\Support\Carbon|null $created_at
 * @property \Illuminate\Support\Carbon|null $updated_at
 */
class Existencia extends Model
{
    protected $table = 'existencias';

    protected static function booted(): void
    {
        static::created(function (Existencia $existencia): void {
            if ($existencia->almacen_id === null || ! Schema::hasTable('producto_almacen')) {
                return;
            }

            DB::table('producto_almacen')->insertOrIgnore([
                'tenant_id' => $existencia->tenant_id,
                'producto_id' => $existencia->producto_id,
                'almacen_id' => $existencia->almacen_id,
                'activo' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        });
    }

    protected $fillable = [
        'tenant_id',
        'almacen_id',
        'producto_id',
        'ubicacion_id',
        'lote_id',
        'cantidad',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'decimal:3',
        ];
    }

    // ─── Relaciones ───────────────────────────────────────────────────────────

    public function tenant(): BelongsTo
    {
        return $this->belongsTo(Tenant::class, 'tenant_id');
    }

    public function almacen(): BelongsTo
    {
        return $this->belongsTo(Almacen::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class, 'ubicacion_id');
    }

    public function lote(): BelongsTo
    {
        return $this->belongsTo(Lote::class, 'lote_id');
    }
}
