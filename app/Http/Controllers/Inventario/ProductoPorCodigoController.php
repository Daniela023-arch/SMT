<?php

namespace App\Http\Controllers\Inventario;

use App\Http\Requests\Inventario\BuscarProductoPorCodigoRequest;
use App\Models\Producto;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class ProductoPorCodigoController
{
    /**
     * Busca un producto por SKU o código de barras dentro del almacén autorizado.
     * Respuesta: datos mínimos del producto y su existencia en ese almacén.
     */
    public function __invoke(BuscarProductoPorCodigoRequest $request, int $establecimiento, int $almacen): JsonResponse
    {
        $datos = $request->validated();

        $tenantId = (int) $request->user()->tenant_id;
        $codigo = $datos['codigo'];

        $producto = Producto::query()
            ->where('productos.tenant_id', $tenantId)
            ->where('productos.activo', true)
            ->where(fn ($query) => $query
                ->where('productos.sku', $codigo)
                ->orWhereHas('codigosIdentificacion', fn ($codigos) => $codigos
                    ->where('tenant_id', $tenantId)
                    ->where('codigo', $codigo)))
            ->whereExists(fn ($query) => $query->selectRaw('1')
                ->from('producto_almacen as pa')
                ->whereColumn('pa.producto_id', 'productos.id')
                ->where('pa.tenant_id', $tenantId)
                ->where('pa.almacen_id', $almacen)
                ->where('pa.activo', true))
            ->with('categoria:id,nombre')
            ->with(['existencias' => fn ($existencias) => $existencias
                ->where('tenant_id', $tenantId)
                ->where('almacen_id', $almacen)
                ->with('ubicacion:id,nombre')])
            ->withSum(['existencias as existencia_almacen' => fn ($existencias) => $existencias
                ->where('tenant_id', $tenantId)
                ->where('almacen_id', $almacen)], 'cantidad')
            ->first();

        if ($producto === null) {
            return response()->json(['message' => 'No encontramos ese código en este almacén.'], 404);
        }

        Gate::authorize('view', $producto);

        $existencia = (float) ($producto->existencia_almacen ?? 0);

        return response()->json([
            'data' => [
                'id' => (int) $producto->id,
                'nombre' => $producto->nombre,
                'sku' => $producto->sku,
                'categoria' => $producto->categoria?->nombre ?? 'Sin categoría',
                'unidad' => $producto->unidad_medida,
                'especificacion' => $producto->especificacion_medida,
                'unidad_empaque' => $producto->unidad_empaque,
                'cantidad_por_empaque' => $producto->cantidad_por_empaque === null ? null : (float) $producto->cantidad_por_empaque,
                'existencia' => $existencia,
                'ubicaciones' => $producto->existencias->pluck('ubicacion.nombre')->filter()->unique()->values(),
                'stock_minimo' => (float) $producto->stock_minimo,
                'estado' => $existencia <= (float) $producto->stock_minimo
                    ? ($existencia > 0 ? 'Stock bajo' : 'Agotado')
                    : 'Disponible',
                'imagen_url' => $producto->imagen_path ? Storage::disk('public')->url($producto->imagen_path) : null,
            ],
        ]);
    }
}
