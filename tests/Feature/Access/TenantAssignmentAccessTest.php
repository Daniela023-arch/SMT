<?php

use App\Http\Middleware\EnsureModuleCompatibleWithInventory;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureSubscriptionActive;
use App\Livewire\Inventario\Show as InventarioShow;
use App\Livewire\Ventas\Index as VentasIndex;
use App\Models\Existencia;
use App\Services\EstablecimientoService;
use App\Services\InventarioService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void {
    // Estos casos prueban autorización de tenant/sucursal/almacén. Se omiten
    // gates comerciales para aislar el alcance de acceso que estamos verificando.
    $this->withoutMiddleware([
        EnsureModuleCompatibleWithInventory::class,
        EnsureModuleEnabled::class,
        EnsureSubscriptionActive::class,
    ]);
});

function asignarAlmacenDePrueba($tenant, $user, $branch, $warehouse): void
{
    $user->forceFill(['puede_ver_almacen' => true, 'puede_ver_punto_venta' => true])->save();
    app(EstablecimientoService::class)->asignarUsuario($tenant->id, $user->id, $branch->id);
    DB::table('usuario_almacen')->insert([
        'tenant_id' => $tenant->id,
        'usuario_id' => $user->id,
        'almacen_id' => $warehouse->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('permite al encargado entrar solo al almacén asignado y oculta otro almacén de su tenant', function (): void {
    $tenant = $this->serviceTenant('Ferreteria');
    $branch = $this->serviceEstablishment($tenant);
    $assignedWarehouse = $this->serviceWarehouse($tenant, $branch);
    $otherWarehouse = app(EstablecimientoService::class)->crearAlmacen(
        $tenant->id,
        $branch->id,
        'NO-ASIGNADO-'.uniqid(),
        'Almacén no asignado',
    );
    $worker = $this->serviceRoleUser($tenant, 'almacen');
    asignarAlmacenDePrueba($tenant, $worker, $branch, $assignedWarehouse);

    $this->actingAs($worker)
        ->get(route('inventario.show', ['establecimiento' => $branch->id, 'almacen' => $assignedWarehouse->id]))
        ->assertOk();

    $this->get(route('inventario.show', ['establecimiento' => $branch->id, 'almacen' => $otherWarehouse->id]))
        ->assertNotFound();
});

it('acota al gerente a sucursales asignadas y respeta sus permisos de almacén y ventas', function (): void {
    $tenant = $this->serviceTenant('Ferreteria');
    $assignedBranch = $this->serviceEstablishment($tenant);
    $assignedWarehouse = $this->serviceWarehouse($tenant, $assignedBranch);
    $unassignedBranch = $this->serviceEstablishment($tenant);
    $unassignedWarehouse = $this->serviceWarehouse($tenant, $unassignedBranch);
    $manager = $this->serviceRoleUser($tenant, 'gerente');
    $manager->forceFill(['puede_ver_almacen' => true, 'puede_ver_punto_venta' => true])->save();
    app(EstablecimientoService::class)->asignarUsuario($tenant->id, $manager->id, $assignedBranch->id);

    $this->actingAs($manager)
        ->get(route('inventario.show', ['establecimiento' => $assignedBranch->id, 'almacen' => $assignedWarehouse->id]))
        ->assertOk();

    $this->get(route('inventario.show', ['establecimiento' => $unassignedBranch->id, 'almacen' => $unassignedWarehouse->id]))
        ->assertNotFound();

    $manager->forceFill(['puede_ver_almacen' => false, 'puede_ver_punto_venta' => false])->save();
    $this->get(route('inventario.show', ['establecimiento' => $assignedBranch->id, 'almacen' => $assignedWarehouse->id]))
        ->assertNotFound();
    $this->get(route('ventas.index', ['establecimiento' => $assignedBranch->id, 'almacen' => $assignedWarehouse->id]))
        ->assertNotFound();
});

it('no permite que un usuario cruce a otra sucursal/almacén de otro tenant', function (): void {
    $tenant = $this->serviceTenant('Ferreteria');
    $otherTenant = $this->serviceTenant('Farmacia');
    $branch = $this->serviceEstablishment($tenant);
    $warehouse = $this->serviceWarehouse($tenant, $branch);
    $otherBranch = $this->serviceEstablishment($otherTenant);
    $otherWarehouse = $this->serviceWarehouse($otherTenant, $otherBranch);
    $worker = $this->serviceRoleUser($tenant, 'almacen');
    asignarAlmacenDePrueba($tenant, $worker, $branch, $warehouse);
    $seller = $this->serviceRoleUser($tenant, 'ventas');
    asignarAlmacenDePrueba($tenant, $seller, $branch, $warehouse);

    $this->actingAs($worker)
        ->get(route('inventario.show', ['establecimiento' => $otherBranch->id, 'almacen' => $otherWarehouse->id]))
        ->assertNotFound();

    $this->actingAs($seller)
        ->get(route('ventas.index', ['establecimiento' => $otherBranch->id, 'almacen' => $otherWarehouse->id]))
        ->assertNotFound();
});

it('rechaza por Livewire una entrada con producto de otro tenant sin alterar existencias', function (): void {
    $tenant = $this->serviceTenant('Ferreteria');
    $otherTenant = $this->serviceTenant('Farmacia');
    $branch = $this->serviceEstablishment($tenant);
    $warehouse = $this->serviceWarehouse($tenant, $branch);
    $worker = $this->serviceRoleUser($tenant, 'almacen');
    asignarAlmacenDePrueba($tenant, $worker, $branch, $warehouse);
    $foreignProduct = $this->serviceProduct($otherTenant, ['sku' => 'AJENO-'.uniqid()]);

    $this->actingAs($worker);

    Livewire::test(InventarioShow::class, ['establecimiento' => $branch->id, 'almacen' => $warehouse->id])
        ->set('productoId', $foreignProduct->id)
        ->set('cantidad', '2')
        ->call('registrarEntrada')
        ->assertHasErrors();

    expect(Existencia::query()->where('tenant_id', $tenant->id)->where('producto_id', $foreignProduct->id)->exists())->toBeFalse();
});

it('rechaza una venta Livewire que incluya producto de otro tenant y no registra la venta', function (): void {
    (require database_path('migrations/tenant/2026_12_07_000001_create_caja_turnos_and_requests.php'))->up();
    $tenant = $this->serviceTenant('Ferreteria');
    $otherTenant = $this->serviceTenant('Farmacia');
    $branch = $this->serviceEstablishment($tenant);
    $warehouse = $this->serviceWarehouse($tenant, $branch);
    $seller = $this->serviceRoleUser($tenant, 'ventas');
    asignarAlmacenDePrueba($tenant, $seller, $branch, $warehouse);
    $foreignProduct = $this->serviceProduct($otherTenant, ['sku' => 'VENTA-AJENA-'.uniqid()]);

    $this->actingAs($seller);

    Livewire::test(VentasIndex::class, ['establecimiento' => $branch->id, 'almacen' => $warehouse->id])
        ->set('lineas', [[
            'producto_id' => $foreignProduct->id,
            'cantidad' => '1',
            'lote_id' => '',
            'unidad_inventario_id' => '',
        ]])
        ->call('cobrarVenta')
        ->assertHasErrors();

    expect(DB::table('ventas')->where('tenant_id', $tenant->id)->exists())->toBeFalse();
});


it('aplica las opciones de inventario por negocio y conserva las opciones anteriores', function (): void {
    $tenant = $this->serviceTenant('Ferreteria');
    $branch = $this->serviceEstablishment($tenant);
    $warehouse = $this->serviceWarehouse($tenant, $branch);
    $worker = $this->serviceRoleUser($tenant, 'almacen');
    asignarAlmacenDePrueba($tenant, $worker, $branch, $warehouse);
    $modulo = \App\Models\Modulo::query()->firstOrCreate(
        ['clave' => 'inventario_categorias'],
        ['nombre' => 'Categorías de inventario', 'activo' => true],
    );

    $this->actingAs($worker)
        ->get(route('inventario.show', ['establecimiento' => $branch->id, 'almacen' => $warehouse->id]))
        ->assertOk()
        ->assertSee('Todas las categorías');

    \App\Models\ModuloTenant::query()->updateOrCreate(
        ['tenant_id' => $tenant->id, 'modulo_id' => $modulo->id],
        ['habilitado' => false],
    );

    $this->get(route('inventario.show', ['establecimiento' => $branch->id, 'almacen' => $warehouse->id]))
        ->assertOk()
        ->assertDontSee('Todas las categorías');

    \App\Models\ModuloTenant::query()->where('tenant_id', $tenant->id)->where('modulo_id', $modulo->id)
        ->update(['habilitado' => true]);

    $this->get(route('inventario.show', ['establecimiento' => $branch->id, 'almacen' => $warehouse->id]))
        ->assertOk()
        ->assertSee('Todas las categorías');
});

it('aplica las columnas seleccionadas sin modificar otro negocio', function (): void {
    $tenant = $this->serviceTenant('Ferreteria');
    $otherTenant = $this->serviceTenant('Farmacia');
    $branch = $this->serviceEstablishment($tenant);
    $warehouse = $this->serviceWarehouse($tenant, $branch);
    $worker = $this->serviceRoleUser($tenant, 'almacen');
    asignarAlmacenDePrueba($tenant, $worker, $branch, $warehouse);

    foreach (['productos', 'existencias', 'estado', 'ubicaciones'] as $opcion) {
        $modulo = \App\Models\Modulo::query()->firstOrCreate(
            ['clave' => 'inventario_'.$opcion],
            ['nombre' => 'Opción '.$opcion, 'activo' => true],
        );
        \App\Models\ModuloTenant::query()->updateOrCreate(
            ['tenant_id' => $tenant->id, 'modulo_id' => $modulo->id],
            ['habilitado' => false],
        );
    }

    $response = $this->actingAs($worker)
        ->get(route('inventario.show', ['establecimiento' => $branch->id, 'almacen' => $warehouse->id]))
        ->assertOk();
    $response->assertDontSee('<th class="px-4 py-3">Producto</th>', false)
        ->assertDontSee('<th class="px-4 py-3 text-right">Existencia</th>', false)
        ->assertDontSee('<th class="px-4 py-3">Estado</th>', false)
        ->assertDontSee('<th class="px-4 py-3">Ubicación</th>', false);
    $response->assertSee('data-barcode-product-image', false)
        ->assertSee('data-barcode-product-name', false)
        ->assertSee('data-barcode-product-status', false);
    Livewire::actingAs($worker)->test(InventarioShow::class, ['establecimiento' => $branch->id, 'almacen' => $warehouse->id])
        ->set('pestana', 'productos')
        ->assertDontSee('<th class="px-4 py-3">Producto</th>', false)
        ->assertDontSee('<th class="px-4 py-3 text-right">Existencia conservada</th>', false)
        ->assertDontSee('<th class="px-4 py-3">Estado</th>', false)
        ->set('pestana', 'bajas')
        ->assertDontSee('<th class="px-4 py-3">Producto</th>', false)
        ->assertDontSee('<th class="px-4 py-3 text-right">Cantidad</th>', false);
    expect(\App\Models\ModuloTenant::query()->where('tenant_id', $otherTenant->id)->count())->toBe(0);
});
