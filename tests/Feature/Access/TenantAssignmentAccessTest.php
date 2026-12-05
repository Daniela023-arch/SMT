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

