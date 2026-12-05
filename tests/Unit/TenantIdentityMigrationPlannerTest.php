<?php

use App\Services\TenantIdentityMigrationPlanner;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

uses(Tests\TestCase::class);

it('counts identity ownership and assignment mismatches without returning personal data', function (): void {
    $connectionName = 'tenant_identity_planner_test';
    config(['database.connections.'.$connectionName => array_merge(config('database.connections.sqlite'), ['database' => ':memory:'])]);
    DB::purge($connectionName);
    $schema = Schema::connection($connectionName);
    foreach (['usuario_rol', 'roles', 'users'] as $table) {
        $schema->dropIfExists($table);
    }

    $schema->create('users', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('tenant_id')->nullable();
        $table->string('email')->nullable();
    });
    $schema->create('roles', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('tenant_id')->nullable();
    });
    $schema->create('usuario_rol', function (Blueprint $table): void {
        $table->unsignedBigInteger('usuario_id');
        $table->unsignedBigInteger('rol_id');
        $table->unsignedBigInteger('tenant_id')->nullable();
    });

    try {
        $connection = DB::connection($connectionName);
        $connection->table('users')->insert([
            ['id' => 1, 'tenant_id' => 7, 'email' => 'compartido@example.test'],
            ['id' => 2, 'tenant_id' => null, 'email' => 'global@example.test'],
            ['id' => 3, 'tenant_id' => 8, 'email' => 'compartido@example.test'],
        ]);
        $connection->table('roles')->insert([
            ['id' => 10, 'tenant_id' => 7],
            ['id' => 11, 'tenant_id' => null],
        ]);
        $connection->table('usuario_rol')->insert([
            ['usuario_id' => 2, 'rol_id' => 10, 'tenant_id' => 7],
            ['usuario_id' => 1, 'rol_id' => 11, 'tenant_id' => 7],
            ['usuario_id' => 1, 'rol_id' => 10, 'tenant_id' => null],
        ]);

        $report = app(TenantIdentityMigrationPlanner::class)->inspect($connection, 7);

        expect($report['tenant_users'])->toBe(1)
            ->and($report['global_users'])->toBe(1)
            ->and($report['tenant_roles'])->toBe(1)
            ->and($report['global_roles'])->toBe(1)
            ->and($report['tenant_role_assignments'])->toBe(2)
            ->and($report['assignments_to_other_tenant_users'])->toBe(1)
            ->and($report['assignments_to_other_tenant_roles'])->toBe(1)
            ->and($report['tenant_users_with_global_assignments'])->toBe(1)
            ->and($report['emails_shared_between_tenants'])->toBe(1)
            ->and($report)->not->toHaveKey('email');
    } finally {
        foreach (['usuario_rol', 'roles', 'users'] as $table) {
            $schema->dropIfExists($table);
        }
        DB::purge($connectionName);
        config(['database.connections.'.$connectionName => null]);
    }
});
