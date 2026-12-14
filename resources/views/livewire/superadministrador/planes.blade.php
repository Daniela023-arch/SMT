<div class="space-y-6">
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-blue-700 dark:text-blue-300">Oferta comercial</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">Planes y costos</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-500 dark:text-zinc-400">Administra los precios, la periodicidad y los límites que incluye cada plan.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <span class="inline-flex w-fit items-center gap-2 rounded-full bg-blue-50 px-3 py-2 text-xs font-semibold text-blue-800 dark:bg-blue-500/10 dark:text-blue-200">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18m-14 5h3"/></svg>
                Precios en MXN
            </span>
        </div>
    </header>

    @if($cambiosEnProceso)
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">Hay un cambio de precio en proceso de confirmación. Si este mensaje permanece, revisa el estado en PayPal antes de reintentarlo.</div>
    @endif
    @foreach($cambiosPendientes as $cambio)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900" role="alert">
            <p>Un cambio de precio está pendiente de confirmación. Se verificará nuevamente antes de reintentar.</p>
            <button type="button" wire:click="reintentarCambio({{ $cambio->id }})" wire:loading.attr="disabled" class="rounded-lg bg-rose-800 px-4 py-2 text-xs font-bold text-white">Reintentar cambio</button>
        </div>
    @endforeach
    @foreach($avisosPendientes as $cambio)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900" role="status">
            <p>Hay {{ $cambio->pendientes_count }} aviso(s) pendientes para un cambio de precio confirmado.</p>
            <button type="button" wire:click="reintentarAvisos({{ $cambio->id }})" wire:loading.attr="disabled" class="rounded-lg bg-amber-800 px-4 py-2 text-xs font-bold text-white">Reintentar envío</button>
        </div>
    @endforeach

    @php
        $familias = collect(['Básico', 'Ultra', 'Promax'])->mapWithKeys(function ($familia) use ($planes) {
            $opciones = $planes->filter(fn ($plan) => in_array(mb_strtolower($plan->nombre), array_map(
                fn ($periodo) => mb_strtolower($familia.' '.ucfirst($periodo)), ['mensual', 'trimestral', 'anual']
            ), true))->sortBy(fn ($plan) => array_search($plan->periodicidad, ['mensual', 'trimestral', 'anual'], true));
            return [$familia => $opciones];
        })->filter(fn ($opciones) => $opciones->isNotEmpty());
        $otrosActivos = $planes->whereNotIn('id', $familias->flatten()->pluck('id'))
            ->where('activo', true)
            ->reject(fn ($plan) => in_array(mb_strtolower(trim($plan->nombre)), ['mensual', 'trimestral', 'anual'], true));
    @endphp

    <section class="grid gap-5 lg:grid-cols-2 2xl:grid-cols-3" aria-label="Planes disponibles">
        @foreach($familias as $familia => $opciones)
            <article wire:key="familia-{{ $familia }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="border-b border-slate-100 bg-gradient-to-br from-indigo-50/70 to-white px-6 py-5 dark:border-zinc-800 dark:from-indigo-950/30 dark:to-zinc-900">
                    <p class="text-xs font-bold uppercase tracking-widest text-indigo-700 dark:text-indigo-300">Plan</p>
                    <h2 class="mt-1 text-2xl font-extrabold text-slate-950 dark:text-white">{{ $familia }}</h2>
                    <p class="mt-2 text-sm text-slate-600 dark:text-zinc-300">Elige una periodicidad para consultar o editar sus condiciones.</p>
                </div>
                <div class="divide-y divide-slate-100 px-6 dark:divide-zinc-800">
                    @foreach($opciones as $plan)
                        <div wire:key="plan-{{ $plan->id }}" class="py-4">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <div class="flex items-center gap-2"><h3 class="font-bold text-slate-900 dark:text-white">{{ ucfirst($plan->periodicidad) }}</h3><span @class(['rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' => $plan->activo, 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300' => ! $plan->activo])>{{ $plan->activo ? 'Disponible' : 'Inactivo' }}</span></div>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">{{ $plan->limite_sucursales ? 'Hasta '.number_format($plan->limite_sucursales).' '.($plan->limite_sucursales === 1 ? 'sucursal' : 'sucursales') : 'Sucursales sin límite' }} · {{ $plan->limite_usuarios ? number_format($plan->limite_usuarios).' usuarios' : 'Usuarios sin límite' }}</p>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">{{ $plan->limite_productos ? number_format($plan->limite_productos).' productos' : 'Productos sin límite' }} · {{ $plan->suscripciones_count }} {{ $plan->suscripciones_count === 1 ? 'suscripción' : 'suscripciones' }}</p>
                                </div>
                                <p class="text-lg font-extrabold text-slate-950 dark:text-white">${{ number_format((float) $plan->precio, 2) }} <span class="text-xs font-semibold text-slate-500 dark:text-zinc-400">MXN</span></p>
                            </div>
                            <div class="mt-3 flex flex-wrap gap-2">
                                <button type="button" wire:click="editar({{ $plan->id }})" class="rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-bold text-indigo-700 hover:bg-indigo-50 dark:border-indigo-900 dark:text-indigo-300 dark:hover:bg-indigo-950/40">Editar {{ $plan->periodicidad }}</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            </article>
        @endforeach
        @foreach($otrosActivos as $plan)
            <article wire:key="plan-adicional-{{ $plan->id }}" class="flex flex-col rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <p class="text-xs font-bold uppercase tracking-widest text-indigo-700 dark:text-indigo-300">Plan</p>
                <h2 class="mt-1 text-2xl font-extrabold text-slate-950 dark:text-white">{{ $plan->nombre }}</h2>
                <p class="mt-3 text-sm text-slate-500 dark:text-zinc-400">{{ ucfirst($plan->periodicidad) }} · {{ $plan->suscripciones_count }} suscripciones</p>
                <p class="mt-4 text-xl font-extrabold text-slate-950 dark:text-white">${{ number_format((float) $plan->precio, 2) }} <span class="text-xs text-slate-500">MXN</span></p>
                <p class="mt-2 flex-1 text-xs text-slate-500">{{ $plan->limite_sucursales ? 'Hasta '.number_format($plan->limite_sucursales).' sucursales' : 'Sucursales sin límite' }} · {{ $plan->limite_usuarios ? number_format($plan->limite_usuarios).' usuarios' : 'Usuarios sin límite' }} · {{ $plan->limite_productos ? number_format($plan->limite_productos).' productos' : 'Productos sin límite' }}</p>
                <div class="mt-4 flex gap-2"><button type="button" wire:click="editar({{ $plan->id }})" class="rounded-lg border border-indigo-200 px-3 py-2 text-xs font-bold text-indigo-700">Editar plan</button></div>
            </article>
        @endforeach
    </section>

    @if($familias->isEmpty() && $otrosActivos->isEmpty())
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white p-10 text-center dark:border-zinc-700 dark:bg-zinc-900"><h2 class="font-bold text-slate-900 dark:text-white">Aún no hay planes</h2><p class="mt-1 text-sm text-slate-500">Crea el primero para ofrecer suscripciones.</p></div>
    @endif

    @if($mostrarFormulario)
        <div class="fixed inset-0 z-[100] flex items-end justify-center bg-slate-950/55 p-0 backdrop-blur-sm sm:items-center sm:p-6" wire:click.self="cancelarEdicion" wire:keydown.escape.window="cancelarEdicion" aria-labelledby="plan-modal-title" aria-modal="true" role="dialog">
            <form wire:submit="guardar" class="flex max-h-[92vh] w-full max-w-2xl flex-col overflow-hidden rounded-t-3xl border border-slate-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900 sm:rounded-3xl">
                <header class="relative flex items-start justify-between gap-4 overflow-hidden border-b border-slate-100 bg-gradient-to-br from-indigo-50 via-white to-sky-50 px-5 py-6 sm:px-7 dark:border-zinc-800 dark:from-indigo-950/50 dark:via-zinc-900 dark:to-slate-900">
                    <span class="pointer-events-none absolute -right-8 -top-12 size-40 rounded-full bg-indigo-200/30 blur-2xl dark:bg-indigo-500/10"></span>
                    <div class="flex items-start gap-3">
                        <span class="relative grid size-12 shrink-0 place-items-center rounded-2xl bg-white text-indigo-700 shadow-sm ring-1 ring-indigo-100 dark:bg-zinc-800 dark:text-indigo-300 dark:ring-zinc-700"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 5v14M5 12h14"/><rect x="3" y="3" width="18" height="18" rx="5"/></svg></span>
                        <div class="relative"><p class="text-[11px] font-bold uppercase tracking-[.18em] text-indigo-700 dark:text-indigo-300">Configuración comercial</p><h2 id="plan-modal-title" class="mt-1 text-xl font-bold tracking-tight text-slate-950 dark:text-white">{{ $planEditando ? 'Editar plan' : 'Crear plan' }}</h2><p class="mt-1 max-w-md text-sm leading-5 text-slate-600 dark:text-zinc-300">{{ $planEditando ? 'Actualiza el precio, la periodicidad o los límites.' : 'Define el precio y las condiciones del nuevo plan.' }}</p></div>
                    </div>
                    <button type="button" wire:click="cancelarEdicion" class="relative grid size-9 shrink-0 place-items-center rounded-xl border border-white/80 bg-white/80 text-slate-500 shadow-sm transition hover:bg-white hover:text-slate-900 dark:border-zinc-700 dark:bg-zinc-800/80 dark:text-zinc-300 dark:hover:bg-zinc-800 dark:hover:text-white" aria-label="Cerrar ventana"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
                </header>

                <div class="border-b border-slate-100 px-5 py-4 sm:px-7 dark:border-zinc-800">
                    <nav class="grid grid-cols-2 gap-1 rounded-2xl bg-slate-100 p-1.5 dark:bg-zinc-800/80" role="tablist" aria-label="Secciones de configuración del plan">
                        <button type="button" role="tab" wire:click="$set('pestanaFormulario', 'plan')" @class(['flex min-w-0 items-center gap-3 rounded-xl px-3 py-2.5 text-left transition', 'bg-white text-indigo-800 shadow-sm ring-1 ring-slate-200 dark:bg-zinc-700 dark:text-white dark:ring-zinc-600' => $pestanaFormulario === 'plan', 'text-slate-600 hover:bg-white/70 dark:text-zinc-300 dark:hover:bg-zinc-700/60' => $pestanaFormulario !== 'plan']) aria-selected="{{ $pestanaFormulario === 'plan' ? 'true' : 'false' }}"><span @class(['grid size-8 shrink-0 place-items-center rounded-lg text-xs font-extrabold', 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-200' => $pestanaFormulario === 'plan', 'bg-white text-slate-500 dark:bg-zinc-800 dark:text-zinc-300' => $pestanaFormulario !== 'plan'])>1</span><span class="min-w-0"><span class="block truncate text-sm font-bold">Plan y precio</span><span class="hidden text-[11px] font-medium opacity-70 sm:block">Nombre y cobro</span></span></button>
                        <button type="button" role="tab" wire:click="$set('pestanaFormulario', 'limites')" @class(['flex min-w-0 items-center gap-3 rounded-xl px-3 py-2.5 text-left transition', 'bg-white text-indigo-800 shadow-sm ring-1 ring-slate-200 dark:bg-zinc-700 dark:text-white dark:ring-zinc-600' => $pestanaFormulario === 'limites', 'text-slate-600 hover:bg-white/70 dark:text-zinc-300 dark:hover:bg-zinc-700/60' => $pestanaFormulario !== 'limites']) aria-selected="{{ $pestanaFormulario === 'limites' ? 'true' : 'false' }}"><span @class(['grid size-8 shrink-0 place-items-center rounded-lg text-xs font-extrabold', 'bg-indigo-100 text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-200' => $pestanaFormulario === 'limites', 'bg-white text-slate-500 dark:bg-zinc-800 dark:text-zinc-300' => $pestanaFormulario !== 'limites'])>2</span><span class="min-w-0"><span class="block truncate text-sm font-bold">Límites</span><span class="hidden text-[11px] font-medium opacity-70 sm:block">Usuarios y catálogo</span></span></button>
                    </nav>
                </div>

                @if($errors->any())
                    <div class="mx-5 mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 sm:mx-7 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-200" role="alert">
                        <p class="font-semibold">Revisa estos campos:</p><ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                <div class="min-h-64 overflow-y-auto px-5 py-6 sm:px-7 sm:py-7">
                    @if($pestanaFormulario === 'plan')
                        <div class="space-y-6" role="tabpanel" aria-label="Plan y precio">
                            <div><p class="text-sm font-bold text-slate-900 dark:text-white">Datos principales</p><p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">El nombre y la periodicidad se mostrarán a los nuevos tenants.</p></div>
                            <label class="grid gap-2 text-sm font-semibold text-slate-800 dark:text-zinc-100">Nombre del plan<input wire:model="nombre" class="rounded-xl border-slate-300 bg-white px-3.5 py-3 text-sm shadow-sm placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500 dark:border-zinc-700 dark:bg-zinc-950" placeholder="Ej. Plan mensual">@error('nombre')<span class="text-xs font-medium text-rose-600">{{ $message }}</span>@enderror</label>
                            <div class="grid gap-5 sm:grid-cols-2">
                                <label class="grid content-start gap-2 text-sm font-semibold text-slate-800 dark:text-zinc-100">Costo del plan <span class="text-xs font-medium text-slate-500 dark:text-zinc-400">MXN por periodo</span><span class="flex items-center rounded-xl border border-slate-300 bg-white shadow-sm transition focus-within:border-indigo-500 focus-within:ring-4 focus-within:ring-indigo-100 dark:border-zinc-700 dark:bg-zinc-950 dark:focus-within:ring-indigo-950"><span class="pl-3.5 text-lg font-bold text-slate-400">$</span><input wire:model="precio" type="number" min="0" step="0.01" inputmode="decimal" class="w-full rounded-xl border-0 bg-transparent px-2 py-3 text-lg font-bold text-slate-900 focus:ring-0 dark:bg-transparent dark:text-white"></span>@error('precio')<span class="text-xs font-medium text-rose-600">{{ $message }}</span>@enderror</label>
                                <label class="grid content-start gap-2 text-sm font-semibold text-slate-800 dark:text-zinc-100">Periodicidad <span class="text-xs font-medium text-slate-500 dark:text-zinc-400">Cada cuándo se cobra · no se puede modificar</span><span class="flex min-h-11 items-center rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-3 text-sm font-semibold text-slate-700 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200">{{ ucfirst($periodicidad) }}</span>@error('periodicidad')<span class="text-xs font-medium text-rose-600">{{ $message }}</span>@enderror</label>
                            </div>
                            <div class="flex items-center gap-3 rounded-2xl border border-indigo-100 bg-gradient-to-r from-indigo-50 to-sky-50 p-4 dark:border-indigo-900/60 dark:from-indigo-950/40 dark:to-slate-900"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-indigo-700 shadow-sm dark:bg-zinc-800 dark:text-indigo-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 10h18m-14 5h3"/></svg></span><p class="text-xs leading-5 text-indigo-950 dark:text-indigo-100"><strong class="block text-sm">Precio en pesos mexicanos</strong>El costo se mostrará junto con la frecuencia de cobro seleccionada.</p></div>
                        </div>
                    @else
                        <div class="space-y-6" role="tabpanel" aria-label="Límites del plan">
                            <div><p class="text-sm font-bold text-slate-900 dark:text-white">Capacidad incluida</p><p class="mt-1 text-xs leading-5 text-slate-500 dark:text-zinc-400">Deja un campo vacío para permitir uso sin límite.</p></div>
                            <label class="grid gap-2 text-sm font-semibold">Sucursales<input wire:model="limiteSucursales" type="number" min="1" class="rounded-xl border-slate-300" placeholder="Sin límite">@error('limiteSucursales')<span class="text-rose-600">{{ $message }}</span>@enderror</label>
                            <div class="grid gap-4 sm:grid-cols-2">
                                <label class="grid content-start gap-2 rounded-2xl border border-slate-200 bg-white p-4 text-sm font-semibold text-slate-800 shadow-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"><span class="flex items-center gap-2"><span class="grid size-8 place-items-center rounded-lg bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300"><svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0m3-12v7m-3.5-3.5h7"/></svg></span>Usuarios</span><input wire:model="limiteUsuarios" type="number" min="1" class="rounded-xl border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-zinc-700 dark:bg-zinc-900" placeholder="Sin límite">@error('limiteUsuarios')<span class="text-xs font-medium text-rose-600">{{ $message }}</span>@enderror</label>
                                <label class="grid content-start gap-2 rounded-2xl border border-slate-200 bg-white p-4 text-sm font-semibold text-slate-800 shadow-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-100"><span class="flex items-center gap-2"><span class="grid size-8 place-items-center rounded-lg bg-violet-50 text-violet-700 dark:bg-violet-500/10 dark:text-violet-300"><svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m12 3 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 16l9 5 9-5"/></svg></span>Productos</span><input wire:model="limiteProductos" type="number" min="1" class="rounded-xl border-slate-300 bg-white px-3 py-2.5 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-zinc-700 dark:bg-zinc-900" placeholder="Sin límite">@error('limiteProductos')<span class="text-xs font-medium text-rose-600">{{ $message }}</span>@enderror</label>
                            </div>
                            <div class="flex gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-900/60 dark:bg-amber-950/20"><svg viewBox="0 0 24 24" class="mt-0.5 size-5 shrink-0 text-amber-700 dark:text-amber-300" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/></svg><p class="text-xs leading-5 text-amber-950 dark:text-amber-100"><strong class="block text-sm">¿Qué pasa si lo dejo vacío?</strong>El tenant podrá agregar usuarios o productos sin un tope definido por este plan.</p></div>
                        </div>
                    @endif
                </div>

                <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-white px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7 dark:border-zinc-800 dark:bg-zinc-900">
                    <p class="hidden text-xs text-slate-500 sm:block dark:text-zinc-400">{{ $pestanaFormulario === 'plan' ? 'Paso 1 de 2' : 'Paso 2 de 2' }} <span class="mx-1 text-slate-300 dark:text-zinc-600">·</span> Los campos con error se indicarán aquí.</p>
                    <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" wire:click="cancelarEdicion" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800">Cancelar</button>
                    @if($pestanaFormulario === 'limites')
                        <button type="button" wire:click="$set('pestanaFormulario', 'plan')" class="rounded-xl border border-indigo-200 bg-white px-4 py-2.5 text-sm font-semibold text-indigo-800 hover:bg-indigo-50 dark:border-indigo-900 dark:bg-zinc-900 dark:text-indigo-200">Anterior</button>
                        <button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-indigo-700 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-800 disabled:opacity-60"><span wire:loading.remove wire:target="guardar">{{ $planEditando ? 'Guardar cambios' : 'Crear plan' }}</span><span wire:loading wire:target="guardar">Guardando…</span></button>
                    @else
                        <button type="button" wire:click="$set('pestanaFormulario', 'limites')" class="rounded-xl bg-indigo-700 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-800">Continuar</button>
                    @endif
                    </div>
                </footer>
            </form>
        </div>
    @endif
</div>
