<?php

namespace App\Livewire\Superadministrador;

use App\Models\Auditoria;
use App\Models\Rol;
use App\Models\Tenant;
use App\Models\TenantUserDirectory;
use App\Models\TenantUser;
use App\Services\TenantDatabaseService;
use App\Models\User;
use App\Services\AuditoriaService;
use Flux\Flux;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\DB;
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
    public ?int $cuentaAisladaPendienteId = null;

    public function updatedBuscar(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroEstado(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroTenant(): void
    {
        $this->resetPage();
    }

    public function updatedFiltroRol(): void
    {
        $this->resetPage();
    }

    public function limpiarFiltros(): void
    {
        $this->reset('buscar', 'filtroTenant', 'filtroRol');
        $this->filtroEstado = 'todos';
        $this->resetPage();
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
        $this->reset('usuarioCambioPendienteId', 'cuentaAisladaPendienteId');
        $this->resetErrorBag('usuario');
    }

    public function confirmarCambioActivo(AuditoriaService $auditoria): void
    {
        if ($this->cuentaAisladaPendienteId !== null) {
            $this->cambiarAccesoAislado($this->cuentaAisladaPendienteId, $auditoria);
            if (! $this->getErrorBag()->has('usuario')) {
                $this->reset('cuentaAisladaPendienteId');
            }
            return;
        }

        if ($this->usuarioCambioPendienteId === null) {
            return;
        }

        $this->aplicarCambioActivo($this->usuarioCambioPendienteId, $auditoria);

        if (! $this->getErrorBag()->has('usuario')) {
            $this->reset('usuarioCambioPendienteId', 'cuentaAisladaPendienteId');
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

    private function autorizarSuperadministrador(): void
    {
        abort_unless(auth()->user()?->roles()->where('roles.slug', 'superadmin')
            ->whereNull('roles.tenant_id')->whereNull('usuario_rol.tenant_id')->exists(), 403);
    }

    private function conUsuarioAislado(TenantUserDirectory $cuenta, callable $callback): mixed
    {
        $tenant = Tenant::query()->findOrFail($cuenta->tenant_id);
        return app(TenantDatabaseService::class)->withTenantConnection($tenant, function () use ($cuenta, $callback) {
            $usuario = TenantUser::query()->where('tenant_id', $cuenta->tenant_id)
                ->whereKey($cuenta->tenant_user_id)->whereRaw('lower(email) = ?', [mb_strtolower($cuenta->email)])
                ->firstOrFail();
            return $callback($usuario);
        });
    }

    public function solicitarCambioAccesoAislado(int $directorioId): void
    {
        $this->autorizarSuperadministrador();
        TenantUserDirectory::query()->findOrFail($directorioId);
        $this->resetErrorBag('usuario');
        $this->usuarioCambioPendienteId = null;
        $this->cuentaAisladaPendienteId = $directorioId;
    }

    private function cambiarAccesoAislado(int $directorioId, AuditoriaService $auditoria): void
    {
        $this->autorizarSuperadministrador();
        try {
            $cuenta = TenantUserDirectory::query()->findOrFail($directorioId);
            $antes = (bool) $cuenta->activo;
            $nuevo = ! $antes;
            DB::connection($cuenta->getConnectionName())->transaction(function () use ($cuenta, $antes, $nuevo): void {
                $cuenta = TenantUserDirectory::query()->lockForUpdate()->findOrFail($cuenta->id);
                if ((bool) $cuenta->activo !== $antes) {
                    throw new \RuntimeException('El estado cambió. Actualiza la página y vuelve a intentarlo.');
                }
                $this->conUsuarioAislado($cuenta, function (TenantUser $usuario) use ($antes, $nuevo): void {
                    if ((bool) $usuario->activo !== $antes) {
                        throw new \RuntimeException('El estado de la cuenta no coincide. Contacta al administrador del negocio.');
                    }
                    $usuario->forceFill(['activo' => $nuevo])->save();
                });
                $cuenta->update(['activo' => $nuevo]);
            });
            $auditoria->registrar((int) auth()->id(), $nuevo ? 'usuario_activado' : 'usuario_desactivado', 'User', (int) $cuenta->tenant_user_id, (int) $cuenta->tenant_id, ['activo' => $antes], ['activo' => $nuevo]);
            Flux::toast(variant: 'success', text: $nuevo ? 'Usuario activado.' : 'Usuario desactivado.');
        } catch (\Throwable $exception) {
            report($exception);
            $this->addError('usuario', 'No se pudo cambiar el acceso. Actualiza la página y vuelve a intentarlo.');
        }
    }

    public function generarEnlaceAislado(int $directorioId, AuditoriaService $auditoria): void
    {
        $this->autorizarSuperadministrador();
        try {
            $cuenta = TenantUserDirectory::query()->findOrFail($directorioId);
            $usuario = $this->conUsuarioAislado($cuenta, fn (TenantUser $usuario) => $usuario);
            $token = Password::broker()->createToken($usuario);
            $this->emailRestablecimiento = $usuario->email;
            $this->enlaceRestablecimiento = URL::route('password.reset', ['token' => $token, 'email' => $usuario->email]);
            $auditoria->registrar((int) auth()->id(), 'enlace_restablecimiento_generado', 'User', (int) $usuario->id, (int) $cuenta->tenant_id, null, ['email' => $usuario->email]);
        } catch (\Throwable $exception) {
            report($exception);
            $this->addError('usuario', 'No se pudo generar el enlace de recuperación. Inténtalo nuevamente.');
        }
    }

    public function cerrarEnlace(): void
    {
        $this->reset('enlaceRestablecimiento', 'emailRestablecimiento');
    }

    /** @return array{0: array<int>, 1: int} */
    private function cuentasAisladasConRol(string $rol): array
    {
        $ids = [];
        $fallos = 0;
        $directorios = TenantUserDirectory::query()
            ->when($this->filtroTenant !== '' && $this->filtroTenant !== 'global', fn ($query) => $query->where('tenant_id', (int) $this->filtroTenant))
            ->when($this->filtroEstado === 'activo', fn ($query) => $query->where('activo', true))
            ->when($this->filtroEstado === 'inactivo', fn ($query) => $query->where('activo', false))
            ->get(['id', 'tenant_id', 'tenant_user_id', 'email']);

        foreach ($directorios->groupBy('tenant_id') as $tenantId => $cuentas) {
            try {
                $tenant = Tenant::query()->findOrFail($tenantId);
                $coincidencias = app(TenantDatabaseService::class)->withTenantConnection($tenant, fn () => TenantUser::query()
                    ->where('tenant_id', $tenantId)
                    ->whereIn('id', $cuentas->pluck('tenant_user_id'))
                    ->whereHas('roles', fn ($roles) => $roles->where('roles.slug', $rol)
                        ->where('roles.tenant_id', $tenantId)->where('usuario_rol.tenant_id', $tenantId))
                    ->get(['id', 'email'])->keyBy('id'));
                foreach ($cuentas as $cuenta) {
                    $usuario = $coincidencias->get($cuenta->tenant_user_id);
                    if ($usuario && mb_strtolower($usuario->email) === mb_strtolower($cuenta->email)) {
                        $ids[] = (int) $cuenta->id;
                    }
                }
            } catch (\Throwable $exception) {
                $fallos++;
                report($exception);
            }
        }

        return [$ids, $fallos];
    }

    public function render()
    {
        $usuariosBase = User::query()
            ->where('id', '<>', (int) auth()->id())
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')->from('tenant_user_directory as directory')
                    ->join('tenants as t', 't.id', '=', 'directory.tenant_id')
                    ->whereColumn('directory.tenant_user_id', 'users.id')
                    ->whereColumn('directory.tenant_id', 'users.tenant_id')
                    ->where('t.provisioning_status', 'ready');
            })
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
            ->select(['id', 'tenant_id', 'name', 'email', 'activo'])
            ->selectRaw('0 as aislado');

        [$idsConRol, $negociosSinConsultar] = $this->filtroRol !== '' && $this->filtroTenant !== 'global'
            ? $this->cuentasAisladasConRol($this->filtroRol) : [[], 0];

        // Las cuentas aisladas viven en la base de su negocio; el directorio
        // central permite listarlas sin consultar datos operativos del tenant.
        $cuentasBase = TenantUserDirectory::query()
            ->where(function ($query): void {
                $query->whereHas('tenant', fn ($tenant) => $tenant->where('provisioning_status', 'ready'))
                    ->orWhereNotExists(function ($central): void {
                        $central->selectRaw('1')->from('users')
                            ->whereColumn('users.id', 'tenant_user_directory.tenant_user_id')
                            ->whereColumn('users.tenant_id', 'tenant_user_directory.tenant_id');
                    });
            })
            ->when($this->filtroEstado === 'activo', fn ($query) => $query->where('activo', true))
            ->when($this->filtroEstado === 'inactivo', fn ($query) => $query->where('activo', false))
            ->when($this->filtroTenant === 'global', fn ($query) => $query->whereRaw('1 = 0'))
            ->when($this->filtroRol !== '', fn ($query) => $query->whereIn('tenant_user_directory.id', $idsConRol))
            ->when($this->filtroTenant !== '' && $this->filtroTenant !== 'global', fn ($query) => $query->where('tenant_id', (int) $this->filtroTenant))
            ->when($this->buscar !== '', fn ($query) => $query->where(fn ($cuentas) => $cuentas
                ->where('email', 'like', '%'.$this->buscar.'%')
                ->orWhereHas('tenant', fn ($tenant) => $tenant->where('nombre', 'like', '%'.$this->buscar.'%'))))
            ->selectRaw('id, tenant_id, email as name, email, activo, 1 as aislado');

        $conexionCentral = app()->environment('testing')
            ? (string) config('database.testing_central_connection', config('database.default')) : 'central';
        $union = $usuariosBase->toBase()->unionAll($cuentasBase->toBase());
        $usuarios = DB::connection($conexionCentral)->query()->fromSub($union, 'cuentas')
            ->orderBy('tenant_id')->orderBy('name')->paginate(15);
        $filas = $usuarios->getCollection();
        $centrales = User::on($conexionCentral)->with(['tenant:id,nombre', 'roles'])
            ->whereIn('id', $filas->where('aislado', 0)->pluck('id'))->get()->keyBy('id');
        $aisladas = TenantUserDirectory::on($conexionCentral)->with('tenant:id,nombre')
            ->whereIn('id', $filas->where('aislado', 1)->pluck('id'))->get()->keyBy('id');
        $datosAislados = [];
        foreach ($aisladas->groupBy('tenant_id') as $tenantId => $directorio) {
            try {
                $tenant = Tenant::on($conexionCentral)->findOrFail($tenantId);
                $datos = app(TenantDatabaseService::class)->withTenantConnection($tenant, function () use ($tenantId, $directorio) {
                    return TenantUser::query()->where('tenant_id', $tenantId)
                        ->whereIn('id', $directorio->pluck('tenant_user_id'))
                        ->with('roles:id,nombre,slug')->get(['id', 'tenant_id', 'name', 'email'])
                        ->mapWithKeys(fn ($usuario) => [(int) $usuario->id => [
                            'name' => $usuario->name, 'email' => mb_strtolower($usuario->email),
                            'roles' => $usuario->roles->pluck('nombre')->join(', '),
                        ]])->all();
                });
                foreach ($directorio as $cuenta) {
                    $dato = $datos[$cuenta->tenant_user_id] ?? null;
                    if ($dato && $dato['email'] === mb_strtolower($cuenta->email)) {
                        $datosAislados[$cuenta->id] = $dato;
                    }
                }
            } catch (\Throwable $exception) {
                report($exception);
            }
        }
        $usuarios->setCollection($filas->map(function ($fila) use ($centrales, $aisladas, $datosAislados) {
            if (! $fila->aislado) {
                $usuario = $centrales->get($fila->id);
                $usuario->setAttribute('cuenta_aislada', false);
                return $usuario;
            }
            $cuenta = $aisladas->get($fila->id);
            $cuenta->setAttribute('cuenta_aislada', true);
            $cuenta->setAttribute('name', $datosAislados[$cuenta->id]['name'] ?? 'Cuenta del negocio');
            $cuenta->setAttribute('rol_mostrado', $datosAislados[$cuenta->id]['roles'] ?? null);
            $cuenta->setRelation('roles', collect());
            return $cuenta;
        }));


        $totalActivos = User::query()->where('id', '<>', (int) auth()->id())->where('activo', true)->count();
        $totalGlobales = User::query()->where('id', '<>', (int) auth()->id())->whereHas('roles', fn ($query) => $query->where('roles.slug', 'superadmin')->whereNull('roles.tenant_id'))->count();
        $tenants = Tenant::query()->orderBy('nombre')->get(['id', 'nombre']);
        $roles = Rol::query()->select(['slug', 'nombre'])->distinct()->orderBy('nombre')->get();
        $usuarioCambioPendiente = $this->cuentaAisladaPendienteId
            ? TenantUserDirectory::query()->with('tenant:id,nombre')->find($this->cuentaAisladaPendienteId)
            : ($this->usuarioCambioPendienteId ? User::query()->find($this->usuarioCambioPendienteId) : null);
        if ($usuarioCambioPendiente instanceof TenantUserDirectory) {
            $usuarioCambioPendiente->setAttribute('name', $usuarioCambioPendiente->email);
        }

        return view('livewire.superadministrador.usuarios', compact('usuarios', 'negociosSinConsultar', 'totalActivos', 'totalGlobales', 'tenants', 'roles', 'usuarioCambioPendiente'))->layout('layouts.superadministrador');
    }
}
