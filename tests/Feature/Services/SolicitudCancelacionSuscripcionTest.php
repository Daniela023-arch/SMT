<?php

use App\Livewire\Tenant\MiSuscripcion;
use App\Livewire\Superadministrador\Suscripciones;
use App\Models\Rol;
use App\Models\SolicitudCancelacionSuscripcion;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    (require database_path('migrations/central/2026_12_22_000001_create_solicitudes_cancelacion_suscripcion.php'))->up();
});

it('registra una sola solicitud del negocio sin cancelar la suscripción', function (): void {
    $tenant = $this->serviceTenant('Solicitud');
    $usuario = $this->serviceRoleUser($tenant, 'admin');
    $suscripcion = $this->serviceSubscription($tenant, null, ['proveedor' => null, 'suscripcion_externa_id' => null]);
    $otra = $this->serviceSubscription($this->serviceTenant('Otro'));
    $vista = Livewire::actingAs($usuario)->test(MiSuscripcion::class);
    $vista->call('solicitarCancelacion')->assertHasNoErrors()->assertSee('Solicitud de cancelación pendiente');
    $vista->call('solicitarCancelacion')->assertHasNoErrors();
    expect(SolicitudCancelacionSuscripcion::query()->count())->toBe(1)
        ->and(SolicitudCancelacionSuscripcion::query()->first()->suscripcion_id)->toBe($suscripcion->id)
        ->and($suscripcion->fresh()->estado)->toBe('activa')->and($otra->fresh()->estado)->toBe('activa');
});

it('impide solicitar a otros roles y a suscripciones PayPal vinculadas', function (): void {
    $tenant = $this->serviceTenant('Accesos');
    $usuario = $this->serviceRoleUser($tenant, 'ventas');
    $admin = $this->serviceRoleUser($tenant, 'admin');
    $this->serviceSubscription($tenant, null, ['proveedor' => 'paypal', 'suscripcion_externa_id' => 'I-TEST']);
    Livewire::actingAs($usuario)->test(MiSuscripcion::class)->call('solicitarCancelacion')->assertForbidden();
    Livewire::actingAs($admin)->test(MiSuscripcion::class)->call('solicitarCancelacion')->assertHasErrors('solicitud');
    expect(SolicitudCancelacionSuscripcion::query()->count())->toBe(0);
});

it('permite a superadministración atender la solicitud sin cancelar la suscripción', function (): void {
    $tenant = $this->serviceTenant('Atencion');
    $admin = $this->serviceRoleUser($tenant, 'admin');
    $suscripcion = $this->serviceSubscription($tenant);
    Livewire::actingAs($admin)->test(MiSuscripcion::class)->call('solicitarCancelacion')->assertHasNoErrors();
    $solicitud = SolicitudCancelacionSuscripcion::query()->firstOrFail();
    Livewire::actingAs($admin)->test(Suscripciones::class)->call('atenderSolicitud', $solicitud->id)->assertForbidden();
    $superadmin = User::factory()->create(['tenant_id' => null]);
    $rol = Rol::query()->create(['tenant_id' => null, 'nombre' => 'Superadministrador', 'slug' => 'superadmin', 'es_sistema' => true]);
    DB::table('usuario_rol')->insert(['usuario_id' => $superadmin->id, 'rol_id' => $rol->id, 'tenant_id' => null]);
    Livewire::actingAs($superadmin)->test(Suscripciones::class)->assertSee($tenant->nombre)->call('atenderSolicitud', $solicitud->id)->assertHasNoErrors();
    expect($solicitud->fresh()->estado)->toBe('atendida')->and($suscripcion->fresh()->estado)->toBe('activa');
    Livewire::actingAs($admin)->test(MiSuscripcion::class)->call('solicitarCancelacion')->assertHasNoErrors();
    expect(SolicitudCancelacionSuscripcion::query()->count())->toBe(2)
        ->and($solicitud->fresh()->estado)->toBe('atendida');
});
