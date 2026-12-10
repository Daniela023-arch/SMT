<?php

namespace App\Livewire\Superadministrador;

use App\Models\Auditoria;
use App\Models\Rol;
use App\Models\User;
use Livewire\WithPagination;
use App\Models\PagoSuscripcion;
use App\Models\SuscripcionTenant;
use App\Models\Tenant;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Title('Reportes globales | MULTIVERSE')]
class Reportes extends Component
{
    use WithPagination;

    public string $tenantId = '';
    public string $buscarUsuario = '';
    public string $buscarEvento = '';
    public string $tipoEvento = '';
    public string $filtroRolUsuario = '';
    public string $filtroEstadoUsuario = 'todos';

    public function updated(string $property): void
    {
        if (in_array($property, ['tenantId', 'buscarUsuario', 'filtroRolUsuario', 'filtroEstadoUsuario', 'buscarEvento', 'tipoEvento', 'desde', 'hasta'], true)) {
            $this->resetPage('usuariosPage');
            $this->resetPage('auditoriasPage');
        }
    }
    public string $desde;
    public string $hasta;
    public string $estadoTenant = '';
    public string $buscarTenant = '';

    public function mount(): void
    {
        $this->desde = now()->startOfMonth()->format('Y-m-d');
        $this->hasta = now()->format('Y-m-d');
    }

    public function periodo(string $periodo): void
    {
        $this->hasta = today()->toDateString();
        $this->desde = match ($periodo) {
            'hoy' => today()->toDateString(),
            '7' => today()->subDays(6)->toDateString(),
            '30' => today()->subDays(29)->toDateString(),
            'mes' => today()->startOfMonth()->toDateString(),
            default => $this->desde,
        };
        $this->resetPage('auditoriasPage');
    }

    public function aplicarFiltros(): void
    {
        $this->fechas();
        $this->resetPage('usuariosPage');
        $this->resetPage('auditoriasPage');
    }

    public function restablecerFiltros(): void
    {
        $this->reset('tenantId', 'buscarUsuario', 'filtroRolUsuario', 'filtroEstadoUsuario', 'buscarEvento', 'tipoEvento', 'estadoTenant', 'buscarTenant');
        $this->mount();
        $this->resetValidation();
        $this->resetPage('usuariosPage');
        $this->resetPage('auditoriasPage');
    }

    private function fechas(): array
    {
        return $this->validate([
            'desde' => ['required', 'date'],
            'hasta' => ['required', 'date', 'after_or_equal:desde'],
        ]);
    }

    public function exportar(): StreamedResponse
    {
        $fechas = $this->fechas();
        $this->validate(['estadoTenant' => ['nullable', 'in:activo,inactivo,suspendido,pendiente,configuracion_pendiente'], 'buscarTenant' => ['nullable', 'string', 'max:100']]);
        $tenants = $this->filtrarTenants(Tenant::query())->with('tipoInventario:id,nombre')
            ->whereBetween('created_at', [$fechas['desde'].' 00:00:00', $fechas['hasta'].' 23:59:59'])
            ->orderBy('created_at')
            ->get();

        return response()->streamDownload(function () use ($tenants): void {
            $output = fopen('php://output', 'w');
            fputcsv($output, ['Tenant', 'Slug', 'Correo', 'Tipo', 'Estado', 'Fecha de alta']);
            foreach ($tenants as $tenant) {
                fputcsv($output, array_map([$this, 'seguroCsv'], [
                    $tenant->nombre,
                    $tenant->slug,
                    $tenant->email,
                    $tenant->tipoInventario?->nombre,
                    $tenant->estado,
                    $tenant->created_at?->toDateTimeString(),
                ]));
            }
            fclose($output);
        }, 'multiverse-tenants-'.$fechas['desde'].'-'.$fechas['hasta'].'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function filtrarTenants($query)
    {
        return $query->when($this->estadoTenant !== '', fn ($q) => $q->where('tenants.estado', $this->estadoTenant))
            ->when(trim($this->buscarTenant) !== '', fn ($q) => $q->whereRaw('LOWER(tenants.nombre) LIKE ?', ['%'.mb_strtolower(trim($this->buscarTenant)).'%']));
    }

    private function seguroCsv(?string $valor): string
    {
        $valor ??= '';
        return preg_match('/^[=+@\-\t\r]/', $valor) ? "'".$valor : $valor;
    }

    public function render()
    {
        $desde = $this->desde.' 00:00:00';
        $hasta = $this->hasta.' 23:59:59';
        $tenantsNuevos = $this->filtrarTenants(Tenant::query())->whereBetween('created_at', [$desde, $hasta])->count();
        $pagos = PagoSuscripcion::query()->where('estado', 'pagado')->where('origen', '!=', 'simulado')->whereBetween('pagado_at', [$desde, $hasta]);

        return view('livewire.superadministrador.reportes', [
            'tenants' => Tenant::query()->orderBy('nombre')->get(['id', 'nombre']),
            'rolesUsuario' => Rol::query()->whereNotNull('tenant_id')->select(['slug', 'nombre'])->distinct()->orderBy('nombre')->get(),
            'usuarios' => User::on('central')->whereNotNull('tenant_id')
                ->when($this->tenantId !== '', fn ($q) => $q->where('tenant_id', (int) $this->tenantId))
                ->when($this->filtroEstadoUsuario === 'activo', fn ($q) => $q->where('activo', true))
                ->when($this->filtroEstadoUsuario === 'inactivo', fn ($q) => $q->where('activo', false))
                ->when($this->filtroRolUsuario !== '', fn ($q) => $q->whereHas('roles', fn ($roles) => $roles->whereColumn('roles.tenant_id', 'users.tenant_id')->where('roles.slug', $this->filtroRolUsuario)))
                ->when(trim($this->buscarUsuario) !== '', fn ($q) => $q->where(fn ($users) => $users->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower(trim($this->buscarUsuario)).'%'])->orWhereRaw('LOWER(email) LIKE ?', ['%'.mb_strtolower(trim($this->buscarUsuario)).'%'])))
                ->with(['tenant:id,nombre', 'roles', 'establecimientos:id,nombre', 'almacenesAsignados:id,nombre'])
                ->orderBy('tenant_id')->orderBy('name')->paginate(15, pageName: 'usuariosPage'),
            'auditorias' => Auditoria::query()->with(['tenant:id,nombre', 'usuario:id,name'])
                ->when($this->tenantId !== '', fn ($q) => $q->where('tenant_id', (int) $this->tenantId))
                ->when($this->tipoEvento !== '', fn ($q) => $q->where('accion', $this->tipoEvento))
                ->when(trim($this->buscarEvento) !== '', fn ($q) => $q->where(function ($eventos): void {
                    $busqueda = '%'.mb_strtolower(trim($this->buscarEvento)).'%';
                    $eventos->whereRaw('LOWER(accion) LIKE ?', [$busqueda])
                        ->orWhereRaw("LOWER(COALESCE(entidad, '')) LIKE ?", [$busqueda])
                        ->orWhereHas('usuario', fn ($usuario) => $usuario->whereRaw('LOWER(name) LIKE ?', [$busqueda]));
                }))
                ->whereBetween('created_at', [$desde, $hasta])->latest('created_at')->paginate(15, pageName: 'auditoriasPage'),
            'tiposEvento' => Auditoria::query()->whereNotNull('accion')->distinct()->orderBy('accion')->pluck('accion'),
            'tenantsNuevos' => $tenantsNuevos,
            'ingresos' => (float) (clone $pagos)->sum('monto'),
            'pagosRegistrados' => (clone $pagos)->count(),
            'accionesAdmin' => Auditoria::query()->whereBetween('created_at', [$desde, $hasta])->count(),
            'suscripcionesNuevas' => SuscripcionTenant::query()->whereBetween('inicio_at', [$desde, $hasta])->count(),
            'tenantsPorEstado' => $this->filtrarTenants(Tenant::query())->selectRaw('estado, COUNT(*) as total')->groupBy('estado')->orderBy('estado')->get(),
            'tenantsPorTipo' => $this->filtrarTenants(Tenant::query())->join('tipos_inventario', 'tipos_inventario.id', '=', 'tenants.tipo_inventario_id')
                ->selectRaw('tipos_inventario.nombre as tipo, COUNT(tenants.id) as total')->groupBy('tipos_inventario.nombre')->orderBy('tipo')->get(),
            'actividad' => Auditoria::query()->with(['usuario:id,name', 'tenant:id,nombre'])->whereBetween('created_at', [$desde, $hasta])->latest('created_at')->limit(12)->get(),
        ])->layout('layouts.superadministrador');
    }
}
