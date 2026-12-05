<?php

use App\Models\Modulo;
use App\Services\ModuloTenantService;
use Illuminate\Validation\ValidationException;

it('habilita y deshabilita módulos autorizados para un tenant', function () {
    $tenant = $this->serviceTenant();
    $modulo = Modulo::query()->where('clave', 'ventas')->firstOrFail();
    $service = app(ModuloTenantService::class);

    expect($service->habilitar($tenant->id, $modulo->clave)->habilitado)->toBeTrue()
        ->and($service->habilitar($tenant->id, $modulo->clave, false)->habilitado)->toBeFalse();
});

it('no habilita un módulo inexistente o globalmente desactivado', function () {
    $tenant = $this->serviceTenant();
    Modulo::query()->where('clave', 'ventas')->firstOrFail()->update(['activo' => false]);

    expect(fn () => app(ModuloTenantService::class)->habilitar($tenant->id, 'ventas'))
        ->toThrow(ValidationException::class)
        ->and(fn () => app(ModuloTenantService::class)->habilitar($tenant->id, 'no-existe'))
        ->toThrow(ValidationException::class);
});
