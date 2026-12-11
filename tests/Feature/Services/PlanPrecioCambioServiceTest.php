<?php

use App\Mail\PlanPriceUpdatedMail;
use App\Models\PlanCambioPrecio;
use App\Services\PlanPrecioCambioService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    if (! Schema::hasTable('plan_cambios_precio')) {
        (require database_path('migrations/central/2026_12_10_000002_create_plan_change_tracking.php'))->up();
    }
    if (! Schema::hasColumn('plan_cambios_precio', 'paypal_modo')) {
        (require database_path('migrations/central/2026_12_10_000003_snapshot_paypal_change_context.php'))->up();
    }
    config(['mail.default' => 'smtp']);
    Mail::fake();
});

it('actualiza el plan y notifica sin modificar la vigencia pagada', function () {
    $tenant = $this->serviceTenant();
    $tenant->update(['email' => 'demo@example.com']);
    $plan = $this->servicePlan(['precio' => 100]);
    $sub = $this->serviceSubscription($tenant, $plan);
    $fin = $sub->fin_at->toDateTimeString();
    $service = app(PlanPrecioCambioService::class);
    $change = $service->iniciar($plan, '150.00');
    expect($service->procesar($change)['enviados'])->toBe(1)
        ->and($plan->fresh()->precio)->toBe('150.00')
        ->and($sub->fresh()->fin_at->toDateTimeString())->toBe($fin)
        ->and($change->fresh()->estado)->toBe('confirmado');
    Mail::assertSent(PlanPriceUpdatedMail::class, 1);
});

it('rechaza una suscripción PayPal sin plan remoto identificado', function () {
    $tenant = $this->serviceTenant();
    $tenant->update(['email' => 'demo@example.com']);
    $plan = $this->servicePlan(['paypal_sandbox_plan_id' => null]);
    $this->serviceSubscription($tenant, $plan, ['proveedor' => 'paypal', 'suscripcion_externa_id' => 'I-TEST']);
    expect(fn () => app(PlanPrecioCambioService::class)->iniciar($plan, '150.00'))->toThrow(ValidationException::class);
    expect(PlanCambioPrecio::query()->count())->toBe(0);
    Mail::assertNothingSent();
});


it('actualiza PayPal antes de enviar avisos para una suscripción vinculada', function () {
    config(['services.paypal.mode' => 'sandbox', 'services.paypal.client_id' => 'client', 'services.paypal.client_secret' => 'secret']);
    \Illuminate\Support\Facades\Http::fake([
        '*/v1/oauth2/token' => \Illuminate\Support\Facades\Http::response(['access_token' => 'token'], 200),
        '*/v1/billing/subscriptions/I-TEST' => \Illuminate\Support\Facades\Http::response(['plan_id' => 'P-TEST'], 200),
        '*/v1/billing/plans/P-TEST/update-pricing-schemes' => \Illuminate\Support\Facades\Http::response(null, 204),
        '*/v1/billing/plans/P-TEST' => \Illuminate\Support\Facades\Http::sequence()
            ->push(['billing_cycles' => [['tenure_type' => 'REGULAR', 'sequence' => 1, 'pricing_scheme' => ['fixed_price' => ['value' => '100.00', 'currency_code' => 'MXN']]]]], 200)
            ->push(['billing_cycles' => [['tenure_type' => 'REGULAR', 'sequence' => 1, 'pricing_scheme' => ['fixed_price' => ['value' => '150.00', 'currency_code' => 'MXN']]]]], 200),
    ]);
    $tenant = $this->serviceTenant();
    $tenant->update(['email' => 'demo@example.com']);
    $plan = $this->servicePlan(['precio' => 100, 'paypal_sandbox_plan_id' => 'P-TEST']);
    $sub = $this->serviceSubscription($tenant, $plan, ['proveedor' => 'paypal', 'suscripcion_externa_id' => 'I-TEST']);
    $fin = $sub->fin_at->toDateTimeString();
    $service = app(PlanPrecioCambioService::class);
    $change = $service->iniciar($plan, '150.00');
    $service->procesar($change);
    \Illuminate\Support\Facades\Http::assertSent(fn ($request) => str_ends_with($request->url(), '/update-pricing-schemes') && $request['pricing_schemes'][0]['pricing_scheme']['fixed_price']['value'] === '150.00');
    expect($plan->fresh()->precio)->toBe('150.00')->and($sub->fresh()->fin_at->toDateTimeString())->toBe($fin);
    Mail::assertSent(PlanPriceUpdatedMail::class, 1);
});


it('no actualiza el precio ni envía correos cuando PayPal rechaza el cambio', function () {
    config(['services.paypal.mode' => 'sandbox', 'services.paypal.client_id' => 'client', 'services.paypal.client_secret' => 'secret']);
    \Illuminate\Support\Facades\Http::fake([
        '*/v1/oauth2/token' => \Illuminate\Support\Facades\Http::response(['access_token' => 'token'], 200),
        '*/v1/billing/subscriptions/I-TEST' => \Illuminate\Support\Facades\Http::response(['plan_id' => 'P-TEST'], 200),
        '*/v1/billing/plans/P-TEST/update-pricing-schemes' => \Illuminate\Support\Facades\Http::response(['message' => 'Rejected'], 422),
        '*/v1/billing/plans/P-TEST' => \Illuminate\Support\Facades\Http::response(['billing_cycles' => [['tenure_type' => 'REGULAR', 'sequence' => 1, 'pricing_scheme' => ['fixed_price' => ['value' => '100.00', 'currency_code' => 'MXN']]]]], 200),
    ]);
    $tenant = $this->serviceTenant(); $tenant->update(['email' => 'demo@example.com']);
    $plan = $this->servicePlan(['precio' => 100, 'paypal_sandbox_plan_id' => 'P-TEST']);
    $this->serviceSubscription($tenant, $plan, ['proveedor' => 'paypal', 'suscripcion_externa_id' => 'I-TEST']);
    $service = app(PlanPrecioCambioService::class); $change = $service->iniciar($plan, '150.00');
    expect(fn () => $service->procesar($change))->toThrow(ValidationException::class);
    expect($plan->fresh()->precio)->toBe('100.00')->and($change->fresh()->estado)->toBe('fallido');
    Mail::assertNothingSent();
});


it('impide reintentar en un entorno distinto al que inició el cambio', function () {
    config(['services.paypal.mode' => 'sandbox']);
    $plan = $this->servicePlan(['precio' => 100]);
    $service = app(PlanPrecioCambioService::class);
    $change = $service->iniciar($plan, '150.00');
    config(['services.paypal.mode' => 'live']);
    expect(fn () => $service->procesar($change))->toThrow(ValidationException::class);
    expect($plan->fresh()->precio)->toBe('100.00')->and($change->fresh()->estado)->toBe('fallido');
    Mail::assertNothingSent();
});


it('detiene el cambio si aparece una suscripción nueva antes de procesarlo', function () {
    $plan = $this->servicePlan(['precio' => 100]);
    $first = $this->serviceTenant(); $first->update(['email' => 'uno@example.com']);
    $this->serviceSubscription($first, $plan);
    $service = app(PlanPrecioCambioService::class); $change = $service->iniciar($plan, '150.00');
    $second = $this->serviceTenant('Otro'); $second->update(['email' => 'dos@example.com']);
    $this->serviceSubscription($second, $plan);
    expect(fn () => $service->procesar($change))->toThrow(ValidationException::class);
    expect($plan->fresh()->precio)->toBe('100.00')->and($change->fresh()->estado)->toBe('fallido');
    Mail::assertNothingSent();
});


it('conecta la edición de la pantalla con el cambio de precio y el aviso', function () {
    if (! Schema::hasColumn('planes_suscripcion', 'limite_sucursales')) {
        (require database_path('migrations/central/2026_12_10_000001_add_branch_limits_and_commercial_plans.php'))->up();
    }
    $actor = \App\Models\User::factory()->create(['tenant_id' => null]);
    $tenant = $this->serviceTenant(); $tenant->update(['email' => 'demo@example.com']);
    $plan = $this->servicePlan(['precio' => 100]);
    $this->serviceSubscription($tenant, $plan);
    \Livewire\Livewire::actingAs($actor)->test(\App\Livewire\Superadministrador\Planes::class)
        ->call('editar', $plan->id)->set('precio', '150.00')->call('guardar')->assertHasNoErrors();
    expect($plan->fresh()->precio)->toBe('150.00');
    Mail::assertSent(PlanPriceUpdatedMail::class, 1);
});
