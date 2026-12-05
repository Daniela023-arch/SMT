<?php

use App\Models\Tenant;
use App\Services\TenantMigrationService;
uses(Tests\TestCase::class);

it('refuses to run normal tenant upgrades while a tenant still uses the shared database', function (): void {
    $tenant = new Tenant;
    $tenant->forceFill(['provisioning_status' => 'legacy_shared']);

    expect(fn () => app(TenantMigrationService::class)->migrate($tenant))
        ->toThrow(RuntimeException::class, 'La base de datos del tenant no está aprovisionada.');
});
