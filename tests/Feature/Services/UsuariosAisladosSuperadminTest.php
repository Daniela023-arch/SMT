<?php

use App\Livewire\Superadministrador\Usuarios;
use App\Models\Rol;
use App\Models\TenantUserDirectory;
use App\Models\User;
use App\Services\AuditoriaService;
use App\Services\TenantDatabaseService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    Schema::create('tenant_user_directory', function (Blueprint $table) {
        $table->id();
        $table->unsignedBigInteger('tenant_id');
        $table->unsignedBigInteger('tenant_user_id');
        $table->string('email')->unique();
        $table->boolean('activo');
        $table->timestamps();
    });
    config(['database.connections.tenant' => config('database.connections.sqlite')]);
    DB::purge('tenant');
    DB::connection('tenant')->setPdo(DB::connection()->getPdo());
    $database = Mockery::mock(TenantDatabaseService::class);
    $database->shouldReceive('withTenantConnection')->andReturnUsing(fn ($tenant, $callback) => $callback());
    $this->app->instance(TenantDatabaseService::class, $database);
});

function superadminParaCuentas(): User {
    $admin = User::factory()->create(['tenant_id' => null, 'activo' => true]);
    $role = Rol::query()->create(['nombre' => 'Superadministrador', 'slug' => 'superadmin', 'tenant_id' => null]);
    $admin->roles()->attach($role->id, ['tenant_id' => null]);
    return $admin;
}

it('bloquea y activa la cuenta aislada y su directorio', function () {
    $tenant = $this->serviceTenant();
    $usuario = User::factory()->create(['tenant_id' => $tenant->id, 'activo' => true]);
    $cuenta = TenantUserDirectory::query()->create(['tenant_id' => $tenant->id, 'tenant_user_id' => $usuario->id, 'email' => $usuario->email, 'activo' => true]);
    $this->actingAs(superadminParaCuentas());
    $componente = app(Usuarios::class);
    $componente->solicitarCambioAccesoAislado($cuenta->id);
    $componente->confirmarCambioActivo(app(AuditoriaService::class));
    expect((bool) $cuenta->fresh()->activo)->toBeFalse()->and((bool) $usuario->fresh()->activo)->toBeFalse();
    $componente->solicitarCambioAccesoAislado($cuenta->id);
    $componente->confirmarCambioActivo(app(AuditoriaService::class));
    expect((bool) $cuenta->fresh()->activo)->toBeTrue()->and((bool) $usuario->fresh()->activo)->toBeTrue();
});

it('genera un enlace de recuperación para la cuenta correcta', function () {
    $tenant = $this->serviceTenant();
    $usuario = User::factory()->create(['tenant_id' => $tenant->id, 'activo' => true]);
    $cuenta = TenantUserDirectory::query()->create(['tenant_id' => $tenant->id, 'tenant_user_id' => $usuario->id, 'email' => $usuario->email, 'activo' => true]);
    $this->actingAs(superadminParaCuentas());
    $componente = app(Usuarios::class);
    $componente->generarEnlaceAislado($cuenta->id, app(AuditoriaService::class));
    expect($componente->emailRestablecimiento)->toBe($usuario->email)->and($componente->enlaceRestablecimiento)->toContain('/reset-password/');
    expect(DB::table('password_reset_tokens')->where('email', $usuario->email)->exists())->toBeTrue();
});

it('rechaza las acciones de usuarios sin rol de superadministrador', function () {
    $this->actingAs(User::factory()->create(['tenant_id' => null]));
    app(Usuarios::class)->solicitarCambioAccesoAislado(1);
})->throws(\Symfony\Component\HttpKernel\Exception\HttpException::class);
