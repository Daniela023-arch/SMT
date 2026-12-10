<div class="mx-auto max-w-6xl space-y-6">
    <header>
        <p class="text-xs font-bold uppercase tracking-widest text-indigo-700 dark:text-indigo-300">Administración de plataforma</p>
        <h1 class="mt-2 text-3xl font-extrabold text-slate-950 dark:text-white">Módulos y opciones</h1>
        <p class="mt-2 text-sm text-slate-600 dark:text-zinc-300">Selecciona un negocio para revisar sus accesos y las opciones que verá en su inventario.</p>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
        <div class="mb-4 flex items-center gap-3"><span aria-hidden="true" class="grid size-11 place-items-center rounded-xl bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg></span><div><h2 class="font-bold text-slate-950 dark:text-white">Configurar negocio</h2><p class="mt-0.5 text-xs text-slate-500 dark:text-zinc-400">Los cambios se guardan al seleccionar cada opción.</p></div></div>
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1fr)_auto] sm:items-end">
            <label class="grid gap-2 text-sm font-semibold text-slate-700 dark:text-zinc-200">Tipo de inventario
                <select wire:model.live="tipoInventarioId" class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"><option value="">Todos los inventarios</option>@foreach($tiposInventario as $tipo)<option value="{{ $tipo->id }}">{{ $tipo->nombre }}</option>@endforeach</select>
            </label>
            <label class="grid max-w-xl gap-2 text-sm font-semibold text-slate-700 dark:text-zinc-200">Negocio
                <select wire:model.live="tenantId" class="min-h-12 w-full rounded-xl border border-slate-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    <option value="">Selecciona un negocio</option>
                    @foreach($tenants as $tenant)<option value="{{ $tenant->id }}">{{ $tenant->nombre }}</option>@endforeach
                </select>
            </label>
            @if($tenantId)<span class="w-fit rounded-full bg-indigo-50 px-3 py-2 text-xs font-bold text-indigo-700 dark:bg-indigo-950 dark:text-indigo-200">{{ count($autorizados) }} opciones activas</span>@endif
        </div>
        @error('modulos')<p role="alert" class="mt-4 rounded-xl bg-rose-50 p-3 text-sm font-semibold text-rose-700 dark:bg-rose-950 dark:text-rose-200">{{ $message }}</p>@enderror
    </section>

    <details class="rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <summary class="cursor-pointer px-5 py-4 font-bold text-slate-900 dark:text-white">Agregar nuevo módulo</summary>
        <form wire:submit="crearModulo" class="space-y-4 border-t border-slate-100 p-5 dark:border-zinc-800">
            <p class="text-sm text-slate-500 dark:text-zinc-400">Registra el módulo en el catálogo. La funcionalidad debe desarrollarse e integrarse para que aparezca en el sistema.</p>
            <div class="grid gap-4 sm:grid-cols-2">
                <label class="grid gap-2 text-sm font-semibold text-slate-700 dark:text-zinc-200">Nombre<input wire:model="nombreModulo" maxlength="100" placeholder="Nombre del módulo" class="min-h-12 rounded-xl border border-slate-300 bg-white px-3 dark:border-zinc-700 dark:bg-zinc-950">@error('nombreModulo')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label>
                <label class="grid gap-2 text-sm font-semibold text-slate-700 dark:text-zinc-200">Clave<input wire:model="claveModulo" maxlength="80" placeholder="ejemplo_modulo" class="min-h-12 rounded-xl border border-slate-300 bg-white px-3 dark:border-zinc-700 dark:bg-zinc-950">@error('claveModulo')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror</label>
            </div>
            <p class="text-xs text-slate-500">La clave debe usar letras minúsculas, números y guion bajo.</p>
            <button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-indigo-700 px-5 py-3 text-sm font-bold text-white hover:bg-indigo-800 disabled:opacity-50">Agregar al catálogo</button>
        </form>
        @if($modulosPersonalizados->isNotEmpty())<div class="border-t border-slate-100 px-5 py-4 dark:border-zinc-800"><p class="text-xs font-bold uppercase text-slate-500">Módulos registrados</p><div class="mt-3 flex flex-wrap gap-2">@foreach($modulosPersonalizados as $personalizado)<span class="rounded-lg bg-slate-100 px-3 py-2 text-sm font-medium text-slate-700 dark:bg-zinc-800 dark:text-zinc-200">{{ $personalizado->nombre }}</span>@endforeach</div></div>@endif
    </details>

    @if($tenantId && $tenantSeleccionado)
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
            <div class="mb-5 flex items-start gap-3"><span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg></span><div><h2 class="text-lg font-bold text-slate-950 dark:text-white">Módulos principales</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Mi negocio, Reportes y Compras están incluidos para el administrador.</p></div></div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach(['Mi negocio', 'Reportes', 'Compras'] as $seccion)
                    <div class="flex min-h-20 items-center justify-between rounded-2xl border border-emerald-100 bg-emerald-50/40 p-4 dark:border-emerald-900 dark:bg-emerald-950/20"><span class="font-semibold text-slate-800 dark:text-zinc-100">{{ $seccion }}</span><span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-900 dark:text-emerald-200">Incluido</span></div>
                @endforeach
                @foreach($modulos->whereIn('clave', ['sucursales', 'stock', 'ventas', 'usuarios', 'cortes']) as $modulo)
                    <label wire:key="modulo-{{ $tenantId }}-{{ $modulo->id }}" @class(['flex min-h-20 cursor-pointer items-center gap-3 rounded-2xl border p-4 transition hover:shadow-sm', 'border-indigo-200 bg-indigo-50/50 dark:border-indigo-800 dark:bg-indigo-950/30' => in_array($modulo->id, $autorizados), 'border-slate-200 bg-white hover:border-indigo-200 dark:border-zinc-700 dark:bg-zinc-900' => ! in_array($modulo->id, $autorizados)])>
                        <input type="checkbox" @checked(in_array($modulo->id, $autorizados)) @disabled(!$modulo->activo) wire:change="cambiarTenant({{ $modulo->id }}, $event.target.checked)" class="size-4 rounded border-slate-300 text-indigo-700 focus:ring-indigo-600">
                        <span class="flex-1 text-sm font-semibold text-slate-800 dark:text-zinc-100">{{ match ($modulo->clave) { 'sucursales' => 'Sucursales', 'stock' => 'Inventario', 'ventas' => 'Punto de venta', 'usuarios' => 'Personal', 'cortes' => 'Cortes de caja' } }}</span>
                        @unless($modulo->activo)<span class="text-xs text-amber-700">No disponible</span>@endunless
                    </label>
                @endforeach
            </div>
            <p class="mt-4 rounded-xl bg-slate-50 px-4 py-3 text-xs leading-5 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300">Para usar Inventario o Punto de venta, activa primero Sucursales.</p>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900 sm:p-6">
            <div class="mb-5 flex items-start gap-3"><span aria-hidden="true" class="grid size-10 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-700 dark:bg-violet-950 dark:text-violet-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4 7.5 8 4.5 8-4.5M12 12v9"/></svg></span><div><h2 class="text-lg font-bold text-slate-950 dark:text-white">Opciones de inventario</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Elige la información visible en las consultas del negocio. Los datos se conservan.</p></div></div>
            <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                @foreach($modulos->filter(fn ($modulo) => str_starts_with($modulo->clave, 'inventario_')) as $modulo)
                    <label wire:key="opcion-{{ $tenantId }}-{{ $modulo->id }}" @class(['flex min-h-20 cursor-pointer items-start gap-3 rounded-2xl border p-4 transition hover:shadow-sm', 'border-violet-200 bg-violet-50/50 dark:border-violet-800 dark:bg-violet-950/30' => in_array($modulo->id, $autorizados), 'border-slate-200 bg-white hover:border-violet-200 dark:border-zinc-700 dark:bg-zinc-900' => ! in_array($modulo->id, $autorizados)])>
                        <input type="checkbox" @checked(in_array($modulo->id, $autorizados)) @disabled(!$modulo->activo || ($modulo->clave === 'inventario_ubicaciones' && $ubicacionesDesconocidas)) wire:change="cambiarTenant({{ $modulo->id }}, $event.target.checked)" class="mt-0.5 size-4 rounded border-slate-300 text-indigo-700 focus:ring-indigo-600">
                        <span class="flex-1 text-sm font-semibold text-slate-800 dark:text-zinc-100">{{ match ($modulo->clave) { 'inventario_productos' => 'Productos', 'inventario_categorias' => 'Categorías', 'inventario_existencias' => 'Existencias y stock', 'inventario_estado' => 'Estado', 'inventario_ubicaciones' => 'Ubicaciones' } }}
                            @if($modulo->clave === 'inventario_ubicaciones' && $ubicacionesDesconocidas)<span class="mt-1 block text-xs font-normal text-amber-700">No se pudo consultar la configuración. Revisa la conexión del negocio e inténtalo de nuevo.</span>@endif
                        </span>
                        @unless($modulo->activo)<span class="text-xs text-amber-700">No disponible</span>@endunless
                    </label>
                @endforeach
            </div>
        </section>
    @else
        <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center text-sm text-slate-500 dark:border-zinc-700 dark:bg-zinc-900">Selecciona un negocio para consultar sus opciones.</div>
    @endif
</div>
