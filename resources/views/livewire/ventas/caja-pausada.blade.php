<div class="mx-auto max-w-md px-4 py-10">
    <section aria-labelledby="caja-pausada-titulo" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900 sm:p-7">
        <p class="text-sm font-semibold text-blue-700 dark:text-blue-300">Punto de venta</p>
        <h1 id="caja-pausada-titulo" class="mt-2 text-2xl font-bold text-slate-950 dark:text-white">Caja pausada</h1>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Tu turno sigue abierto y el carrito está guardado. Ingresa tu contraseña para retomar la venta.</p>

        <form class="mt-5 space-y-4" x-data data-no-page-loader
            x-on:submit.prevent="const clave = $refs.clave.value; $refs.clave.value = ''; $wire.reanudarCaja(clave)">
            <label class="block text-sm font-semibold text-slate-900 dark:text-slate-100">
                Tu contraseña
                <input x-ref="clave" type="password" autocomplete="current-password" required maxlength="255"
                    class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 dark:border-slate-600 dark:bg-slate-950">
            </label>
            @error('reanudarCaja')
                <p role="alert" class="text-sm text-rose-700 dark:text-rose-300">{{ $message }}</p>
            @enderror
            <button type="submit" wire:loading.attr="disabled" wire:target="reanudarCaja"
                class="w-full rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-60">
                Reanudar caja
            </button>
        </form>
    </section>
</div>
