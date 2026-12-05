<?php

namespace App\Livewire\Tenant;

use App\Models\Almacen;
use App\Models\Compra;
use App\Models\CierreCaja;
use App\Models\DetalleVenta;
use App\Models\Existencia;
use App\Models\Pago;
use App\Models\StockMovimiento;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use App\Services\AuditoriaService;
use Flux\Flux;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Reportes | MULTIVERSE')]
class Reportes extends Component
{
    public string $desde = '';
    public string $hasta = '';
    public string $almacenId = '';
    public string $desdeFiltro = '';
    public string $hastaFiltro = '';
    public string $almacenFiltro = '';
    public string $efectivoContado = '';
    public string $notasCierre = '';

    public function mount(): void
    {
        $this->autorizar();
        $this->desde = now()->startOfMonth()->toDateString();
        $this->hasta = now()->toDateString();
        $this->desdeFiltro = $this->desde;
        $this->hastaFiltro = $this->hasta;
    }

    public function aplicarFiltros(): void
    {
        $this->autorizar();
        $datos = Validator::make([
            'desdeFiltro' => $this->desdeFiltro,
            'hastaFiltro' => $this->hastaFiltro,
            'almacenFiltro' => $this->almacenFiltro,
        ], [
            'desdeFiltro' => ['required', 'date', 'before_or_equal:today'],
            'hastaFiltro' => ['required', 'date', 'after_or_equal:desdeFiltro', 'before_or_equal:today'],
            'almacenFiltro' => ['nullable', 'integer', 'min:1'],
        ])->validate();

        if (filled($datos['almacenFiltro'] ?? null)) {
            abort_unless($this->almacenesPermitidos()->whereKey($datos['almacenFiltro'])->exists(), 403);
        }

        $this->desde = $datos['desdeFiltro'];
        $this->hasta = $datos['hastaFiltro'];
        $this->almacenId = (string) ($datos['almacenFiltro'] ?? '');
        $this->resetValidation('rango');
        $this->resetValidation('almacenFiltro');
    }

    public function limpiarFiltros(): void
    {
        $this->desde = now()->startOfMonth()->toDateString();
        $this->hasta = now()->toDateString();
        $this->almacenId = '';
        $this->desdeFiltro = $this->desde;
        $this->hastaFiltro = $this->hasta;
        $this->almacenFiltro = '';
        $this->resetValidation();
    }

    private function filtrosPendientes(): bool
    {
        return $this->desdeFiltro !== $this->desde
            || $this->hastaFiltro !== $this->hasta
            || $this->almacenFiltro !== $this->almacenId;
    }

    public function updatedDesde(): void { $this->validarRango(); }
    public function updatedHasta(): void { $this->validarRango(); }

    private function autorizar(): void
    {
        $user = auth()->user();
        abort_unless($user && $user->roles()->whereIn('roles.slug', ['admin', 'gerente'])->wherePivot('tenant_id', $user->tenant_id)->exists(), 403);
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

    public function guardarCierreCaja(AuditoriaService $auditoria): void
    {
        $this->autorizar();
        $user = auth()->user();
        $tenantId = (int) $user->tenant_id;
        $esAdmin = $user->roles()->where('roles.slug', 'admin')->wherePivot('tenant_id', $tenantId)->exists();
        abort_unless($esAdmin || $user->puede_ver_punto_venta, 403);
        if ($this->filtrosPendientes()) {
            throw ValidationException::withMessages(['rango' => 'Aplica los filtros antes de registrar el cierre de caja.']);
        }

        $datos = $this->validate([
            'desde' => ['required', 'date', 'before_or_equal:today'],
            'hasta' => ['required', 'date', 'after_or_equal:desde', 'before_or_equal:today'],
            'almacenId' => ['required', 'integer', 'min:1'],
            'efectivoContado' => ['required', 'numeric', 'gte:0', 'decimal:0,2'],
            'notasCierre' => ['nullable', 'string', 'max:1000'],
        ]);

        $almacen = $this->almacenesPermitidos()->with('establecimiento:id,nombre')->findOrFail($datos['almacenId']);
        $existente = CierreCaja::query()->where('tenant_id', $tenantId)->where('almacen_id', $almacen->id)
            ->whereDate('fecha_inicio', $datos['desde'])->whereDate('fecha_fin', $datos['hasta'])->exists();
        if ($existente) {
            throw ValidationException::withMessages(['cierreCaja' => 'Ya existe un cierre para este almacén y periodo.']);
        }

        $esperado = (float) $this->pagosEfectivoQuery($tenantId, $esAdmin, $datos['desde'], $datos['hasta'], (int) $almacen->id)->sum('monto');
        $contado = (float) $datos['efectivoContado'];
        $cierre = CierreCaja::query()->create([
            'tenant_id' => $tenantId,
            'establecimiento_id' => $almacen->establecimiento_id,
            'almacen_id' => $almacen->id,
            'usuario_id' => $user->id,
            'fecha_inicio' => $datos['desde'],
            'fecha_fin' => $datos['hasta'],
            'efectivo_esperado' => $esperado,
            'efectivo_contado' => $contado,
            'diferencia' => round($contado - $esperado, 2),
            'notas' => filled($datos['notasCierre'] ?? null) ? trim($datos['notasCierre']) : null,
        ]);

        $auditoria->registrar((int) $user->id, 'cierre_caja_registrado', 'CierreCaja', (int) $cierre->id, $tenantId, null, [
            'almacen_id' => $almacen->id,
            'fecha_inicio' => $datos['desde'],
            'fecha_fin' => $datos['hasta'],
            'efectivo_esperado' => $esperado,
            'efectivo_contado' => $contado,
            'diferencia' => $cierre->diferencia,
        ], (int) $almacen->establecimiento_id);

        $this->reset('efectivoContado', 'notasCierre');
        Flux::toast(variant: 'success', text: 'Cierre de caja registrado. La diferencia quedó guardada en el reporte.');
    }

    private function pagosEfectivoQuery(int $tenantId, bool $esAdmin, string $desde, string $hasta, ?int $almacenId = null)
    {
        $user = auth()->user();
        $query = Pago::query()->where('pagos.tenant_id', $tenantId)
            ->where('pagos.metodo', 'efectivo')->where('pagos.estado', 'pagado')
            ->whereNotNull('pagos.pagado_at')->whereDate('pagos.pagado_at', '>=', $desde)
            ->whereDate('pagos.pagado_at', '<=', $hasta)
            ->whereHas('venta', function ($ventas) use ($tenantId, $esAdmin, $user, $almacenId): void {
                $ventas->where('ventas.tenant_id', $tenantId)->where('ventas.estado', 'confirmada');
                if ($almacenId !== null) $ventas->where('ventas.almacen_id', $almacenId);
                if (! $esAdmin) {
                    $ventas->whereIn('ventas.establecimiento_id', DB::table('usuario_establecimiento')
                        ->where('tenant_id', $tenantId)->where('usuario_id', $user->id)->select('establecimiento_id'));
                }
            });
        return $query;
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
        $verVentas = $esAdmin || (bool) $user->puede_ver_punto_venta;
        $verAlmacen = $esAdmin || (bool) $user->puede_ver_almacen;
        $warehouseQuery = $this->almacenesPermitidos();
        if ($this->almacenId !== '') $warehouseQuery->whereKey($this->almacenId);
        $warehouseIds = $warehouseQuery->pluck('id');

        $ventasQuery = Venta::query()->where('tenant_id', $tenantId)->where('estado', 'confirmada')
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

        $ventas = $verVentas ? (clone $ventasQuery)->with(['usuario:id,name', 'almacen:id,nombre', 'establecimiento:id,nombre'])->latest('created_at')->limit(10)->get() : collect();
        $compras = $verAlmacen ? (clone $comprasQuery)->with(['proveedor:id,nombre', 'almacen:id,nombre', 'usuario:id,name'])->latest('fecha_compra')->limit(10)->get() : collect();
        $movimientos = $verAlmacen ? (clone $movimientosQuery)->with(['producto:id,nombre,sku', 'usuario:id,name', 'almacenOrigen:id,nombre', 'almacenDestino:id,nombre'])->latest('created_at')->limit(12)->get() : collect();

        $detallesVentaQuery = DetalleVenta::query()->where('tenant_id', $tenantId)
            ->whereHas('venta', function ($query) use ($ventasQuery): void {
                $query->whereIn('id', (clone $ventasQuery)->select('id'));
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
            ? (clone $ventasQuery)->selectRaw("{$ventasPeriodoSql} as periodo, SUM(total) as importe")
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
                ->whereDate('v.created_at', '>=', $desdeReporte)->whereDate('v.created_at', '<=', $hastaReporte);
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
        $pagosEfectivoQuery = $verVentas ? $this->pagosEfectivoQuery($tenantId, $esAdmin, $desdeReporte, $hastaReporte, $this->almacenId !== '' ? (int) $this->almacenId : null) : null;
        $efectivoEsperado = $pagosEfectivoQuery ? (float) (clone $pagosEfectivoQuery)->sum('monto') : 0.0;
        $cierreCaja = $this->almacenId !== '' ? CierreCaja::query()->where('tenant_id', $tenantId)->where('almacen_id', $this->almacenId)
            ->whereDate('fecha_inicio', $desdeReporte)->whereDate('fecha_fin', $hastaReporte)->with('usuario:id,name')->first() : null;

        return view('livewire.tenant.reportes', [
            'esAdmin' => $esAdmin,
            'almacenSeleccionado' => $this->almacenId !== '' ? $this->almacenesPermitidos()->with('establecimiento:id,nombre')->find($this->almacenId) : null,
            'filtrosPendientes' => $this->filtrosPendientes(),
            'desdeReporte' => $desdeReporte,
            'hastaReporte' => $hastaReporte,
            'verVentas' => $verVentas,
            'verAlmacen' => $verAlmacen,
            'almacenes' => $this->almacenesPermitidos()->with('establecimiento:id,nombre')->orderBy('nombre')->get(),
            'ventas' => $ventas,
            'compras' => $compras,
            'movimientos' => $movimientos,
            'grafica' => $grafica,
            'graficaVentas' => $verVentas,
            'graficaCompras' => $verAlmacen,
            'efectivoEsperado' => $efectivoEsperado,
            'cierreCaja' => $cierreCaja,
            'totalVentas' => $verVentas ? (float) (clone $ventasQuery)->sum('total') : 0,
            'numeroVentas' => $verVentas ? (clone $ventasQuery)->count() : 0,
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
