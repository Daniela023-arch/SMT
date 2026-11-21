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

    <section class="grid gap-4 sm:grid-cols-2">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Compras de este mes</p>
            <p class="mt-2 text-3xl font-bold text-slate-950 dark:text-white">{{ $comprasMes }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Gasto registrado este mes</p>
            <p class="mt-2 text-3xl font-bold text-blue-700 dark:text-blue-300">${{ number_format((float) $gastoMes, 2) }} <span class="text-sm font-semibold">MXN</span></p>
        </article>
    </section>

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
                                <input wire:model="lineas.{{ $indice }}.cantidad" type="number" min="0.0001" step="0.0001" required class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm font-normal text-slate-900 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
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
        <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h2 class="text-lg font-bold text-slate-950 dark:text-white">Historial de compras</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Cada registro muestra el gasto real capturado y dónde se recibió la mercancía.</p></div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-slate-950 dark:text-slate-400"><tr><th class="px-5 py-3">Fecha / folio</th><th class="px-5 py-3">Proveedor</th><th class="px-5 py-3">Almacén</th><th class="px-5 py-3">Productos</th><th class="px-5 py-3 text-right">Gasto</th><th class="px-5 py-3">Registró</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-slate-800">
                    @forelse($compras as $compra)
                        <tr class="align-top"><td class="whitespace-nowrap px-5 py-4"><p class="font-semibold text-slate-900 dark:text-white">{{ $compra->folio }}</p><p class="mt-1 text-xs text-slate-500">{{ $compra->fecha_compra?->format('d/m/Y') }}</p></td><td class="px-5 py-4 text-slate-700 dark:text-slate-200">{{ $compra->proveedor?->nombre ?? 'Sin proveedor' }}</td><td class="px-5 py-4 text-slate-700 dark:text-slate-200">{{ $compra->almacen?->establecimiento?->nombre }} · {{ $compra->almacen?->nombre }}</td><td class="px-5 py-4"><ul class="space-y-1 text-slate-700 dark:text-slate-200">@foreach($compra->detalles as $detalle)<li>{{ number_format((float) $detalle->cantidad, 4) }} × {{ $detalle->producto?->nombre }} <span class="text-slate-500">@ ${{ number_format((float) $detalle->costo_unitario, 2) }}</span></li>@endforeach</ul></td><td class="whitespace-nowrap px-5 py-4 text-right font-bold text-slate-900 dark:text-white">${{ number_format((float) $compra->subtotal, 2) }} MXN</td><td class="px-5 py-4 text-slate-600 dark:text-slate-300">{{ $compra->usuario?->name ?? 'Usuario eliminado' }}</td></tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center"><p class="font-semibold text-slate-800 dark:text-white">Todavía no hay compras registradas</p><p class="mt-1 text-sm text-slate-500">La primera compra aparecerá aquí después de recibirla.</p></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-200 p-4 dark:border-slate-800">{{ $compras->links() }}</div>
    </section>
</div>
