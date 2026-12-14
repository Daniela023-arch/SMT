<div class="mx-auto max-w-7xl space-y-7 p-4 sm:p-6">
    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-blue-700 dark:text-blue-300">Abastecimiento del tenant</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950 dark:text-white">Compras y recepciones</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Registra lo que compraste; al guardar, se sumará al inventario del almacén y se actualizará el costo promedio.</p>
        </div>
    </header>

    @if($errors->any())
        <div role="alert" class="rounded-xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200">
            <p class="font-semibold">Revisa los datos de la compra.</p>
            <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800">
            <h2 class="text-lg font-bold text-slate-950 dark:text-white">Registrar compra recibida</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Captura los costos de la factura o nota del proveedor. La recepción es inmediata.</p>
        </div>
        <form wire:submit="registrar" class="space-y-5 p-5">
            <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <label class="text-sm font-semibold text-slate-800 dark:text-slate-100">Almacén destino
                    <select wire:model.live="almacenId" required class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                        <option value="">Selecciona un almacén</option>
                        @foreach($almacenes as $almacen)<option value="{{ $almacen->id }}">{{ $almacen->establecimiento?->nombre }} · {{ $almacen->nombre }}</option>@endforeach
                    </select>
                </label>
                <label class="text-sm font-semibold text-slate-800 dark:text-slate-100">Proveedor
                    <select wire:model="proveedorId" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                        <option value="">Sin proveedor registrado</option>
                        @foreach($proveedores as $proveedor)<option value="{{ $proveedor->id }}">{{ $proveedor->nombre }}</option>@endforeach
                    </select>
                </label>
                <label class="text-sm font-semibold text-slate-800 dark:text-slate-100">O agrega proveedor
                    <input wire:model="nuevoProveedor" type="text" maxlength="255" placeholder="Nombre del proveedor" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                </label>
                <label class="text-sm font-semibold text-slate-800 dark:text-slate-100">Fecha de compra
                    <input wire:model="fechaCompra" type="date" required max="{{ now()->toDateString() }}" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                </label>
                <label class="text-sm font-semibold text-slate-800 dark:text-slate-100 md:col-span-2">Folio de factura o nota <span class="font-normal text-slate-500">(opcional; se genera uno si lo dejas vacío)</span>
                    <input wire:model="folio" type="text" maxlength="80" placeholder="Ej. FAC-1042" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                </label>
                <label class="text-sm font-semibold text-slate-800 dark:text-slate-100 md:col-span-2">Notas <span class="font-normal text-slate-500">(opcional)</span>
                    <input wire:model="notas" type="text" maxlength="2000" placeholder="Detalles de la recepción" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 font-normal dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                </label>
            </div>

            <div class="overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
                <div class="flex flex-wrap items-center justify-between gap-3 bg-slate-50 px-4 py-3 dark:bg-slate-950">
                    <div><h3 class="font-bold text-slate-900 dark:text-white">Productos recibidos</h3><p class="text-xs text-slate-500 dark:text-slate-400">El costo unitario debe ser el que realmente pagaste por la unidad.</p></div>
                    <button type="button" wire:click="agregarLinea" class="rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">+ Agregar producto</button>
                </div>
                <div class="divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach($lineas as $indice => $linea)
                        <div wire:key="compra-linea-{{ $indice }}" class="grid gap-3 p-4 md:grid-cols-[minmax(220px,1.6fr)_minmax(120px,.6fr)_minmax(140px,.7fr)_auto] md:items-end">
                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Producto
                                <select wire:model="lineas.{{ $indice }}.producto_id" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                    <option value="">{{ $almacenId ? 'Selecciona producto del almacén' : 'Primero selecciona el almacén' }}</option>
                                    @foreach($productos as $producto)<option value="{{ $producto->id }}">{{ $producto->sku }} · {{ $producto->nombre }}</option>@endforeach
                                </select>
                            </label>
                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Cantidad recibida
                                <input wire:model="lineas.{{ $indice }}.cantidad" type="number" min="1" step="1" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            </label>
                            <label class="text-xs font-semibold text-slate-600 dark:text-slate-300">Costo por unidad (MXN)
                                <input wire:model="lineas.{{ $indice }}.costo_unitario" type="number" min="0" step="0.01" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            </label>
                            <button type="button" wire:click="quitarLinea({{ $indice }})" @disabled(count($lineas) < 2) class="rounded-lg border border-slate-300 px-3 py-2.5 text-sm font-semibold text-slate-600 disabled:opacity-40 dark:border-slate-700 dark:text-slate-300">Quitar</button>
                        </div>
                    @endforeach
                </div>
            </div>
            <div class="flex justify-end border-t border-slate-100 pt-4 dark:border-slate-800">
                <button type="submit" wire:loading.attr="disabled" wire:target="registrar" class="rounded-xl bg-blue-700 px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-blue-800 disabled:opacity-60">
                    <span wire:loading.remove wire:target="registrar">Registrar compra y recibir mercancía</span><span wire:loading wire:target="registrar">Guardando compra…</span>
                </button>
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h2 class="text-lg font-bold text-slate-950 dark:text-white">Compras recientes</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Consulta los detalles de las últimas compras registradas.</p></div>
        <div class="overflow-x-auto"><table class="w-full min-w-[700px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950"><tr><th class="px-5 py-3">Fecha y folio</th><th class="px-5 py-3">Proveedor</th><th class="px-5 py-3">Registró</th><th class="px-5 py-3 text-right">Total</th><th class="px-5 py-3"><span class="sr-only">Detalle</span></th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">
            @forelse($comprasRecientes as $compra)
                <tr wire:key="compra-reciente-{{ $compra->id }}"><td class="px-5 py-4"><strong class="block">{{ $compra->folio }}</strong><span class="text-xs text-slate-500">{{ $compra->fecha_compra?->format('d/m/Y') }}</span></td><td class="px-5 py-4">{{ $compra->proveedor?->nombre ?? 'Sin proveedor' }}</td><td class="px-5 py-4">{{ $compra->usuario?->name ?? 'Usuario no disponible' }}</td><td class="px-5 py-4 text-right font-semibold">${{ number_format((float) $compra->subtotal, 2) }} MXN</td><td class="px-5 py-4 text-right"><button type="button" wire:click="verDetalle({{ $compra->id }})" class="rounded-lg border border-blue-200 px-3 py-2 text-xs font-bold text-blue-700 hover:bg-blue-50 dark:border-blue-900 dark:text-blue-300 dark:hover:bg-blue-950">Ver detalles</button></td></tr>
            @empty
                <tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">Aún no hay compras para mostrar.</td></tr>
            @endforelse
        </tbody></table></div>
    </section>

    @if($compraDetalle)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/60 p-4" wire:click.self="cerrarDetalle" wire:keydown.escape.window="cerrarDetalle" role="dialog" aria-modal="true" aria-labelledby="detalle-compra-titulo">
            <section class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl bg-white shadow-xl dark:bg-slate-900">
                <header class="flex items-start justify-between gap-4 border-b border-slate-200 p-5 dark:border-slate-800"><div><p class="text-xs font-bold uppercase text-blue-700 dark:text-blue-300">Compra registrada</p><h2 id="detalle-compra-titulo" class="mt-1 text-xl font-bold text-slate-950 dark:text-white">Detalles de la compra</h2><p class="mt-1 text-sm text-slate-500">Folio {{ $compraDetalle->folio }}</p></div><button type="button" wire:click="cerrarDetalle" aria-label="Cerrar detalles" class="rounded-lg px-3 py-2 text-slate-500 hover:bg-slate-100 dark:hover:bg-slate-800">✕</button></header>
                <div class="space-y-5 p-5"><dl class="grid gap-4 text-sm sm:grid-cols-2"><div><dt class="text-slate-500">Fecha de compra</dt><dd class="mt-1 font-semibold">{{ $compraDetalle->fecha_compra?->format('d/m/Y') }}</dd></div><div><dt class="text-slate-500">Proveedor</dt><dd class="mt-1 font-semibold">{{ $compraDetalle->proveedor?->nombre ?? 'Sin proveedor' }}</dd></div><div><dt class="text-slate-500">Sucursal y almacén</dt><dd class="mt-1 font-semibold">{{ $compraDetalle->almacen?->establecimiento?->nombre ?? 'Sucursal no disponible' }} · {{ $compraDetalle->almacen?->nombre ?? 'Almacén no disponible' }}</dd></div><div><dt class="text-slate-500">Realizó la compra</dt><dd class="mt-1 font-semibold">{{ $compraDetalle->usuario?->name ?? 'Usuario no disponible' }}</dd></div></dl>
                <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-slate-700"><table class="w-full min-w-[450px] text-left text-sm"><thead class="bg-slate-50 text-xs text-slate-500 dark:bg-slate-950"><tr><th class="px-4 py-3">Producto</th><th class="px-4 py-3 text-right">Cantidad</th><th class="px-4 py-3 text-right">Costo unitario</th><th class="px-4 py-3 text-right">Importe</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">@foreach($compraDetalle->detalles as $detalle)<tr><td class="px-4 py-3"><span class="font-semibold">{{ $detalle->producto?->nombre ?? 'Producto no disponible' }}</span><span class="block text-xs text-slate-500">{{ $detalle->producto?->sku }}</span></td><td class="px-4 py-3 text-right">{{ rtrim(rtrim(number_format((float) $detalle->cantidad, 4, '.', ','), '0'), '.') }}</td><td class="px-4 py-3 text-right">${{ number_format((float) $detalle->costo_unitario, 2) }}</td><td class="px-4 py-3 text-right">${{ number_format((float) $detalle->total, 2) }}</td></tr>@endforeach</tbody></table></div>
                @if($compraDetalle->notas)<div><p class="text-xs font-semibold text-slate-500">Notas</p><p class="mt-1 whitespace-pre-wrap text-sm">{{ $compraDetalle->notas }}</p></div>@endif
                <div class="flex justify-between border-t border-slate-200 pt-4 font-bold dark:border-slate-700"><span>Total</span><span>${{ number_format((float) $compraDetalle->subtotal, 2) }} MXN</span></div></div>
                <footer class="flex justify-end border-t border-slate-200 p-4 dark:border-slate-800"><button type="button" wire:click="cerrarDetalle" class="rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-800">Cerrar</button></footer>
            </section>
        </div>
    @endif

    @if(auth()->user()->puedeAccederModuloGerente('reportes'))
        <div class="rounded-xl border border-slate-200 bg-white p-4 text-sm text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">Consulta las compras anteriores en <a href="{{ route('tenant.reportes') }}#reporte-compras" class="font-semibold text-blue-700 underline dark:text-blue-300">Reportes → Compras registradas</a>.</div>
    @endif
</div>
