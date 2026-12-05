<?php

use App\Models\Tenant;
use App\Services\TenantDatabaseProvisioningService;
use App\Services\TenantDatabaseService;
use App\Services\TenantIdentityProvisioningService;
use App\Services\TenantMigrationService;

uses(Tests\TestCase::class);

it('does not begin provisioning an unsaved tenant', function (): void {
    $tenant = Mockery::mock(Tenant::class)->makePartial();

    expect(fn () => app(TenantDatabaseProvisioningService::class)->prepareSchema($tenant))
        ->toThrow(RuntimeException::class, 'Guarda primero el tenant en la base central.');
});

it('provisions the schema and local administrator without activating the business', function (): void {
    $tenant = Mockery::mock(Tenant::class)->makePartial();
    $tenant->forceFill(['id' => 734, 'estado' => 'configuracion_pendiente', 'provisioning_status' => 'legacy_shared']);
    $tenant->exists = true;

    $databases = Mockery::mock(TenantDatabaseService::class);
    $databases->shouldReceive('provisionDatabase')->once()->with($tenant)->andReturnUsing(function (Tenant $tenant): void {
        $tenant->provisioning_status = 'database_created';
    });
    $migrations = Mockery::mock(TenantMigrationService::class);
    $migrations->shouldReceive('migrateInitial')->once()->with($tenant)->andReturn('baseline done');
    $identities = Mockery::mock(TenantIdentityProvisioningService::class);
    $identities->shouldReceive('provision')->once()->with($tenant)->andReturnTrue();
    $tenant->shouldReceive('save')->once()->andReturnTrue();
    $service = new TenantDatabaseProvisioningService($databases, $migrations, $identities);

    $prepared = $service->prepareSchema($tenant);

    expect($prepared->provisioning_status)->toBe('ready')
        ->and($prepared->estado)->toBe('configuracion_pendiente');
});

it('does not mark provisioning ready until a tenant administrator exists', function (): void {
    $tenant = Mockery::mock(Tenant::class)->makePartial();
    $tenant->forceFill(['id' => 735, 'estado' => 'pendiente', 'provisioning_status' => 'database_created']);
    $tenant->exists = true;

    $databases = Mockery::mock(TenantDatabaseService::class);
    $databases->shouldReceive('provisionDatabase')->once()->with($tenant);
    $migrations = Mockery::mock(TenantMigrationService::class);
    $migrations->shouldReceive('migrateInitial')->once()->with($tenant)->andReturn('baseline done');
    $identities = Mockery::mock(TenantIdentityProvisioningService::class);
    $identities->shouldReceive('provision')->once()->with($tenant)->andReturnFalse();
    $tenant->shouldReceive('save')->once()->andReturnTrue();

    $prepared = (new TenantDatabaseProvisioningService($databases, $migrations, $identities))->prepareSchema($tenant);

    expect($prepared->provisioning_status)->toBe('database_created')
        ->and($prepared->provisioning_error)->toContain('falta crear y asignar el administrador')
        ->and($prepared->estado)->toBe('pendiente');
});
