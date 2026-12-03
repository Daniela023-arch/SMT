<?php

namespace App\Livewire\Superadministrador;

use App\Models\Auditoria;
use App\Models\Rol;
use App\Models\StockMovimiento;
use App\Models\Tenant;
use App\Models\Transferencia;
use App\Models\User;
use App\Models\Venta;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Actividad global | MULTIVERSE')]
class Actividad extends Component
{
    use WithPagination;

    public string $tenantId = '';
    public string $desde = '';
    public string $hasta = '';
    public string $periodoRapido = '30';
    public string $buscarUsuario = '';
    public string $filtroRolUsuario = '';
    public string $filtroEstadoUsuario = 'todos';

    public function mount(): void
    {
        $this->desde = today()->subDays(29)->toDateString();
        $this->hasta = today()->toDateString();
    }

    public function actualizarPeriodo(string $periodo): void
    {
        if (! in_array($periodo, ['hoy', '7', '30', '90', 'todo'], true)) {
            return;
        }

        $this->periodoRapido = $periodo;
        $fin = today();
        [$inicio, $fin] = match ($periodo) {
            'hoy' => [$fin->copy(), $fin],
            '7' => [$fin->copy()->subDays(6), $fin],
            '30' => [$fin->copy()->subDays(29), $fin],
            '90' => [$fin->copy()->subDays(89), $fin],
            default => [null, null],
        };
        $this->desde = $inicio?->toDateString() ?? '';
        $this->hasta = $fin?->toDateString() ?? '';
        $this->resetPage();
        $this->resetPage(pageName: 'movimientosPage');
        $this->resetPage(pageName: 'ventasPage');
        $this->resetPage(pageName: 'transferenciasPage');
        $this->resetPage(pageName: 'usuariosPage');
    }

    public function updatedDesde(): void
    {
        $this->periodoRapido = 'personalizado';
    }

    public function updatedHasta(): void
    {
        $this->periodoRapido = 'personalizado';
    }

    public function limpiarFiltros(): void
    {
        $this->tenantId = '';
        $this->periodoRapido = '30';
        $this->desde = today()->subDays(29)->toDateString();
        $this->hasta = today()->toDateString();
        $this->buscarUsuario = '';
        $this->filtroRolUsuario = '';
        $this->filtroEstadoUsuario = 'todos';
        $this->resetPage();
        $this->resetPage(pageName: 'movimientosPage');
        $this->resetPage(pageName: 'ventasPage');
        $this->resetPage(pageName: 'transferenciasPage');
        $this->resetPage(pageName: 'usuariosPage');
    }

    public function updated(): void
    {
        $this->resetPage();
        $this->resetPage(pageName: 'movimientosPage');
        $this->resetPage(pageName: 'ventasPage');
        $this->resetPage(pageName: 'transferenciasPage');
        $this->resetPage(pageName: 'usuariosPage');
    }

    private function aplicarFiltros($query, string $columnaFecha = 'created_at')
    {
        if ($this->tenantId !== '') $query->where('tenant_id', (int) $this->tenantId);
        if ($this->fechaValida($this->desde)) $query->whereDate($columnaFecha, '>=', $this->desde);
        if ($this->fechaValida($this->hasta)) $query->whereDate($columnaFecha, '<=', $this->hasta);

        return $query;
    }

    private function fechaValida(string $fecha): bool
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $fecha) === 1 && strtotime($fecha) !== false;
    }

    public function render()
    {
        $usuarios = User::query()->whereNotNull('tenant_id')
            ->when($this->tenantId !== '', fn ($query) => $query->where('tenant_id', (int) $this->tenantId))
            ->when($this->filtroEstadoUsuario === 'activo', fn ($query) => $query->where('activo', true))
            ->when($this->filtroEstadoUsuario === 'inactivo', fn ($query) => $query->where('activo', false))
            ->when($this->filtroRolUsuario !== '', fn ($query) => $query->whereHas('roles', fn ($roles) => $roles
                ->whereColumn('roles.tenant_id', 'users.tenant_id')
                ->where('roles.slug', $this->filtroRolUsuario)))
            ->when(trim($this->buscarUsuario) !== '', fn ($query) => $query->where(function ($users): void {
                $term = '%'.trim($this->buscarUsuario).'%';
                $users->where('name', 'ilike', $term)->orWhere('email', 'ilike', $term);
            }))
            ->with(['tenant:id,nombre', 'roles', 'establecimientos:id,nombre', 'almacenesAsignados:id,nombre'])
            ->orderBy('tenant_id')->orderBy('name')
            ->paginate(15, pageName: 'usuariosPage');

        return view('livewire.superadministrador.actividad', [
            'tenants' => Tenant::query()->orderBy('nombre')->get(['id', 'nombre']),
            'rolesUsuario' => Rol::query()->whereNotNull('tenant_id')->select(['slug', 'nombre'])->distinct()->orderBy('nombre')->get(),
            'usuarios' => $usuarios,
            'auditorias' => $this->aplicarFiltros(Auditoria::query()->with(['tenant:id,nombre', 'usuario:id,name'])->latest('created_at'))->paginate(15),
            'movimientos' => $this->aplicarFiltros(StockMovimiento::query()->with(['tenant:id,nombre', 'usuario:id,name', 'producto:id,nombre,sku', 'almacenOrigen:id,nombre', 'almacenDestino:id,nombre'])->latest(), 'stock_movimientos.created_at')->paginate(15, pageName: 'movimientosPage'),
            'ventas' => $this->aplicarFiltros(Venta::query()->with(['tenant:id,nombre', 'usuario:id,name', 'establecimiento:id,nombre', 'almacen:id,nombre'])->latest(), 'ventas.created_at')->paginate(15, pageName: 'ventasPage'),
            'transferencias' => $this->aplicarFiltros(Transferencia::query()->with(['tenant:id,nombre', 'solicitante:id,name', 'almacenOrigen:id,nombre', 'almacenDestino:id,nombre'])->latest(), 'transferencias.created_at')->paginate(15, pageName: 'transferenciasPage'),
        ])->layout('layouts.superadministrador');
    }
}
