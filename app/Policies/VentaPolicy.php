<?php

namespace App\Policies;

use App\Models\Almacen;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;

class VentaPolicy
{
    public function operateInWarehouse(User $user, Almacen $almacen): bool
    {
        if ($user->tenant_id === null
            || (int) $almacen->tenant_id !== (int) $user->tenant_id
            || ! $almacen->activo
            || ! $almacen->establecimiento()->where('activo', true)->exists()) {
            return false;
        }

        if ($this->hasRole($user, 'admin')) {
            return true;
        }

        if ($this->hasRole($user, 'gerente')) {
            return $user->puede_ver_punto_venta
                && DB::table('usuario_establecimiento')->where('tenant_id', $user->tenant_id)
                    ->where('usuario_id', $user->getKey())->where('establecimiento_id', $almacen->establecimiento_id)->exists();
        }

        return $user->puede_ver_punto_venta
            && $this->hasRole($user, 'ventas')
            && DB::table('usuario_almacen')->where('tenant_id', $user->tenant_id)
                ->where('usuario_id', $user->getKey())->where('almacen_id', $almacen->getKey())->exists();
    }

    public function manageInWarehouse(User $user, Almacen $almacen): bool
    {
        return $this->operateInWarehouse($user, $almacen)
            && ($this->hasRole($user, 'admin') || $this->hasRole($user, 'gerente'));
    }

    public function view(User $user, Venta $venta): bool
    {
        if ($user->tenant_id === null || (int) $venta->tenant_id !== (int) $user->tenant_id) {
            return false;
        }

        $almacen = Almacen::query()->where('tenant_id', $user->tenant_id)->find($venta->almacen_id);

        return $almacen !== null
            && (int) $almacen->establecimiento_id === (int) $venta->establecimiento_id
            && $this->operateInWarehouse($user, $almacen);
    }

    private function hasRole(User $user, string $slug): bool
    {
        return $user->tenant_id !== null
            && $user->roles()->where('roles.slug', $slug)
                ->wherePivot('tenant_id', $user->tenant_id)
                ->where('roles.tenant_id', $user->tenant_id)
                ->exists();
    }
}
