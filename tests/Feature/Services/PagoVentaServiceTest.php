<?php

use App\Models\Venta;
use App\Services\PagoVentaService;
use Illuminate\Validation\ValidationException;

beforeEach(function (): void {
    (require database_path('migrations/tenant/2026_12_07_000001_create_caja_turnos_and_requests.php'))->up();
});

it('registra un pago válido contra una venta confirmada', function () {
    $tenant = $this->serviceTenant();
    $branch = $this->serviceEstablishment($tenant);
    $warehouse = $this->serviceWarehouse($tenant, $branch);
    $usuario = $this->serviceRoleUser($tenant, 'ventas');
    $turno = \App\Models\TurnoCaja::query()->create(['tenant_id' => $tenant->id, 'establecimiento_id' => $branch->id, 'almacen_id' => $warehouse->id, 'usuario_id' => $usuario->id, 'fondo_inicial' => 0, 'estado' => 'abierta', 'iniciada_at' => now()]);
    $venta = Venta::query()->create(['turno_caja_id' => $turno->id, 'tenant_id' => $tenant->id, 'folio' => 'V-100', 'estado' => 'confirmada', 'total' => 100]);

    $pago = app(PagoVentaService::class)->registrar($venta->id, '40.00', 'efectivo', 'REF-100');

    expect((float) $pago->monto)->toBe(40.0)
        ->and($pago->estado)->toBe('pagado')
        ->and($pago->tenant_id)->toBe($tenant->id);
});

it('rechaza un pago que excede el saldo o duplica una referencia', function () {
    $tenant = $this->serviceTenant();
    $branch = $this->serviceEstablishment($tenant);
    $warehouse = $this->serviceWarehouse($tenant, $branch);
    $usuario = $this->serviceRoleUser($tenant, 'ventas');
    $turno = \App\Models\TurnoCaja::query()->create(['tenant_id' => $tenant->id, 'establecimiento_id' => $branch->id, 'almacen_id' => $warehouse->id, 'usuario_id' => $usuario->id, 'fondo_inicial' => 0, 'estado' => 'abierta', 'iniciada_at' => now()]);
    $venta = Venta::query()->create(['turno_caja_id' => $turno->id, 'tenant_id' => $tenant->id, 'folio' => 'V-101', 'estado' => 'confirmada', 'total' => 20]);
    $service = app(PagoVentaService::class);
    $service->registrar($venta->id, '15.00', 'tarjeta', 'REF-101');

    expect(fn () => $service->registrar($venta->id, '6.00', 'efectivo'))
        ->toThrow(ValidationException::class)
        ->and(fn () => $service->registrar($venta->id, '1.00', 'efectivo', 'REF-101'))
        ->toThrow(ValidationException::class);
});
