<?php

namespace App\Policies;

use App\Models\Producto;
use App\Models\User;

class ProductoPolicy
{
    public function viewAny(User $user): bool
    {
        return $this->hasTenantRole($user, ['admin', 'gerente']);
    }

    public function view(User $user, Producto $producto): bool
    {
        return $this->belongsToTenant($user, $producto)
            && $this->hasTenantRole($user, ['admin', 'gerente', 'almacen']);
    }

    public function create(User $user): bool
    {
        return $this->hasTenantRole($user, ['admin', 'gerente']);
    }

    public function update(User $user, Producto $producto): bool
    {
        return $this->belongsToTenant($user, $producto)
            && $this->hasTenantRole($user, ['admin', 'gerente']);
    }

    public function delete(User $user, Producto $producto): bool
    {
        return $this->update($user, $producto);
    }

    public function restore(User $user, Producto $producto): bool
    {
        return $this->update($user, $producto);
    }

    private function belongsToTenant(User $user, Producto $producto): bool
    {
        return $user->tenant_id !== null
            && (int) $producto->tenant_id === (int) $user->tenant_id;
    }

    /** @param list<string> $roles */
    private function hasTenantRole(User $user, array $roles): bool
    {
        return $user->tenant_id !== null
            && $user->roles()
                ->whereIn('roles.slug', $roles)
                ->wherePivot('tenant_id', $user->tenant_id)
                ->where(function ($query) use ($user): void {
                    $query->whereNull('roles.tenant_id')
                        ->orWhere('roles.tenant_id', $user->tenant_id);
                })
                ->exists();
    }
}
