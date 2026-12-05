<?php

namespace Tests\Feature\Auth;

use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TenantUserDirectory;
use App\Http\Middleware\EnsureAuthenticatedTenantDatabase;
use App\Services\TenantConnectionContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TenantAwareUserProviderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_it_authenticates_tenant_credentials_from_the_isolated_database(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'tenant-auth-');
        config([
            'database.connections.tenant.driver' => 'sqlite',
            'database.connections.tenant.database' => $path,
            'database.connections.tenant.username' => '',
            'database.connections.tenant.password' => '',
        ]);
        DB::purge('tenant');

        $tenant = Tenant::query()->create([
            'nombre' => 'Tenant login',
            'slug' => 'tenant-login-provider',
            'email' => 'tenant-login@example.test',
            'estado' => 'configuracion_pendiente',
        ]);
        $tenant->forceFill([
            'database_name' => $path,
            'database_username' => 'tenant_login_user',
            'database_password' => 'tenant_login_password',
            'provisioning_status' => 'ready',
        ])->save();

        Schema::create('tenant_user_directory', function ($table): void {
            $table->id();
            $table->unsignedBigInteger('tenant_id');
            $table->unsignedBigInteger('tenant_user_id')->unique();
            $table->string('email')->unique();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });
        TenantUserDirectory::query()->create([
            'tenant_id' => $tenant->getKey(),
            'tenant_user_id' => 501,
            'email' => 'admin-aislado@example.test',
            'activo' => true,
        ]);

        Schema::connection('tenant')->create('users', function ($table): void {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->string('remember_token')->nullable();
            $table->timestamps();
            $table->unsignedBigInteger('tenant_id');
            $table->boolean('activo')->default(true);
            $table->boolean('debe_cambiar_password')->default(false);
            $table->boolean('puede_ver_punto_venta')->default(true);
            $table->boolean('puede_ver_almacen')->default(true);
        });
        DB::connection('tenant')->table('users')->insert([
            'id' => 501,
            'name' => 'Admin aislado',
            'email' => 'admin-aislado@example.test',
            'password' => Hash::make('Clave-segura-123!'),
            'tenant_id' => $tenant->getKey(),
            'activo' => true,
            'debe_cambiar_password' => false,
            'puede_ver_punto_venta' => true,
            'puede_ver_almacen' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        try {
            $provider = Auth::createUserProvider('users');
            $user = $provider->retrieveByCredentials([
                'email' => 'admin-aislado@example.test',
                'password' => 'Clave-segura-123!',
            ]);

            $this->assertInstanceOf(TenantUser::class, $user);
            $this->assertSame(501, (int) $user->getKey());
            $this->assertSame('tenant', $user->getConnectionName());
            $this->assertTrue($provider->validateCredentials($user, ['password' => 'Clave-segura-123!']));
            $this->assertFalse($provider->validateCredentials($user, ['password' => 'incorrecta']));
            $this->assertSame(501, (int) $provider->retrieveById(501)?->getKey());

            $this->assertTrue(Auth::guard('web')->attempt([
                'email' => 'admin-aislado@example.test',
                'password' => 'Clave-segura-123!',
            ]));
            $this->assertInstanceOf(TenantUser::class, Auth::user());
            $this->assertSame(501, (int) Auth::id());

            $request = Request::create('/dashboard');
            $request->setUserResolver(fn () => $user);
            $response = app(EnsureAuthenticatedTenantDatabase::class)->handle($request, function () use ($tenant) {
                $this->assertSame('tenant', config('database.default'));
                $this->assertSame($tenant->getKey(), app(TenantConnectionContext::class)->tenantId());

                return response('tenant request scoped');
            });
            $this->assertSame('tenant request scoped', $response->getContent());
            $this->assertSame('sqlite', config('database.default'));
        } finally {
            Schema::connection('tenant')->dropIfExists('users');
            DB::purge('tenant');
            Schema::dropIfExists('tenant_user_directory');
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_it_keeps_legacy_tenant_accounts_on_the_shared_users_table(): void
    {
        if (! Schema::hasTable('tenant_user_directory')) {
            Schema::create('tenant_user_directory', function ($table): void {
                $table->id();
                $table->unsignedBigInteger('tenant_id');
                $table->unsignedBigInteger('tenant_user_id')->unique();
                $table->string('email')->unique();
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });
        }

        $tenant = Tenant::query()->create([
            'nombre' => 'Tenant heredado',
            'slug' => 'tenant-legacy-login-provider',
            'email' => 'legacy@example.test',
            'estado' => 'activo',
        ]);
        $user = \App\Models\User::factory()->create([
            'tenant_id' => $tenant->getKey(),
            'email' => 'legacy-admin@example.test',
        ]);

        $provider = Auth::createUserProvider('users');
        $resolved = $provider->retrieveByCredentials([
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertInstanceOf(\App\Models\User::class, $resolved);
        $this->assertNotInstanceOf(TenantUser::class, $resolved);
        $this->assertSame($user->getKey(), $resolved->getKey());
    }
}
