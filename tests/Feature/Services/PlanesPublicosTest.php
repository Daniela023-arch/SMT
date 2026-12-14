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
        ->set('privacidad', true)->set('planSuscripcionId', $antiguo->id)->call('enviar')
        ->assertHasErrors(['planSuscripcionId']);
    expect($antiguo->fresh()->activo)->toBeTrue();
});
