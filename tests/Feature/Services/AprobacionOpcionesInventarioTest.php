<?php

use App\Models\Modulo;
use App\Models\ModuloTenant;
use App\Models\SolicitudInventario;
use App\Models\TipoInventario;
use App\Models\User;
use App\Services\ProvisionamientoTenantService;

it('guarda las opciones de inventario seleccionadas al aprobar una solicitud', function (): void {
    $tipo = TipoInventario::query()->firstOrCreate(['nombre' => 'Ferretería']);
    $plan = $this->servicePlan();
    $actor = User::factory()->create(['tenant_id' => null]);
    foreach (['stock', 'sucursales'] as $clave) {
        Modulo::query()->firstOrCreate(['clave' => $clave], ['nombre' => ucfirst($clave), 'activo' => true]);
    }
    $solicitud = SolicitudInventario::query()->create([
        'tipo_inventario_id' => $tipo->id,
        'plan_suscripcion_id' => $plan->id,
        'nombre_negocio' => 'Ferretería de prueba',
        'email_contacto' => 'acceso-prueba@example.test',
        'estado' => 'pendiente',
    ]);

    $resultado = app(ProvisionamientoTenantService::class)->aprobarSolicitud(
        $solicitud->id, 'Administradora de prueba',
        ['sucursales', 'stock', 'inventario_categorias', 'inventario_ubicaciones'],
        $actor->id,
    );

    expect($solicitud->fresh()->estado)->toBe('aprobada');
    foreach (['inventario_categorias' => true, 'inventario_ubicaciones' => true, 'inventario_productos' => false, 'inventario_existencias' => false, 'inventario_estado' => false] as $clave => $esperado) {
        $registro = ModuloTenant::query()->where('tenant_id', $resultado['tenant']->id)
            ->whereHas('modulo', fn ($query) => $query->where('clave', $clave))->firstOrFail();
        expect($registro->habilitado)->toBe($esperado);
    }

    $this->withoutMiddleware([
        \App\Http\Middleware\EnsureAuthenticatedTenantDatabase::class,
        \App\Http\Middleware\EnsurePasswordChanged::class,
        \App\Http\Middleware\EnsureModuleEnabled::class,
        \App\Http\Middleware\EnsureSubscriptionActive::class,
        \App\Http\Middleware\EnsureTenantOnboardingComplete::class,
    ]);
    // La prueba usa SQLite en memoria; simula la conexión compartida después del aprovisionamiento.
    $resultado['tenant']->forceFill(['provisioning_status' => 'legacy_shared', 'estado' => 'activo'])->save();
    $branch = $this->serviceEstablishment($resultado['tenant']);
    $warehouse = $this->serviceWarehouse($resultado['tenant'], $branch);
    $this->actingAs($resultado['administrador'])
        ->get(route('inventario.show', ['establecimiento' => $branch->id, 'almacen' => $warehouse->id]))
        ->assertOk()
        ->assertSee('Todas las categorías')
        ->assertDontSee('<th class="px-4 py-3">Producto</th>', false)
        ->assertDontSee('<th class="px-4 py-3 text-right">Existencia</th>', false)
        ->assertDontSee('<th class="px-4 py-3">Estado</th>', false)
        ->assertSee('<th class="px-4 py-3">Ubicación</th>', false);
});
