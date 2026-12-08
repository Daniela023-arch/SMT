<?php

use App\Livewire\Tenant\Reportes;
use App\Models\Compra;
use App\Models\DetalleVenta;
use App\Models\Venta;
use App\Services\InventarioService;
use Livewire\Livewire;

beforeEach(function (): void { (require database_path('migrations/tenant/2026_12_07_000001_create_caja_turnos_and_requests.php'))->up(); });

it('compara los reportes operativos con registros del tenant y excluye a otro negocio', function (): void {
    $tenant = $this->serviceTenant('Ferreteria');
    $admin = $this->serviceRoleUser($tenant, 'admin');
    $branch = $this->serviceEstablishment($tenant);
    $warehouse = $this->serviceWarehouse($tenant, $branch);
    $location = $this->serviceLocation($tenant);
    $location->update(['almacen_id' => $warehouse->id]);
    $product = $this->serviceProduct($tenant, ['costo_unitario' => 10]);

    app(InventarioService::class)->registrarEntradaEnAlmacen(
        $tenant->id,
        $product->id,
        $warehouse->id,
        3,
        usuarioId: $admin->id,
    );

    $sale = Venta::query()->create([
        'tenant_id' => $tenant->id,
        'establecimiento_id' => $branch->id,
        'almacen_id' => $warehouse->id,
        'usuario_id' => $admin->id,
        'folio' => 'V-LOCAL-REPORT',
        'estado' => 'confirmada',
        'subtotal' => 30,
        'total' => 30,
    ]);
    DetalleVenta::query()->create([
        'tenant_id' => $tenant->id,
        'venta_id' => $sale->id,
        'producto_id' => $product->id,
        'cantidad' => 2,
        'precio_unitario' => 15,
        'costo_unitario' => 10,
        'total' => 30,
    ]);
    Compra::query()->create([
        'tenant_id' => $tenant->id,
        'almacen_id' => $warehouse->id,
        'usuario_id' => $admin->id,
        'folio' => 'C-LOCAL-REPORT',
        'fecha_compra' => today(),
        'subtotal' => 12,
    ]);

    $otherTenant = $this->serviceTenant('Otro negocio');
    $otherBranch = $this->serviceEstablishment($otherTenant);
    $otherWarehouse = $this->serviceWarehouse($otherTenant, $otherBranch);
    Venta::query()->create([
        'tenant_id' => $otherTenant->id,
        'establecimiento_id' => $otherBranch->id,
        'almacen_id' => $otherWarehouse->id,
        'folio' => 'V-AJENA-REPORT',
        'estado' => 'confirmada',
        'subtotal' => 999,
        'total' => 999,
    ]);

    Livewire::actingAs($admin)->test(Reportes::class)
        ->assertSee('Ventas confirmadas')
        ->assertSee('V-LOCAL-REPORT')
        ->assertDontSee('V-AJENA-REPORT')
        ->assertSee('$30.00 MXN')
        ->assertSee('$10.00 MXN')
        ->assertSee('$12.00 MXN')
        ->assertSee('$30.00 MXN');

    Livewire::actingAs($admin)->test(Reportes::class)
        ->set('productoFiltro', (string) $product->id)
        ->set('vendedorFiltro', (string) $admin->id)
        ->set('tipoMovimientoFiltro', 'entradas')
        ->call('aplicarFiltros')
        ->assertHasNoErrors()
        ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->isNotEmpty() && $movimientos->every(fn ($m) => str_starts_with($m->tipo, 'entrada')))
        ->assertSee('V-LOCAL-REPORT');

    Livewire::actingAs($admin)->test(Reportes::class)
        ->set('tipoMovimientoFiltro', 'salidas')
        ->call('aplicarFiltros')
        ->assertHasNoErrors()
        ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->isEmpty());

});
