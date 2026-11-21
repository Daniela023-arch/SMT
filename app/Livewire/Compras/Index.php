<?php

namespace App\Livewire\Compras;

use App\Models\Almacen;
use App\Models\Compra;
use App\Models\Existencia;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\Ubicacion;
use App\Services\AuditoriaService;
use App\Services\InventarioService;
use Flux\Flux;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Compras y recepciones | MULTIVERSE')]
class Index extends Component
{
    use WithPagination;

    public string $almacenId = '';
    public string $proveedorId = '';
    public string $nuevoProveedor = '';
    public string $folio = '';
    public string $fechaCompra = '';
    public string $notas = '';
    public array $lineas = [['producto_id' => '', 'cantidad' => '1', 'costo_unitario' => '0.00']];

    public function mount(): void
    {
        $this->autorizar();
        $this->fechaCompra = now()->toDateString();
    }

    public function agregarLinea(): void
    {
        $this->lineas[] = ['producto_id' => '', 'cantidad' => '1', 'costo_unitario' => '0.00'];
    }

    public function quitarLinea(int $indice): void
    {
        if (count($this->lineas) > 1 && array_key_exists($indice, $this->lineas)) {
            unset($this->lineas[$indice]);
            $this->lineas = array_values($this->lineas);
        }
    }

    public function updatedAlmacenId(): void
    {
        $this->resetPage();
        foreach ($this->lineas as &$linea) $linea['producto_id'] = '';
        unset($linea);
    }

    public function registrar(InventarioService $inventario, AuditoriaService $auditoria): void
    {
        $this->autorizar();
        $datos = $this->validate([
            'almacenId' => ['required', 'integer', 'min:1'],
            'proveedorId' => ['nullable', 'integer', 'min:1'],
            'nuevoProveedor' => ['nullable', 'string', 'max:255'],
            'folio' => ['nullable', 'string', 'max:80'],
            'fechaCompra' => ['required', 'date', 'before_or_equal:today'],
            'notas' => ['nullable', 'string', 'max:2000'],
            'lineas' => ['required', 'array', 'min:1'],
            'lineas.*.producto_id' => ['required', 'integer', 'min:1'],
            'lineas.*.cantidad' => ['required', 'numeric', 'gt:0', 'decimal:0,4'],
            'lineas.*.costo_unitario' => ['required', 'numeric', 'gte:0', 'decimal:0,2'],
        ]);

        $tenantId = (int) auth()->user()->tenant_id;
        $almacen = $this->almacenAutorizado((int) $datos['almacenId']);
        $productos = [];
        foreach ($datos['lineas'] as $indice => $linea) {
            $producto = Producto::query()->where('tenant_id', $tenantId)->where('activo', true)
                ->whereExists(fn ($query) => $query->selectRaw('1')->from('producto_almacen as pa')->whereColumn('pa.producto_id', 'productos.id')->where('pa.tenant_id', $tenantId)->where('pa.almacen_id', $almacen->id)->where('pa.activo', true))
                ->find($linea['producto_id']);
            if (! $producto) throw ValidationException::withMessages(["lineas.{$indice}.producto_id" => 'El producto no está activo o no pertenece a este almacén.']);
            $productos[$indice] = $producto;
        }

        $compra = DB::transaction(function () use ($datos, $tenantId, $almacen, $productos, $inventario): Compra {
            $proveedorId = null;
            if (filled($datos['proveedorId'])) {
                $proveedorId = (int) Proveedor::query()->where('tenant_id', $tenantId)->whereKey($datos['proveedorId'])->value('id');
                if (! $proveedorId) throw ValidationException::withMessages(['proveedorId' => 'Selecciona un proveedor de tu tenant.']);
            } elseif (filled($datos['nuevoProveedor'])) {
                $proveedorId = (int) Proveedor::query()->create(['tenant_id' => $tenantId, 'nombre' => trim($datos['nuevoProveedor'])])->id;
            }

            $folio = trim((string) ($datos['folio'] ?? '')) ?: 'CMP-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
            if (Compra::query()->where('tenant_id', $tenantId)->where('folio', $folio)->exists()) {
                throw ValidationException::withMessages(['folio' => 'Ese folio ya está registrado en este tenant.']);
            }
            $subtotal = collect($datos['lineas'])->sum(fn ($linea) => round((float) $linea['cantidad'] * (float) $linea['costo_unitario'], 2));
            $compra = Compra::query()->create([
                'tenant_id' => $tenantId, 'almacen_id' => $almacen->id, 'proveedor_id' => $proveedorId,
                'usuario_id' => auth()->id(), 'folio' => $folio, 'fecha_compra' => $datos['fechaCompra'],
                'subtotal' => $subtotal, 'notas' => filled($datos['notas'] ?? null) ? trim($datos['notas']) : null,
            ]);

            foreach ($datos['lineas'] as $indice => $linea) {
                /** @var Producto $producto */
                $producto = Producto::query()->where('tenant_id', $tenantId)->lockForUpdate()->findOrFail($productos[$indice]->id);
                $cantidad = (float) $linea['cantidad'];
                $costo = (float) $linea['costo_unitario'];
                $stockActual = (float) Existencia::query()->where('tenant_id', $tenantId)->where('producto_id', $producto->id)->sum('cantidad');
                $stockNuevo = $stockActual + $cantidad;
                $costoPromedio = $stockNuevo > 0
                    ? (($stockActual * (float) $producto->costo_unitario) + ($cantidad * $costo)) / $stockNuevo
                    : $costo;

                $ubicacion = Ubicacion::query()->where('tenant_id', $tenantId)->where('almacen_id', $almacen->id)->orderBy('id')->first();
                if (! $ubicacion) throw ValidationException::withMessages(['almacenId' => 'Este almacén aún no tiene una ubicación configurada.']);
                $inventario->registrarEntradaEnAlmacen(
                    $tenantId, (int) $producto->id, (int) $almacen->id, $cantidad,
                    (int) $ubicacion->id, usuarioId: (int) auth()->id(),
                    motivo: 'Recepción de compra '.$folio, referenciaTipo: Compra::class,
                    referenciaId: (int) $compra->id, tipo: 'entrada_compra',
                );
                $producto->update(['costo_unitario' => round($costoPromedio, 2)]);

                $total = round($cantidad * $costo, 2);
                $compra->detalles()->create([
                    'tenant_id' => $tenantId, 'producto_id' => $producto->id,
                    'cantidad' => $cantidad, 'costo_unitario' => $costo, 'total' => $total,
                ]);

                if ($proveedorId) {
                    DB::table('producto_proveedor')->updateOrInsert(
                        ['tenant_id' => $tenantId, 'producto_id' => $producto->id, 'proveedor_id' => $proveedorId],
                        ['costo_referencia' => $costo, 'updated_at' => now(), 'created_at' => now()],
                    );
                }
            }

            return $compra;
        });

        $auditoria->registrar((int) auth()->id(), 'compra_recibida', 'Compra', (int) $compra->id, $tenantId, null, [
            'folio' => $compra->folio, 'almacen_id' => $almacen->id, 'subtotal' => $compra->subtotal,
        ], (int) $almacen->establecimiento_id);
        $this->reset('proveedorId', 'nuevoProveedor', 'folio', 'notas');
        $this->fechaCompra = now()->toDateString();
        $this->lineas = [['producto_id' => '', 'cantidad' => '1', 'costo_unitario' => '0.00']];
        Flux::toast(variant: 'success', text: "Compra {$compra->folio} recibida; existencias y costo promedio actualizados.");
    }

    private function autorizar(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->roles()->whereIn('roles.slug', ['admin', 'gerente'])->wherePivot('tenant_id', $user->tenant_id)->exists(), 403);
        $esAdmin = $user->roles()->where('roles.slug', 'admin')->wherePivot('tenant_id', $user->tenant_id)->exists();
        abort_if(! $esAdmin && ! $user->puede_ver_almacen, 403);
    }

    private function almacenAutorizado(int $id): Almacen
    {
        $user = auth()->user();
        $tenantId = (int) $user->tenant_id;
        $query = Almacen::query()->where('tenant_id', $tenantId)->where('activo', true);
        $admin = $user->roles()->where('roles.slug', 'admin')->wherePivot('tenant_id', $tenantId)->exists();
        if (! $admin) {
            abort_unless($user->puede_ver_almacen, 403);
            $query->whereIn('establecimiento_id', DB::table('usuario_establecimiento')->where('tenant_id', $tenantId)->where('usuario_id', $user->id)->select('establecimiento_id'));
        }
        return $query->findOrFail($id);
    }

    public function render()
    {
        $user = auth()->user();
        $tenantId = (int) $user->tenant_id;
        $admin = $user->roles()->where('roles.slug', 'admin')->wherePivot('tenant_id', $tenantId)->exists();
        $almacenesQuery = Almacen::query()->where('tenant_id', $tenantId)->where('activo', true)->with('establecimiento:id,nombre')->orderBy('nombre');
        if (! $admin) $almacenesQuery->whereIn('establecimiento_id', DB::table('usuario_establecimiento')->where('tenant_id', $tenantId)->where('usuario_id', $user->id)->select('establecimiento_id'));
        $almacenes = $almacenesQuery->get();
        $productoQuery = Producto::query()->where('tenant_id', $tenantId)->where('activo', true)->orderBy('nombre');
        if ($this->almacenId !== '') {
            $productoQuery->whereExists(fn ($query) => $query->selectRaw('1')->from('producto_almacen as pa')->whereColumn('pa.producto_id', 'productos.id')->where('pa.tenant_id', $tenantId)->where('pa.almacen_id', $this->almacenId)->where('pa.activo', true));
        } else {
            $productoQuery->whereRaw('1 = 0');
        }
        $comprasQuery = Compra::query()->where('tenant_id', $tenantId)->with(['almacen.establecimiento:id,nombre', 'proveedor:id,nombre', 'usuario:id,name', 'detalles.producto:id,nombre,sku'])->latest('fecha_compra')->latest('id');
        if (! $admin) $comprasQuery->whereIn('almacen_id', $almacenes->modelKeys());
        return view('livewire.compras.index', [
            'almacenes' => $almacenes,
            'productos' => $productoQuery->get(['id', 'sku', 'nombre', 'unidad_medida', 'costo_unitario']),
            'proveedores' => Proveedor::query()->where('tenant_id', $tenantId)->orderBy('nombre')->get(['id', 'nombre']),
            'compras' => $comprasQuery->paginate(10),
            'gastoMes' => Compra::query()->where('tenant_id', $tenantId)->whereBetween('fecha_compra', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->sum('subtotal'),
            'comprasMes' => Compra::query()->where('tenant_id', $tenantId)->whereBetween('fecha_compra', [now()->startOfMonth()->toDateString(), now()->endOfMonth()->toDateString()])->count(),
        ])->layout('layouts.app');
    }
}
