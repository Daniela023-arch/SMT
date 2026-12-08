<?php

namespace App\Livewire\Tenant;

use App\Models\Almacen;
use App\Models\Categoria;
use App\Models\Compra;
use App\Models\SolicitudCierreCaja;
use App\Models\Proveedor;
use App\Models\DetalleVenta;
use App\Models\Existencia;
use App\Models\StockMovimiento;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Reportes | MULTIVERSE')]
class Reportes extends Component
{
    use WithPagination;
    public string $productoId = '';
    public string $productoFiltro = '';
    public string $vendedorId = '';
    public string $vendedorFiltro = '';
    public string $tipoMovimiento = '';
    public string $tipoMovimientoFiltro = '';
    public string $desde = '';
    public string $hasta = '';
    public string $almacenId = '';
    public string $desdeFiltro = '';
    public string $hastaFiltro = '';
    public string $almacenFiltro = '';
    public string $categoriaId = '';
    public string $categoriaFiltro = '';
    public string $proveedorId = '';
    public string $proveedorFiltro = '';
    public string $metodoPago = '';
    public string $metodoPagoFiltro = '';
    public string $folio = '';
    public string $folioFiltro = '';
    public string $estadoVenta = 'todas';
    public string $estadoVentaFiltro = 'todas';

    public function mount(): void
    {
        $this->autorizar();
        $this->desde = now()->startOfMonth()->toDateString();
        $this->hasta = now()->toDateString();
        $this->desdeFiltro = $this->desde;
        $this->hastaFiltro = $this->hasta;
        if (request()->query('filtrar') === '1') {
            foreach (['desdeFiltro', 'hastaFiltro', 'almacenFiltro', 'categoriaFiltro', 'proveedorFiltro', 'metodoPagoFiltro', 'folioFiltro', 'estadoVentaFiltro', 'productoFiltro', 'vendedorFiltro', 'tipoMovimientoFiltro'] as $campo) {
                $valor = request()->query($campo);
                if (is_string($valor)) $this->{$campo} = $valor;
            }
            $this->aplicarFiltros();
        }
    }

    public function aplicarFiltros(): void
    {
        $this->autorizar();
        $tenantId = (int) auth()->user()->tenant_id;
        $datos = Validator::make([
            'desdeFiltro' => $this->desdeFiltro,
            'hastaFiltro' => $this->hastaFiltro,
            'almacenFiltro' => $this->almacenFiltro,
            'categoriaFiltro' => $this->categoriaFiltro,
            'proveedorFiltro' => $this->proveedorFiltro,
            'metodoPagoFiltro' => $this->metodoPagoFiltro,
            'folioFiltro' => $this->folioFiltro,
            'estadoVentaFiltro' => $this->estadoVentaFiltro,
            'productoFiltro' => $this->productoFiltro,
            'vendedorFiltro' => $this->vendedorFiltro,
            'tipoMovimientoFiltro' => $this->tipoMovimientoFiltro,
        ], [
            'desdeFiltro' => ['required', 'date', 'before_or_equal:today'],
            'hastaFiltro' => ['required', 'date', 'after_or_equal:desdeFiltro', 'before_or_equal:today'],
            'almacenFiltro' => ['nullable', 'integer', 'min:1'],
            'categoriaFiltro' => ['nullable', 'integer', Rule::exists('categorias', 'id')->where('tenant_id', $tenantId)],
            'proveedorFiltro' => ['nullable', 'integer', Rule::exists('proveedores', 'id')->where('tenant_id', $tenantId)->whereNull('deleted_at')],
            'metodoPagoFiltro' => ['nullable', Rule::in(['efectivo', 'tarjeta', 'transferencia', 'otro'])],
            'folioFiltro' => ['nullable', 'string', 'max:80'],
            'estadoVentaFiltro' => ['required', 'in:todas,confirmada,cancelada'],
            'productoFiltro' => ['nullable', 'integer', Rule::exists('productos', 'id')->where('tenant_id', $tenantId)],
            'vendedorFiltro' => ['nullable', 'integer', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
            'tipoMovimientoFiltro' => ['nullable', Rule::in(['entradas', 'salidas'])],
        ])->validate();

        if (filled($datos['almacenFiltro'] ?? null)) {
            abort_unless($this->almacenesPermitidos()->whereKey($datos['almacenFiltro'])->exists(), 403);
        }

        $this->desde = $datos['desdeFiltro'];
        $this->hasta = $datos['hastaFiltro'];
        $this->almacenId = (string) ($datos['almacenFiltro'] ?? '');
        $this->categoriaId = (string) ($datos['categoriaFiltro'] ?? '');
        $this->proveedorId = (string) ($datos['proveedorFiltro'] ?? '');
        $this->metodoPago = (string) ($datos['metodoPagoFiltro'] ?? '');
        $this->folio = trim((string) ($datos['folioFiltro'] ?? ''));
        $this->estadoVenta = $datos['estadoVentaFiltro'];
        $this->productoId = (string) ($datos['productoFiltro'] ?? '');
        $this->vendedorId = (string) ($datos['vendedorFiltro'] ?? '');
        $this->tipoMovimiento = (string) ($datos['tipoMovimientoFiltro'] ?? '');
        $this->resetPage('comprasPagina');
        $this->resetValidation();
    }

    public function limpiarFiltros(): void
    {
        $this->desde = now()->startOfMonth()->toDateString();
        $this->hasta = now()->toDateString();
        $this->almacenId = '';
        $this->desdeFiltro = $this->desde;
        $this->hastaFiltro = $this->hasta;
        $this->almacenFiltro = '';
        $this->categoriaId = '';
        $this->categoriaFiltro = '';
        $this->proveedorId = '';
        $this->proveedorFiltro = '';
        $this->metodoPago = '';
        $this->metodoPagoFiltro = '';
        $this->folio = '';
        $this->folioFiltro = '';
        $this->estadoVenta = 'todas';
        $this->estadoVentaFiltro = 'todas';
        $this->productoId = $this->productoFiltro = '';
        $this->vendedorId = $this->vendedorFiltro = '';
        $this->tipoMovimiento = $this->tipoMovimientoFiltro = '';
        $this->resetPage('comprasPagina');
        $this->resetValidation();
    }

    private function filtrosPendientes(): bool
    {
        return $this->desdeFiltro !== $this->desde
            || $this->hastaFiltro !== $this->hasta
            || $this->almacenFiltro !== $this->almacenId
            || $this->categoriaFiltro !== $this->categoriaId
            || $this->proveedorFiltro !== $this->proveedorId
            || $this->metodoPagoFiltro !== $this->metodoPago
            || trim($this->folioFiltro) !== $this->folio
            || $this->estadoVentaFiltro !== $this->estadoVenta
            || $this->productoFiltro !== $this->productoId
            || $this->vendedorFiltro !== $this->vendedorId
            || $this->tipoMovimientoFiltro !== $this->tipoMovimiento;
    }

    public function updatedDesde(): void { $this->validarRango(); }
    public function updatedHasta(): void { $this->validarRango(); }

    private function autorizar(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->puedeAccederModuloGerente('reportes'), 403);
    }

    private function validarRango(): void
    {
        $validador = Validator::make([
            'desde' => $this->desde,
            'hasta' => $this->hasta,
        ], ['desde' => ['required', 'date', 'before_or_equal:today'], 'hasta' => ['required', 'date', 'after_or_equal:desde', 'before_or_equal:today']]);
        if ($validador->fails()) $this->addError('rango', 'La fecha final debe ser igual o posterior a la inicial.');
        else $this->resetValidation('rango');
        $this->validarAlmacen();
    }

    private function validarAlmacen(): void
    {
        if ($this->almacenId === '') return;
        abort_unless($this->almacenesPermitidos()->whereKey($this->almacenId)->exists(), 403);
    }

    private function periodoSql(string $columna): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%Y-%m', {$columna})",
            'mysql', 'mariadb' => "DATE_FORMAT({$columna}, '%Y-%m')",
            default => "to_char({$columna}, 'YYYY-MM')",
        };
    }

    private function almacenesPermitidos()
    {
        $user = auth()->user();
        $tenantId = (int) $user->tenant_id;
        $query = Almacen::query()->where('tenant_id', $tenantId)->where('activo', true);
        $esAdmin = $user->roles()->where('roles.slug', 'admin')->wherePivot('tenant_id', $tenantId)->exists();
        if (! $esAdmin) {
            $branchIds = DB::table('usuario_establecimiento')->where('tenant_id', $tenantId)
                ->where('usuario_id', $user->id)->select('establecimiento_id');
            $query->whereIn('establecimiento_id', $branchIds);
        }
        return $query;
    }

    public function render()
    {
        $this->autorizar();
        $periodo = Validator::make([
            'desde' => $this->desde,
            'hasta' => $this->hasta,
        ], [
            'desde' => ['required', 'date', 'before_or_equal:today'],
            'hasta' => ['required', 'date', 'after_or_equal:desde', 'before_or_equal:today'],
        ]);
        $desdeReporte = $periodo->fails() ? now()->startOfMonth()->toDateString() : $this->desde;
        $hastaReporte = $periodo->fails() ? now()->toDateString() : $this->hasta;
        $this->validarAlmacen();

        $user = auth()->user();
        $tenantId = (int) $user->tenant_id;
        $esAdmin = $user->roles()->where('roles.slug', 'admin')->wherePivot('tenant_id', $tenantId)->exists();
        // El permiso de reportes permite consultar datos de las sucursales asignadas.
        $verVentas = true;
        $verAlmacen = true;
        $warehouseQuery = $this->almacenesPermitidos();
        if ($this->almacenId !== '') $warehouseQuery->whereKey($this->almacenId);
        $warehouseIds = $warehouseQuery->pluck('id');

        $ventasQuery = Venta::query()->where('tenant_id', $tenantId)
            ->whereDate('created_at', '>=', $desdeReporte)->whereDate('created_at', '<=', $hastaReporte);
        $comprasQuery = Compra::query()->where('tenant_id', $tenantId)
            ->whereDate('fecha_compra', '>=', $desdeReporte)->whereDate('fecha_compra', '<=', $hastaReporte);
        $movimientosQuery = StockMovimiento::query()->where('tenant_id', $tenantId)
            ->whereDate('created_at', '>=', $desdeReporte)->whereDate('created_at', '<=', $hastaReporte);
        if (! $esAdmin) {
            if ($verVentas) $ventasQuery->whereIn('establecimiento_id', DB::table('usuario_establecimiento')->where('tenant_id', $tenantId)->where('usuario_id', $user->id)->select('establecimiento_id'));
            if ($verAlmacen) {
                $comprasQuery->whereIn('almacen_id', $warehouseIds);
                $movimientosQuery->where(fn ($query) => $query->whereIn('almacen_origen_id', $warehouseIds)->orWhereIn('almacen_destino_id', $warehouseIds));
            }
        }
        if ($this->almacenId !== '') {
            $ventasQuery->where('almacen_id', $this->almacenId);
            $comprasQuery->where('almacen_id', $this->almacenId);
            $movimientosQuery->where(fn ($query) => $query->where('almacen_origen_id', $this->almacenId)->orWhere('almacen_destino_id', $this->almacenId));
        }
        if ($this->categoriaId !== '') {
            $categoriaId = (int) $this->categoriaId;
            $ventasQuery->whereHas('detallesVenta.producto', fn ($query) => $query->where('productos.tenant_id', $tenantId)->where('productos.categoria_id', $categoriaId));
            $comprasQuery->whereHas('detalles.producto', fn ($query) => $query->where('productos.tenant_id', $tenantId)->where('productos.categoria_id', $categoriaId));
            $movimientosQuery->whereHas('producto', fn ($query) => $query->where('productos.tenant_id', $tenantId)->where('productos.categoria_id', $categoriaId));
        }
        if ($this->productoId !== '') {
            $productoId = (int) $this->productoId;
            $ventasQuery->whereHas('detallesVenta', fn ($query) => $query->where('producto_id', $productoId)->where('tenant_id', $tenantId));
            $comprasQuery->whereHas('detalles', fn ($query) => $query->where('producto_id', $productoId)->where('tenant_id', $tenantId));
            $movimientosQuery->where('producto_id', $productoId);
        }
        if ($this->vendedorId !== '') $ventasQuery->where('usuario_id', (int) $this->vendedorId);
        if ($this->tipoMovimiento === 'entradas') $movimientosQuery->whereIn('tipo', ['entrada', 'entrada_manual', 'entrada_inicial', 'entrada_compra']);
        if ($this->tipoMovimiento === 'salidas') $movimientosQuery->whereIn('tipo', ['salida', 'salida_manual', 'baja_manual', 'salida_venta']);
        if ($this->proveedorId !== '') $comprasQuery->where('proveedor_id', (int) $this->proveedorId);
        if ($this->metodoPago !== '') $ventasQuery->whereHas('pagos', fn ($query) => $query->where('pagos.tenant_id', $tenantId)->where('pagos.estado', 'pagado')->where('pagos.metodo', $this->metodoPago));
        if ($this->folio !== '') {
            $folio = '%'.mb_strtolower($this->folio).'%';
            $ventasQuery->whereRaw('LOWER(folio) LIKE ?', [$folio]);
            $comprasQuery->whereRaw('LOWER(folio) LIKE ?', [$folio]);
        }
        $ventasConfirmadasQuery = (clone $ventasQuery)->where('ventas.estado', 'confirmada');
        $operacionesVentaQuery = (clone $ventasQuery)->whereIn('ventas.estado', ['confirmada', 'cancelada']);
        if ($this->estadoVenta !== 'todas') $operacionesVentaQuery->where('ventas.estado', $this->estadoVenta);
        $cancelacionesQuery = (clone $operacionesVentaQuery)->where('ventas.estado', 'cancelada');
        $ventas = $verVentas ? (clone $operacionesVentaQuery)->with(['usuario:id,name', 'almacen:id,nombre', 'establecimiento:id,nombre'])->latest('created_at')->limit(10)->get() : collect();
        $compras = $verAlmacen ? (clone $comprasQuery)->with(['proveedor:id,nombre', 'almacen:id,nombre', 'usuario:id,name', 'detalles.producto:id,nombre,sku'])->latest('fecha_compra')->paginate(10, ['*'], 'comprasPagina') : null;
        $movimientos = $verAlmacen ? (clone $movimientosQuery)->with(['producto:id,nombre,sku', 'usuario:id,name', 'almacenOrigen:id,nombre', 'almacenDestino:id,nombre'])->latest('created_at')->limit(12)->get() : collect();

        $detallesVentaQuery = DetalleVenta::query()->where('tenant_id', $tenantId)
            ->whereHas('venta', function ($query) use ($ventasConfirmadasQuery): void {
                $query->whereIn('id', (clone $ventasConfirmadasQuery)->select('ventas.id'));
            });
        $detallesConCosto = $verVentas ? (clone $detallesVentaQuery)->whereNotNull('costo_unitario')->get(['cantidad', 'precio_unitario', 'costo_unitario', 'total']) : collect();
        $lineasSinCosto = $verVentas ? (clone $detallesVentaQuery)->whereNull('costo_unitario')->count() : 0;
        $costoVendido = (float) $detallesConCosto->sum(fn ($linea) => (float) $linea->costo_unitario * (float) $linea->cantidad);
        $ingresoConCosto = (float) $detallesConCosto->sum('total');
        $utilidadBruta = $ingresoConCosto - $costoVendido;

        $ventasPeriodoSql = $this->periodoSql('created_at');
        $comprasPeriodoSql = $this->periodoSql('fecha_compra');
        $utilidadPeriodoSql = $this->periodoSql('v.created_at');
        $ventasPorMes = $verVentas
            ? (clone $ventasQuery)->where("ventas.estado", "confirmada")->selectRaw("{$ventasPeriodoSql} as periodo, SUM(total) as importe")
                ->groupByRaw($ventasPeriodoSql)->orderBy('periodo')->get()->keyBy('periodo')
            : collect();
        $comprasPorMes = $verAlmacen
            ? (clone $comprasQuery)->selectRaw("{$comprasPeriodoSql} as periodo, SUM(subtotal) as importe")
                ->groupByRaw($comprasPeriodoSql)->orderBy('periodo')->get()->keyBy('periodo')
            : collect();
        $utilidadPorMes = collect();
        if ($verVentas) {
            $utilidadPorMesQuery = DB::table('detalles_venta as dv')
                ->join('ventas as v', function ($join): void {
                    $join->on('v.id', '=', 'dv.venta_id')->on('v.tenant_id', '=', 'dv.tenant_id');
                })
                ->where('dv.tenant_id', $tenantId)->where('v.tenant_id', $tenantId)->where('v.estado', 'confirmada')
                ->whereDate('v.created_at', '>=', $desdeReporte)->whereDate('v.created_at', '<=', $hastaReporte)
                ->whereIn('v.id', (clone $ventasQuery)->where('ventas.estado', 'confirmada')->select('ventas.id'));
            if (! $esAdmin) {
                $utilidadPorMesQuery->whereIn('v.establecimiento_id', DB::table('usuario_establecimiento')->where('tenant_id', $tenantId)->where('usuario_id', $user->id)->select('establecimiento_id'));
            }
            if ($this->almacenId !== '') $utilidadPorMesQuery->where('v.almacen_id', $this->almacenId);
            $utilidadPorMes = $utilidadPorMesQuery
                ->selectRaw("{$utilidadPeriodoSql} as periodo, COALESCE(SUM(CASE WHEN dv.costo_unitario IS NOT NULL THEN dv.total - (dv.costo_unitario * dv.cantidad) ELSE 0 END), 0) as importe")
                ->groupByRaw($utilidadPeriodoSql)->orderBy('periodo')->get()->keyBy('periodo');
        }
        $periodosGrafica = $ventasPorMes->keys()->merge($comprasPorMes->keys())->merge($utilidadPorMes->keys())->unique()->sort()->values()->take(-12);
        $grafica = $periodosGrafica->map(function (string $periodo) use ($ventasPorMes, $comprasPorMes, $utilidadPorMes): array {
            $fecha = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $periodo);
            return [
                'periodo' => $fecha?->format('m/y') ?? $periodo,
                'ventas' => (float) ($ventasPorMes->get($periodo)->importe ?? 0),
                'compras' => (float) ($comprasPorMes->get($periodo)->importe ?? 0),
                'utilidad' => (float) ($utilidadPorMes->get($periodo)->importe ?? 0),
            ];
        });
        $maximoGrafica = max(1, (float) $grafica->flatMap(fn ($fila) => [$fila['ventas'], $fila['compras']])->max());
        $grafica = $grafica->map(function (array $fila) use ($maximoGrafica): array {
            $fila['ventas_altura'] = $fila['ventas'] > 0 ? max(2, round($fila['ventas'] / $maximoGrafica * 100, 2)) : 0;
            $fila['compras_altura'] = $fila['compras'] > 0 ? max(2, round($fila['compras'] / $maximoGrafica * 100, 2)) : 0;
            return $fila;
        });

        $valorInventario = 0.0;
        if ($verAlmacen) {
            $valorInventario = (float) Existencia::query()->where('existencias.tenant_id', $tenantId)->whereIn('existencias.almacen_id', $warehouseIds)
                ->join('productos', function ($join) use ($tenantId): void {
                    $join->on('productos.id', '=', 'existencias.producto_id')->where('productos.tenant_id', '=', $tenantId);
                })->selectRaw('COALESCE(SUM(existencias.cantidad * productos.costo_unitario), 0) as valor')->value('valor');
        }
        $cierreCaja = $verVentas && $warehouseIds->isNotEmpty() ? SolicitudCierreCaja::query()->where('tenant_id', $tenantId)
            ->whereBetween(DB::raw('DATE(solicitada_at)'), [$desdeReporte, $hastaReporte])
            ->whereHas('turno', fn ($query) => $query->whereIn('almacen_id', $warehouseIds))
            ->with(['turno.usuario:id,name', 'turno.almacen:id,nombre', 'revisor:id,name'])->latest('solicitada_at')->first() : null;

        $categorias = Categoria::query()->where('tenant_id', $tenantId)->orderBy('nombre')->get(['id', 'nombre']);
        $productosFiltro = \App\Models\Producto::query()->where('tenant_id', $tenantId)->orderBy('nombre')->get(['id', 'nombre', 'sku']);
        $vendedoresFiltro = DB::table('users')->where('tenant_id', $tenantId)->whereIn('id', Venta::query()->where('tenant_id', $tenantId)->whereIn('almacen_id', $warehouseIds)->select('usuario_id'))->orderBy('name')->get(['id', 'name']);
        $proveedores = Proveedor::query()->where('tenant_id', $tenantId)->orderBy('nombre')->get(['id', 'nombre']);
        $nombreCategoria = $categorias->firstWhere('id', (int) $this->categoriaId)?->nombre;
        $nombreProveedor = $proveedores->firstWhere('id', (int) $this->proveedorId)?->nombre;
        $resumenFiltros = collect([
            $nombreCategoria ? 'Categoría: '.$nombreCategoria : null,
            $nombreProveedor ? 'Proveedor: '.$nombreProveedor : null,
            $this->productoId !== '' ? 'Producto: '.($productosFiltro->firstWhere('id', (int) $this->productoId)?->nombre ?? 'Seleccionado') : null,
            $this->vendedorId !== '' ? 'Vendedor: '.($vendedoresFiltro->firstWhere('id', (int) $this->vendedorId)?->name ?? 'Seleccionado') : null,
            $this->tipoMovimiento === 'entradas' ? 'Solo entradas' : ($this->tipoMovimiento === 'salidas' ? 'Solo salidas' : null),
            $this->metodoPago !== '' ? 'Pago: '.$this->metodoPago : null,
            $this->folio !== '' ? 'Folio: '.$this->folio : null,
            $this->estadoVenta === 'cancelada' ? 'Solo cancelaciones' : ($this->estadoVenta === 'confirmada' ? 'Solo ventas confirmadas' : null),
        ])->filter()->implode(' · ');

        return view('livewire.tenant.reportes', [
            'esAdmin' => $esAdmin,
            'almacenSeleccionado' => $this->almacenId !== '' ? $this->almacenesPermitidos()->with('establecimiento:id,nombre')->find($this->almacenId) : null,
            'filtrosPendientes' => $this->filtrosPendientes(),
            'desdeReporte' => $desdeReporte,
            'hastaReporte' => $hastaReporte,
            'verVentas' => $verVentas,
            'verAlmacen' => $verAlmacen,
            'almacenes' => $this->almacenesPermitidos()->with('establecimiento:id,nombre')->orderBy('nombre')->get(),
            'categorias' => $categorias,
            'proveedores' => $proveedores,
            'productosFiltro' => $productosFiltro,
            'vendedoresFiltro' => $vendedoresFiltro,
            'resumenFiltros' => $resumenFiltros,
            'ventas' => $ventas,
            'estadoVentaSeleccionado' => $this->estadoVenta,
            'compras' => $compras,
            'movimientos' => $movimientos,
            'grafica' => $grafica,
            'graficaVentas' => $verVentas,
            'graficaCompras' => $verAlmacen,
            'cierreCaja' => $cierreCaja,
            'totalVentas' => $verVentas ? (float) (clone $ventasQuery)->where('ventas.estado', 'confirmada')->sum('total') : 0,
            'numeroVentas' => $verVentas ? (clone $ventasQuery)->where('ventas.estado', 'confirmada')->count() : 0,
            'totalCancelaciones' => $verVentas ? (float) (clone $cancelacionesQuery)->sum('total') : 0,
            'numeroCancelaciones' => $verVentas ? (clone $cancelacionesQuery)->count() : 0,
            'gastoCompras' => $verAlmacen ? (float) (clone $comprasQuery)->sum('subtotal') : 0,
            'numeroCompras' => $verAlmacen ? (clone $comprasQuery)->count() : 0,
            'costoVendido' => $costoVendido,
            'utilidadBruta' => $utilidadBruta,
            'lineasSinCosto' => $lineasSinCosto,
            'valorInventario' => $valorInventario,
            'entradas' => $verAlmacen ? (float) (clone $movimientosQuery)->whereIn('tipo', ['entrada', 'entrada_manual', 'entrada_inicial', 'entrada_compra'])->sum('cantidad') : 0,
            'salidas' => $verAlmacen ? (float) (clone $movimientosQuery)->whereIn('tipo', ['salida', 'salida_manual', 'baja_manual', 'salida_venta'])->sum('cantidad') : 0,
        ])->layout('layouts.app');
    }
}
