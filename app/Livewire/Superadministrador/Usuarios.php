<?php

namespace App\Livewire\Superadministrador;

use App\Models\Auditoria;
use App\Models\Rol;
use App\Models\Tenant;
use App\Models\TenantUserDirectory;
use App\Models\User;
use App\Services\AuditoriaService;
use Flux\Flux;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Usuarios globales | MULTIVERSE')]
class Usuarios extends Component
{
    use WithPagination;

    public string $buscar = '';
    public string $filtroEstado = 'todos';
    public string $filtroTenant = '';
    public string $filtroRol = '';
    public ?string $enlaceRestablecimiento = null;
    public ?string $emailRestablecimiento = null;
    public ?int $usuarioCambioPendienteId = null;

    public function updatedBuscar(): void
    {
        $this->resetPage();
        $this->resetPage('cuentasPage');
    }

    public function updatedFiltroEstado(): void
    {
        $this->resetPage();
        $this->resetPage('cuentasPage');
    }

    public function updatedFiltroTenant(): void
    {
        $this->resetPage();
        $this->resetPage('cuentasPage');
    }

    public function updatedFiltroRol(): void
    {
        $this->resetPage();
        $this->resetPage('cuentasPage');
    }

    public function limpiarFiltros(): void
    {
        $this->reset('buscar', 'filtroTenant', 'filtroRol');
        $this->filtroEstado = 'todos';
        $this->resetPage();
        $this->resetPage('cuentasPage');
    }

    public function solicitarCambioActivo(int $userId): void
    {
        $user = User::query()->findOrFail($userId);
        $this->resetErrorBag('usuario');

        if ((int) $user->id === (int) auth()->id()) {
            $this->addError('usuario', 'No puedes cambiar el acceso de tu propia cuenta desde esta pantalla.');
            return;
        }

        $this->usuarioCambioPendienteId = (int) $user->id;
    }

    public function cancelarCambioActivo(): void
    {
        $this->reset('usuarioCambioPendienteId');
        $this->resetErrorBag('usuario');
    }

    public function confirmarCambioActivo(AuditoriaService $auditoria): void
    {
        if ($this->usuarioCambioPendienteId === null) {
            return;
        }

        $this->aplicarCambioActivo($this->usuarioCambioPendienteId, $auditoria);

        if (! $this->getErrorBag()->has('usuario')) {
            $this->reset('usuarioCambioPendienteId');
        }
    }

    private function aplicarCambioActivo(int $userId, AuditoriaService $auditoria): void
    {
        $user = User::query()->with('roles')->findOrFail($userId);
        $activar = ! (bool) $user->activo;

        if (! $activar && (int) $user->id === (int) auth()->id()) {
            $this->addError('usuario', 'No puedes bloquear la cuenta con la que tienes abierta esta sesión.');
            return;
        }

        $esSuperadmin = $user->roles->contains(fn ($role) => $role->slug === 'superadmin' && $role->tenant_id === null);
        if (! $activar && $esSuperadmin && User::query()->where('activo', true)->whereHas('roles', fn ($query) => $query
            ->where('roles.slug', 'superadmin')->whereNull('roles.tenant_id')->whereNull('usuario_rol.tenant_id'))->count() <= 1) {
            $this->addError('usuario', 'Debe quedar al menos un superadministrador activo.');
            return;
        }

        $antes = (bool) $user->activo;
        $user->forceFill(['activo' => $activar])->save();
        $auditoria->registrar((int) auth()->id(), $activar ? 'usuario_activado' : 'usuario_desactivado', 'User', $user->id, $user->tenant_id, ['activo' => $antes], ['activo' => $activar]);
        Flux::toast(variant: 'success', text: $activar ? 'Usuario activado.' : 'Usuario desactivado.');
    }

    public function generarEnlaceRestablecimiento(int $userId, AuditoriaService $auditoria): void
    {
        $user = User::query()->findOrFail($userId);
        $token = Password::broker()->createToken($user);
        $this->emailRestablecimiento = $user->email;
        $this->enlaceRestablecimiento = URL::route('password.reset', ['token' => $token, 'email' => $user->email]);
        $auditoria->registrar((int) auth()->id(), 'enlace_restablecimiento_generado', 'User', $user->id, $user->tenant_id, null, ['email' => $user->email]);
    }

    public function cerrarEnlace(): void
    {
        $this->reset('enlaceRestablecimiento', 'emailRestablecimiento');
    }

    public function render()
    {
        $usuarios = User::query()
            ->where('id', '<>', (int) auth()->id())
            ->with(['tenant:id,nombre', 'roles'])
            ->when($this->filtroEstado === 'activo', fn ($query) => $query->where('activo', true))
            ->when($this->filtroEstado === 'inactivo', fn ($query) => $query->where('activo', false))
            ->when($this->filtroTenant === 'global', fn ($query) => $query->whereNull('tenant_id'))
            ->when($this->filtroTenant !== '' && $this->filtroTenant !== 'global', fn ($query) => $query->where('tenant_id', (int) $this->filtroTenant))
            ->when($this->filtroRol !== '', fn ($query) => $query->whereHas('roles', fn ($roles) => $roles->where('roles.slug', $this->filtroRol)))
            ->when($this->buscar !== '', fn ($query) => $query->where(fn ($users) => $users
                ->where('name', 'like', '%'.$this->buscar.'%')
                ->orWhere('email', 'like', '%'.$this->buscar.'%')
                ->orWhereHas('tenant', fn ($tenant) => $tenant->where('nombre', 'like', '%'.$this->buscar.'%'))))
            ->orderBy('tenant_id')
            ->orderBy('name')
            ->paginate(15);

        // Las cuentas aisladas viven en la base de su negocio; el directorio
        // central permite listarlas sin consultar datos operativos del tenant.
        $cuentasAisladas = TenantUserDirectory::query()->with('tenant:id,nombre')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('users')
                    ->whereColumn('users.id', 'tenant_user_directory.tenant_user_id')
                    ->whereColumn('users.tenant_id', 'tenant_user_directory.tenant_id');
            })
            ->when($this->filtroEstado === 'activo', fn ($query) => $query->where('activo', true))
            ->when($this->filtroEstado === 'inactivo', fn ($query) => $query->where('activo', false))
            ->when($this->filtroTenant === 'global' || $this->filtroRol !== '', fn ($query) => $query->whereRaw('1 = 0'))
            ->when($this->filtroTenant !== '' && $this->filtroTenant !== 'global', fn ($query) => $query->where('tenant_id', (int) $this->filtroTenant))
            ->when($this->buscar !== '', fn ($query) => $query->where(fn ($cuentas) => $cuentas
                ->where('email', 'like', '%'.$this->buscar.'%')
                ->orWhereHas('tenant', fn ($tenant) => $tenant->where('nombre', 'like', '%'.$this->buscar.'%'))))
            ->orderBy('tenant_id')->orderBy('email')->paginate(15, pageName: 'cuentasPage');

        $totalActivos = User::query()->where('id', '<>', (int) auth()->id())->where('activo', true)->count();
        $totalGlobales = User::query()->where('id', '<>', (int) auth()->id())->whereHas('roles', fn ($query) => $query->where('roles.slug', 'superadmin')->whereNull('roles.tenant_id'))->count();
        $tenants = Tenant::query()->orderBy('nombre')->get(['id', 'nombre']);
        $roles = Rol::query()->select(['slug', 'nombre'])->distinct()->orderBy('nombre')->get();
        $usuarioCambioPendiente = $this->usuarioCambioPendienteId
            ? User::query()->find($this->usuarioCambioPendienteId)
            : null;

        return view('livewire.superadministrador.usuarios', compact('usuarios', 'cuentasAisladas', 'totalActivos', 'totalGlobales', 'tenants', 'roles', 'usuarioCambioPendiente'))->layout('layouts.superadministrador');
    }
}
