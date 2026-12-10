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

    // Movimiento anterior al requisito de cantidades enteras: debe conservarse visible como fracción.
    \Illuminate\Support\Facades\DB::table('stock_movimientos')->insert([
        'tenant_id' => $tenant->id, 'producto_id' => $product->id,
        'almacen_destino_id' => $warehouse->id, 'tipo' => 'entrada',
        'cantidad' => 0.5, 'created_at' => now(), 'updated_at' => now(),
    ]);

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
        ->call('aplicarFiltros')
        ->assertHasNoErrors()
        ->assertViewHas('ventas', fn ($ventas) => $ventas->pluck('folio')->contains('V-LOCAL-REPORT') && ! $ventas->pluck('folio')->contains('V-AJENA-REPORT'))
        ->assertViewHas('compras', fn ($compras) => $compras->pluck('folio')->contains('C-LOCAL-REPORT'))
        ->assertViewHas('totalVentas', 30.0)
        ->assertViewHas('utilidadBruta', 10.0)
        ->assertViewHas('gastoCompras', 12.0)
        ->assertSee('>0.5</td>', false)
        ->assertSee('>3</td>', false);

    Livewire::actingAs($admin)->test(Reportes::class)
        ->set('productoFiltro', (string) $product->id)
        ->set('vendedorFiltro', (string) $admin->id)
        ->set('tipoMovimientoFiltro', 'entradas')
        ->call('aplicarFiltros')
        ->assertHasNoErrors()
        ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->isNotEmpty() && $movimientos->every(fn ($m) => str_starts_with($m->tipo, 'entrada')))
        ->assertDontSee('V-LOCAL-REPORT');

    Livewire::actingAs($admin)->test(Reportes::class)
        ->set('tipoMovimientoFiltro', 'salidas')
        ->call('aplicarFiltros')
        ->assertHasNoErrors()
        ->assertViewHas('movimientos', fn ($movimientos) => $movimientos->isEmpty());

});
