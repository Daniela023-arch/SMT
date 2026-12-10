<?php

use App\Livewire\Superadministrador\Reportes;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

it('filtra el registro por acción y texto y permite restablecer', function (): void {
    config(['database.connections.central' => config('database.connections.sqlite')]);
    DB::purge('central');
    DB::connection('central')->setPdo(DB::connection('sqlite')->getPdo());
    $usuario = User::factory()->create(['tenant_id' => null]);
    DB::table('auditoria')->insert([
        ['accion' => 'crear_producto_prueba', 'entidad' => 'Inventario', 'created_at' => now()],
        ['accion' => 'cambiar_plan_prueba', 'entidad' => 'Suscripcion', 'created_at' => now()],
    ]);

    Livewire::actingAs($usuario)->test(Reportes::class)
        ->set('tipoEvento', 'crear_producto_prueba')
        ->assertViewHas('auditorias', fn ($eventos) => $eventos->pluck('accion')->all() === ['crear_producto_prueba'])
        ->set('tipoEvento', '')
        ->set('buscarEvento', 'Suscripcion')
        ->assertViewHas('auditorias', fn ($eventos) => $eventos->pluck('accion')->all() === ['cambiar_plan_prueba'])
        ->call('restablecerFiltros')
        ->assertViewHas('auditorias', fn ($eventos) => $eventos->count() === 2);
});
