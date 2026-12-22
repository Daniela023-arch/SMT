<?php

use App\Livewire\Superadministrador\Suscripciones;
use App\Models\PagoSuscripcion;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

beforeEach(function (): void {
    (require database_path('migrations/central/2026_12_22_000001_create_solicitudes_cancelacion_suscripcion.php'))->up();
});

it('muestra estados comprensibles, filtra y suma solo pagos confirmados en pesos', function (): void {
    $suscripcion = $this->serviceSubscription($this->serviceTenant('Configuracion'), null, ['estado' => 'personalizacion_pendiente']);
    $this->serviceSubscription($this->serviceTenant('Activo'));
    PagoSuscripcion::query()->create(['suscripcion_id' => $suscripcion->id, 'monto' => 50, 'moneda' => 'MXN', 'estado' => 'pagado']);
    PagoSuscripcion::query()->create(['suscripcion_id' => $suscripcion->id, 'monto' => 100, 'moneda' => 'USD', 'estado' => 'pagado']);
    PagoSuscripcion::query()->create(['suscripcion_id' => $suscripcion->id, 'monto' => 20, 'moneda' => 'MXN', 'estado' => 'pendiente']);
    $usuario = User::factory()->create(['tenant_id' => null]);
    $rol = Rol::query()->create(['tenant_id' => null, 'nombre' => 'Superadministrador', 'slug' => 'superadmin', 'es_sistema' => true]);
    DB::table('usuario_rol')->insert(['usuario_id' => $usuario->id, 'rol_id' => $rol->id, 'tenant_id' => null]);
    Livewire::actingAs($usuario)->test(Suscripciones::class)
        ->assertSee('Configuración pendiente')->assertSee('$50.00')
        ->set('estadoFiltro', 'personalizacion_pendiente')->assertSee('Tenant Configuracion')->assertDontSee('Tenant Activo')
        ->call('seleccionar', $suscripcion->id)->assertSee('Configuración pendiente (estado actual)');
});
