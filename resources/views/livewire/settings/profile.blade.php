<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">{{ __('Configuración del perfil') }}</flux:heading>

    <x-settings.layout :heading="__('Perfil')" :subheading="auth()->user()->tienePerfilDeVentasRestringido() ? 'Consulta los datos de tu cuenta.' : 'Actualiza tu nombre y correo electrónico'">
        @if(auth()->user()->tienePerfilDeVentasRestringido())
            <dl class="my-6 space-y-6">
                <div><dt class="text-sm font-semibold text-slate-600 dark:text-slate-400">Nombre</dt><dd class="mt-1 text-base font-medium text-slate-950 dark:text-white">{{ auth()->user()->name }}</dd></div>
                <div><dt class="text-sm font-semibold text-slate-600 dark:text-slate-400">Correo electrónico</dt><dd class="mt-1 text-base font-medium text-slate-950 dark:text-white">{{ auth()->user()->email }}</dd></div>
            </dl>
        @else
        <form wire:submit="updateProfileInformation" class="my-6 w-full space-y-6">
            <flux:input wire:model="name" :label="__('Nombre')" type="text" required autofocus autocomplete="name" :readonly="auth()->user()->tienePerfilDeVentasRestringido()" />

            <div>
                <flux:input wire:model="email" :label="__('Correo electrónico')" type="email" required autocomplete="email" :readonly="auth()->user()->tienePerfilDeVentasRestringido()" />

                @if ($this->hasUnverifiedEmail)
                    <div>
                        <flux:text class="mt-4">
                            {{ __('Tu correo electrónico no está verificado.') }}

                            <flux:link class="text-sm cursor-pointer" wire:click.prevent="resendVerificationNotification">
                                {{ __('Haz clic aquí para reenviar el correo de verificación.') }}
                            </flux:link>
                        </flux:text>

                    </div>
                @endif
            </div>

            @unless(auth()->user()->tienePerfilDeVentasRestringido())
                <div class="flex items-center gap-4">
                    <flux:button variant="primary" type="submit">{{ __('Guardar') }}</flux:button>
                </div>
            @endunless
        </form>

        @endif

        @if(auth()->user()?->tenant_id && auth()->user()->roles()->wherePivot('tenant_id', auth()->user()->tenant_id)->where('roles.tenant_id', auth()->user()->tenant_id)->where('roles.slug', 'admin')->exists())
            <div class="mt-8 rounded-2xl border border-slate-200 bg-slate-50 p-5 dark:border-slate-700 dark:bg-slate-800/50">
                <h3 class="font-bold text-slate-900 dark:text-white">Suscripción del negocio</h3>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Consulta el estado de tu plan y administra su renovación.</p>
                <a href="{{ route('tenant.mi-suscripcion') }}" wire:navigate class="mt-4 inline-flex items-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2">Mi suscripción <span aria-hidden="true">→</span></a>
            </div>
        @endif

        @if ($this->showDeleteUser)
            <livewire:settings.delete-user-form />
        @endif
    </x-settings.layout>
</section>
