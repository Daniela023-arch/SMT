<?php

use App\Models\Producto;

it('limita la lectura y administración de productos al tenant y rol permitidos', function (): void {
    $tenant = $this->serviceTenant('Ferreteria');
    $otherTenant = $this->serviceTenant('Farmacia');
    $manager = $this->serviceRoleUser($tenant, 'gerente');
    $warehouseWorker = $this->serviceRoleUser($tenant, 'almacen');
    $seller = $this->serviceRoleUser($tenant, 'ventas');
    $ownProduct = $this->serviceProduct($tenant);
    $foreignProduct = $this->serviceProduct($otherTenant);

    expect($manager->can('viewAny', Producto::class))->toBeTrue()
        ->and($manager->can('create', Producto::class))->toBeTrue()
        ->and($manager->can('update', $ownProduct))->toBeTrue()
        ->and($manager->can('update', $foreignProduct))->toBeFalse()
        ->and($warehouseWorker->can('view', $ownProduct))->toBeTrue()
        ->and($warehouseWorker->can('update', $ownProduct))->toBeFalse()
        ->and($seller->can('view', $ownProduct))->toBeFalse();
});
