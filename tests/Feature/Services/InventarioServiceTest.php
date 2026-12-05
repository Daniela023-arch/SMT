<?php

use App\Models\Existencia;
use App\Services\InventarioService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

it('registra entradas, salidas y transferencias manteniendo el saldo por ubicación', function () {
    $tenant = $this->serviceTenant();
    $product = $this->serviceProduct($tenant);
    $source = $this->serviceLocation($tenant, 'Origen');
    $destination = $this->serviceLocation($tenant, 'Destino');
    $service = app(InventarioService::class);

    $service->registrarEntrada($tenant->id, $product->id, $source->id, 10);
    $service->transferir($tenant->id, $product->id, $source->id, $destination->id, 4);
    $service->registrarSalida($tenant->id, $product->id, $destination->id, 1);

    expect((float) Existencia::query()->where('ubicacion_id', $source->id)->value('cantidad'))->toBe(6.0)
        ->and((float) Existencia::query()->where('ubicacion_id', $destination->id)->value('cantidad'))->toBe(3.0)
        ->and($product->stockMovimientos()->count())->toBe(3);
});

it('rechaza salidas sin existencias y productos de otro tenant', function () {
    $tenant = $this->serviceTenant();
    $otherTenant = $this->serviceTenant('Farmacia');
    $product = $this->serviceProduct($tenant);
    $otherProduct = $this->serviceProduct($otherTenant);
    $location = $this->serviceLocation($tenant);
    $service = app(InventarioService::class);

    expect(fn () => $service->registrarSalida($tenant->id, $product->id, $location->id, 1))
        ->toThrow(ValidationException::class)
        ->and(fn () => $service->registrarEntrada($tenant->id, $otherProduct->id, $location->id, 1))
        ->toThrow(ValidationException::class);
});

it('la base de datos rechaza stock negativo salvo que el tenant lo permita', function (): void {
    $tenant = $this->serviceTenant();
    $product = $this->serviceProduct($tenant);
    $location = $this->serviceLocation($tenant);

    $existenciaId = DB::table('existencias')->insertGetId([
        'tenant_id' => $tenant->id,
        'producto_id' => $product->id,
        'ubicacion_id' => $location->id,
        'cantidad' => 3,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => DB::table('existencias')->where('id', $existenciaId)->update(['cantidad' => -1]))
        ->toThrow(QueryException::class);

    DB::table('configuracion_inventario')->where('tenant_id', $tenant->id)->update(['permitir_stock_negativo' => true]);
    DB::table('existencias')->where('id', $existenciaId)->update(['cantidad' => -1]);

    expect((float) DB::table('existencias')->where('id', $existenciaId)->value('cantidad'))->toBe(-1.0);
});

it('la base de datos impide ligar una existencia a producto o ubicación de otro tenant', function (): void {
    $tenant = $this->serviceTenant('Ferreteria');
    $otherTenant = $this->serviceTenant('Farmacia');
    $ownProduct = $this->serviceProduct($tenant);
    $foreignProduct = $this->serviceProduct($otherTenant);
    $ownLocation = $this->serviceLocation($tenant);
    $foreignLocation = $this->serviceLocation($otherTenant);

    $insertExistencia = fn (int $productId, int $locationId) => DB::table('existencias')->insert([
        'tenant_id' => $tenant->id,
        'producto_id' => $productId,
        'ubicacion_id' => $locationId,
        'cantidad' => 1,
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    expect(fn () => $insertExistencia($foreignProduct->id, $ownLocation->id))
        ->toThrow(QueryException::class)
        ->and(fn () => $insertExistencia($ownProduct->id, $foreignLocation->id))
        ->toThrow(QueryException::class);
});
