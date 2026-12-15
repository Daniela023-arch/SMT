<?php

use App\Livewire\Publico\Inicio;
use App\Livewire\Publico\Solicitud;
use App\Models\PlanSuscripcion;
use Livewire\Livewire;

it('oculta los planes anteriores y no permite elegirlos en solicitudes nuevas', function (): void {
    $antiguo = $this->servicePlan(['nombre' => 'Mensual', 'periodicidad' => 'mensual', 'precio' => 0]);
    $vigente = $this->servicePlan(['nombre' => 'Básico Mensual', 'periodicidad' => 'mensual', 'precio' => 299]);
    Livewire::test(Inicio::class)->assertViewHas('planes', fn ($planes) => $planes->contains('id', $vigente->id) && ! $planes->contains('id', $antiguo->id));
    Livewire::test(Solicitud::class)->assertViewHas('planes', fn ($planes) => $planes->contains('id', $vigente->id) && ! $planes->contains('id', $antiguo->id))
        ->set('negocio', 'Ferretería Prueba')->set('responsable', 'Persona Prueba')->set('email', 'persona@example.test')
        ->set('telefono', '5555555555')->set('descripcion', 'Venta de herramientas y productos para construcción.')
        ->set('privacidad', true)->set('terminos', true)->set('planSuscripcionId', $antiguo->id)->call('enviar')
        ->assertHasErrors(['planSuscripcionId']);
    expect($antiguo->fresh()->activo)->toBeTrue();
});


it('exige aceptar los términos y registra quién los aceptó', function (): void {
    (require database_path('migrations/central/2026_12_14_000001_add_terminos_to_solicitudes.php'))->up();
    $plan = $this->servicePlan(['nombre' => 'Básico Mensual', 'periodicidad' => 'mensual', 'precio' => 299]);
    $solicitud = Livewire::test(Solicitud::class)
        ->assertSet('terminos', false)
        ->set('negocio', 'Ferretería Prueba')->set('responsable', 'Persona Prueba')->set('email', 'persona@example.test')
        ->set('telefono', '5555555555')->set('descripcion', 'Venta de herramientas para construcción.')
        ->set('privacidad', true)->set('planSuscripcionId', $plan->id);

    $solicitud->call('enviar')->assertHasErrors(['terminos']);
    expect(\App\Models\SolicitudInventario::query()->where('email_contacto', 'persona@example.test')->exists())->toBeFalse();

    $solicitud->set('terminos', true)->call('enviar')->assertHasNoErrors();
    $guardada = \App\Models\SolicitudInventario::query()->where('email_contacto', 'persona@example.test')->firstOrFail();
    expect($guardada->terminos_aceptados_por)->toBe('Persona Prueba')
        ->and($guardada->terminos_aceptados_email)->toBe('persona@example.test')
        ->and($guardada->terminos_version)->toBe(\App\Livewire\Publico\Terminos::VERSION)
        ->and($guardada->terminos_aceptados_at)->not->toBeNull();
});
