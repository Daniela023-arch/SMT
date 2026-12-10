<?php

use App\Models\EventoWebhook;
use App\Models\PagoSuscripcion;
use Illuminate\Support\Facades\Http;
use Tests\Support\CreatesServiceFixtures;

uses(CreatesServiceFixtures::class);

function mercadoPagoSignature(string $secret, string $dataId, string $requestId, string $timestamp): string
{
    $manifest = 'id:'.mb_strtolower($dataId).';request-id:'.$requestId.';ts:'.$timestamp.';';

    return 'ts='.$timestamp.',v1='.hash_hmac('sha256', $manifest, $secret);
}

beforeEach(function (): void {
    if (! is_file(app_path('Services/MercadoPagoSuscripcionService.php'))) {
        $this->markTestSkipped('La integración de Mercado Pago fue sustituida por PayPal.');
    }
});

it('rechaza webhooks sin firma válida y no consulta Mercado Pago', function (): void {
    config(['services.mercadopago.webhook_secret' => 'webhook-test-secret']);
    Http::fake();

    $this->postJson('/webhooks/mercadopago?type=subscription_authorized_payment&data.id=payment-x', [], [
        'x-request-id' => 'request-invalid',
        'x-signature' => 'ts=123,v1=invalid',
    ])->assertUnauthorized();

    Http::assertNothingSent();
    expect(EventoWebhook::query()->count())->toBe(0);
});

it('valida, deduplica y procesa webhooks de pago de forma idempotente', function (): void {
    $secret = 'webhook-test-secret';
    config([
        'services.mercadopago.webhook_secret' => $secret,
        'services.mercadopago.access_token' => 'test-token',
    ]);
    Http::fake([
        'https://api.mercadopago.com/authorized_payments/payment-webhook' => Http::response([
            'id' => 'payment-webhook',
            'preapproval_id' => 'preapproval-webhook',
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
        'suscripcion_externa_id' => 'preapproval-webhook',
        'fin_at' => null,
    ]);
    $requestId = 'request-payment-event';
    $timestamp = '1700000000';
    $query = http_build_query(['type' => 'subscription_authorized_payment', 'data.id' => 'payment-webhook']);
    $headers = [
        'x-request-id' => $requestId,
        'x-signature' => mercadoPagoSignature($secret, 'payment-webhook', $requestId, $timestamp),
    ];

    $this->postJson('/webhooks/mercadopago?'.$query, [], $headers)->assertNoContent();
    $this->postJson('/webhooks/mercadopago?'.$query, [], $headers)->assertNoContent();

    expect($subscription->fresh()->estado)->toBe('activa')
        ->and($tenant->fresh()->estado)->toBe('activo')
        ->and(PagoSuscripcion::query()->where('referencia_externa', 'payment-webhook')->count())->toBe(1)
        ->and(EventoWebhook::query()->where('estado', 'procesado')->count())->toBe(1);
    Http::assertSentCount(1);
});
