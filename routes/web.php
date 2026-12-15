<?php

use App\Livewire\Establecimientos\Index as EstablecimientosIndex;
use App\Livewire\Inventario\Show as InventarioShow;
use App\Livewire\Publico\Inicio as PublicInicio;
use App\Livewire\Publico\Solicitud as PublicSolicitud;
use App\Livewire\Publico\Contacto as PublicContacto;
use App\Livewire\Publico\Terminos as PublicTerminos;
use App\Livewire\Publico\Reembolsos as PublicReembolsos;
use App\Livewire\Publico\PreguntasFrecuentes as PublicPreguntasFrecuentes;
use App\Livewire\Publico\AvisoPrivacidad as PublicAvisoPrivacidad;
use App\Livewire\Superadministrador\Dashboard as SuperadminDashboard;
use App\Livewire\Superadministrador\Modulos as SuperadminModulos;
use App\Livewire\Superadministrador\Planes as SuperadminPlanes;
use App\Livewire\Superadministrador\Promociones as SuperadminPromociones;
use App\Livewire\Superadministrador\Reportes as SuperadminReportes;
use App\Livewire\Superadministrador\Solicitudes as SuperadminSolicitudes;
use App\Livewire\Superadministrador\Suscripciones as SuperadminSuscripciones;
use App\Livewire\Superadministrador\Tenants as SuperadminTenants;
use App\Livewire\Superadministrador\Usuarios as SuperadminUsuarios;
use App\Livewire\Superadministrador\Configuracion as SuperadminConfiguracion;
use App\Livewire\Superadministrador\Actividad as SuperadminActividad;
use App\Livewire\Transferencias\Index as TransferenciasIndex;
use App\Livewire\Compras\Index as ComprasIndex;
use App\Livewire\Ventas\Index as VentasIndex;
use App\Http\Controllers\TenantDashboardController;
use App\Http\Controllers\Inventario\ProductoPorCodigoController;
use App\Http\Controllers\PayPalWebhookController;
use App\Livewire\Tenant\Onboarding;
use App\Livewire\Tenant\Reportes as TenantReportes;
use App\Livewire\Tenant\Usuarios as TenantUsuarios;
use Illuminate\Support\Facades\Route;

Route::livewire('/', PublicInicio::class)->name('home');
Route::get('/ayuda/tornillo', \App\Http\Controllers\TornilloPublicoController::class)->middleware('throttle:30,1')->name('tornillo.publico.opciones');
Route::post('/ayuda/tornillo', \App\Http\Controllers\TornilloPublicoController::class)->middleware('throttle:20,1')->name('tornillo.publico.responder');
Route::livewire('/solicitar', PublicSolicitud::class)->name('public.solicitar');
Route::livewire('/contacto', PublicContacto::class)->name('public.contacto');
Route::livewire('/terminos-y-condiciones', PublicTerminos::class)->name('public.terminos');
Route::livewire('/reembolsos', PublicReembolsos::class)->name('public.reembolsos');
Route::livewire('/preguntas-frecuentes', PublicPreguntasFrecuentes::class)->name('public.preguntas');
Route::livewire('/aviso-de-privacidad', PublicAvisoPrivacidad::class)->name('public.privacidad');
Route::post('/webhooks/paypal', PayPalWebhookController::class)
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class])
    ->name('paypal.webhook');

Route::middleware(['auth', 'tenant.context', 'active', 'verified', 'tenant.onboarding'])->group(function (): void {
    Route::livewire('/configuracion-inicial', Onboarding::class)->name('onboarding.show');
    Route::get('/bienvenida', \App\Http\Controllers\TenantBienvenidaController::class)->middleware(['tenant', 'password.changed'])->name('tenant.bienvenida');
    Route::get('dashboard', TenantDashboardController::class)->middleware('password.changed')->name('dashboard');
    Route::livewire('mi-suscripcion', \App\Livewire\Tenant\MiSuscripcion::class)->middleware(['password.changed', 'tenant', 'role:admin'])->name('tenant.mi-suscripcion');

    Route::prefix('superadmin')->middleware(['password.changed', 'role:superadmin'])->group(function (): void {
        Route::livewire('/', SuperadminDashboard::class)->name('superadmin.dashboard');
        Route::livewire('/solicitudes', SuperadminSolicitudes::class)->name('superadmin.solicitudes');
        Route::livewire('/tenants', SuperadminTenants::class)->name('superadmin.tenants');
        Route::livewire('/planes', SuperadminPlanes::class)->name('superadmin.planes');
        Route::livewire('/suscripciones', SuperadminSuscripciones::class)->name('superadmin.suscripciones');
        Route::livewire('/modulos', SuperadminModulos::class)->name('superadmin.modulos');
        Route::livewire('/usuarios', SuperadminUsuarios::class)->name('superadmin.usuarios');
        Route::livewire('/promociones', SuperadminPromociones::class)->name('superadmin.promociones');
        Route::livewire('/reportes', SuperadminReportes::class)->name('superadmin.reportes');
        Route::redirect('/actividad', '/superadmin/reportes')->name('superadmin.actividad');
        Route::livewire('/configuracion', SuperadminConfiguracion::class)->name('superadmin.configuracion');
    });

    Route::middleware(['password.changed', 'tenant', 'tenant.active', 'subscription.active'])->group(function (): void {
        Route::post('tornillo', \App\Http\Controllers\TornilloController::class)->middleware('throttle:20,1')->name('tornillo.responder');
        Route::get('tornillo/opciones', \App\Http\Controllers\TornilloController::class)->middleware('throttle:30,1')->name('tornillo.opciones');
        Route::post('tornillo/sugerencias', \App\Http\Controllers\TornilloController::class)->middleware('throttle:60,1')->name('tornillo.sugerencias');

        Route::livewire('personal', TenantUsuarios::class)
            ->middleware(['role:admin,gerente', 'module:usuarios', 'manager.module:personal'])
            ->name('tenant.usuarios');

        Route::livewire('cortes-caja', \App\Livewire\Tenant\CortesCaja::class)->middleware(['role:admin,gerente', 'module:cortes', 'manager.module:cortes'])->name('tenant.cortes-caja');

        Route::livewire('reportes', TenantReportes::class)
            ->middleware(['role:admin,gerente', 'manager.module:reportes'])
            ->name('tenant.reportes');

        Route::livewire('establecimientos', EstablecimientosIndex::class)
            ->middleware(['role:admin,gerente,ventas,almacen', 'module:sucursales'])
            ->name('establecimientos.index');

        // Conserva compatibilidad con enlaces guardados al catálogo general,
        // que ahora se administra desde cada inventario de almacén.
        Route::redirect('productos', '/establecimientos')
            ->middleware('role:admin,gerente,almacen')
            ->name('productos.legacy');

        Route::livewire('establecimientos/{establecimiento}/almacenes/{almacen}/inventario', InventarioShow::class)
            ->middleware(['role:admin,gerente,almacen', 'establishment:establecimiento', 'warehouse:almacen', 'module:stock'])
            ->name('inventario.show');

        Route::get('api/establecimientos/{establecimiento}/almacenes/{almacen}/producto', ProductoPorCodigoController::class)
            ->middleware(['role:admin,gerente,almacen', 'establishment:establecimiento', 'warehouse:almacen', 'module:stock'])
            ->name('api.inventario.producto');

        Route::livewire('establecimientos/{establecimiento}/almacenes/{almacen}/ventas', VentasIndex::class)
            ->middleware(['role:admin,gerente,ventas', 'establishment:establecimiento', 'warehouse:almacen', 'module:ventas'])
            ->name('ventas.index');

        Route::livewire('transferencias', TransferenciasIndex::class)
            ->middleware(['role:admin,gerente,almacen', 'module:transferencias'])
            ->name('transferencias.index');

        Route::livewire('compras', ComprasIndex::class)
            ->middleware(['role:admin,gerente', 'manager.module:compras'])
            ->name('compras.index');
    });
});

require __DIR__.'/settings.php';
