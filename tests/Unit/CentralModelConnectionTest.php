<?php

use App\Models\AsignacionPromocion;
use App\Models\ConfiguracionPlataforma;
use App\Models\EventoWebhook;
use App\Models\Modulo;
use App\Models\ModuloTenant;
use App\Models\PagoSuscripcion;
use App\Models\Permiso;
use App\Models\PlanSuscripcion;
use App\Models\PromocionPublica;
use App\Models\PromocionSuscripcion;
use App\Models\SolicitudInventario;
use App\Models\SuscripcionTenant;
use App\Models\Tenant;
use App\Models\TipoInventario;

uses(Tests\TestCase::class);

it('pins platform-owned Eloquent models to the central database connection', function (): void {
    app()->instance('env', 'local');

    foreach ([
        AsignacionPromocion::class,
        ConfiguracionPlataforma::class,
        EventoWebhook::class,
        Modulo::class,
        ModuloTenant::class,
        PagoSuscripcion::class,
        Permiso::class,
        PlanSuscripcion::class,
        PromocionPublica::class,
        PromocionSuscripcion::class,
        SolicitudInventario::class,
        SuscripcionTenant::class,
        Tenant::class,
        TipoInventario::class,
    ] as $model) {
        expect((new $model)->getConnectionName())->toBe('central', $model);
    }
});
