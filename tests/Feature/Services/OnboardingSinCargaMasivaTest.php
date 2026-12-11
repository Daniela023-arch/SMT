<?php

use App\Livewire\Tenant\Onboarding;
use App\Models\ConfiguracionTenant;
use App\Models\User;
use Livewire\Livewire;

it('guarda la personalización y pasa directamente al pago sin carga masiva', function () {
    $tenant = $this->serviceTenant();
    $user = User::factory()->create(['tenant_id' => $tenant->id, 'debe_cambiar_password' => false]);
    $this->serviceSubscription($tenant);

    Livewire::actingAs($user)->test(Onboarding::class)
        ->assertSet('paso', 2)
        ->assertDontSee('Carga masiva de productos')
        ->call('seleccionarPaleta', 'verde')
        ->call('avanzar')
        ->assertHasNoErrors()
        ->assertSet('paso', 4)
        ->assertSee('Pago y activación')
        ->assertDontSee('Carga masiva de productos');

    $config = ConfiguracionTenant::query()->where('tenant_id', $tenant->id)->firstOrFail();
    expect($config->color_primario)->toBe('#047857')
        ->and($config->preferencias['personalizacion_inicial_guardada'])->toBeTrue();
});
