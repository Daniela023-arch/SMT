<?php

use App\Livewire\Superadministrador\Dashboard;
use App\Models\PagoSuscripcion;
use App\Models\Rol;
use App\Models\SolicitudInventario;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('filtra registros e ingresos por periodo sin alterar las alertas actuales', function (): void {
    Carbon::setTestNow('2026-12-14 12:00:00');
    config(['database.connections.central' => config('database.connections.sqlite')]);
    DB::purge('central');
    DB::connection('central')->setPdo(DB::connection()->getPdo());
    $admin = User::factory()->create(['tenant_id' => null, 'activo' => true]);
    $role = Rol::query()->create(['nombre' => 'Superadministrador', 'slug' => 'superadmin', 'tenant_id' => null]);
    $admin->roles()->attach($role->id, ['tenant_id' => null]);
    $tenant = $this->serviceTenant('Filtro dashboard');
    $suscripcion = $this->serviceSubscription($tenant, null, ['inicio_at' => now()->subDays(3), 'fin_at' => now()->addDays(3)]);
    foreach ([['2026-12-14 10:00:00', 100], ['2026-12-10 10:00:00', 200], ['2026-11-10 10:00:00', 300]] as [$fecha, $monto]) {
        PagoSuscripcion::query()->create(['suscripcion_id' => $suscripcion->id, 'monto' => $monto, 'moneda' => 'MXN', 'estado' => 'pagado', 'origen' => 'paypal', 'pagado_at' => $fecha]);
    }
    $component = Livewire::actingAs($admin)->test(Dashboard::class)
        ->assertViewHas('ingresosPeriodo', 300.0)
        ->assertViewHas('porVencer', 1)
        ->call('seleccionarPeriodo', 'hoy')->assertViewHas('ingresosPeriodo', 100.0)->assertViewHas('porVencer', 1)
        ->call('seleccionarPeriodo', 'semana')->assertViewHas('ingresosPeriodo', 300.0)
        ->call('seleccionarPeriodo', 'todos')->assertViewHas('ingresosPeriodo', 600.0);
    Carbon::setTestNow();
});

it('cuenta una sola vez las identidades de negocios aislados', function (): void {
    Carbon::setTestNow('2026-12-14 12:00:00');
    config(['database.connections.central' => config('database.connections.sqlite')]);
    DB::purge('central');
    DB::connection('central')->setPdo(DB::connection()->getPdo());
    (require database_path('migrations/central/2026_12_04_000001_create_tenant_user_directory_table.php'))->up();
    $admin = User::factory()->create(['tenant_id' => null, 'activo' => true]);
    $role = Rol::query()->create(['nombre' => 'Superadministrador', 'slug' => 'superadmin', 'tenant_id' => null]);
    $admin->roles()->attach($role->id, ['tenant_id' => null]);
    $tenant = $this->serviceTenant('Usuarios dashboard');
    $tenant->forceFill(['provisioning_status' => 'ready'])->save();
    $usuario = User::factory()->create(['tenant_id' => $tenant->id, 'activo' => true]);
    App\Models\TenantUserDirectory::query()->create(['tenant_id' => $tenant->id, 'tenant_user_id' => $usuario->id, 'email' => $usuario->email, 'activo' => true]);
    Livewire::actingAs($admin)->test(Dashboard::class)->assertViewHas('usuariosTotalesLista', 1)->assertViewHas('usuariosActivosLista', 1);
    Carbon::setTestNow();
});
