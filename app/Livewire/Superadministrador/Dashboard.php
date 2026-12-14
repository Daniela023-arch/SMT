<?php

namespace App\Livewire\Superadministrador;

use App\Models\PlanSuscripcion;
use App\Models\Auditoria;
use App\Models\PagoSuscripcion;
use App\Models\SolicitudInventario;
use App\Models\SuscripcionTenant;
use App\Models\Tenant;
use App\Models\TenantUserDirectory;
use App\Models\User;
use Livewire\Attributes\Title;
use Livewire\Component;
use Illuminate\Support\Facades\Schema;

#[Title('Superadministración | MULTIVERSE')]
class Dashboard extends Component
{
    public string $periodo = 'mes';

    public function seleccionarPeriodo(string $periodo): void
    {
        abort_unless(in_array($periodo, ['hoy', 'semana', 'mes', 'todos'], true), 422);
        $this->periodo = $periodo;
    }

    public function mount(): void
    {
        abort_unless(auth()->user()->roles()
            ->where('roles.slug', 'superadmin')
            ->whereNull('roles.tenant_id')
            ->wherePivot('tenant_id', null)
            ->exists(), 403);
    }

    public function render()
    {
        $ahora = now();
        $desde = match ($this->periodo) {
            'hoy' => $ahora->copy()->startOfDay(),
            'semana' => $ahora->copy()->subDays(6)->startOfDay(),
            'mes' => $ahora->copy()->startOfMonth(),
            default => null,
        };
        $aplicarPeriodo = static fn ($query, string $columna = 'created_at') => $query
            ->when($desde, fn ($q) => $q->whereBetween($columna, [$desde, $ahora]));
        $etiquetaPeriodo = match ($this->periodo) {
            'hoy' => 'hoy', 'semana' => 'últimos 7 días', 'mes' => 'este mes', default => 'todo el tiempo',
        };
        $solicitudes = $aplicarPeriodo(SolicitudInventario::query())
            ->with('tipoInventario:id,nombre')
            ->latest('id')
            ->limit(8)
            ->get();

        $tenantsRecientes = $aplicarPeriodo(Tenant::query())
            ->latest('id')
            ->limit(6)
            ->get(['id', 'nombre', 'slug', 'estado', 'created_at']);

        $crecimiento = collect(range(5, 0))->map(function (int $mesesAtras): array {
            $mes = now()->startOfMonth()->subMonths($mesesAtras);
            return [
                'mes' => ucfirst($mes->translatedFormat('M')),
                'total' => Tenant::query()->where('created_at', '<', $mes->copy()->addMonth())->count(),
            ];
        });

        $tenantsPorTipo = Tenant::query()
            ->join('tipos_inventario', 'tipos_inventario.id', '=', 'tenants.tipo_inventario_id')
            ->selectRaw('tipos_inventario.nombre as nombre, COUNT(tenants.id) as total')
            ->groupBy('tipos_inventario.nombre')
            ->orderByDesc('total')
            ->get();

        $superadministradores = User::query()
            ->whereNull('tenant_id')
            ->whereHas('roles', fn ($roles) => $roles
                ->where('roles.slug', 'superadmin')
                ->whereNull('roles.tenant_id')
                ->whereNull('usuario_rol.tenant_id'))
            ->select('users.id');
        $actividad = $aplicarPeriodo(Auditoria::query())
            ->whereIn('usuario_id', $superadministradores)
            ->with(['usuario:id,name', 'tenant:id,nombre'])
            ->latest()->limit(5)->get();
        $ingresosPorMes = collect(range(5, 0))->map(function (int $mesesAtras): array {
            $mes = now()->startOfMonth()->subMonths($mesesAtras);
            return [
                'mes' => ucfirst($mes->translatedFormat('M')),
                'total' => (float) PagoSuscripcion::query()
                    ->where('estado', 'pagado')
                    ->when(app()->environment('local'), fn ($query) => $query->where('origen', 'simulado'), fn ($query) => $query->where('origen', '!=', 'simulado'))
                    ->whereBetween('pagado_at', [$mes, $mes->copy()->endOfMonth()])
                    ->sum('monto'),
            ];
        });
        $suscripcionesPorMes = collect(range(5, 0))->map(function (int $mesesAtras): array {
            $mes = now()->startOfMonth()->subMonths($mesesAtras);

            return [
                'mes' => ucfirst($mes->translatedFormat('M')),
                'total' => SuscripcionTenant::query()->whereBetween('inicio_at', [$mes, $mes->copy()->endOfMonth()])->count(),
            ];
        });
        $pagosMes = PagoSuscripcion::query()->where('estado', 'pagado')
            ->when(app()->environment('local'), fn ($query) => $query->where('origen', 'simulado'), fn ($query) => $query->where('origen', '!=', 'simulado'))
            ->whereBetween('pagado_at', [now()->startOfMonth(), now()->endOfMonth()]);
        $pagosPeriodo = $aplicarPeriodo(PagoSuscripcion::query()->where('estado', 'pagado')
            ->when(app()->environment('local'), fn ($query) => $query->where('origen', 'simulado'), fn ($query) => $query->where('origen', '!=', 'simulado')), 'pagado_at');
        $suscripcionesPorVencer = SuscripcionTenant::query()->with('tenant:id,nombre')
            ->whereIn('estado', ['activa', 'activo', 'prueba'])
            ->whereBetween('fin_at', [now(), now()->addDays(15)])
            ->orderBy('fin_at')->limit(5)->get();

        $conexionCentral = app()->environment('testing')
            ? (string) config('database.testing_central_connection', config('database.default')) : 'central';
        $hayDirectorio = Schema::connection($conexionCentral)->hasTable('tenant_user_directory');
        $usuariosCentrales = User::query()->where('id', '<>', (int) auth()->id());
        $usuariosAislados = null;
        if ($hayDirectorio) {
            $usuariosCentrales->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('tenant_user_directory as directorio')
                    ->join('tenants as negocio', 'negocio.id', '=', 'directorio.tenant_id')
                    ->whereColumn('directorio.tenant_user_id', 'users.id')
                    ->whereColumn('directorio.tenant_id', 'users.tenant_id')
                    ->where('negocio.provisioning_status', 'ready');
            });
            $usuariosAislados = TenantUserDirectory::query()->where(function ($query): void {
                $query->whereHas('tenant', fn ($tenant) => $tenant->where('provisioning_status', 'ready'))
                    ->orWhereNotExists(function ($central): void {
                        $central->selectRaw('1')->from('users')
                            ->whereColumn('users.id', 'tenant_user_directory.tenant_user_id')
                            ->whereColumn('users.tenant_id', 'tenant_user_directory.tenant_id');
                    });
            });
        }
        $totalUsuarios = $aplicarPeriodo(clone $usuariosCentrales)->count()
            + ($usuariosAislados ? $aplicarPeriodo(clone $usuariosAislados)->count() : 0);
        $usuariosActivos = $aplicarPeriodo((clone $usuariosCentrales)->where('activo', true))->count()
            + ($usuariosAislados ? $aplicarPeriodo((clone $usuariosAislados)->where('activo', true))->count() : 0);

        return view('livewire.superadministrador.dashboard', [
            'usuariosTotalesLista' => $totalUsuarios,
            'usuariosActivosLista' => $usuariosActivos,
            'totalTenants' => Tenant::query()->count(),
            'tenantsActivos' => $aplicarPeriodo(Tenant::query()->where('estado', 'activo'))->count(),
            'solicitudesPendientes' => $aplicarPeriodo(SolicitudInventario::query()->where('estado', 'pendiente'))->count(),
            'solicitudesPendientesTotales' => SolicitudInventario::query()->where('estado', 'pendiente')->count(),
            'suscripcionesActivas' => $aplicarPeriodo(SuscripcionTenant::query()
                ->whereIn('estado', ['activa', 'activo', 'prueba'])
                ->where('inicio_at', '<=', now())
                ->where(fn ($query) => $query->whereNull('fin_at')->orWhere('fin_at', '>=', now()))
                ->whereHas('plan', fn ($query) => $query->where('activo', true)), 'inicio_at')
                ->count(),
            'planesActivos' => PlanSuscripcion::query()->where('activo', true)->count(),
            'usuariosRegistrados' => User::query()->whereNull('tenant_id')->count()
                + (Schema::connection($conexionCentral)->hasTable('tenant_user_directory') ? TenantUserDirectory::query()->count() : 0),
            'porVencer' => SuscripcionTenant::query()->whereIn('estado', ['activa', 'activo', 'prueba'])
                ->whereBetween('fin_at', [now(), now()->addDays(15)])->count(),
            'ingresosMes' => (float) (clone $pagosMes)->sum('monto'),
            'ingresosPeriodo' => (float) $pagosPeriodo->sum('monto'),
            'etiquetaPeriodo' => $etiquetaPeriodo,
            'pagosRechazados' => PagoSuscripcion::query()->where('estado', 'rechazado')->count(),
            'crecimiento' => $crecimiento,
            'ingresosPorMes' => $ingresosPorMes,
            'suscripcionesPorMes' => $suscripcionesPorMes,
            'suscripcionesPorVencer' => $suscripcionesPorVencer,
            'tenantsPorTipo' => $tenantsPorTipo,
            'actividad' => $actividad,
            'solicitudes' => $solicitudes,
            'tenantsRecientes' => $tenantsRecientes,
        ])->layout('layouts.superadministrador');
    }
}
