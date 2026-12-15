<?php

use App\Mail\RenovacionProximaMail;
use App\Models\AvisoRenovacion;
use App\Services\AvisosRenovacionService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    (require database_path('migrations/central/2026_12_15_000001_create_avisos_renovacion.php'))->up();
    config(['services.paypal.client_id' => 'test', 'services.paypal.client_secret' => 'test', 'services.paypal.mode' => 'sandbox']);
    Mail::fake();
});

it('envía una vez por fecha de renovación consultada a PayPal', function (): void {
    $tenant = $this->serviceTenant();
    $tenant->update(['email' => 'negocio@example.test']);
    $suscripcion = $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'activa', 'suscripcion_externa_id' => 'I-TEST']);
    $fecha = now()->addDays(8)->utc()->format('Y-m-d\TH:i:s\Z');
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'test'], 200),
        '*/v1/billing/subscriptions/I-TEST' => Http::response(['status' => 'ACTIVE', 'billing_info' => ['next_billing_time' => $fecha]], 200),
    ]);
    $service = app(AvisosRenovacionService::class);
    expect($service->enviar()['enviados'])->toBe(1)->and($service->enviar()['enviados'])->toBe(0);
    Mail::assertSent(RenovacionProximaMail::class, 1);
    Mail::assertSent(RenovacionProximaMail::class, fn ($mail) => $mail->hasTo('negocio@example.test'));
    expect(AvisoRenovacion::query()->where('suscripcion_id', $suscripcion->id)->where('estado', 'enviado')->count())->toBe(1);
});

it('no notifica suscripciones canceladas ni renovaciones lejanas', function (): void {
    $tenant = $this->serviceTenant();
    $tenant->update(['email' => 'negocio@example.test']);
    $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'cancelada', 'suscripcion_externa_id' => 'I-CANCELADA']);
    $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'activa', 'suscripcion_externa_id' => 'I-LEJANA']);
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'test'], 200),
        '*/v1/billing/subscriptions/I-LEJANA' => Http::response(['status' => 'ACTIVE', 'billing_info' => ['next_billing_time' => now()->addDays(20)->toIso8601String()]], 200),
    ]);
    expect(app(AvisosRenovacionService::class)->enviar()['enviados'])->toBe(0);
    Mail::assertNothingSent();
    expect(AvisoRenovacion::query()->count())->toBe(0);
});

it('señala avisos tardíos y reintenta un fallo de correo sin crear duplicados', function (): void {
    $tenant = $this->serviceTenant();
    $tenant->update(['email' => 'negocio@example.test']);
    $suscripcion = $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'activa', 'suscripcion_externa_id' => 'I-TARDE']);
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'test'], 200),
        '*/v1/billing/subscriptions/I-TARDE' => Http::response(['status' => 'ACTIVE', 'billing_info' => ['next_billing_time' => now()->addDays(3)->toIso8601String()]], 200),
    ]);
    $mailFake = Mail::getFacadeRoot();
    Mail::shouldReceive('to')->once()->andThrow(new RuntimeException('correo no disponible'));
    $service = app(AvisosRenovacionService::class);
    expect($service->enviar()['fallidos'])->toBe(1);
    expect(AvisoRenovacion::query()->where('suscripcion_id', $suscripcion->id)->value('estado'))->toBe('fallido');
    Mail::swap($mailFake);
    $resultado = $service->enviar();
    expect($resultado['enviados'])->toBe(1)->and($resultado['tardios'])->toBe(1)
        ->and(AvisoRenovacion::query()->where('suscripcion_id', $suscripcion->id)->count())->toBe(1);
});


it('no envía si PayPal indica que la suscripción ya fue cancelada', function (): void {
    $tenant = $this->serviceTenant();
    $tenant->update(['email' => 'negocio@example.test']);
    $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'activa', 'suscripcion_externa_id' => 'I-CANCELADA']);
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'test'], 200),
        '*/v1/billing/subscriptions/I-CANCELADA' => Http::response(['status' => 'CANCELLED', 'billing_info' => ['next_billing_time' => now()->addDays(7)->toIso8601String()]], 200),
    ]);
    expect(app(AvisosRenovacionService::class)->enviar()['enviados'])->toBe(0);
    Mail::assertNothingSent();
});

it('notifica de nuevo cuando PayPal cambia la fecha de la renovación', function (): void {
    $tenant = $this->serviceTenant();
    $tenant->update(['email' => 'negocio@example.test']);
    $suscripcion = $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'activa', 'suscripcion_externa_id' => 'I-MOVIDA']);
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'test'], 200),
        '*/v1/billing/subscriptions/I-MOVIDA' => Http::sequence()
            ->push(['status' => 'ACTIVE', 'billing_info' => ['next_billing_time' => now()->addDays(8)->toIso8601String()]])
            ->push(['status' => 'ACTIVE', 'billing_info' => ['next_billing_time' => now()->addDays(9)->toIso8601String()]]),
    ]);
    $service = app(AvisosRenovacionService::class);
    expect($service->enviar()['enviados'])->toBe(1)->and($service->enviar()['enviados'])->toBe(1)
        ->and(AvisoRenovacion::query()->where('suscripcion_id', $suscripcion->id)->count())->toBe(2);
});


it('identifica un envío interrumpido sin repetirlo automáticamente', function (): void {
    $tenant = $this->serviceTenant();
    $tenant->update(['email' => 'negocio@example.test']);
    $suscripcion = $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'estado' => 'activa', 'suscripcion_externa_id' => 'I-INTERRUMPIDA']);
    $fecha = now()->addDays(7)->utc()->format('Y-m-d H:i:s');
    $aviso = AvisoRenovacion::query()->create(['suscripcion_id' => $suscripcion->id, 'fecha_cobro' => $fecha, 'email' => 'negocio@example.test', 'estado' => 'enviando', 'intentos' => 1]);
    AvisoRenovacion::query()->whereKey($aviso->id)->update(['updated_at' => now()->subHour()]);
    Http::fake([
        '*/v1/oauth2/token' => Http::response(['access_token' => 'test'], 200),
        '*/v1/billing/subscriptions/I-INTERRUMPIDA' => Http::response(['status' => 'ACTIVE', 'billing_info' => ['next_billing_time' => $fecha.'Z']], 200),
    ]);
    $resultado = app(AvisosRenovacionService::class)->enviar();
    expect($resultado['pendientes_revision'])->toBe(1)->and($resultado['enviados'])->toBe(0);
    Mail::assertNothingSent();
});
