<?php

namespace App\Livewire\Tenant;

use App\Models\SuscripcionTenant;
use App\Models\SolicitudCancelacionSuscripcion;
use App\Services\PayPalSuscripcionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Mi suscripción | MULTIVERSE')]
class MiSuscripcion extends Component
{
    public bool $cancelada = false;

    public function solicitarCancelacion(): void
    {
        $usuario = auth()->user();
        $tenantId = $usuario->tenant_id;
        abort_unless($tenantId && $usuario->roles()->where('roles.slug', 'admin')->where('roles.tenant_id', $tenantId)->wherePivot('tenant_id', $tenantId)->exists(), 403);

        $conexion = (new SuscripcionTenant)->getConnectionName();
        DB::connection($conexion)->transaction(function () use ($tenantId, $usuario): void {
            $suscripcion = SuscripcionTenant::query()->where('tenant_id', $tenantId)->latest('id')->lockForUpdate()->firstOrFail();
            if ($suscripcion->estado === 'cancelada' || ($suscripcion->proveedor === 'paypal' && filled($suscripcion->suscripcion_externa_id))) {
                throw ValidationException::withMessages(['solicitud' => 'Esta suscripción no admite esta solicitud.']);
            }
            if (SolicitudCancelacionSuscripcion::query()->where('suscripcion_id', $suscripcion->id)->where('estado', 'pendiente')->exists()) return;
            SolicitudCancelacionSuscripcion::query()->create([
                'suscripcion_id' => $suscripcion->id, 'tenant_id' => $tenantId, 'solicitada_por' => $usuario->getKey(),
                'solicitada_at' => now(), 'estado' => 'pendiente',
            ]);
        });
    }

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
        $solicitud = $suscripcion ? SolicitudCancelacionSuscripcion::query()->where('suscripcion_id', $suscripcion->id)->where('tenant_id', auth()->user()->tenant_id)->latest('id')->first() : null;
        return view('livewire.tenant.mi-suscripcion', compact('suscripcion', 'solicitud'))->layout('layouts.app');
    }
}
