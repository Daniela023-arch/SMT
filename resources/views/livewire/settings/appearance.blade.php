<section class="w-full">
    @include('partials.settings-heading')

    <flux:heading level="2" class="sr-only">Apariencia</flux:heading>

    <x-settings.layout heading="Apariencia" subheading="Personaliza la imagen de tu ferretería y el tema de la aplicación.">
        <div class="space-y-6">
            <form wire:submit="guardarIcono" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                    <h3 class="font-bold text-slate-950 dark:text-white">Ícono de la ferretería</h3>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Se muestra junto al nombre en la parte superior de tu espacio.</p>
                </div>
                <div class="flex flex-col gap-5 p-5 sm:flex-row sm:items-center">
                    <div class="grid size-24 shrink-0 place-items-center overflow-hidden rounded-2xl border border-slate-200 bg-slate-50 dark:border-slate-700 dark:bg-slate-800">
                        @if($icono)
                            <img src="{{ $icono->temporaryUrl() }}" alt="Vista previa del ícono" class="size-full object-contain p-2">
                        @elseif($iconoActual && (str_starts_with($iconoActual, 'http') || Storage::disk('public')->exists($iconoActual)))
                            <img src="{{ str_starts_with($iconoActual, 'http') ? $iconoActual : Storage::disk('public')->url($iconoActual) }}" alt="Ícono actual de la ferretería" class="size-full object-contain p-2">
                        @else
                            <svg viewBox="0 0 24 24" class="size-9 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m12 3 9 5v8l-9 5-9-5V8l9-5Z"/><path d="m3 8 9 5 9-5M12 13v8"/></svg>
                        @endif
                    </div>
                    <div class="min-w-0 flex-1">
                        @if($puedeEditarIcono)
                            <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100">Selecciona una imagen
                                <input wire:model="icono" type="file" accept="image/jpeg,image/png,image/webp" class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal dark:border-slate-700 dark:bg-slate-950">
                            </label>
                            <p class="mt-2 text-xs text-slate-500 dark:text-slate-400">JPG, PNG o WebP · máximo 6 MB. Se recortará visualmente para ajustarse al espacio.</p>
                            <div wire:loading wire:target="icono" class="mt-2 text-xs font-medium text-blue-700">Cargando imagen…</div>
                            @error('icono')<p role="alert" class="mt-2 text-sm text-rose-700">{{ $message }}</p>@enderror
                        @else
                            <p class="text-sm text-slate-600 dark:text-slate-300">Solo el administrador de la ferretería puede cambiar este ícono.</p>
                        @endif
                    </div>
                </div>
                @if($puedeEditarIcono)
                    <footer class="flex justify-end border-t border-slate-200 bg-slate-50 px-5 py-4 dark:border-slate-800 dark:bg-slate-950/50">
                        <button type="submit" wire:loading.attr="disabled" wire:target="guardarIcono,icono" @disabled(!$icono) class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-blue-800 disabled:cursor-not-allowed disabled:opacity-50">Guardar ícono</button>
                    </footer>
                @endif
            </form>

            <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <h3 class="font-bold text-slate-950 dark:text-white">Tema de la aplicación</h3>
                <p class="mt-1 mb-4 text-sm text-slate-600 dark:text-slate-300">Elige cómo quieres ver el espacio de trabajo.</p>
                <flux:radio.group x-data variant="segmented" x-model="$flux.appearance">
                    <flux:radio value="light" icon="sun">Claro</flux:radio>
                    <flux:radio value="dark" icon="moon">Oscuro</flux:radio>
                    <flux:radio value="system" icon="computer-desktop">Sistema</flux:radio>
                </flux:radio.group>
            </div>
        </div>
    </x-settings.layout>
</section>
