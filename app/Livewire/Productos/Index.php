<?php

namespace App\Livewire\Productos;

use App\Models\Categoria;
use App\Models\Producto;
use App\Services\ProductoService;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Catálogo | MULTIVERSE')]
class Index extends Component
{
    use WithPagination;

    public string $buscar = '';

    public string $sku = '';

    public string $nombre = '';

    public string $unidadMedida = 'pieza';

    public string $especificacionMedida = '';

    public string $unidadEmpaque = '';

    public string $cantidadPorEmpaque = '';

    public string $precio = '0';

    public string $stockMinimo = '0';

    public ?int $categoriaId = null;

    public bool $mostrarFormulario = false;

    public bool $mostrarInactivos = false;

    public ?int $productoEditandoId = null;

    public function abrirFormulario(): void
    {
        $this->autorizarGestion('create');
        $this->resetFormulario();
        $this->mostrarFormulario = true;
    }

    public function editar(int $productoId): void
    {
        $tenantId = (int) auth()->user()->tenant_id;
        $producto = Producto::query()->where('tenant_id', $tenantId)->findOrFail($productoId);
        auth()->user()->can('update', $producto) || abort(403);

        $this->productoEditandoId = $producto->getKey();
        $this->sku = $producto->sku;
        $this->nombre = $producto->nombre;
        $this->unidadMedida = $producto->unidad_medida;
        $this->especificacionMedida = (string) $producto->especificacion_medida;
        $this->unidadEmpaque = (string) $producto->unidad_empaque;
        $this->cantidadPorEmpaque = (string) ($producto->cantidad_por_empaque ?? '');
        $this->precio = (string) ($producto->precio_venta ?? 0);
        $this->stockMinimo = (string) $producto->stock_minimo;
        $this->categoriaId = $producto->categoria_id;
        $this->mostrarFormulario = true;
        $this->resetValidation();
    }

    public function guardar(ProductoService $service): void
    {
        $ability = $this->productoEditandoId === null ? 'create' : 'update';
        $tenantId = $this->autorizarGestion($ability, $this->productoEditandoId);

        $datos = $this->validate([
            'sku' => ['required', 'string', 'max:255', Rule::unique('productos', 'sku')->where('tenant_id', $tenantId)->ignore($this->productoEditandoId ?? 0)],
            'nombre' => ['required', 'string', 'max:255'],
            'unidadMedida' => ['required', 'string', 'max:30'],
            'especificacionMedida' => ['nullable', 'string', 'max:120'],
            'unidadEmpaque' => ['nullable', 'string', 'max:60'],
            'cantidadPorEmpaque' => ['nullable', 'numeric', 'gt:0', 'decimal:0,3'],
            'precio' => ['required', 'numeric', 'min:0'],
            'stockMinimo' => ['required', 'numeric', 'min:0'],
            'categoriaId' => ['nullable', 'integer', Rule::exists('categorias', 'id')->where('tenant_id', $tenantId)],
        ]);

        $datosProducto = [
            'sku' => $datos['sku'],
            'nombre' => $datos['nombre'],
            'unidad_medida' => $datos['unidadMedida'],
            'especificacion_medida' => trim($datos['especificacionMedida'] ?? '') ?: null,
            'unidad_empaque' => trim($datos['unidadEmpaque'] ?? '') ?: null,
            'cantidad_por_empaque' => $datos['cantidadPorEmpaque'] ?? null,
            'precio_venta' => $datos['precio'],
            'stock_minimo' => $datos['stockMinimo'],
            'categoria_id' => $datos['categoriaId'],
        ];

        if ($this->productoEditandoId !== null) {
            $service->actualizar($tenantId, $this->productoEditandoId, $datosProducto);
            Flux::toast(variant: 'success', text: 'Producto actualizado.');
        } else {
            $service->crear($tenantId, $datosProducto);
            Flux::toast(variant: 'success', text: 'Producto agregado al catálogo empresarial.');
        }

        $this->mostrarFormulario = false;
        $this->resetFormulario();
    }

    public function desactivar(int $productoId, ProductoService $service): void
    {
        $tenantId = $this->autorizarGestion('delete', $productoId);
        $service->desactivar($tenantId, $productoId);
        Flux::toast(variant: 'success', text: 'Producto desactivado; se conserva su historial.');
    }

    public function activar(int $productoId, ProductoService $service): void
    {
        $tenantId = $this->autorizarGestion('restore', $productoId);
        $service->activar($tenantId, $productoId);
        Flux::toast(variant: 'success', text: 'Producto activado.');
    }

    public function cerrarFormulario(): void
    {
        $this->mostrarFormulario = false;
        $this->resetFormulario();
    }

    private function autorizarGestion(string $ability, ?int $productoId = null): int
    {
        $user = auth()->user();
        $tenantId = (int) $user->tenant_id;
        $producto = $productoId === null
            ? Producto::class
            : Producto::query()->where('tenant_id', $tenantId)->findOrFail($productoId);

        $user->can($ability, $producto) || abort(403);

        return $tenantId;
    }

    private function resetFormulario(): void
    {
        $this->reset('sku', 'nombre', 'unidadMedida', 'especificacionMedida', 'unidadEmpaque', 'cantidadPorEmpaque', 'precio', 'stockMinimo', 'categoriaId', 'productoEditandoId');
        $this->unidadMedida = 'pieza';
        $this->precio = '0';
        $this->stockMinimo = '0';
        $this->resetValidation();
    }

    public function render()
    {
        $productos = Producto::query()
            ->where('tenant_id', auth()->user()->tenant_id)
            ->when(! $this->mostrarInactivos, fn ($query) => $query->where('activo', true))
            ->when($this->buscar !== '', fn ($query) => $query->where(fn ($items) => $items
                ->where('nombre', 'like', '%'.$this->buscar.'%')
                ->orWhere('sku', 'like', '%'.$this->buscar.'%')))
            ->with('categoria:id,nombre')
            ->orderBy('nombre')
            ->paginate(25);
        $categorias = Categoria::query()->where('tenant_id', auth()->user()->tenant_id)->orderBy('nombre')->get(['id', 'nombre']);

        $puedeGestionar = auth()->user()->can('create', Producto::class);

        return view('livewire.productos.index', compact('productos', 'categorias', 'puedeGestionar'))->layout('layouts.app');
    }
}
