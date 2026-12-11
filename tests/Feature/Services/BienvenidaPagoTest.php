<?php

use App\Livewire\Tenant\Onboarding;
use App\Models\ConfiguracionTenant;
use App\Models\PagoSuscripcion;
use App\Models\User;
use App\Services\PayPalSuscripcionService;
use App\Services\TenantBienvenidaService;
use Livewire\Livewire;

it('espera un pago confirmado antes de mostrar la bienvenida', function () {
    $tenant = $this->serviceTenant();
    $sub = $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'pago_pendiente', 'suscripcion_externa_id' => 'I-TEST']);
    $service = app(TenantBienvenidaService::class);
    expect($service->pagoConfirmado($tenant->id))->toBeFalse();
    $sub->update(['estado' => 'activa']);
    expect($service->pagoConfirmado($tenant->id))->toBeFalse();
    PagoSuscripcion::query()->create(['suscripcion_id' => $sub->id, 'monto' => 100, 'moneda' => 'MXN', 'estado' => 'pagado', 'referencia_externa' => 'TEST-1', 'pagado_at' => now()]);
    expect($service->pagoConfirmado($tenant->id))->toBeTrue();
    $tenant->update(['estado' => 'suspendido']);
    expect($service->pagoConfirmado($tenant->id))->toBeFalse();
});

it('retoma el paso de pago y avanza automáticamente tras la confirmación', function () {
    $tenant = $this->serviceTenant();
    $user = User::factory()->create(['tenant_id' => $tenant->id, 'debe_cambiar_password' => false]);
    ConfiguracionTenant::query()->create(['tenant_id' => $tenant->id, 'preferencias' => ['personalizacion_inicial_guardada' => true]]);
    $sub = $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'pago_pendiente', 'suscripcion_externa_id' => 'I-TEST']);
    $component = Livewire::actingAs($user)->test(Onboarding::class)->assertSet('paso', 4)->call('regresarPaso')->assertSet('paso', 4)->call('verificarActivacion')->assertNoRedirect();
    $sub->update(['estado' => 'activa']);
    PagoSuscripcion::query()->create(['suscripcion_id' => $sub->id, 'monto' => 100, 'moneda' => 'MXN', 'estado' => 'pagado', 'referencia_externa' => 'TEST-2', 'pagado_at' => now()]);
    $component->call('verificarActivacion')->assertRedirect(route('tenant.bienvenida'));
});

it('no revierte el pago confirmado cuando llega después el evento de activación', function () {
    $tenant = $this->serviceTenant();
    $sub = $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'activa', 'suscripcion_externa_id' => 'I-TEST']);
    app(PayPalSuscripcionService::class)->procesarEvento(['event_type' => 'BILLING.SUBSCRIPTION.ACTIVATED', 'resource' => ['id' => 'I-TEST']]);
    expect($sub->fresh()->estado)->toBe('activa');
});
