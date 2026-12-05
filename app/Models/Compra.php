<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Compra extends TenantModel
{
    protected $fillable = ['tenant_id', 'almacen_id', 'proveedor_id', 'usuario_id', 'folio', 'fecha_compra', 'subtotal', 'notas'];

    protected function casts(): array
    {
        return ['fecha_compra' => 'date', 'subtotal' => 'decimal:2'];
    }

    public function almacen(): BelongsTo { return $this->belongsTo(Almacen::class); }
    public function proveedor(): BelongsTo { return $this->belongsTo(Proveedor::class); }
    public function usuario(): BelongsTo { return $this->belongsTo(app(\App\Services\TenantConnectionContext::class)->userModelClass(), 'usuario_id'); }
    public function detalles(): HasMany { return $this->hasMany(CompraDetalle::class); }
}
