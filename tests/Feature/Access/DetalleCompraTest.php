<?php

use App\Livewire\Compras\Index;
use App\Models\Compra;
use App\Services\EstablecimientoService;
use Livewire\Livewire;

beforeEach(function (): void {
    (require database_path('migrations/tenant/2026_12_08_000001_add_manager_module_permissions.php'))->up();
});

it('muestra el detalle de la compra y limita las consultas a las sucursales asignadas', function (): void {
    $tenant = $this->serviceTenant('Detalle de compra');
    $sucursal = $this->serviceEstablishment($tenant, 'sucursal', 'SUC-A');
    $almacen = $this->serviceWarehouse($tenant, $sucursal, 'ALM-A');
    $otraSucursal = $this->serviceEstablishment($tenant, 'sucursal', 'SUC-B');
    $otroAlmacen = $this->serviceWarehouse($tenant, $otraSucursal, 'ALM-B');
    $gerente = $this->serviceRoleUser($tenant, 'gerente');
    $gerente->forceFill(['puede_ver_compras' => true])->save();
    app(EstablecimientoService::class)->asignarUsuario($tenant->id, $gerente->id, $sucursal->id);
    $compra = Compra::query()->create(['tenant_id' => $tenant->id, 'almacen_id' => $almacen->id, 'usuario_id' => $gerente->id, 'folio' => 'COMPRA-LOCAL', 'fecha_compra' => today(), 'subtotal' => 50]);
    $ajena = Compra::query()->create(['tenant_id' => $tenant->id, 'almacen_id' => $otroAlmacen->id, 'usuario_id' => $gerente->id, 'folio' => 'COMPRA-AJENA', 'fecha_compra' => today(), 'subtotal' => 99]);

    Livewire::actingAs($gerente)->test(Index::class)
        ->assertSee('COMPRA-LOCAL')->assertDontSee('COMPRA-AJENA')
        ->call('verDetalle', $compra->id)->assertOk()->assertSee('Detalles de la compra')
        ->assertSee($gerente->name)->assertSee('Realizó la compra')->assertDontSee('Autorización')
        ->call('verDetalle', $ajena->id)->assertNotFound();
});
