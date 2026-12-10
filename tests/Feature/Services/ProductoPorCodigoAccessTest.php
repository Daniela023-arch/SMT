<?php

use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsureSubscriptionActive;
use App\Http\Middleware\EnsureTenantOnboardingComplete;
use App\Models\User;
use App\Services\EstablecimientoService;
use App\Services\InventarioService;
use Illuminate\Support\Facades\DB;

beforeEach(function (): void {
    $this->withoutMiddleware([
        EnsureModuleEnabled::class,
        EnsureSubscriptionActive::class,
        EnsureTenantOnboardingComplete::class,
    ]);
});

it('devuelve el producto solo al usuario asignado al almacén de su tenant', function () {
    $tenant = $this->serviceTenant();
    $branch = $this->serviceEstablishment($tenant);
    $warehouse = $this->serviceWarehouse($tenant, $branch);
    $user = $this->serviceRoleUser($tenant, 'almacen');
    $user->forceFill(['puede_ver_almacen' => true])->save();
    app(EstablecimientoService::class)->asignarUsuario($tenant->id, $user->id, $branch->id);
    DB::table('usuario_almacen')->insert([
        'tenant_id' => $tenant->id,
        'usuario_id' => $user->id,
        'almacen_id' => $warehouse->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $product = $this->serviceProduct($tenant, ['sku' => 'ACCESO-OK']);
    DB::table('producto_almacen')->insert([
        'tenant_id' => $tenant->id,
        'producto_id' => $product->id,
        'almacen_id' => $warehouse->id,
        'activo' => true,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    app(InventarioService::class)->registrarEntradaEnAlmacen($tenant->id, $product->id, $warehouse->id, 7);

    $this->actingAs($user)
        ->getJson(route('api.inventario.producto', [
            'establecimiento' => $branch->id,
            'almacen' => $warehouse->id,
            'codigo' => $product->sku,
        ]))
        ->assertOk()
        ->assertJsonPath('data.sku', 'ACCESO-OK')
        ->assertJsonPath('data.existencia', 7);
});

it('oculta almacenes no asignados y recursos de otro tenant en el endpoint', function () {
    $tenant = $this->serviceTenant();
    $otherTenant = $this->serviceTenant('Farmacia');
    $branch = $this->serviceEstablishment($tenant);
    $assignedWarehouse = $this->serviceWarehouse($tenant, $branch);
    $unassignedWarehouse = app(EstablecimientoService::class)->crearAlmacen(
        $tenant->id,
        $branch->id,
        'NO-ASIGNADO-'.uniqid(),
        'Almacén sin asignar',
    );
    $otherBranch = $this->serviceEstablishment($otherTenant);
    $otherWarehouse = $this->serviceWarehouse($otherTenant, $otherBranch);
    $user = $this->serviceRoleUser($tenant, 'almacen');
    app(EstablecimientoService::class)->asignarUsuario($tenant->id, $user->id, $branch->id);
    DB::table('usuario_almacen')->insert([
        'tenant_id' => $tenant->id,
        'usuario_id' => $user->id,
        'almacen_id' => $assignedWarehouse->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);
    $product = $this->serviceProduct($tenant, ['sku' => 'ACCESO-PRIVADO']);

    $this->actingAs($user)
        ->getJson(route('api.inventario.producto', [
            'establecimiento' => $branch->id,
            'almacen' => $unassignedWarehouse->id,
            'codigo' => $product->sku,
        ]))
        ->assertNotFound();

    $this->getJson(route('api.inventario.producto', [
        'establecimiento' => $otherBranch->id,
        'almacen' => $otherWarehouse->id,
        'codigo' => $product->sku,
    ]))->assertNotFound();
});

it('respeta el permiso de almacén del gerente', function () {
    $tenant = $this->serviceTenant();
    $branch = $this->serviceEstablishment($tenant);
    $warehouse = $this->serviceWarehouse($tenant, $branch);
    $manager = $this->serviceRoleUser($tenant, 'gerente');
    $manager->forceFill(['puede_ver_almacen' => false])->save();
    app(EstablecimientoService::class)->asignarUsuario($tenant->id, $manager->id, $branch->id);
    $product = $this->serviceProduct($tenant, ['sku' => 'GERENTE-SIN-INVENTARIO']);

    $this->actingAs($manager)
        ->getJson(route('api.inventario.producto', [
            'establecimiento' => $branch->id,
            'almacen' => $warehouse->id,
            'codigo' => $product->sku,
        ]))
        ->assertNotFound();
});
