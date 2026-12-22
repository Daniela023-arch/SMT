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

it('permite consultar pero no modificar el nombre ni correo del gerente', function (): void {
    $tenant = $this->serviceTenant('Perfil gerente');
    $gerente = $this->serviceRoleUser($tenant, 'gerente');
    $nombre = $gerente->name;
    $correo = $gerente->email;

    Livewire::actingAs($gerente)->test(Profile::class)
        ->assertSee($nombre)->assertSee($correo)->assertDontSee('Guardar')
        ->set('name', 'Nombre modificado')->set('email', 'otro@example.com')
        ->call('updateProfileInformation')->assertForbidden();

    expect($gerente->fresh()->name)->toBe($nombre)->and($gerente->fresh()->email)->toBe($correo);
});
