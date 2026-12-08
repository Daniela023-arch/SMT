<?php

namespace App\Policies;

use App\Models\Almacen;
use App\Models\Compra;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class CompraPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->puedeGestionarCompras($user);
    }

    public function create(User $user): bool
    {
        return $this->puedeGestionarCompras($user);
    }

    public function createInWarehouse(User $user, Almacen $almacen): bool
    {
        if (! $this->puedeGestionarCompras($user)
            || (int) $almacen->tenant_id !== (int) $user->tenant_id
            || ! $almacen->activo) {
            return false;
        }

        if ($this->tieneRol($user, 'admin')) {
            return true;
        }

        return $user->puedeAccederModuloGerente('compras')
            && DB::table('usuario_establecimiento')->where('tenant_id', $user->tenant_id)
                ->where('usuario_id', $user->getKey())->where('establecimiento_id', $almacen->establecimiento_id)->exists();
    }

    private function puedeGestionarCompras(User $user): bool
    {
        return $this->tieneRol($user, 'admin')
            || ($user->puedeAccederModuloGerente('compras') && $this->tieneRol($user, 'gerente'));
    }

    private function tieneRol(User $user, string $role): bool
    {
        return $user->tenant_id !== null
            && $user->roles()->where('roles.slug', $role)
                ->wherePivot('tenant_id', $user->tenant_id)
                ->where('roles.tenant_id', $user->tenant_id)
                ->exists();
    }
}
