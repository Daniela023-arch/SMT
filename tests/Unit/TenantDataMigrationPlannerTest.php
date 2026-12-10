<?php

use App\Services\TenantDataMigrationPlanner;

uses(Tests\TestCase::class);

it('classifies central, mixed, operational, and unresolved legacy tables', function (): void {
    $planner = new TenantDataMigrationPlanner;

    expect($planner->classifyTable('suscripciones_tenant', true))->toBe('central')
        ->and($planner->classifyTable('tenant_user_directory', true))->toBe('central')
        ->and($planner->classifyTable('users', true))->toBe('mixed')
        ->and($planner->classifyTable('existencias', true))->toBe('tenant')
        ->and($planner->classifyTable('rol_permiso', false))->toBe('tenant_child')
        ->and($planner->classifyTable('compra_detalles', false))->toBe('review');
});

it('rejects an invalid tenant id before querying the database', function (): void {
    expect(fn () => app(TenantDataMigrationPlanner::class)->inspect(0))
        ->toThrow(RuntimeException::class, 'Indica un ID de tenant válido.');
});

it('orders copy candidates by phase and blocks mixed or unmapped tables', function (): void {
    $planner = new TenantDataMigrationPlanner;

    $plan = $planner->buildCopyPlan([
        ['table' => 'ventas', 'category' => 'tenant', 'rows' => 8],
        ['table' => 'users', 'category' => 'mixed', 'rows' => 2, 'global_rows' => 1],
        ['table' => 'categorias', 'category' => 'tenant', 'rows' => 4],
        ['table' => 'configuracion_inventario', 'category' => 'review', 'rows' => null],
    ]);

    expect($plan['ready'])->toBeFalse()
        ->and($plan['phases']['Catálogo'][0]['table'])->toBe('categorias')
        ->and($plan['phases']['Operación y documentos'][0]['table'])->toBe('ventas')
        ->and($plan['blockers'])->not->toContain('users: tabla mixta; definir qué filas van a cada base y cómo preservar sus referencias.')
        ->and($plan['blockers'])->toContain('configuracion_inventario: tabla sin clasificación segura o regla explícita de pertenencia.');
});

it('allows tenant-scoped user and role rows while blocking unclassified global idempotency rows', function (): void {
    $plan = app(TenantDataMigrationPlanner::class)->buildCopyPlan([
        ['table' => 'users', 'category' => 'mixed', 'rows' => 4, 'global_rows' => 2],
        ['table' => 'roles', 'category' => 'mixed', 'rows' => 4, 'global_rows' => 1],
        ['table' => 'idempotencias', 'category' => 'mixed', 'rows' => 0, 'global_rows' => 1],
    ]);

    expect($plan['blockers'])->toContain('idempotencias: tabla mixta; definir qué filas van a cada base y cómo preservar sus referencias.')
        ->and($plan['blockers'])->not->toContain('users: tabla mixta; definir qué filas van a cada base y cómo preservar sus referencias.')
        ->and($plan['blockers'])->not->toContain('roles: tabla mixta; definir qué filas van a cada base y cómo preservar sus referencias.');
});

it('blocks child tables without an explicit copy rule and cross-tenant foreign keys', function (): void {
    $plan = app(TenantDataMigrationPlanner::class)->buildCopyPlan(
        [['table' => 'detalles_historicos', 'category' => 'review', 'rows' => null]],
        [['table' => 'detalles_historicos', 'parent' => 'ventas', 'foreign_key' => 'venta_id', 'rows' => 3]],
        [['table' => 'existencias', 'parent' => 'productos', 'foreign_key' => 'producto_id', 'rows' => 1]],
    );

    expect($plan['ready'])->toBeFalse()
        ->and($plan['blockers'])->toContain('detalles_historicos: detalle sin tenant_id; agregar una regla de copia por ventas.venta_id.')
        ->and($plan['blockers'])->toContain('existencias: hay 1 relaciones cuyo padre es global o pertenece a otro tenant.');
});
