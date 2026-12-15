<?php

namespace App\Livewire\Tenant;

use App\Models\SuscripcionTenant;
use App\Services\PayPalSuscripcionService;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Mi suscripción | MULTIVERSE')]
class MiSuscripcion extends Component
{
    public bool $cancelada = false;

    public function cancelar(PayPalSuscripcionService $paypal): void
    {
        $tenantId = auth()->user()->tenant_id;
        abort_unless($tenantId && auth()->user()->roles()->where('roles.slug', 'admin')->where('roles.tenant_id', $tenantId)->wherePivot('tenant_id', $tenantId)->exists(), 403);
        $suscripcion = SuscripcionTenant::query()->where('tenant_id', $tenantId)->latest('id')->firstOrFail();
        $paypal->cancelar($suscripcion);
        $this->cancelada = true;
    }

    public function render()
    {
        $suscripcion = SuscripcionTenant::query()->where('tenant_id', auth()->user()->tenant_id)->with('plan')->latest('id')->first();
        return view('livewire.tenant.mi-suscripcion', compact('suscripcion'))->layout('layouts.app');
    }
}
