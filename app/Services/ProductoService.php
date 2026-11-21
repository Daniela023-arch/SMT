<?php
namespace App\Services;

use App\Models\{Categoria,Producto,Tenant};
use Illuminate\Validation\ValidationException;

class ProductoService
{
    public function __construct(private readonly SuscripcionService $suscripciones) {}

    public function crear(int $tenantId, array $datos): Producto
    {
        Tenant::query()->findOrFail($tenantId);
        $this->suscripciones->validarLimiteProductos($tenantId);
        $this->validarDatos($tenantId, $datos);

        return Producto::query()->create(array_merge($datos, ['tenant_id' => $tenantId]));
    }

    public function actualizar(int $tenantId, int $productoId, array $datos): Producto
    {
        $producto = Producto::query()->where('tenant_id', $tenantId)->findOrFail($productoId);
        $this->validarDatos($tenantId, $datos, $producto->getKey());

        $producto->update($datos);

        return $producto->refresh();
    }

    public function desactivar(int $tenantId, int $productoId): void
    {
        $producto = Producto::query()->where('tenant_id', $tenantId)->findOrFail($productoId);
        $tieneExistencia = $producto->existencias()->where('tenant_id', $tenantId)->where('cantidad', '>', 0)->exists();

        if ($tieneExistencia) {
            throw ValidationException::withMessages([
                'producto' => 'No se puede desactivar mientras tenga existencias. Registra primero la salida o transferencia del stock.',
            ]);
        }

        $producto->update(['activo' => false]);
    }

    public function activar(int $tenantId, int $productoId): void
    {
        Producto::query()->where('tenant_id', $tenantId)->findOrFail($productoId)->update(['activo' => true]);
    }

    private function validarDatos(int $tenantId, array $datos, ?int $productoId = null): void
    {
        if (!empty($datos['categoria_id']) && !Categoria::query()->where('tenant_id', $tenantId)->whereKey($datos['categoria_id'])->exists()) {
            throw ValidationException::withMessages(['categoriaId' => 'La categoría no pertenece a este tenant.']);
        }

        if (empty($datos['sku']) || empty($datos['nombre'])) {
            throw ValidationException::withMessages(['producto' => 'SKU y nombre son obligatorios.']);
        }

        $skuEnUso = Producto::query()->withTrashed()
            ->where('tenant_id', $tenantId)
            ->where('sku', $datos['sku'])
            ->when($productoId !== null, fn ($query) => $query->whereKeyNot($productoId))
            ->exists();

        if ($skuEnUso) {
            throw ValidationException::withMessages(['sku' => 'El SKU ya existe en este tenant.']);
        }
    }
}
