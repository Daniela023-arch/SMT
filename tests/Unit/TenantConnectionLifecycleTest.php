<?php

use App\Http\Middleware\ResetTenantConnectionState;
use Illuminate\Http\Request;

uses(Tests\TestCase::class);

beforeEach(function (): void {
    config([
        'database.connections.tenant.driver' => 'sqlite',
        'database.connections.tenant.database' => ':memory:',
        'database.connections.tenant.username' => 'stale_tenant_user',
        'database.connections.tenant.password' => 'stale_tenant_password',
    ]);
});

it('clears dynamic tenant credentials before and after an http request', function (): void {
    $response = app(ResetTenantConnectionState::class)->handle(
        Request::create('/'),
        function () {
            expect(config('database.connections.tenant.database'))->toBe('')
                ->and(config('database.connections.tenant.username'))->toBe('')
                ->and(config('database.connections.tenant.password'))->toBe('');

            config([
                'database.connections.tenant.database' => 'tenant_during_request',
                'database.connections.tenant.username' => 'tenant_user_during_request',
                'database.connections.tenant.password' => 'tenant_secret_during_request',
            ]);

            return response('ok');
        },
    );

    expect($response->getContent())->toBe('ok')
        ->and(config('database.connections.tenant.database'))->toBe('')
        ->and(config('database.connections.tenant.username'))->toBe('')
        ->and(config('database.connections.tenant.password'))->toBe('');
});

it('clears dynamic tenant credentials after a request throws', function (): void {
    expect(fn () => app(ResetTenantConnectionState::class)->handle(
        Request::create('/'),
        function () {
            config(['database.connections.tenant.username' => 'tenant_user_during_failure']);
            throw new RuntimeException('request failure');
        },
    ))->toThrow(RuntimeException::class, 'request failure')
        ->and(config('database.connections.tenant.database'))->toBe('')
        ->and(config('database.connections.tenant.username'))->toBe('')
        ->and(config('database.connections.tenant.password'))->toBe('');
});
