<?php

use App\Livewire\Settings\Profile;
use Livewire\Livewire;

it('oculta la opción e impide que el administrador elimine su propia cuenta', function (): void {
    $tenant = $this->serviceTenant('Administrador');
    $admin = $this->serviceRoleUser($tenant, 'admin');

    Livewire::actingAs($admin)->test(Profile::class)->assertDontSee('Eliminar cuenta');
    Livewire::actingAs($admin)->test('settings.delete-user-form')
        ->set('password', 'password')->call('deleteUser')->assertForbidden();

    expect($admin->fresh())->not->toBeNull();
});
