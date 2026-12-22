<?php

namespace App\Http\Controllers;

use App\Models\Producto;
use App\Models\Almacen;
use App\Models\Establecimiento;
use App\Models\StockMovimiento;
use App\Models\Tenant;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenantDashboardController
{
    public function __invoke(Request $request)
    {
        $usuario = $request->user();
        $esSuperadmin = $usuario->roles()
            ->where('roles.slug', 'superadmin')
            ->whereNull('roles.tenant_id')
            ->wherePivot('tenant_id', null)
            ->exists();

        if ($esSuperadmin) {
            return redirect()->route('superadmin.dashboard');
        }

        abort_if($usuario->tenant_id === null, 403, 'Tu cuenta no está asociada a un negocio.');

        $tenantId = (int) $usuario->tenant_id;
        $tenant = Tenant::query()->findOrFail($tenantId);
        $rolesTenant = $usuario->roles()->where('usuario_rol.tenant_id', $tenantId)->pluck('roles.slug')->all();
        $esAdmin = in_array('admin', $rolesTenant, true);
        $esGerente = in_array('gerente', $rolesTenant, true);
        $esAlmacen = in_array('almacen', $rolesTenant, true);
        $puedeVerPuntoVenta = $esAdmin || (bool) $usuario->puede_ver_punto_venta;
        $puedeVerAlmacen = $esAdmin || (bool) $usuario->puede_ver_almacen;
        $esVentas = in_array('ventas', $rolesTenant, true);
        if (! $esAdmin && ! $esGerente && ! $esAlmacen && (! $esVentas || ! $puedeVerPuntoVenta)) {
            $mensajeAcceso = $esVentas
                ? 'Tu cuenta no tiene habilitado el punto de venta. Pide al administrador de tu ferretería que revise tus permisos en Personal.'
                : 'Tu cuenta no tiene un rol operativo asignado. Pide al administrador de tu ferretería que revise tu rol y tus permisos en Personal.';
            return view('tenant.punto-venta-sin-asignar', compact('tenant', 'mensajeAcceso'));
        }
        if ($esVentas && $puedeVerPuntoVenta) {
            $puntoVenta = DB::table('usuario_almacen')->join('almacenes', 'almacenes.id', '=', 'usuario_almacen.almacen_id')
                ->join('establecimientos', 'establecimientos.id', '=', 'almacenes.establecimiento_id')
                ->where('usuario_almacen.tenant_id', $usuario->tenant_id)->where('usuario_almacen.usuario_id', $usuario->getKey())
                ->where('almacenes.tenant_id', $usuario->tenant_id)->where('almacenes.activo', true)->where('establecimientos.activo', true)
                ->first(['almacenes.id', 'almacenes.establecimiento_id']);
            if ($puntoVenta === null) {
                $mensajeAcceso = 'No tienes una sucursal y un punto de venta activos asignados. Pide al administrador de tu ferretería que los configure en Personal.';
                return view('tenant.punto-venta-sin-asignar', compact('tenant', 'mensajeAcceso'));
            }

            return redirect()->route('ventas.index', ['establecimiento' => $puntoVenta->establecimiento_id, 'almacen' => $puntoVenta->id]);
        }
        $establecimientoIds = DB::table('usuario_establecimiento')->where('tenant_id', $tenantId)->where('usuario_id', $usuario->getKey())->select('establecimiento_id');
        $almacenIds = DB::table('usuario_almacen')->where('tenant_id', $tenantId)->where('usuario_id', $usuario->getKey())->select('almacen_id');
        $almacenes = Almacen::query()->with('establecimiento:id,nombre')
            ->where('tenant_id', $tenantId)->where('activo', true)
            ->whereHas('establecimiento', fn ($query) => $query->where('activo', true))
            ->when($esGerente, fn ($query) => $query->whereIn('establecimiento_id', $establecimientoIds))
            ->when($esAlmacen && ! $esAdmin, fn ($query) => $query->whereIn('id', $almacenIds))
            ->when(! $puedeVerAlmacen, fn ($query) => $query->whereRaw('1 = 0'))
            ->orderBy('establecimiento_id')->orderBy('nombre')->get();
        $sucursalesEnAlcance = $esAdmin
            ? Establecimiento::query()->where('tenant_id', $tenantId)->where('activo', true)->count()
            : ($esGerente
                ? Establecimiento::query()->where('tenant_id', $tenantId)->where('activo', true)->whereIn('id', $establecimientoIds)->count()
                : $almacenes->pluck('establecimiento_id')->unique()->count());
        $personalActivo = DB::table('usuario_rol as ur')
            ->join('roles as r', 'r.id', '=', 'ur.rol_id')
            ->join('users', 'users.id', '=', 'ur.usuario_id')
            ->where('ur.tenant_id', $tenantId)->where('r.tenant_id', $tenantId)
            ->whereIn('r.slug', ['gerente', 'ventas', 'almacen'])->where('users.activo', true)
            ->distinct('users.id')->count('users.id');
        $equipoGerente = $esGerente
            ? app(\App\Services\UsuarioTenantService::class)->usuarios($usuario)
                ->filter(fn ($persona) => (bool) $persona->activo)
                ->sortBy('name')->values()
            : collect();
        $personalGerenteTotal = $equipoGerente->count();
        $equipoGerente = $equipoGerente->take(8)->values();
        $productos = Producto::query()->where('tenant_id', $tenantId)->where('activo', true);
        $ventasHoyCantidad = 0;
        $ventasHoyTotal = 0.0;
        if ($puedeVerPuntoVenta) {
            $ventasHoy = Venta::query()->where('tenant_id', $tenantId)
                ->where('estado', 'confirmada')->whereDate('created_at', today());
            if (! $esAdmin) {
                if ($esAlmacen) {
                    $ventasHoy->whereIn('almacen_id', $almacenIds);
                } else {
                    $ventasHoy->whereIn('establecimiento_id', $establecimientoIds);
                }
            }
            $ventasHoyCantidad = (clone $ventasHoy)->count();
            $ventasHoyTotal = (float) (clone $ventasHoy)->sum('total');
        }

        $productosBajoStock = $puedeVerAlmacen ? Producto::query()
            ->leftJoin('existencias', function ($join) use ($tenantId, $esAdmin, $esAlmacen, $almacenIds, $establecimientoIds): void {
                $join->on('existencias.producto_id', '=', 'productos.id')
                    ->where('existencias.tenant_id', '=', $tenantId);
                if (! $esAdmin && $esAlmacen) $join->whereIn('existencias.almacen_id', $almacenIds);
                elseif (! $esAdmin) $join->whereIn('existencias.almacen_id', DB::table('almacenes')->select('id')->where('tenant_id', $tenantId)->whereIn('establecimiento_id', $establecimientoIds));
            })
            ->where('productos.tenant_id', $tenantId)
            ->where('productos.activo', true)
            ->when($esAlmacen && ! $esAdmin, fn ($query) => $query->whereExists(fn ($assignment) => $assignment
                ->selectRaw('1')->from('producto_almacen as pa')
                ->whereColumn('pa.producto_id', 'productos.id')->where('pa.tenant_id', $tenantId)
                ->whereIn('pa.almacen_id', $almacenIds)->where('pa.activo', true)))
            ->select(['productos.id', 'productos.nombre', 'productos.sku', 'productos.stock_minimo'])
            ->selectRaw('COALESCE(SUM(existencias.cantidad), 0) as existencia_actual')
            ->groupBy('productos.id', 'productos.nombre', 'productos.sku', 'productos.stock_minimo')
            ->havingRaw('COALESCE(SUM(existencias.cantidad), 0) <= productos.stock_minimo')
            ->orderBy('productos.nombre')
            ->limit(6)
            ->get() : collect();

        $totalProductos = $esAlmacen && ! $esAdmin
            ? DB::table('producto_almacen as pa')
                ->join('productos', 'productos.id', '=', 'pa.producto_id')
                ->where('pa.tenant_id', $tenantId)
                ->whereIn('pa.almacen_id', $almacenIds)
                ->where('pa.activo', true)
                ->where('productos.tenant_id', $tenantId)
                ->where('productos.activo', true)
                ->distinct('productos.id')->count('productos.id')
            : $productos->count();

        $movimientos = $puedeVerAlmacen ? StockMovimiento::query()
            ->with(['producto:id,nombre,sku', 'usuario:id,name'])
            ->where('tenant_id', $tenantId)
            ->where(function ($query) use ($esAdmin, $esAlmacen, $almacenIds, $establecimientoIds, $tenantId): void {
                if ($esAdmin) return;
                $warehouseIds = $esAlmacen
                    ? $almacenIds
                    : DB::table('almacenes')->select('id')->where('tenant_id', $tenantId)->whereIn('establecimiento_id', $establecimientoIds);
                $query->whereIn('almacen_origen_id', $warehouseIds)->orWhereIn('almacen_destino_id', $warehouseIds);
            })
            ->latest()
            ->limit(6)
            ->get() : collect();

        $resumenVentas = $resumenCancelaciones = $resumenCompras = 0;
        $importeVentas = $importeCancelaciones = $importeCompras = 0.0;
        $periodo = $request->query('periodo', 'mes');
        if (! is_string($periodo) || ! in_array($periodo, ['hoy', 'semana', 'mes', 'todos'], true)) {
            $periodo = 'mes';
        }
        $ahora = now();
        $desde = match ($periodo) {
            'hoy' => $ahora->copy()->startOfDay(),
            'semana' => $ahora->copy()->subDays(6)->startOfDay(),
            'mes' => $ahora->copy()->startOfMonth(),
            default => null,
        };
        $etiquetaPeriodo = match ($periodo) {
            'hoy' => 'Hoy', 'semana' => 'Últimos 7 días', 'mes' => 'Este mes', default => 'Todo el tiempo',
        };
        $movimientosPeriodo = 0;
        $ultimoCorte = null;
        if ($esAdmin) {
            $ventasPeriodo = Venta::query()->where('tenant_id', $tenantId)
                ->when($desde, fn ($query) => $query->whereBetween('created_at', [$desde, $ahora]));
            $confirmadas = (clone $ventasPeriodo)->where('estado', 'confirmada');
            $canceladas = (clone $ventasPeriodo)->where('estado', 'cancelada');
            $comprasPeriodo = \App\Models\Compra::query()->where('tenant_id', $tenantId)
                ->when($desde, fn ($query) => $query->whereDate('fecha_compra', '>=', $desde->toDateString())
                    ->whereDate('fecha_compra', '<=', $ahora->toDateString()));
            $movimientosPeriodo = StockMovimiento::query()->where('tenant_id', $tenantId)
                ->when($desde, fn ($query) => $query->whereBetween('created_at', [$desde, $ahora]))->count();
            $resumenVentas = (clone $confirmadas)->count(); $importeVentas = (float) (clone $confirmadas)->sum('total');
            $resumenCancelaciones = (clone $canceladas)->count(); $importeCancelaciones = (float) (clone $canceladas)->sum('total');
            $resumenCompras = (clone $comprasPeriodo)->count(); $importeCompras = (float) (clone $comprasPeriodo)->sum('subtotal');
            $ultimoCorte = \App\Models\SolicitudCierreCaja::query()->where('tenant_id', $tenantId)
                ->whereHas('turno', fn ($query) => $query->where('tenant_id', $tenantId))
                ->with(['turno.almacen:id,nombre', 'turno.usuario:id,name', 'revisor:id,name'])->latest('solicitada_at')->first();
        }

        if ($esGerente && $usuario->puedeAccederModuloGerente('compras')) {
            $comprasGerente = \App\Models\Compra::query()->where('tenant_id', $tenantId)
                ->whereDate('fecha_compra', '>=', now()->startOfMonth()->toDateString())->whereDate('fecha_compra', '<=', now()->toDateString())
                ->whereIn('almacen_id', DB::table('almacenes')->where('tenant_id', $tenantId)->whereIn('establecimiento_id', $establecimientoIds)->select('id'));
            $resumenCompras = (clone $comprasGerente)->count();
            $importeCompras = (float) (clone $comprasGerente)->sum('subtotal');
        }

        return view($esGerente ? 'dashboard-gerente' : 'dashboard', [
            'resumenVentas' => $resumenVentas, 'importeVentas' => $importeVentas,
            'resumenCancelaciones' => $resumenCancelaciones, 'importeCancelaciones' => $importeCancelaciones,
            'resumenCompras' => $resumenCompras, 'importeCompras' => $importeCompras, 'ultimoCorte' => $ultimoCorte,
            'periodo' => $periodo, 'desde' => $desde, 'ahora' => $ahora,
            'etiquetaPeriodo' => $etiquetaPeriodo, 'movimientosPeriodo' => $movimientosPeriodo,
            'tenant' => $tenant,
            'esAdmin' => $esAdmin,
            'esGerente' => $esGerente,
            'esAlmacen' => $esAlmacen,
            'puedeVerPuntoVenta' => $puedeVerPuntoVenta,
            'puedeVerAlmacen' => $puedeVerAlmacen,
            'personalActivo' => $personalActivo,
            'equipoGerente' => $equipoGerente,
            'personalGerenteTotal' => $personalGerenteTotal,
            'sucursalesEnAlcance' => $sucursalesEnAlcance,
            'almacenesOperativos' => $almacenes,
            'totalProductos' => $totalProductos,
            'ventasHoyCantidad' => $ventasHoyCantidad,
            'ventasHoyTotal' => $ventasHoyTotal,
            'productosBajoStock' => $productosBajoStock,
            'movimientos' => $movimientos,
        ]);
    }
}
