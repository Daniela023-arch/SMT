<?php

use App\Http\Middleware\EnsureTenant;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantConnectionContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('uses the tenant database and restores the shared connection after the request', function (): void {
    config([
        'database.connections.tenant.driver' => 'sqlite',
        'database.connections.tenant.database' => '',
        'database.connections.tenant.username' => '',
        'database.connections.tenant.password' => '',
    ]);

    $tenant = Tenant::query()->create([
        'nombre' => 'Tenant aislado',
        'slug' => 'tenant-aislado-request',
        'email' => 'aislado@example.test',
        'estado' => 'activo',
    ]);
    $tenant->forceFill([
        'database_name' => ':memory:',
        'database_username' => 'tenant_app',
        'database_password' => 'tenant_password',
        'provisioning_status' => 'ready',
    ])->save();
    $user = User::query()->forceCreate([
        'name' => 'Admin local',
        'email' => 'admin-aislado@example.test',
        'password' => 'Cambiar-123!',
        'tenant_id' => $tenant->getKey(),
        'activo' => true,
    ]);

    $request = Request::create('/dashboard');
    $request->setUserResolver(fn () => $user);
    $response = app(EnsureTenant::class)->handle($request, function () use ($tenant) {
        expect(config('database.default'))->toBe('tenant')
            ->and(app(TenantConnectionContext::class)->tenantId())->toBe($tenant->getKey());

        Schema::create('tenant_probe', fn ($table) => $table->id());
        DB::table('tenant_probe')->insert([]);

        return response('tenant connection ok');
    });

    expect($response->getContent())->toBe('tenant connection ok')
        ->and(config('database.default'))->toBe('sqlite')
        ->and(app(TenantConnectionContext::class)->active())->toBeFalse()
        ->and(config('database.connections.tenant.username'))->toBe('');
});

it('keeps legacy tenants on the shared database during the migration period', function (): void {
    $tenant = Tenant::query()->create([
        'nombre' => 'Tenant heredado',
        'slug' => 'tenant-heredado-request',
        'email' => 'heredado@example.test',
        'estado' => 'activo',
    ]);
    $user = User::query()->forceCreate([
        'name' => 'Admin heredado',
        'email' => 'admin-heredado@example.test',
        'password' => 'Cambiar-456!',
        'tenant_id' => $tenant->getKey(),
        'activo' => true,
    ]);

    $request = Request::create('/dashboard');
    $request->setUserResolver(fn () => $user);
    $response = app(EnsureTenant::class)->handle($request, function () {
        expect(config('database.default'))->toBe('sqlite')
            ->and(app(TenantConnectionContext::class)->active())->toBeFalse();

        return response('legacy shared connection');
    });

    expect($response->getContent())->toBe('legacy shared connection');
});
