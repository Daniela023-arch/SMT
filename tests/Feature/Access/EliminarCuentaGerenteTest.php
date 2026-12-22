<?php

use App\Livewire\Settings\Profile;
use App\Livewire\Settings\Appearance;
use Livewire\Livewire;

it('oculta la opción e impide que el gerente elimine su propia cuenta', function (): void {
    $tenant = $this->serviceTenant('Gerente');
    $gerente = $this->serviceRoleUser($tenant, 'gerente');

    Livewire::actingAs($gerente)->test(Profile::class)->assertDontSee('Eliminar cuenta');
    Livewire::actingAs($gerente)->test('settings.delete-user-form')
        ->set('password', 'password')->call('deleteUser')->assertForbidden();

    expect($gerente->fresh())->not->toBeNull();
});

it('oculta apariencia y rechaza su acceso directo para el gerente', function (): void {
    $tenant = $this->serviceTenant('Apariencia gerente');
    $gerente = $this->serviceRoleUser($tenant, 'gerente');

    Livewire::actingAs($gerente)->test(Profile::class)->assertDontSee('Apariencia');
    Livewire::actingAs($gerente)->test(Appearance::class)->assertForbidden();
    $this->actingAs($gerente)->get(route('appearance.edit'))->assertForbidden();
});
