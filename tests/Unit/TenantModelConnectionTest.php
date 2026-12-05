<?php

use App\Models\Producto;
use App\Models\Idempotencia;
use App\Models\Rol;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\User;
use App\Services\TenantConnectionContext;

uses(Tests\TestCase::class);

it('keeps operational models on the legacy default unless a tenant scope is explicit', function (): void {
    app()->instance('env', 'local');

    expect((new Producto)->getConnectionName())->toBeNull()
        ->and((new Idempotencia)->getConnectionName())->toBeNull()
        ->and((new Tenant)->getConnectionName())->toBe('central')
        ->and((new Rol)->usuarios()->getRelated())->toBeInstanceOf(User::class);

    app(TenantConnectionContext::class)->runFor(501, function (): void {
        expect((new Producto)->getConnectionName())->toBe('tenant')
            ->and((new Idempotencia)->getConnectionName())->toBe('tenant')
            ->and((new Tenant)->getConnectionName())->toBe('central')
            ->and((new Rol)->usuarios()->getRelated())->toBeInstanceOf(TenantUser::class)
            ->and((new TenantUser)->getConnectionName())->toBe('tenant');

        $explicitCentral = new Producto;
        $explicitCentral->setConnection('central');
        expect($explicitCentral->getConnectionName())->toBe('central');
    });

    expect((new Producto)->getConnectionName())->toBeNull();
});

it('rejects changing tenants inside one scoped operation', function (): void {
    expect(fn () => app(TenantConnectionContext::class)->runFor(
        501,
        fn () => app(TenantConnectionContext::class)->runFor(502, fn () => null),
    ))->toThrow(RuntimeException::class, 'No se permite cambiar de tenant dentro de la misma operación.');
});
