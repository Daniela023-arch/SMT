<?php

use App\Services\PayPalSuscripcionService;
use Illuminate\Support\Facades\Http;

it('verifica el plan remoto sin aceptar identificadores distintos', function () {
    config(['services.paypal.mode' => 'sandbox', 'services.paypal.client_id' => 'client', 'services.paypal.client_secret' => 'secret']);
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'token'], 200),
        '*/v1/billing/subscriptions/I-TEST' => Http::response(['plan_id' => 'P-REMOTE'], 200),
    ]);
    $tenant = $this->serviceTenant();
    $plan = $this->servicePlan(['paypal_sandbox_plan_id' => 'P-REMOTE']);
    $subscription = $this->serviceSubscription($tenant, $plan, ['proveedor' => 'paypal', 'suscripcion_externa_id' => 'I-TEST']);
    $service = app(PayPalSuscripcionService::class);
    expect($service->verificarVinculoPlan($subscription))->toBeTrue();
    $plan->paypal_sandbox_plan_id = 'P-OTHER';
    $subscription->setRelation('plan', $plan);
    expect($service->verificarVinculoPlan($subscription))->toBeFalse();
    $plan->paypal_sandbox_plan_id = null;
    expect($service->verificarVinculoPlan($subscription))->toBeFalse();
});


it('actualiza el precio remoto solo cuando es distinto y conserva la moneda', function () {
    config(['services.paypal.mode' => 'sandbox', 'services.paypal.client_id' => 'client', 'services.paypal.client_secret' => 'secret']);
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'token'], 200),
        '*/v1/billing/plans/P-TEST/update-pricing-schemes' => Http::response(null, 204),
        '*/v1/billing/plans/P-TEST' => Http::sequence()
            ->push(['billing_cycles' => [['tenure_type' => 'REGULAR', 'sequence' => 1, 'pricing_scheme' => ['fixed_price' => ['value' => '299.00', 'currency_code' => 'MXN']]]]], 200)
            ->push(['billing_cycles' => [['tenure_type' => 'REGULAR', 'sequence' => 1, 'pricing_scheme' => ['fixed_price' => ['value' => '299.00', 'currency_code' => 'MXN']]]]], 200)
            ->push(['billing_cycles' => [['tenure_type' => 'REGULAR', 'sequence' => 1, 'pricing_scheme' => ['fixed_price' => ['value' => '350.00', 'currency_code' => 'MXN']]]]], 200)
            ->push(['billing_cycles' => [['tenure_type' => 'REGULAR', 'sequence' => 1, 'pricing_scheme' => ['fixed_price' => ['value' => '350.00', 'currency_code' => 'MXN']]]]], 200),
    ]);
    $service = app(PayPalSuscripcionService::class);
    $service->actualizarPrecioPlan('P-TEST', '299.00', 'MXN');
    Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/update-pricing-schemes'));
    $service->actualizarPrecioPlan('P-TEST', '350.00', 'MXN');
    Http::assertSent(fn ($request) => str_ends_with($request->url(), '/update-pricing-schemes') && $request['pricing_schemes'][0]['pricing_scheme']['fixed_price']['value'] === '350.00');
    expect(fn () => $service->actualizarPrecioPlan('P-TEST', '350.00', 'USD'))->toThrow(\Illuminate\Validation\ValidationException::class);
});


it('no sobrescribe un precio remoto que cambió por separado', function () {
    config(['services.paypal.mode' => 'sandbox', 'services.paypal.client_id' => 'client', 'services.paypal.client_secret' => 'secret']);
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'token'], 200),
        '*/v1/billing/plans/P-TEST' => Http::response(['billing_cycles' => [['tenure_type' => 'REGULAR', 'sequence' => 1, 'pricing_scheme' => ['fixed_price' => ['value' => '110.00', 'currency_code' => 'MXN']]]]], 200),
        '*/v1/billing/plans/P-TEST/update-pricing-schemes' => Http::response(null, 204),
    ]);
    expect(fn () => app(PayPalSuscripcionService::class)->actualizarPrecioPlan('P-TEST', '150.00', 'MXN', '100.00'))->toThrow(\Illuminate\Validation\ValidationException::class);
    Http::assertNotSent(fn ($request) => str_ends_with($request->url(), '/update-pricing-schemes'));
});
