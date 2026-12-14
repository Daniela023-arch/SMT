<?php

use App\Http\Controllers\TenantDashboardController;
use App\Models\User;
use Illuminate\Http\Request;

it('explica al vendedor cuando no tiene habilitado el punto de venta', function (): void {
    $tenant = $this->serviceTenant('Acceso vendedor');
    $usuario = $this->serviceRoleUser($tenant, 'ventas');
    $usuario->forceFill(['puede_ver_punto_venta' => false])->save();
    $request = Request::create('/dashboard');
    $request->setUserResolver(fn () => $usuario);
    $vista = app(TenantDashboardController::class)($request);
    expect($vista->name())->toBe('tenant.punto-venta-sin-asignar')
        ->and($vista->getData()['mensajeAcceso'])->toContain('no tiene habilitado');
});

it('explica cuando la cuenta no tiene un rol operativo', function (): void {
    $tenant = $this->serviceTenant('Acceso sin rol');
    $usuario = User::factory()->create(['tenant_id' => $tenant->id]);
    $request = Request::create('/dashboard');
    $request->setUserResolver(fn () => $usuario);
    $vista = app(TenantDashboardController::class)($request);
    expect($vista->name())->toBe('tenant.punto-venta-sin-asignar')
        ->and($vista->getData()['mensajeAcceso'])->toContain('no tiene un rol');
});
