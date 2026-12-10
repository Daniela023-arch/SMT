<?php

use App\Http\Middleware\EnsureSubscriptionActive;
use App\Models\PagoSuscripcion;
use App\Services\MercadoPagoSuscripcionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpKernel\Exception\HttpException;

beforeEach(function (): void {
    if (! is_file(app_path('Services/MercadoPagoSuscripcionService.php'))) {
        $this->markTestSkipped('La integración de Mercado Pago fue sustituida por PayPal.');
    }
});

it('activa el tenant y extiende el periodo solo cuando el pago recurrente está aprobado', function (): void {
    config(['services.mercadopago.access_token' => 'test-token']);
    Http::fake([
        'https://api.mercadopago.com/authorized_payments/payment-approved' => Http::response([
            'id' => 'payment-approved',
            'preapproval_id' => 'preapproval-one',
            'status' => 'processed',
            'payment' => [
                'status' => 'approved',
                'transaction_amount' => 100,
                'currency_id' => 'MXN',
            ],
        ]),
    ]);

    $tenant = $this->serviceTenant()->forceFill(['estado' => 'pendiente']);
    $tenant->save();
    $subscription = $this->serviceSubscription($tenant, null, [
        'estado' => 'pago_pendiente',
        'proveedor' => 'mercadopago',
        'suscripcion_externa_id' => 'preapproval-one',
        'fin_at' => null,
    ]);

    app(MercadoPagoSuscripcionService::class)->procesarPagoAutorizado('payment-approved');

    expect($subscription->fresh()->estado)->toBe('activa')
        ->and($subscription->fresh()->fin_at)->not->toBeNull()
        ->and($tenant->fresh()->estado)->toBe('activo')
        ->and(PagoSuscripcion::query()->where('referencia_externa', 'payment-approved')->value('estado'))->toBe('pagado');
});

it('registra un cobro rechazado sin activar el tenant ni renovar el plazo', function (): void {
    config(['services.mercadopago.access_token' => 'test-token']);
    Http::fake([
        'https://api.mercadopago.com/authorized_payments/payment-rejected' => Http::response([
            'id' => 'payment-rejected',
            'preapproval_id' => 'preapproval-two',
            'status' => 'recycling',
            'payment' => [
                'status' => 'rejected',
                'transaction_amount' => 100,
                'currency_id' => 'MXN',
            ],
        ]),
    ]);

    $tenant = $this->serviceTenant()->forceFill(['estado' => 'pendiente']);
    $tenant->save();
    $subscription = $this->serviceSubscription($tenant, null, [
        'estado' => 'pago_pendiente',
        'proveedor' => 'mercadopago',
        'suscripcion_externa_id' => 'preapproval-two',
        'fin_at' => null,
    ]);

    app(MercadoPagoSuscripcionService::class)->procesarPagoAutorizado('payment-rejected');

    expect($subscription->fresh()->estado)->toBe('pago_pendiente')
        ->and($subscription->fresh()->fin_at)->toBeNull()
        ->and($tenant->fresh()->estado)->toBe('pendiente')
        ->and(PagoSuscripcion::query()->where('referencia_externa', 'payment-rejected')->value('estado'))->toBe('rechazado');
});

it('procesa la cancelación remota y conserva el término pagado', function (): void {
    config(['services.mercadopago.access_token' => 'test-token']);
    Http::fake(['https://api.mercadopago.com/preapproval/preapproval-three' => Http::response([
        'id' => 'preapproval-three',
        'status' => 'cancelled',
    ])]);

    $tenant = $this->serviceTenant();
    $subscription = $this->serviceSubscription($tenant, null, [
        'proveedor' => 'mercadopago',
        'suscripcion_externa_id' => 'preapproval-three',
        'fin_at' => now()->addMonth(),
    ]);
    $end = $subscription->fin_at;

    app(MercadoPagoSuscripcionService::class)->cancelar($subscription);

    Http::assertSent(fn ($request) => $request->method() === 'PUT'
        && $request->url() === 'https://api.mercadopago.com/preapproval/preapproval-three'
        && $request['status'] === 'canceled');
    expect($subscription->fresh()->estado)->toBe('cancelada')
        ->and($subscription->fresh()->cancelada_at)->not->toBeNull()
        ->and($subscription->fresh()->fin_at->equalTo($end))->toBeTrue();
});

it('sincroniza la cancelación del proveedor aunque la suscripción local estuviera activa', function (): void {
    config(['services.mercadopago.access_token' => 'test-token']);
    Http::fake(['https://api.mercadopago.com/preapproval/preapproval-four' => Http::response([
        'id' => 'preapproval-four',
        'status' => 'cancelled',
    ])]);

    $tenant = $this->serviceTenant();
    $subscription = $this->serviceSubscription($tenant, null, [
        'proveedor' => 'mercadopago',
        'suscripcion_externa_id' => 'preapproval-four',
    ]);

    app(MercadoPagoSuscripcionService::class)->actualizarEstadoSuscripcion('preapproval-four');

    expect($subscription->fresh()->estado)->toBe('cancelada')
        ->and($subscription->fresh()->cancelada_at)->not->toBeNull();
});

it('mantiene el acceso de un tenant cancelado solo hasta el final de su periodo pagado', function (): void {
    $tenant = $this->serviceTenant();
    $subscription = $this->serviceSubscription($tenant, null, [
        'estado' => 'cancelada',
        'fin_at' => now()->addDay(),
    ]);
    $request = Request::create('/dashboard');
    $request->attributes->set('tenant_id', $tenant->getKey());
    $next = fn () => response('ok');

    expect(app(EnsureSubscriptionActive::class)->handle($request, $next)->getStatusCode())->toBe(200);

    $subscription->update(['fin_at' => now()->subSecond()]);
    expect(fn () => app(EnsureSubscriptionActive::class)->handle($request, $next))
        ->toThrow(HttpException::class);
});
