<?php

use App\Models\Tenant;
use App\Services\TenantDatabaseService;

uses(Tests\TestCase::class);

it('builds stable postgres-safe identifiers from a tenant id and slug', function (): void {
    $service = new TenantDatabaseService;

    expect($service->databaseNameFor(27, 'Ferretería San Simón / Norte'))
        ->toBe('tenant_ferreteria_san_simon_norte_27')
        ->and($service->roleNameFor(27))->toBe('tn_app_27');
});

it('does not allow an unprovisioned tenant to open a tenant connection', function (): void {
    $tenant = new Tenant;
    $tenant->forceFill(['provisioning_status' => 'legacy_shared']);

    expect(fn () => app(TenantDatabaseService::class)->withTenantConnection($tenant, fn () => null))
        ->toThrow(RuntimeException::class, 'La base de datos del tenant no está aprovisionada.');
});

it('restores the previous tenant connection credentials after tenant work completes', function (): void {
    config([
        'database.connections.tenant.driver' => 'sqlite',
        'database.connections.tenant.database' => ':memory:',
        'database.connections.tenant.username' => 'shared_previous_user',
        'database.connections.tenant.password' => 'shared_previous_secret',
    ]);

    $tenant = new Tenant;
    $tenant->forceFill([
        'id' => 991,
        'provisioning_status' => 'ready',
        'database_name' => ':memory:',
        'database_username' => 'tenant_991',
        'database_password' => 'tenant_only_secret',
    ]);
    $tenant->exists = true;

    $tenantContext = app(TenantDatabaseService::class)->withTenantConnection(
        $tenant,
        function (): array {
            return [
                (string) config('database.connections.tenant.username'),
                config('database.default'),
                (new \App\Models\Producto)->getConnectionName(),
                (new Tenant)->getConnectionName(),
            ];
        },
    );

    expect($tenantContext)->toBe(['tenant_991', 'tenant', 'tenant', 'sqlite'])
        ->and(config('database.default'))->toBe('sqlite')
        ->and(config('database.connections.tenant.username'))->toBe('shared_previous_user')
        ->and(config('database.connections.tenant.password'))->toBe('shared_previous_secret');
});

it('restores the previous tenant connection credentials when tenant work throws', function (): void {
    config([
        'database.connections.tenant.driver' => 'sqlite',
        'database.connections.tenant.database' => ':memory:',
        'database.connections.tenant.username' => 'previous_user',
        'database.connections.tenant.password' => 'previous_secret',
    ]);

    $tenant = new Tenant;
    $tenant->forceFill([
        'id' => 992,
        'provisioning_status' => 'ready',
        'database_name' => ':memory:',
        'database_username' => 'tenant_992',
        'database_password' => 'tenant_secret',
    ]);
    $tenant->exists = true;

    expect(fn () => app(TenantDatabaseService::class)->withTenantConnection(
        $tenant,
        fn () => throw new RuntimeException('failure for test'),
    ))->toThrow(RuntimeException::class, 'failure for test')
        ->and(config('database.default'))->toBe('sqlite')
        ->and(config('database.connections.tenant.username'))->toBe('previous_user')
        ->and(config('database.connections.tenant.password'))->toBe('previous_secret');
});

it('requires a separate privileged credential before attempting database provisioning', function (): void {
    config([
        'database.connections.tenant_provisioner.username' => '',
        'database.connections.tenant_provisioner.password' => '',
    ]);
    $tenant = new Tenant;
    $tenant->forceFill(['id' => 88, 'slug' => 'ferreteria-prueba']);
    $tenant->exists = true;

    expect(fn () => app(TenantDatabaseService::class)->provisionDatabase($tenant))
        ->toThrow(RuntimeException::class, 'Falta configurar la credencial independiente');
});
