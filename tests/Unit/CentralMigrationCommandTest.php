<?php

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Database\Schema\Blueprint;

uses(Tests\TestCase::class);

it('runs only additive central migrations on an isolated connection', function (): void {
    config(['database.connections.central' => array_merge(config('database.connections.sqlite'), ['database' => ':memory:'])]);
    DB::purge('central');

    // Las migraciones centrales amplían el esquema existente; no crean el
    // catálogo de planes ni los tenants desde cero.
    $schema = Schema::connection('central');
    $schema->create('tenants', fn (Blueprint $table) => $table->id());
    $schema->create('suscripciones_tenant', fn (Blueprint $table) => $table->id());
    $schema->create('solicitudes_inventario', fn (Blueprint $table) => $table->id());
    $schema->create('planes_suscripcion', function (Blueprint $table): void {
        $table->id();
        $table->string('nombre')->unique();
        $table->decimal('precio', 12, 2);
        $table->string('moneda', 3);
        $table->string('periodicidad');
        $table->unsignedInteger('limite_usuarios')->nullable();
        $table->unsignedInteger('limite_productos')->nullable();
        $table->boolean('activo');
        $table->timestamps();
    });

    $exitCode = Artisan::call('platform:migrate-central');

    expect($exitCode)->toBe(0)
        ->and(Schema::connection('central')->hasTable('tenant_user_directory'))->toBeTrue()
        ->and(Schema::connection('central')->hasTable('plan_cambios_precio'))->toBeTrue()
        ->and(Schema::connection('central')->hasColumn('solicitudes_inventario', 'terminos_version'))->toBeTrue()
        ->and(Schema::connection('central')->hasTable('avisos_renovacion'))->toBeTrue()
        ->and(DB::connection('central')->table('planes_suscripcion')->count())->toBe(9);
});
