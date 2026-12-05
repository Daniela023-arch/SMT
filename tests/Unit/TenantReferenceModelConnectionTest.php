<?php

use App\Models\TenantPermiso;

uses(Tests\TestCase::class);

it('uses the tenant connection for the local permission reference copy', function (): void {
    expect((new TenantPermiso)->getConnectionName())->toBe('tenant');
});
