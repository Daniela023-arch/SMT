<?php

use App\Services\PayPalSuscripcionService;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    (require database_path('migrations/central/2026_12_22_000001_create_solicitudes_cancelacion_suscripcion.php'))->up();
    config(['services.paypal.client_id' => 'test', 'services.paypal.client_secret' => 'test', 'services.paypal.mode' => 'sandbox']);
});

it('cancela en PayPal y conserva el fin del periodo pagado', function (): void {
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'test'], 200),
        '*/v1/billing/subscriptions/I-TEST/cancel' => Http::response('', 204),
    ]);
    $tenant = $this->serviceTenant();
    $fin = now()->addDays(15)->startOfSecond();
    $suscripcion = $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'activa', 'suscripcion_externa_id' => 'I-TEST', 'fin_at' => $fin]);
    app(PayPalSuscripcionService::class)->cancelar($suscripcion);
    expect($suscripcion->fresh()->estado)->toBe('cancelada')
        ->and($suscripcion->fresh()->fin_at->equalTo($fin))->toBeTrue();
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/I-TEST/cancel') && $request->method() === 'POST');
});

it('no cancela localmente si PayPal rechaza la operación', function (): void {
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'test'], 200),
        '*/v1/billing/subscriptions/I-TEST/cancel' => Http::response(['message' => 'Error'], 422),
    ]);
    $suscripcion = $this->serviceSubscription($this->serviceTenant(), null, ['proveedor' => 'paypal', 'estado' => 'activa', 'suscripcion_externa_id' => 'I-TEST']);
    expect(fn () => app(PayPalSuscripcionService::class)->cancelar($suscripcion))->toThrow(ValidationException::class);
    expect($suscripcion->fresh()->estado)->toBe('activa');
});


it('impide cancelar a personal sin rol de administrador', function (): void {
    Http::fake();
    $tenant = $this->serviceTenant();
    $usuario = $this->serviceRoleUser($tenant, 'ventas');
    $suscripcion = $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'activa', 'suscripcion_externa_id' => 'I-TEST']);
    \Livewire\Livewire::actingAs($usuario)->test(\App\Livewire\Tenant\MiSuscripcion::class)->call('cancelar')->assertForbidden();
    expect($suscripcion->fresh()->estado)->toBe('activa');
    Http::assertNothingSent();
});

it('cancela exclusivamente la suscripción del negocio del administrador', function (): void {
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'test'], 200),
        '*/v1/billing/subscriptions/I-PROPIA/cancel' => Http::response('', 204),
    ]);
    $tenant = $this->serviceTenant('Cancelación Uno');
    $otra = $this->serviceTenant('Cancelación Dos');
    $usuario = $this->serviceRoleUser($tenant, 'admin');
    $propia = $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'activa', 'suscripcion_externa_id' => 'I-PROPIA']);
    $ajena = $this->serviceSubscription($otra, null, ['proveedor' => 'paypal', 'estado' => 'activa', 'suscripcion_externa_id' => 'I-AJENA']);
    \Livewire\Livewire::actingAs($usuario)->test(\App\Livewire\Tenant\MiSuscripcion::class)->call('cancelar')->assertHasNoErrors();
    expect($propia->fresh()->estado)->toBe('cancelada')->and($ajena->fresh()->estado)->toBe('activa');
});


it('mantiene cancelada la renovación si llega un pago confirmado después de cancelar', function (): void {
    $tenant = $this->serviceTenant();
    $suscripcion = $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'cancelada', 'suscripcion_externa_id' => 'I-PRUEBA', 'cancelada_at' => now()]);
    app(PayPalSuscripcionService::class)->procesarEvento([
        'event_type' => 'PAYMENT.SALE.COMPLETED',
        'resource' => ['id' => 'VENTA-PRUEBA', 'billing_agreement_id' => 'I-PRUEBA', 'amount' => ['total' => '100.00', 'currency' => 'MXN']],
    ]);
    expect($suscripcion->fresh()->estado)->toBe('cancelada')
        ->and($suscripcion->pagosSuscripcion()->where('estado', 'pagado')->count())->toBe(1);
});
