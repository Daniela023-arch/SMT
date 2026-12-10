<div class="space-y-7">
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-indigo-700 dark:text-indigo-300">Administración de plataforma</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 dark:text-white sm:text-3xl">Módulos</h1>
            <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 dark:text-zinc-300">Controla qué funciones están disponibles en la plataforma y cuáles puede usar cada empresa.</p>
        </div>
        <span class="inline-flex w-fit items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-600 shadow-sm dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-300">
            <span class="size-2 rounded-full bg-emerald-500"></span>
            {{ $modulos->where('activo', true)->count() }} activos de {{ $modulos->count() }} módulos
        </span>
    </header>

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4" aria-label="Resumen de módulos">
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between"><p class="text-sm font-medium text-slate-600 dark:text-zinc-300">Módulos en catálogo</p><span class="grid size-9 place-items-center rounded-xl bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/></svg></span></div>
            <p class="mt-3 text-2xl font-bold tracking-tight text-slate-950 dark:text-white">{{ $modulos->count() }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Funciones registradas en la plataforma</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between"><p class="text-sm font-medium text-slate-600 dark:text-zinc-300">Disponibles</p><span class="grid size-9 place-items-center rounded-xl bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m5 12 4 4L19 6"/></svg></span></div>
            <p class="mt-3 text-2xl font-bold tracking-tight text-emerald-700 dark:text-emerald-300">{{ $modulos->where('activo', true)->count() }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Se pueden autorizar a las empresas</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between"><p class="text-sm font-medium text-slate-600 dark:text-zinc-300">Empresas activas</p><span class="grid size-9 place-items-center rounded-xl bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6M9 9h.01M15 9h.01"/></svg></span></div>
            <p class="mt-3 text-2xl font-bold tracking-tight text-slate-950 dark:text-white">{{ $tenants->count() }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Tenants disponibles para configurar</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex items-center justify-between"><p class="text-sm font-medium text-slate-600 dark:text-zinc-300">Autorizados</p><span class="grid size-9 place-items-center rounded-xl bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M12 3 4 7v5c0 5 3.5 8 8 9 4.5-1 8-4 8-9V7l-8-4Z"/><path d="m8.5 12 2.2 2.2 4.8-4.8"/></svg></span></div>
            <p class="mt-3 text-2xl font-bold tracking-tight text-slate-950 dark:text-white">{{ count($autorizados) }}</p>
            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">{{ $tenantId ? 'Para la empresa seleccionada' : 'Selecciona una empresa para configurarlos' }}</p>
        </article>
    </section>

    <div class="grid items-start gap-5 xl:grid-cols-[minmax(0,1.4fr)_minmax(340px,.8fr)]">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-col justify-between gap-2 border-b border-slate-100 p-5 sm:flex-row sm:items-center dark:border-zinc-800">
                <div><h2 class="font-bold text-slate-950 dark:text-white">Catálogo global</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Activa o desactiva cada capacidad de la plataforma.</p></div>
                <span class="text-xs font-medium text-slate-500 dark:text-zinc-400">{{ $modulos->count() }} registros</span>
            </div>
            @if($modulos->isNotEmpty())
                <div class="grid gap-3 p-4 sm:grid-cols-2">
                    @foreach($modulos->groupBy(fn ($modulo) => str_starts_with($modulo->clave, 'inventario_') ? 'Opciones de inventario' : 'Módulos y otras funciones') as $grupo => $elementos)
                    <h3 class="col-span-full mt-2 px-1 text-sm font-bold text-slate-700 dark:text-zinc-200">{{ $grupo }}</h3>
                    @foreach($elementos as $modulo)
                        <article wire:key="modulo-global-{{ $modulo->id }}" class="flex min-h-40 flex-col rounded-xl border border-slate-200 p-4 transition hover:border-indigo-200 hover:shadow-sm dark:border-zinc-700 dark:hover:border-indigo-900">
                            <div class="flex items-start justify-between gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-slate-100 text-slate-700 dark:bg-zinc-800 dark:text-zinc-200"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.7"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4 7.5 8 4.6 8-4.6M12 12v9"/></svg></span>
                                <span @class(['rounded-full px-2.5 py-1 text-[11px] font-bold', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' => $modulo->activo, 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300' => ! $modulo->activo])>{{ $modulo->activo ? 'Disponible' : 'Desactivado' }}</span>
                            </div>
                            <h3 class="mt-3 font-semibold text-slate-950 dark:text-white">{{ $modulo->nombre }}</h3>
                            <p class="mt-1 font-mono text-xs text-slate-500 dark:text-zinc-400">{{ $modulo->clave }}</p>
                            <div class="mt-auto flex items-center justify-between gap-3 border-t border-slate-100 pt-3 dark:border-zinc-800">
                                <span class="text-xs text-slate-500 dark:text-zinc-400">Autorizado en <strong class="text-slate-700 dark:text-zinc-200">{{ $modulo->tenants_count }}</strong> empresas</span>
                                <button type="button" wire:click="cambiarActivoGlobal({{ $modulo->id }})" wire:confirm="¿Cambiar el estado global de este módulo?" wire:loading.attr="disabled" class="rounded-lg border border-slate-200 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 disabled:opacity-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">{{ $modulo->activo ? 'Desactivar' : 'Activar' }}</button>
                            </div>
                        </article>
                    @endforeach
                    @endforeach
                </div>
            @else
                <div class="p-10 text-center"><span class="mx-auto grid size-12 place-items-center rounded-2xl bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-300"><svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z"/></svg></span><h3 class="mt-3 font-semibold text-slate-900 dark:text-white">El catálogo está vacío</h3><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Agrega el primer módulo para habilitar capacidades del sistema.</p></div>
            @endif
        </section>

        <aside class="space-y-5">
            <form wire:submit="crearModulo" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="flex items-start gap-3"><span class="grid size-10 place-items-center rounded-xl bg-indigo-50 text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 5v14M5 12h14"/></svg></span><div><h2 class="font-bold text-slate-950 dark:text-white">Agregar módulo</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Registra una nueva capacidad global.</p></div></div>
                <div class="mt-4 space-y-3">
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700 dark:text-zinc-200">Nombre visible<input wire:model.live="nombre" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white" placeholder="Ej. Compras">@error('nombre')<span class="text-xs font-medium text-rose-600 dark:text-rose-300">{{ $message }}</span>@enderror</label>
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700 dark:text-zinc-200">Clave interna<input wire:model="clave" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 font-mono text-sm text-slate-900 placeholder:font-sans placeholder:text-slate-400 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white" placeholder="ej. compras">@error('clave')<span class="text-xs font-medium text-rose-600 dark:text-rose-300">{{ $message }}</span>@enderror</label>
                    <p class="text-xs leading-5 text-slate-500 dark:text-zinc-400">Usa letras minúsculas, números y guion bajo. Esta clave identifica el módulo en el sistema.</p>
                </div>
                <button type="submit" wire:loading.attr="disabled" class="mt-4 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 disabled:opacity-50"><svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 5v14M5 12h14"/></svg>Agregar al catálogo</button>
            </form>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
                <div class="border-b border-slate-100 p-5 dark:border-zinc-800"><div class="flex items-start gap-3"><span class="grid size-10 place-items-center rounded-xl bg-sky-50 text-sky-700 dark:bg-sky-500/10 dark:text-sky-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg></span><div><h2 class="font-bold text-slate-950 dark:text-white">Acceso por empresa</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Elige qué módulos puede utilizar cada tenant.</p></div></div>
                    <label class="mt-4 grid gap-1.5 text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-zinc-400">Empresa<select wire:model.live="tenantId" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-medium normal-case tracking-normal text-slate-900 focus:border-indigo-500 focus:outline-none focus:ring-2 focus:ring-indigo-500/20 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"><option value="">Selecciona una empresa</option>@foreach($tenants as $tenant)<option value="{{ $tenant->id }}">{{ $tenant->nombre }}</option>@endforeach</select></label>
                </div>
                @if($tenantId)
                    <div class="flex items-center justify-between gap-3 border-b border-slate-100 px-5 py-3 dark:border-zinc-800"><p class="text-xs text-slate-500 dark:text-zinc-400">Módulos activos autorizados</p><span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-bold text-indigo-700 dark:bg-indigo-500/10 dark:text-indigo-300">{{ count($autorizados) }}</span></div>
                    <div class="max-h-[28rem] divide-y divide-slate-100 overflow-y-auto dark:divide-zinc-800">
                        @forelse($modulos->where('activo', true)->groupBy(fn ($modulo) => str_starts_with($modulo->clave, 'inventario_') ? 'Opciones de inventario' : 'Módulos y otras funciones') as $grupo => $elementos)
                            <h3 class="bg-slate-50 px-5 py-3 text-xs font-bold uppercase tracking-wide text-slate-600 dark:bg-zinc-950 dark:text-zinc-300">{{ $grupo }}</h3>
                            @foreach($elementos as $modulo)
                            <label wire:key="modulo-tenant-{{ $tenantId }}-{{ $modulo->id }}" class="flex cursor-pointer items-center justify-between gap-4 px-5 py-3.5 transition hover:bg-slate-50 dark:hover:bg-zinc-800/60">
                                <span class="min-w-0"><span class="block truncate text-sm font-semibold text-slate-800 dark:text-zinc-100">{{ $modulo->nombre }}</span><span class="mt-0.5 block font-mono text-[11px] text-slate-500 dark:text-zinc-400">{{ $modulo->clave }}</span>@if($modulo->clave === 'inventario_ubicaciones' && ! in_array($modulo->id, $opcionesConfiguradas))<span class="mt-1 block text-xs text-amber-700 dark:text-amber-300">Configuración anterior: selecciona una opción para definirla aquí.</span>@endif</span>
                                <input type="checkbox" @checked(in_array($modulo->id, $autorizados)) @disabled(!$tenantId) wire:change="cambiarTenant({{ $modulo->id }}, $event.target.checked)" class="size-4 rounded border-slate-300 text-indigo-700 focus:ring-indigo-600 disabled:opacity-50 dark:border-zinc-600">
                            </label>
                            @endforeach
                        @empty
                            <div class="p-7 text-center"><p class="text-sm font-semibold text-slate-800 dark:text-zinc-100">No hay módulos disponibles</p><p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Activa al menos un módulo en el catálogo global.</p></div>
                        @endforelse
                    </div>
                @else
                    <div class="p-7 text-center"><p class="text-sm font-semibold text-slate-800 dark:text-zinc-100">Selecciona una empresa</p><p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Aquí podrás autorizar o retirar el acceso a sus módulos.</p></div>
                @endif
            </section>
        </aside>
    </div>
</div>
