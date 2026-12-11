<?php

namespace App\Services;

use App\Models\SuscripcionTenant;
use App\Models\Tenant;

class TenantBienvenidaService
{
    public function pagoConfirmado(int $tenantId): bool
    {
        if (! Tenant::query()->whereKey($tenantId)->where('estado', 'activo')->exists()) {
            return false;
        }
        $suscripcion = SuscripcionTenant::query()->where('tenant_id', $tenantId)->latest('id')->first();
        return $suscripcion !== null
            && $suscripcion->proveedor === 'paypal'
            && in_array($suscripcion->estado, ['activa', 'activo'], true)
            && $suscripcion->inicio_at <= now()
            && ($suscripcion->fin_at === null || $suscripcion->fin_at >= now())
            && $suscripcion->pagosSuscripcion()->where('estado', 'pagado')->exists();
    }
}
