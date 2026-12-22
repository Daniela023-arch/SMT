<?php

use App\Http\Controllers\TenantDashboardController;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

beforeEach(function (): void {
    (require database_path('migrations/tenant/2026_12_07_000001_create_caja_turnos_and_requests.php'))->up();
    Carbon::setTestNow('2026-12-14 12:00:00');
});

afterEach(function (): void { Carbon::setTestNow(); });

it('filtra las ventas por periodo y mantiene separados los negocios', function (): void {
    $tenant = $this->serviceTenant('Alfa');
    $usuario = $this->serviceRoleUser($tenant, 'admin');
    $branch = $this->serviceEstablishment($tenant);
    $warehouse = $this->serviceWarehouse($tenant, $branch);
    foreach (['2026-12-14' => 10, '2026-12-10' => 20, '2026-12-01' => 30, '2026-11-29' => 40] as $fecha => $total) {
        $venta = Venta::query()->create(['tenant_id' => $tenant->id, 'establecimiento_id' => $branch->id, 'almacen_id' => $warehouse->id, 'folio' => 'V-'.$fecha, 'estado' => 'confirmada', 'total' => $total]);
        $venta->forceFill(['created_at' => $fecha.' 10:00:00'])->save();
    }
    $otro = $this->serviceTenant('Beta');
    $otraSucursal = $this->serviceEstablishment($otro);
    $otroAlmacen = $this->serviceWarehouse($otro, $otraSucursal);
    Venta::query()->create(['tenant_id' => $otro->id, 'establecimiento_id' => $otraSucursal->id, 'almacen_id' => $otroAlmacen->id, 'folio' => 'V-OTRA', 'estado' => 'confirmada', 'total' => 999]);

    foreach (['hoy' => [1, 10], 'semana' => [2, 30], 'mes' => [3, 60], 'todos' => [4, 100], 'invalido' => [3, 60]] as $periodo => [$cantidad, $importe]) {
        $request = Request::create('/dashboard', 'GET', ['periodo' => $periodo]);
        $request->setUserResolver(fn () => $usuario);
        $datos = app(TenantDashboardController::class)($request)->getData();
        expect($datos['resumenVentas'])->toBe($cantidad)->and($datos['importeVentas'])->toBe((float) $importe);
    }
});
