<div class="flex items-start max-md:flex-col">
    <div class="me-10 w-full pb-4 md:w-[220px]">
        <flux:navlist aria-label="{{ __('Configuración') }}">
            <flux:navlist.item :href="route('profile.edit')" wire:navigate>{{ __('Perfil') }}</flux:navlist.item>
            @if(auth()->user()?->tenant_id && auth()->user()->roles()->wherePivot('tenant_id', auth()->user()->tenant_id)->where('roles.tenant_id', auth()->user()->tenant_id)->where('roles.slug', 'admin')->exists())
                <flux:navlist.item :href="route('tenant.mi-suscripcion')" wire:navigate>{{ __('Mi suscripción') }}</flux:navlist.item>
            @endif
            <flux:navlist.item :href="route('security.edit')" wire:navigate>{{ __('Seguridad') }}</flux:navlist.item>
            @unless(auth()->user()->tienePerfilDeVentasRestringido())
            <flux:navlist.item :href="route('appearance.edit')" wire:navigate>{{ __('Apariencia') }}</flux:navlist.item>
            @endunless
        </flux:navlist>
    </div>

    <flux:separator class="md:hidden" />

    <div class="flex-1 self-stretch max-md:pt-6">
        <flux:heading>{{ $heading ?? '' }}</flux:heading>
        <flux:subheading>{{ $subheading ?? '' }}</flux:subheading>

        <div class="mt-5 w-full max-w-lg">
            {{ $slot }}
        </div>
    </div>
</div>
