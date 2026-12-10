<?php

use App\Livewire\Superadministrador\Modulos;
use App\Models\ConfiguracionTenant;
use App\Models\Modulo;
use App\Models\ModuloTenant;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('refleja la preferencia anterior de ubicaciones y respeta una decisión explícita', function (): void {
    config(['database.connections.central' => config('database.connections.sqlite')]);
    DB::purge('central');
    DB::connection('central')->setPdo(DB::connection('sqlite')->getPdo());

    $tenant = $this->serviceTenant('Ferreteria');
    $tenant->forceFill(['provisioning_status' => 'legacy_shared'])->save();
    $configuracion = ConfiguracionTenant::query()->create([
        'tenant_id' => $tenant->id,
        'preferencias' => ['inventario' => ['usar_ubicaciones' => false]],
    ]);
    $usuario = User::factory()->create(['tenant_id' => null]);
    $opcion = Modulo::on('central')->firstOrCreate(
        ['clave' => 'inventario_ubicaciones'],
        ['nombre' => 'Ubicaciones', 'activo' => true],
    );

    $componente = Livewire::actingAs($usuario)->test(Modulos::class)->set('tenantId', $tenant->id)
        ->assertViewHas('ubicacionesDesconocidas', false)
        ->assertViewHas('autorizados', fn ($ids) => ! in_array($opcion->id, $ids));

    $configuracion->update(['preferencias' => ['inventario' => ['usar_ubicaciones' => true]]]);
    $componente->call('$refresh')->assertViewHas('autorizados', fn ($ids) => in_array($opcion->id, $ids));

    ModuloTenant::on('central')->create(['tenant_id' => $tenant->id, 'modulo_id' => $opcion->id, 'habilitado' => false]);
    $componente->call('$refresh')->assertViewHas('autorizados', fn ($ids) => ! in_array($opcion->id, $ids));
});
