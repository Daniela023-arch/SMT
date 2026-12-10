<div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6">
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-blue-700 dark:text-blue-300">Catálogo de la empresa</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 dark:text-white sm:text-3xl">Productos</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Agrega y administra los productos que después recibirás en cada almacén.</p>
        </div>
        @if($puedeGestionar)
            <button type="button" wire:click="abrirFormulario" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 focus-visible:ring-offset-2">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                Agregar producto
            </button>
        @endif
    </header>

    @if($errors->any() && ! $mostrarFormulario)
        <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200">
            <ul class="list-inside list-disc space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-4 border-b border-slate-200 p-4 dark:border-slate-800 sm:flex-row sm:items-end sm:justify-between sm:p-5">
            <label class="block w-full sm:max-w-md">
                <span class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-slate-200">Buscar producto</span>
                <input wire:model.live.debounce.300ms="buscar" type="search" placeholder="Nombre o SKU" class="w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-950 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
            </label>
            @if($puedeGestionar)
                <label class="inline-flex cursor-pointer items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-200">
                    <input wire:model.live="mostrarInactivos" type="checkbox" class="size-4 rounded border-slate-300 text-blue-700 focus:ring-blue-600" />
                    Mostrar productos inactivos
                </label>
            @endif
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px] text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-600 dark:bg-slate-800 dark:text-slate-300">
                    <tr><th class="px-4 py-3">SKU</th><th class="px-4 py-3">Producto</th><th class="px-4 py-3">Categoría</th><th class="px-4 py-3">Unidad</th><th class="px-4 py-3 text-right">Precio</th><th class="px-4 py-3 text-right">Mínimo</th><th class="px-4 py-3">Estado</th>@if($puedeGestionar)<th class="px-4 py-3 text-right">Acciones</th>@endif</tr>
                </thead>
                <tbody>
                    @forelse($productos as $producto)
                        <tr wire:key="producto-{{ $producto->id }}" class="border-t border-slate-200 text-slate-700 dark:border-slate-800 dark:text-slate-300">
                            <td class="whitespace-nowrap px-4 py-3 font-mono text-xs font-semibold">{{ $producto->sku }}</td>
                            <td class="px-4 py-3 font-semibold text-slate-950 dark:text-white">{{ $producto->nombre }}@if($producto->especificacion_medida)<span class="mt-0.5 block text-xs font-normal text-slate-500 dark:text-slate-400">{{ $producto->especificacion_medida }}</span>@endif</td>
                            <td class="px-4 py-3">{{ $producto->categoria?->nombre ?? '—' }}</td>
                            <td class="px-4 py-3">{{ $producto->unidad_medida }}@if($producto->unidad_empaque)<span class="mt-0.5 block text-xs text-slate-500 dark:text-slate-400">{{ $producto->unidad_empaque }}@if($producto->cantidad_por_empaque) · {{ number_format((float) $producto->cantidad_por_empaque, 3) }} {{ $producto->unidad_medida }}@endif</span>@endif</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $producto->precio_venta, 2) }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format((float) $producto->stock_minimo, 3) }}</td>
                            <td class="px-4 py-3"><span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950/50 dark:text-emerald-200' => $producto->activo, 'bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300' => ! $producto->activo])>{{ $producto->activo ? 'Activo' : 'Inactivo' }}</span></td>
                            @if($puedeGestionar)
                                <td class="px-4 py-3 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        @if($producto->activo)
                                            <button type="button" wire:click="editar({{ $producto->id }})" class="rounded-lg border border-slate-300 px-3 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Editar</button>
                                            <button type="button" wire:click="desactivar({{ $producto->id }})" wire:confirm="¿Desactivar este producto? Se conservará su historial." class="rounded-lg border border-rose-200 px-3 py-1.5 text-xs font-semibold text-rose-700 transition hover:bg-rose-50 dark:border-rose-900 dark:text-rose-300 dark:hover:bg-rose-950/40">Desactivar</button>
                                        @else
                                            <button type="button" wire:click="activar({{ $producto->id }})" class="rounded-lg border border-emerald-200 px-3 py-1.5 text-xs font-semibold text-emerald-800 transition hover:bg-emerald-50 dark:border-emerald-900 dark:text-emerald-300 dark:hover:bg-emerald-950/40">Reactivar</button>
                                        @endif
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="{{ $puedeGestionar ? 8 : 7 }}" class="px-4 py-12 text-center">
                            <p class="font-semibold text-slate-800 dark:text-slate-100">No hay productos para mostrar</p>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">@if($buscar !== '') Prueba con otro nombre o SKU. @elseif($puedeGestionar) Agrega el primer producto al catálogo para comenzar. @else Aún no hay productos registrados en el catálogo. @endif</p>
                            @if($puedeGestionar && $buscar === '')<button type="button" wire:click="abrirFormulario" class="mt-4 font-semibold text-blue-700 hover:text-blue-900 dark:text-blue-300">Agregar producto</button>@endif
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 px-4 py-3 dark:border-slate-800">{{ $productos->links(data: ['scrollTo' => false]) }}</div>
    </section>

    @if($mostrarFormulario)
        <div class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/50 p-4" role="dialog" aria-modal="true" aria-labelledby="producto-form-title" wire:keydown.escape="cerrarFormulario">
            <form wire:submit="guardar" class="my-auto w-full max-w-2xl space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-700 dark:bg-slate-900 sm:p-7">
                <div class="flex items-start justify-between gap-4">
                    <div><p class="text-xs font-bold uppercase tracking-wider text-blue-700 dark:text-blue-300">Catálogo empresarial</p><h2 id="producto-form-title" class="mt-1 text-xl font-bold text-slate-950 dark:text-white">{{ $productoEditandoId ? 'Editar producto' : 'Agregar producto' }}</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Al guardarlo, podrás registrar su existencia en el almacén.</p></div>
                    <button type="button" wire:click="cerrarFormulario" aria-label="Cerrar formulario" class="grid size-9 shrink-0 place-items-center rounded-lg text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
                </div>

                @if($errors->any())
                    <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200"><ul class="list-inside list-disc space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
                @endif

                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="sku" label="SKU o código interno" required />
                    <flux:input wire:model="nombre" label="Nombre del producto" required />
                    <flux:input wire:model="unidadMedida" label="Unidad de medida" placeholder="pieza, caja, metro…" required />
                    <flux:input wire:model="especificacionMedida" label="Medida o especificación" placeholder="Ej. 1/4 × 1 pulg., calibre 12" />
                    <flux:input wire:model="unidadEmpaque" label="Presentación del empaque (opcional)" placeholder="Ej. caja, bolsa, paquete" />
                    <flux:input wire:model="cantidadPorEmpaque" type="number" min="0.001" step="0.001" label="Contenido del empaque (opcional)" placeholder="Ej. 100" />
                    <p class="sm:col-span-2 -mt-2 text-xs text-slate-500 dark:text-slate-400">El contenido se expresa en la unidad de inventario. Ejemplo: 1 caja contiene 100 piezas. El stock se seguirá capturando en piezas.</p>
                    <label class="grid gap-1.5 text-sm font-medium text-slate-800 dark:text-slate-200">Categoría (opcional)<select wire:model="categoriaId" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white"><option value="">Sin categoría</option>@foreach($categorias as $categoria)<option value="{{ $categoria->id }}">{{ $categoria->nombre }}</option>@endforeach</select></label>
                    <flux:input wire:model="precio" type="number" min="0" step="0.01" label="Precio de venta (MXN)" required />
                    <flux:input wire:model="stockMinimo" type="number" min="0" step="0.001" label="Existencia mínima" required />
                </div>

                <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-200 pt-4 dark:border-slate-800 sm:flex-row">
                    <button type="button" wire:click="cerrarFormulario" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Cancelar</button>
                    <button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-60"><span wire:loading.remove wire:target="guardar">{{ $productoEditandoId ? 'Guardar cambios' : 'Agregar al catálogo' }}</span><span wire:loading wire:target="guardar">Guardando…</span></button>
                </div>
            </form>
        </div>
    @endif
</div>
