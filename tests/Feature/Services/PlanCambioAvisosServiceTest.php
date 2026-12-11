<?php

use App\Mail\PlanPriceUpdatedMail;
use App\Models\PlanCambioPrecio;
use App\Services\PlanCambioAvisosService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

it('envía una sola vez y solamente tras confirmar el cambio', function () {
    if (! Schema::hasTable('plan_cambios_precio')) {
        (require database_path('migrations/central/2026_12_10_000002_create_plan_change_tracking.php'))->up();
    }
    config(['mail.default' => 'smtp']);
    Mail::fake();
    $tenant = $this->serviceTenant();
    $plan = $this->servicePlan();
    $subscription = $this->serviceSubscription($tenant, $plan);
    $change = PlanCambioPrecio::query()->create(['plan_id' => $plan->id, 'precio_anterior' => '100.00', 'precio_nuevo' => '150.00', 'moneda' => 'MXN', 'estado' => 'pendiente']);
    $change->avisos()->create(['suscripcion_id' => $subscription->id, 'email' => 'demo@example.com']);
    $service = app(PlanCambioAvisosService::class);
    $service->enviarPendientes($change);
    Mail::assertNothingSent();
    $change->update(['estado' => 'confirmado', 'paypal_confirmado_at' => now()]);
    expect($service->enviarPendientes($change)['enviados'])->toBe(1);
    $service->enviarPendientes($change);
    Mail::assertSent(PlanPriceUpdatedMail::class, 1);
    expect($change->avisos()->first()->estado)->toBe('enviado');
});


it('conserva avisos pendientes cuando SMTP no está configurado y permite reenviarlos', function () {
    if (! Schema::hasTable('plan_cambios_precio')) {
        (require database_path('migrations/central/2026_12_10_000002_create_plan_change_tracking.php'))->up();
    }
    $tenant = $this->serviceTenant();
    $plan = $this->servicePlan();
    $subscription = $this->serviceSubscription($tenant, $plan);
    $change = PlanCambioPrecio::query()->create(['plan_id' => $plan->id, 'precio_anterior' => '100.00', 'precio_nuevo' => '150.00', 'moneda' => 'MXN', 'estado' => 'confirmado', 'paypal_confirmado_at' => now()]);
    $change->avisos()->create(['suscripcion_id' => $subscription->id, 'email' => 'demo@example.com']);
    $service = app(PlanCambioAvisosService::class);
    config(['mail.default' => 'log']);
    expect($service->enviarPendientes($change)['fallidos'])->toBe(1)->and($change->avisos()->first()->estado)->toBe('pendiente');
    config(['mail.default' => 'smtp']); Mail::fake();
    expect($service->enviarPendientes($change)['enviados'])->toBe(1);
    Mail::assertSent(PlanPriceUpdatedMail::class, 1);
});
