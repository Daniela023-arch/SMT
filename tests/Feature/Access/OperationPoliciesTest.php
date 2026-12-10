<?php

use App\Models\Compra;
use App\Models\Transferencia;
use App\Models\Venta;
use App\Services\EstablecimientoService;
use App\Services\TransferenciaService;
use App\Livewire\Compras\Index as ComprasIndex;
use App\Livewire\Transferencias\Index as TransferenciasIndex;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

beforeEach(function (): void { (require database_path('migrations/tenant/2026_12_08_000001_add_manager_module_permissions.php'))->up(); });

it('aplica permisos de tenant y almacén en compras y traspasos', function (): void {
    $tenant = $this->serviceTenant('Ferreteria');
    $otherTenant = $this->serviceTenant('Farmacia');
    $branch = $this->serviceEstablishment($tenant);
    $warehouse = $this->serviceWarehouse($tenant, $branch);
    $secondWarehouse = app(EstablecimientoService::class)->crearAlmacen(
        $tenant->id,
        $branch->id,
        'OTRO-'.uniqid(),
        'Segundo almacén',
    );
    $otherBranch = $this->serviceEstablishment($otherTenant);
    $foreignWarehouse = $this->serviceWarehouse($otherTenant, $otherBranch);
    $manager = $this->serviceRoleUser($tenant, 'gerente');
    $manager->forceFill(['puede_ver_almacen' => true, 'puede_ver_compras' => true, 'puede_ver_punto_venta' => true])->save();
    app(EstablecimientoService::class)->asignarUsuario($tenant->id, $manager->id, $branch->id);
    $seller = $this->serviceRoleUser($tenant, 'ventas');
    $seller->forceFill(['puede_ver_punto_venta' => true])->save();
    app(EstablecimientoService::class)->asignarUsuario($tenant->id, $seller->id, $branch->id);
    DB::table('usuario_almacen')->insert([
        'tenant_id' => $tenant->id,
        'usuario_id' => $seller->id,
        'almacen_id' => $warehouse->id,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $transfer = Transferencia::query()->make([
        'tenant_id' => $tenant->id,
        'establecimiento_origen_id' => $branch->id,
        'establecimiento_destino_id' => $otherBranch->id,
        'almacen_origen_id' => $warehouse->id,
        'almacen_destino_id' => $foreignWarehouse->id,
    ]);
    $foreignTransfer = Transferencia::query()->make([
        'tenant_id' => $otherTenant->id,
        'establecimiento_origen_id' => $otherBranch->id,
        'establecimiento_destino_id' => $otherBranch->id,
        'almacen_origen_id' => $foreignWarehouse->id,
        'almacen_destino_id' => $foreignWarehouse->id,
    ]);

    expect($manager->can('viewAny', Compra::class))->toBeTrue()
        ->and($manager->can('createInWarehouse', [Compra::class, $warehouse]))->toBeTrue()
        ->and($manager->can('createInWarehouse', [Compra::class, $foreignWarehouse]))->toBeFalse()
        ->and($manager->can('viewAny', Transferencia::class))->toBeTrue()
        ->and($manager->can('dispatch', $transfer))->toBeTrue()
        ->and($manager->can('receive', $transfer))->toBeFalse()
        ->and($manager->can('authorizeTransfer', $transfer))->toBeTrue()
        ->and($seller->can('operateInWarehouse', [Venta::class, $warehouse]))->toBeTrue()
        ->and($seller->can('manageInWarehouse', [Venta::class, $warehouse]))->toBeFalse()
        ->and($manager->can('view', $foreignTransfer))->toBeFalse();

    $this->actingAs($manager);
    Livewire::test(ComprasIndex::class)->assertOk();
    Livewire::test(TransferenciasIndex::class)->assertOk();

    $manager->forceFill(['puede_ver_almacen' => false])->save();
    expect($manager->can('viewAny', Compra::class))->toBeTrue()
        ->and($manager->can('viewAny', Transferencia::class))->toBeFalse()
        ->and($manager->can('operateInWarehouse', [Venta::class, $warehouse]))->toBeTrue()
        ->and($manager->can('createInWarehouse', [Compra::class, $warehouse]))->toBeTrue();
});

it('no deja al gerente saltarse el permiso de almacén llamando directamente al servicio de traspasos', function (): void {
    $tenant = $this->serviceTenant('Ferreteria');
    $branch = $this->serviceEstablishment($tenant);
    $origin = $this->serviceWarehouse($tenant, $branch);
    $destination = app(EstablecimientoService::class)->crearAlmacen(
        $tenant->id,
        $branch->id,
        'DEST-'.uniqid(),
        'Almacén destino',
    );
    $manager = $this->serviceRoleUser($tenant, 'gerente');
    $manager->forceFill(['puede_ver_almacen' => false])->save();
    app(EstablecimientoService::class)->asignarUsuario($tenant->id, $manager->id, $branch->id);
    $product = $this->serviceProduct($tenant);

    expect(fn () => app(TransferenciaService::class)->solicitar(
        $tenant->id,
        $manager->id,
        $origin->id,
        $destination->id,
        [['producto_id' => $product->id, 'cantidad' => 1]],
    ))->toThrow(ValidationException::class);

    expect(DB::table('transferencias')->where('tenant_id', $tenant->id)->exists())->toBeFalse();
});
