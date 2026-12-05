<?php

use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Tenant;
use App\Models\User;
use App\Services\TenantDatabaseService;
use App\Services\TenantIdentityProvisioningService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('copies only tenant users and role links idempotently into the isolated database', function (): void {
    $tenant = Tenant::query()->create([
        'nombre' => 'Negocio de prueba',
        'slug' => 'negocio-prueba-identidad',
        'email' => 'contacto@example.test',
        'estado' => 'configuracion_pendiente',
    ]);
    $otherTenant = Tenant::query()->create([
        'nombre' => 'Otro negocio',
        'slug' => 'otro-negocio-identidad',
        'email' => 'otro@example.test',
        'estado' => 'configuracion_pendiente',
    ]);
    $admin = User::query()->forceCreate([
        'name' => 'Admin local',
        'email' => 'admin-local@example.test',
        'password' => 'Cambiar-123!',
        'tenant_id' => $tenant->id,
        'activo' => true,
        'debe_cambiar_password' => true,
    ]);
    $otherUser = User::query()->forceCreate([
        'name' => 'Admin de otro tenant',
        'email' => 'admin-otro@example.test',
        'password' => 'Cambiar-456!',
        'tenant_id' => $otherTenant->id,
        'activo' => true,
    ]);
    $adminRole = Rol::query()->create([
        'tenant_id' => $tenant->id,
        'nombre' => 'Administrador',
        'slug' => 'admin',
    ]);
    $otherRole = Rol::query()->create([
        'tenant_id' => $otherTenant->id,
        'nombre' => 'Administrador',
        'slug' => 'admin',
    ]);
    $permission = Permiso::query()->create(['clave' => 'tenant.prueba', 'descripcion' => 'Prueba']);

    DB::table('usuario_rol')->insert([
        ['usuario_id' => $admin->id, 'rol_id' => $adminRole->id, 'tenant_id' => $tenant->id],
        ['usuario_id' => $otherUser->id, 'rol_id' => $otherRole->id, 'tenant_id' => $otherTenant->id],
    ]);
    DB::table('rol_permiso')->insert([
        ['rol_id' => $adminRole->id, 'permiso_id' => $permission->id],
        ['rol_id' => $otherRole->id, 'permiso_id' => $permission->id],
    ]);
    Schema::create('tenant_user_directory', function (Blueprint $table): void {
        $table->id();
        $table->unsignedBigInteger('tenant_id');
        $table->unsignedBigInteger('tenant_user_id')->unique();
        $table->string('email')->unique();
        $table->boolean('activo')->default(true);
        $table->timestamps();
        $table->unique(['tenant_id', 'tenant_user_id']);
    });

    $connectionName = 'tenant_identity_target_test';
    config(['database.connections.'.$connectionName => array_merge(config('database.connections.sqlite'), ['database' => ':memory:'])]);
    DB::purge($connectionName);
    $targetSchema = Schema::connection($connectionName);
    $targetSchema->create('users', function (Blueprint $table): void {
        $table->id(); $table->string('name'); $table->string('email')->unique(); $table->timestamp('email_verified_at')->nullable();
        $table->string('password'); $table->string('remember_token')->nullable(); $table->timestamps(); $table->unsignedBigInteger('tenant_id');
        $table->boolean('activo')->default(true); $table->boolean('debe_cambiar_password')->default(false);
        $table->boolean('puede_ver_punto_venta')->default(true); $table->boolean('puede_ver_almacen')->default(true);
    });
    $targetSchema->create('roles', function (Blueprint $table): void {
        $table->id(); $table->unsignedBigInteger('tenant_id'); $table->string('nombre'); $table->string('slug');
        $table->boolean('es_sistema')->default(false); $table->timestamps();
    });
    $targetSchema->create('permisos', function (Blueprint $table): void { $table->id(); $table->string('clave'); });
    $targetSchema->create('rol_permiso', function (Blueprint $table): void {
        $table->unsignedBigInteger('rol_id'); $table->unsignedBigInteger('permiso_id'); $table->primary(['rol_id', 'permiso_id']);
    });
    $targetSchema->create('usuario_rol', function (Blueprint $table): void {
        $table->id(); $table->unsignedBigInteger('usuario_id'); $table->unsignedBigInteger('rol_id'); $table->unsignedBigInteger('tenant_id');
        $table->unique(['usuario_id', 'rol_id']);
    });
    DB::connection($connectionName)->table('permisos')->insert(['id' => $permission->id, 'clave' => $permission->clave]);

    try {
        $target = DB::connection($connectionName);
        expect(DB::table('users')->where('tenant_id', $tenant->id)->count())->toBe(1)
            ->and(DB::table('roles')->where('tenant_id', $tenant->id)->value('slug'))->toBe('admin')
            ->and(DB::table('usuario_rol')->where('tenant_id', $tenant->id)->count())->toBe(1);
        $databases = Mockery::mock(TenantDatabaseService::class);
        $databases->shouldReceive('withTenantConnection')->twice()->andReturnUsing(
            fn (Tenant $tenant, callable $callback) => $callback($target),
        );
        $service = new TenantIdentityProvisioningService($databases);

        expect($service->provision($tenant))->toBeTrue()
            ->and($service->provision($tenant))->toBeTrue()
            ->and($target->table('users')->count())->toBe(1)
            ->and($target->table('users')->value('id'))->toBe($admin->id)
            ->and($target->table('users')->value('password'))->toBe($admin->getRawOriginal('password'))
            ->and($target->table('roles')->count())->toBe(1)
            ->and($target->table('usuario_rol')->count())->toBe(1)
            ->and($target->table('rol_permiso')->count())->toBe(1)
            ->and(DB::table('tenant_user_directory')->where('tenant_id', $tenant->id)->count())->toBe(1)
            ->and(DB::table('tenant_user_directory')->where('tenant_id', $otherTenant->id)->count())->toBe(0);
    } finally {
        $targetSchema->dropIfExists('usuario_rol');
        $targetSchema->dropIfExists('rol_permiso');
        $targetSchema->dropIfExists('permisos');
        $targetSchema->dropIfExists('roles');
        $targetSchema->dropIfExists('users');
        DB::purge($connectionName);
        config(['database.connections.'.$connectionName => null]);
        Schema::dropIfExists('tenant_user_directory');
    }
});
