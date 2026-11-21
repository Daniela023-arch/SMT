<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CompraDetalle extends Model
{
    protected $table = 'compra_detalles';
    protected $fillable = ['tenant_id', 'compra_id', 'producto_id', 'cantidad', 'costo_unitario', 'total'];
    protected function casts(): array { return ['cantidad' => 'decimal:4', 'costo_unitario' => 'decimal:2', 'total' => 'decimal:2']; }
    public function compra(): BelongsTo { return $this->belongsTo(Compra::class); }
    public function producto(): BelongsTo { return $this->belongsTo(Producto::class); }
}
