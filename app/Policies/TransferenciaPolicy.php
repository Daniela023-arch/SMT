<?php

namespace App\Policies;

use App\Models\Almacen;
use App\Models\Transferencia;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class TransferenciaPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->puedeOperar($user);
    }

    public function view(User $user, Transferencia $transferencia): bool
    {
        if (! $this->perteneceAlTenant($user, $transferencia) || ! $this->puedeOperar($user)) {
            return false;
        }

        return $this->accesoAlmacen($user, (int) $transferencia->almacen_origen_id)
            || $this->accesoAlmacen($user, (int) $transferencia->almacen_destino_id);
    }

    public function create(User $user): bool
    {
        return $this->puedeOperar($user);
    }

    public function authorizeTransfer(User $user, Transferencia $transferencia): bool
    {
        return $this->enAlcance($user, $transferencia)
            && $this->tieneRol($user, ['admin', 'gerente']);
    }

    public function reject(User $user, Transferencia $transferencia): bool
    {
        return $this->authorizeTransfer($user, $transferencia);
    }

    public function cancel(User $user, Transferencia $transferencia): bool
    {
        return $this->authorizeTransfer($user, $transferencia);
    }

    public function dispatch(User $user, Transferencia $transferencia): bool
    {
        return $this->perteneceAlTenant($user, $transferencia)
            && $this->tieneRol($user, ['admin', 'gerente', 'almacen'])
            && $this->accesoAlmacen($user, (int) $transferencia->almacen_origen_id);
    }

    public function receive(User $user, Transferencia $transferencia): bool
    {
        return $this->perteneceAlTenant($user, $transferencia)
            && $this->tieneRol($user, ['admin', 'gerente', 'almacen'])
            && $this->accesoAlmacen($user, (int) $transferencia->almacen_destino_id);
    }

    private function perteneceAlTenant(User $user, Transferencia $transferencia): bool
    {
        return $user->tenant_id !== null
            && (int) $transferencia->tenant_id === (int) $user->tenant_id;
    }

    private function puedeOperar(User $user): bool
    {
        return $user->tenant_id !== null
            && ($this->tieneRol($user, ['admin', 'almacen'])
                || ($user->puede_ver_almacen && $this->tieneRol($user, ['gerente'])));
    }

    private function enAlcance(User $user, Transferencia $transferencia): bool
    {
        if (! $this->perteneceAlTenant($user, $transferencia)) {
            return false;
        }

        return $this->tieneRol($user, ['admin'])
            || ($user->puede_ver_almacen
                && $this->tieneRol($user, ['gerente'])
                && DB::table('usuario_establecimiento')
                    ->where('tenant_id', $user->tenant_id)
                    ->where('usuario_id', $user->getKey())
                    ->whereIn('establecimiento_id', [$transferencia->establecimiento_origen_id, $transferencia->establecimiento_destino_id])
                    ->exists());
    }

    private function accesoAlmacen(User $user, int $almacenId): bool
    {
        $almacen = Almacen::query()->where('tenant_id', $user->tenant_id)->where('activo', true)->find($almacenId);
        if ($almacen === null) {
            return false;
        }

        if ($this->tieneRol($user, ['admin'])) {
            return true;
        }

        if ($this->tieneRol($user, ['gerente'])) {
            return $user->puede_ver_almacen
                && DB::table('usuario_establecimiento')->where('tenant_id', $user->tenant_id)
                    ->where('usuario_id', $user->getKey())->where('establecimiento_id', $almacen->establecimiento_id)->exists();
        }

        return $this->tieneRol($user, ['almacen'])
            && DB::table('usuario_almacen')->where('tenant_id', $user->tenant_id)
                ->where('usuario_id', $user->getKey())->where('almacen_id', $almacenId)->exists();
    }

    /** @param list<string> $roles */
    private function tieneRol(User $user, array $roles): bool
    {
        return $user->tenant_id !== null
            && $user->roles()->whereIn('roles.slug', $roles)
                ->wherePivot('tenant_id', $user->tenant_id)
                ->where('roles.tenant_id', $user->tenant_id)
                ->exists();
    }
}
