<div class="space-y-7">
    @php
        $carrito = collect($lineas)->map(function ($linea, $indice) use ($productos) {
            $producto = $productos->firstWhere('id', (int) ($linea['producto_id'] ?? 0));
            return ['indice' => $indice, 'producto' => $producto, 'cantidad' => (float) ($linea['cantidad'] ?: 0)];
        })->filter(fn ($linea) => $linea['producto'] !== null);
        $totalCarrito = $carrito->sum(fn ($linea) => round((float) $linea['producto']->precio_venta * $linea['cantidad'], 2));
        $rolesPuntoVenta = auth()->user()->roles()->wherePivot('tenant_id', auth()->user()->tenant_id)->pluck('roles.slug');
        $puedeGestionarVentas = $rolesPuntoVenta->contains('admin') || $rolesPuntoVenta->contains('gerente');
    @endphp

    <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-blue-700 dark:text-blue-300">Caja · Venta nueva</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 dark:text-white sm:text-3xl">Punto de venta</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Escanea los artículos, revisa el carrito y registra el cobro de esta caja.</p>
        </div>
        <div class="flex items-center gap-2">
        <button type="button" wire:click="$set('mostrarOperaciones', true)" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">Ventas y confirmaciones <span class="rounded-full bg-slate-100 px-2 py-0.5 text-xs dark:bg-slate-800">{{ $ventas->total() }}</span></button>
        </div>
    </header>

    @if ($ventaCompletada)
        <section role="status" class="flex flex-col justify-between gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-100 sm:flex-row sm:items-center">
            <div><p class="font-bold">Venta cobrada correctamente</p><p class="mt-1 text-sm">Folio {{ $ventaCompletada['folio'] }} · Total ${{ $ventaCompletada['total'] }} MXN · Cambio ${{ $ventaCompletada['cambio'] }} MXN</p></div>
            <button type="button" wire:click="$set('ventaCompletada', null)" class="self-start rounded-lg border border-emerald-300 px-3 py-1.5 text-xs font-semibold hover:bg-emerald-100 dark:border-emerald-800 dark:hover:bg-emerald-900 sm:self-auto">Cerrar</button>
        </section>
    @endif

    @if($errors->any())
        <div role="alert" class="rounded-xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-200">
            <p class="font-semibold">Revisa la venta antes de continuar</p>
            <ul class="mt-2 list-inside list-disc space-y-1">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if($cortesPendientes->isNotEmpty())
        <section class="space-y-4 rounded-2xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-900 dark:bg-amber-950/30">
            <div><h2 class="font-bold text-amber-950 dark:text-amber-100">Cortes pendientes de revisión</h2><p class="mt-1 text-sm text-amber-900/80 dark:text-amber-200/80">Revisa el turno, compara el efectivo y los comprobantes con el total esperado. Solo se cierra si la diferencia es cero.</p></div>
            @foreach($cortesPendientes as $corte)
                <article wire:key="corte-pendiente-{{ $corte->id }}" class="rounded-xl border border-amber-200 bg-white p-4 dark:border-amber-900 dark:bg-slate-900">
                    <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="font-semibold text-slate-950 dark:text-white">{{ $corte->turno?->usuario?->name ?? 'Vendedor' }} · Solicitud {{ $corte->id }}</p><p class="mt-1 text-xs text-slate-500">Enviada {{ $corte->solicitada_at?->format('d/m/Y H:i') }} · Fondo inicial ${{ number_format((float) ($corte->turno?->fondo_inicial ?? 0), 2) }} MXN</p></div><span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800">Pendiente</span></div>
                    <div class="mt-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-4"><div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-950"><p class="text-xs text-slate-500">Ventas</p><p class="font-bold text-slate-900 dark:text-white">{{ $corte->ventas_confirmadas }} · ${{ number_format((float) $corte->importe_ventas, 2) }}</p></div><div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-950"><p class="text-xs text-slate-500">Canceladas</p><p class="font-bold text-slate-900 dark:text-white">{{ $corte->ventas_canceladas }} · ${{ number_format((float) $corte->importe_cancelado, 2) }}</p></div><div class="rounded-lg bg-slate-50 p-3 dark:bg-slate-950"><p class="text-xs text-slate-500">Pagos registrados</p><p class="font-bold text-slate-900 dark:text-white">${{ number_format(collect($corte->pagos_por_metodo)->sum(), 2) }}</p><p class="mt-1 text-xs text-slate-500">@foreach($corte->pagos_por_metodo ?? [] as $metodo => $total){{ ucfirst($metodo) }} ${{ number_format((float) $total, 2) }}@if(!$loop->last) · @endif @endforeach</p></div><div class="rounded-lg bg-blue-50 p-3 dark:bg-blue-950/40"><p class="text-xs text-blue-700 dark:text-blue-300">Total esperado</p><p class="font-bold text-blue-950 dark:text-white">${{ number_format((float) $corte->total_esperado, 2) }} MXN</p></div></div>
                    <form wire:submit="aprobarCorteCaja({{ $corte->id }})" class="mt-4 grid gap-3 sm:grid-cols-[1fr_auto] sm:items-end"><label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Total conciliado <span class="font-normal text-slate-500">(efectivo + comprobantes de tarjeta/transferencia)</span><input wire:model="totalesConciliados.{{ $corte->id }}" type="number" min="0" step="0.01" required placeholder="0.00" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"></label><button type="submit" class="rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-indigo-800">Verificar y aprobar</button></form>
                    @error('totalesConciliados.'.$corte->id)<p class="mt-2 text-xs text-rose-700">{{ $message }}</p>@enderror
                </article>
            @endforeach
        </section>
    @endif

    @if(!$turnoCaja)
        @if(!$puedeGestionarVentas)
            <div class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm" role="dialog" aria-modal="true" aria-labelledby="abrir-turno-title">
        @endif
        <section class="rounded-2xl border border-blue-200 bg-white p-6 shadow-sm dark:border-blue-900 dark:bg-slate-900">
            <div class="mx-auto max-w-xl text-center"><span class="mx-auto grid size-12 place-items-center rounded-2xl bg-blue-50 text-blue-800 dark:bg-blue-950 dark:text-blue-200"><svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="5" width="18" height="15" rx="2"/><path d="M7 9h10M7 13h4m5 3h2"/></svg></span><h2 id="abrir-turno-title" class="mt-4 text-xl font-bold text-slate-950 dark:text-white">Abre tu turno de caja</h2><p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Registra el fondo que te entrega el encargado. El punto de venta se habilitará cuando quede guardado.</p>
                <form wire:submit="abrirTurnoCaja" class="mx-auto mt-5 grid max-w-sm gap-3 sm:grid-cols-[1fr_auto] sm:items-end"><label class="text-left text-xs font-semibold text-slate-700 dark:text-slate-200">Fondo inicial (MXN)<input wire:model="fondoInicial" type="number" min="0" step="0.01" required placeholder="0.00" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"></label><button type="submit" class="rounded-lg bg-blue-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-blue-800">Iniciar turno</button></form>
                @error('fondoInicial')<p class="mt-2 text-xs text-rose-700">{{ $message }}</p>@enderror
            </div>
        </section>
        @if(!$puedeGestionarVentas)
            </div>
        @endif
    @elseif($turnoCaja->estado === 'solicitada')
        <section role="status" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-950 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100"><h2 class="font-bold">Corte enviado para revisión</h2><p class="mt-1 text-sm">Las ventas están pausadas para este turno hasta que un administrador o gerente apruebe o rechace la solicitud.</p>@if($corteTurnoActual)<p class="mt-2 text-sm">Total esperado: <strong>${{ number_format((float) $corteTurnoActual->total_esperado, 2) }} MXN</strong> · {{ $corteTurnoActual->ventas_confirmadas }} ventas · {{ $corteTurnoActual->ventas_canceladas }} canceladas</p>@endif</section>
    @else
        <section class="rounded-2xl border border-emerald-200 bg-white p-5 shadow-sm dark:border-emerald-900 dark:bg-slate-900">
            <div class="flex flex-wrap items-start justify-between gap-4"><div><h2 class="font-bold text-slate-950 dark:text-white">Turno de caja abierto</h2><p class="mt-1 text-sm text-slate-500">Inició {{ $turnoCaja->iniciada_at?->format('d/m/Y H:i') }} · Fondo inicial ${{ number_format((float) $turnoCaja->fondo_inicial, 2) }} MXN</p></div><button type="button" wire:click="abrirConfirmacionCorte" class="rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-indigo-800">Solicitar corte de caja</button></div>
            <div class="mt-4 grid gap-3 sm:grid-cols-2 lg:grid-cols-4"><div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-950"><p class="text-xs text-slate-500">Ventas confirmadas</p><p class="font-bold text-slate-950 dark:text-white">{{ $ventasConfirmadasTurno->count() }} · ${{ number_format((float) $ventasConfirmadasTurno->sum('total'), 2) }}</p></div><div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-950"><p class="text-xs text-slate-500">Canceladas</p><p class="font-bold text-slate-950 dark:text-white">{{ $ventasCanceladasTurno->count() }} · ${{ number_format((float) $ventasCanceladasTurno->sum('total'), 2) }}</p></div><div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-950"><p class="text-xs text-slate-500">Pagos por método</p><p class="mt-1 text-xs text-slate-700 dark:text-slate-300">@forelse($pagosPorMetodoTurno as $metodo => $total){{ ucfirst($metodo) }} ${{ number_format((float) $total, 2) }}@if(!$loop->last) · @endif @empty Aún sin pagos @endforelse</p></div><div class="rounded-xl bg-blue-50 p-3 dark:bg-blue-950/40"><p class="text-xs text-blue-700 dark:text-blue-300">Total esperado para conciliar</p><p class="font-bold text-blue-950 dark:text-white">${{ number_format($totalEsperadoTurno, 2) }} MXN</p></div></div>
            @if($corteTurnoActual?->estado === 'rechazada')<p class="mt-3 rounded-lg bg-rose-50 p-3 text-sm text-rose-800 dark:bg-rose-950/40 dark:text-rose-200">El último corte no cuadró (diferencia ${{ number_format((float) $corteTurnoActual->diferencia, 2) }}). Corrige el efectivo o los comprobantes y vuelve a solicitarlo.</p>@endif
            <p class="mt-3 text-xs text-slate-500">El total esperado incluye el fondo inicial y pagos de todos los métodos. El supervisor contará el efectivo y conciliará los comprobantes antes de aprobar.</p>
        </section>
    @endif

    @if($turnoCaja?->estado === 'abierta')
    <section class="grid items-start gap-5 xl:grid-cols-[minmax(0,1fr)_360px]">
        <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 p-5 dark:border-slate-800 sm:p-6">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-center">
                    <div><h2 class="font-semibold text-slate-950 dark:text-white">Agregar producto</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Escanea el código o escribe el nombre o SKU en el mismo campo.</p></div>
                </div>
                <div class="mt-5 rounded-xl bg-slate-50 p-4 dark:bg-slate-950">
                    <x-barcode-scanner model="codigoEscaneado" action="buscarCodigo" label="Escanear o escribir producto" placeholder="Código de barras, QR, nombre o SKU…" :camera="false" :submit="false" :live="true" status="Escanea para agregarlo automáticamente o escribe para elegir un producto." />
                    @if (filled($codigoEscaneado))
                        <div class="mt-2 max-h-56 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-sm dark:border-slate-700 dark:bg-slate-900" role="listbox" aria-label="Resultados de productos">
                            @forelse ($productos as $resultado)
                                <button type="button" wire:key="buscar-pos-{{ $resultado->id }}" wire:click="agregarProductoDesdeBusqueda({{ $resultado->id }})" class="flex w-full items-center justify-between gap-3 border-b border-slate-100 px-3 py-2.5 text-left last:border-b-0 hover:bg-blue-50 focus-visible:bg-blue-50 focus-visible:outline-none dark:border-slate-800 dark:hover:bg-slate-800 dark:focus-visible:bg-slate-800" role="option">
                                    <span class="min-w-0"><span class="block truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $resultado->nombre }}</span><span class="mt-0.5 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $resultado->sku }}</span></span>
                                    <span class="shrink-0 text-right"><span class="block text-sm font-bold text-slate-900 dark:text-white">${{ number_format((float) $resultado->precio_venta, 2) }}</span><span class="text-[11px] font-semibold text-blue-700 dark:text-blue-300">Agregar +</span></span>
                                </button>
                            @empty
                                <p class="px-3 py-4 text-sm text-slate-500 dark:text-slate-400">No hay productos con ese nombre o SKU.</p>
                            @endforelse
                        </div>
                    @endif
                    @error('codigoEscaneado')<p class="mt-2 text-sm font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="border-t border-slate-200 p-5 dark:border-slate-800 sm:p-6">
                <div class="mb-4 flex items-end justify-between gap-3">
                    <div><h2 class="font-semibold text-slate-950 dark:text-white">Productos agregados</h2><p class="mt-1 text-xs text-slate-600 dark:text-slate-300">Los artículos escaneados aparecerán aquí.</p></div>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600 dark:bg-slate-800 dark:text-slate-300">{{ $carrito->count() }} {{ $carrito->count() === 1 ? 'producto' : 'productos' }}</span>
                </div>
                @if ($carrito->isNotEmpty())
                    <div class="grid gap-3 sm:grid-cols-2 2xl:grid-cols-3" aria-live="polite">
                        @foreach ($carrito as $indiceArticulo => $articulo)
                            @php($productoAgregado = $articulo['producto'])
                            @php($incrementoCantidad = '1')
                            <article wire:key="producto-agregado-{{ $productoAgregado->id }}-{{ $indiceArticulo }}" class="flex min-h-28 items-center gap-3 rounded-xl border border-emerald-200 bg-white p-4 shadow-sm transition dark:border-emerald-900/70 dark:bg-slate-900">
                                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="m4 7 8-4 8 4v10l-8 4-8-4V7Z"/><path d="m4 7 8 4 8-4M12 11v10"/></svg></span>
                                <div class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-slate-900 dark:text-slate-100">{{ $productoAgregado->nombre }}</span>
                                    <span class="mt-1 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $productoAgregado->sku }}</span>
                                    @if($productoAgregado->especificacion_medida)<span class="mt-0.5 block truncate text-xs text-slate-500 dark:text-slate-400">{{ $productoAgregado->especificacion_medida }}</span>@endif
                                    <div class="mt-2 flex flex-wrap items-end justify-between gap-2">
                                        @if ($productoAgregado->requiere_serie)
                                            <span class="text-xs font-semibold text-emerald-700 dark:text-emerald-300">Cantidad: {{ $articulo['cantidad'] }} {{ $productoAgregado->unidad_medida }}</span>
                                        @else
                                            <label class="block text-xs font-semibold text-emerald-700 dark:text-emerald-300">
                                                Cantidad <span class="sr-only">de {{ $productoAgregado->nombre }}</span>
                                                <span class="mt-1 flex flex-wrap items-center gap-2">
                                                    <input type="number" min="{{ $incrementoCantidad }}" step="{{ $incrementoCantidad }}"
                                                        inputmode="{{ $incrementoCantidad === '1' ? 'numeric' : 'decimal' }}"
                                                        @if ($incrementoCantidad === '1')
                                                            x-data
                                                            x-on:input.capture="if (Number.isFinite($el.valueAsNumber)) { const entero = String(Math.max(1, Math.trunc($el.valueAsNumber))); if ($el.value !== entero) $el.value = entero }"
                                                        @endif
                                                        wire:model.live.debounce.300ms="lineas.{{ $articulo['indice'] }}.cantidad"
                                                        class="w-24 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white" />
                                                    <span>{{ $productoAgregado->unidad_medida }}</span>
                                                </span>
                                            </label>
                                        @endif
                                        <span class="text-sm font-bold text-slate-900 dark:text-white">${{ number_format((float) $productoAgregado->precio_venta * $articulo['cantidad'], 2) }}</span>
                                    </div>
                                    @if ($productoAgregado->requiere_serie)
                                        <label class="mt-3 block text-xs font-semibold text-slate-700 dark:text-slate-200">Unidad serializada
                                            <select wire:model="lineas.{{ $articulo['indice'] }}.unidad_inventario_id" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-2.5 py-2 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                                                <option value="">Selecciona número de serie</option>
                                                @foreach ($unidadesPorProducto->get($productoAgregado->id, collect()) as $unidad)
                                                    <option value="{{ $unidad->id }}">{{ $unidad->numero_serie ?: $unidad->codigo_activo ?: 'Unidad '.$unidad->id }}</option>
                                                @endforeach
                                            </select>
                                        </label>
                                    @endif
                                </div>
                                <button type="button" wire:click="prepararQuitarLinea({{ $articulo['indice'] }})" class="grid size-9 shrink-0 place-items-center rounded-lg border border-slate-200 text-slate-500 transition hover:border-rose-200 hover:bg-rose-50 hover:text-rose-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-600 dark:border-slate-700 dark:text-slate-400 dark:hover:border-rose-900 dark:hover:bg-rose-950/40 dark:hover:text-rose-300" aria-label="Quitar {{ $productoAgregado->nombre }} del carrito">
                                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h16M10 11v6m4-6v6M5 7l1 14h12l1-14M9 7V4h6v3"/></svg>
                                </button>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="flex min-h-40 flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-7 text-center dark:border-slate-700 dark:bg-slate-950">
                        <span class="grid size-11 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200"><svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 5v14m3-14v14m3-14v14m4-14v14m3-14v14m3-14v14"/></svg></span>
                        <p class="mt-3 font-semibold text-slate-800 dark:text-slate-100">Aún no agregas productos</p>
                        <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Escanea un código para que el producto aparezca aquí.</p>
                    </div>
                @endif
            </div>
        </article>

        <aside class="xl:sticky xl:top-40">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="flex items-center justify-between border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                    <div><h2 class="font-semibold text-slate-950 dark:text-white">Venta actual</h2><p class="mt-1 text-xs text-slate-600 dark:text-slate-300">{{ $carrito->count() }} {{ $carrito->count() === 1 ? 'artículo' : 'artículos' }}</p></div>
                    <span class="grid size-9 place-items-center rounded-xl bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M3 4h2l2.2 11.2a2 2 0 0 0 2 1.6h8.9a2 2 0 0 0 2-1.6L22 8H6"/><circle cx="10" cy="20" r="1"/><circle cx="18" cy="20" r="1"/></svg></span>
                </div>

                <div class="border-t border-slate-200 bg-slate-50 p-5 dark:border-slate-800 dark:bg-slate-950">
                    <div class="flex items-center justify-between text-sm text-slate-700 dark:text-slate-200"><span>Subtotal</span><span>${{ number_format($totalCarrito, 2) }}</span></div>
                    <div class="mt-2 flex items-center justify-between text-lg font-bold text-slate-950 dark:text-white"><span>Total</span><span>${{ number_format($totalCarrito, 2) }} <span class="text-xs font-medium">MXN</span></span></div>
                    <div class="mt-5 space-y-3 border-t border-slate-200 pt-4 dark:border-slate-800">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Método de pago
                            <select wire:model.live="metodoPago" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                                <option value="efectivo">Efectivo</option><option value="tarjeta">Tarjeta</option><option value="transferencia">Transferencia</option><option value="otro">Otro</option>
                            </select>
                        </label>
                        @if ($metodoPago === 'efectivo')
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Efectivo recibido
                                <input wire:model.live="importeRecibido" type="number" min="0.01" step="0.01" placeholder="0.00" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-slate-700 dark:bg-slate-900 dark:text-white" />
                            </label>
                            @if (is_numeric($importeRecibido) && (float) $importeRecibido > 0)
                                <div class="flex items-center justify-between rounded-lg bg-white px-3 py-2 text-sm dark:bg-slate-900"><span class="text-slate-600 dark:text-slate-300">Cambio</span><strong class="text-slate-950 dark:text-white">${{ number_format(max(0, (float) $importeRecibido - $totalCarrito), 2) }} MXN</strong></div>
                            @endif
                        @endif
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200">Referencia <span class="font-normal text-slate-500">(opcional)</span>
                            <input wire:model="referenciaPago" placeholder="Folio de autorización o transferencia" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-slate-700 dark:bg-slate-900 dark:text-white" />
                        </label>
                    </div>
                    <button type="button" wire:click="cobrarVenta" wire:loading.attr="disabled" wire:target="cobrarVenta" @disabled($carrito->isEmpty()) class="mt-4 inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-700 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2 disabled:cursor-not-allowed disabled:bg-slate-400 dark:focus-visible:ring-offset-slate-900">
                        <span wire:loading.remove wire:target="cobrarVenta">Cobrar ${{ number_format($totalCarrito, 2) }} MXN</span><span wire:loading wire:target="cobrarVenta">Procesando venta…</span>
                    </button>
                    <p class="mt-2 text-center text-xs text-slate-500 dark:text-slate-400">Cobrar confirma la venta, descuenta existencias y registra el pago en una sola operación.</p>
                </div>
            </div>
        </aside>
    </section>
    @endif

    @if ($mostrarAutorizacionRetiro)
        @php($productoPendienteRetiro = $productos->firstWhere('id', $productoRetiroId))
        <div class="fixed inset-0 z-[80] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm" wire:keydown.escape="cancelarAutorizacionRetiro" wire:click.self="cancelarAutorizacionRetiro" role="dialog" aria-modal="true" aria-labelledby="autorizacion-retiro-title">
            <form wire:submit="autorizarYQuitarLinea" class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-700 dark:bg-slate-900 sm:p-6">
                <div class="flex items-start gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3m-4 4v3"/></svg></span><div><h2 id="autorizacion-retiro-title" class="font-bold text-slate-950 dark:text-white">Autorización de gerencia</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">El gerente o administrador debe estar presente e ingresar sus credenciales para quitar el producto del carrito.</p></div></div>
                <div class="mt-4 rounded-xl bg-slate-50 p-3 text-sm dark:bg-slate-950"><p class="font-semibold text-slate-900 dark:text-white">{{ $productoPendienteRetiro?->nombre ?? 'Producto no disponible' }}</p><p class="mt-0.5 text-slate-600 dark:text-slate-300">{{ $productoPendienteRetiro?->sku }} · Cantidad {{ number_format($cantidadRetiro, 3) }} · ${{ number_format((float) ($productoPendienteRetiro?->precio_venta ?? 0) * $cantidadRetiro, 2) }}</p></div>
                <label class="mt-5 block text-sm font-medium text-slate-800 dark:text-slate-100">Correo del gerente o administrador<input wire:model="correoGerente" type="email" autocomplete="username" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white" /></label>
                <label class="mt-3 block text-sm font-medium text-slate-800 dark:text-slate-100">Contraseña<input wire:model="contrasenaGerente" type="password" autocomplete="new-password" required class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white" /></label>
                @error('contrasenaGerente')<p class="mt-1 text-xs font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                @error('lineaRetiroIndice')<p class="mt-1 text-xs font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                <label class="mt-3 block text-sm font-medium text-slate-800 dark:text-slate-100">Motivo<textarea wire:model="motivoRetiroLinea" rows="2" required minlength="5" maxlength="500" placeholder="Ej. Se escaneó por error" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white"></textarea></label>
                @error('motivoRetiroLinea')<p class="mt-1 text-xs font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                <div class="mt-5 flex justify-end gap-2"><button type="button" wire:click="cancelarAutorizacionRetiro" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">Cancelar</button><button type="submit" wire:loading.attr="disabled" wire:target="autorizarYQuitarLinea" class="rounded-lg bg-rose-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-rose-800 disabled:opacity-60">Autorizar y quitar</button></div>
            </form>
        </div>
    @endif

    @if ($mostrarOperaciones)
    <div class="fixed inset-0 z-[70] flex items-center justify-center bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6" wire:keydown.escape="$set('mostrarOperaciones', false)" wire:click.self="$set('mostrarOperaciones', false)" role="dialog" aria-modal="true" aria-labelledby="operaciones-title">
    <section class="max-h-[92vh] w-full max-w-5xl space-y-4 overflow-y-auto rounded-2xl bg-slate-50 p-4 shadow-2xl dark:bg-slate-950 sm:p-6">
        <div class="sticky top-0 z-10 flex items-start justify-between gap-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-slate-800 dark:bg-slate-900"><div><p class="text-xs font-semibold uppercase tracking-wide text-blue-700 dark:text-blue-300">Operación</p><h2 id="operaciones-title" class="mt-1 text-xl font-bold text-slate-950 dark:text-white">Ventas y confirmaciones</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $puedeGestionarVentas ? 'Consulta ventas, confirma borradores y registra pagos.' : 'Consulta la información de ventas de este punto de venta.' }}</p></div><button type="button" wire:click="$set('mostrarOperaciones', false)" class="grid size-9 shrink-0 place-items-center rounded-lg border border-slate-300 text-slate-600 hover:bg-slate-100 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800" aria-label="Cerrar ventana">✕</button></div>

        <div class="flex flex-wrap items-end justify-between gap-3"><div><p class="text-sm font-semibold text-blue-700 dark:text-blue-300">Operación</p><h2 class="mt-1 text-xl font-bold text-slate-950 dark:text-white">Ventas del turno</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $puedeGestionarVentas ? 'Confirma borradores y registra los pagos de ventas confirmadas.' : 'Consulta folios, productos, importes y estado de las ventas.' }}</p></div><span class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">{{ $ventas->total() }} registros</span></div>
        @forelse($ventas as $venta)
            @php($pagado = (float) $venta->pagos->where('estado', 'pagado')->sum('monto'))
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><h3 class="font-bold text-slate-950 dark:text-white">{{ $venta->folio }}</h3><span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-amber-100 text-amber-900 dark:bg-amber-950 dark:text-amber-200' => $venta->estado === 'borrador', 'bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200' => $venta->estado === 'confirmada', 'bg-slate-100 text-slate-800 dark:bg-slate-800 dark:text-slate-200' => ! in_array($venta->estado, ['borrador', 'confirmada'], true)])>{{ ucfirst($venta->estado) }}</span></div><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $venta->created_at->format('d/m/Y H:i') }} · {{ $venta->usuario?->name }}</p></div>
                    <div class="text-left sm:text-right"><p class="text-xl font-bold text-slate-950 dark:text-white">${{ number_format((float) $venta->total, 2) }} <span class="text-xs font-medium">MXN</span></p><p class="text-xs text-slate-600 dark:text-slate-300">Pagado ${{ number_format($pagado, 2) }}</p></div>
                </div>
                <div class="mt-4 grid gap-2 border-t border-slate-100 pt-3 dark:border-slate-800 sm:grid-cols-2 lg:grid-cols-3">@foreach($venta->detallesVenta as $detalle)<div class="flex justify-between gap-3 text-sm"><span class="min-w-0 truncate text-slate-700 dark:text-slate-200">{{ number_format((float) $detalle->cantidad, 3) }} × {{ $detalle->producto?->nombre ?? 'Producto eliminado' }}</span><span class="shrink-0 font-medium text-slate-900 dark:text-white">${{ number_format((float) $detalle->total, 2) }}</span></div>@endforeach</div>
                @if($venta->estado === 'borrador' && ($puedeGestionarVentas || (int) $venta->usuario_id === (int) auth()->id()))
                    <div class="mt-4 flex flex-wrap justify-end gap-2">@if($puedeGestionarVentas)<button type="button" wire:click="confirmar({{ $venta->id }})" class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-700 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-slate-900">Confirmar y descontar stock</button>@endif<button type="button" wire:click="cancelarVentaBorrador({{ $venta->id }})" class="rounded-lg border border-rose-300 bg-white px-4 py-2.5 text-sm font-semibold text-rose-700 hover:bg-rose-50 dark:border-rose-900 dark:bg-slate-900 dark:text-rose-300 dark:hover:bg-rose-950/40">Cancelar borrador</button></div>
                @elseif($venta->estado === 'confirmada' && $puedeGestionarVentas)
                    <div class="mt-4 rounded-xl bg-slate-50 p-4 dark:bg-slate-950">
                        <p class="mb-3 text-sm font-semibold text-slate-900 dark:text-white">Registrar pago</p>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <label class="text-xs font-medium text-slate-700 dark:text-slate-200">Monto<input wire:model="montoPago" type="number" min="0.01" step="0.01" placeholder="0.00" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-slate-700 dark:bg-slate-900 dark:text-white" /></label>
                            <label class="text-xs font-medium text-slate-700 dark:text-slate-200">Método<select wire:model="metodoPago" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-slate-700 dark:bg-slate-900 dark:text-white"><option value="efectivo">Efectivo</option><option value="tarjeta">Tarjeta</option><option value="transferencia">Transferencia</option><option value="otro">Otro</option></select></label>
                            <label class="text-xs font-medium text-slate-700 dark:text-slate-200">Referencia<input wire:model="referenciaPago" placeholder="Opcional" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-900 focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600/20 dark:border-slate-700 dark:bg-slate-900 dark:text-white" /></label>
                            <button type="button" wire:click="$set('ventaPagoId', {{ $venta->id }})" class="self-end rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">{{ $ventaPagoId === $venta->id ? 'Seleccionada' : 'Elegir venta' }}</button>
                        </div>
                        @if($ventaPagoId === $venta->id)<div class="mt-3 flex justify-end"><button type="button" wire:click="registrarPago" class="rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-emerald-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-emerald-700">Guardar pago</button></div>@endif
                    </div>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-10 text-center dark:border-slate-700 dark:bg-slate-900"><p class="font-semibold text-slate-800 dark:text-slate-100">Todavía no hay ventas</p><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Las ventas de tu turno actual aparecerán aquí.</p></div>
        @endforelse
        <div>{{ $ventas->links() }}</div>
    </section>
    </div>
    @endif
    @if($mostrarConfirmacionCorte)
        <div class="fixed inset-0 z-[90] flex items-center justify-center bg-slate-950/60 p-4 backdrop-blur-sm" wire:keydown.escape.window="cancelarConfirmacionCorte" wire:click.self="cancelarConfirmacionCorte" role="dialog" aria-modal="true" aria-labelledby="confirmar-corte-title">
            <section class="w-full max-w-md rounded-2xl border border-slate-200 bg-white p-5 shadow-2xl dark:border-slate-700 dark:bg-slate-900 sm:p-6">
                <div class="flex items-start gap-3"><span class="grid size-10 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-700 dark:bg-indigo-950 dark:text-indigo-200"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h16v14H4zM8 9h8M8 13h5"/><path d="m15 17 2 2 4-4"/></svg></span><div><h2 id="confirmar-corte-title" class="font-bold text-slate-950 dark:text-white">Enviar corte a revisión</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">El punto de venta se pausará hasta que un administrador o gerente verifique el total. Si no cuadra, el turno volverá a abrirse para corregirlo.</p></div></div>
                <div class="mt-4 rounded-xl bg-slate-50 p-3 text-sm dark:bg-slate-950"><p class="text-slate-600 dark:text-slate-300">Total esperado del turno</p><p class="mt-1 text-xl font-bold text-slate-950 dark:text-white">${{ number_format($totalEsperadoTurno, 2) }} MXN</p><p class="mt-1 text-xs text-slate-500">Incluye fondo inicial y pagos en efectivo, tarjeta, transferencia u otro método. Las ventas canceladas se reportan aparte.</p></div>
                <div class="mt-5 flex justify-end gap-2"><button type="button" wire:click="cancelarConfirmacionCorte" class="rounded-lg border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Seguir vendiendo</button><button type="button" wire:click="solicitarCorteCaja" wire:loading.attr="disabled" class="rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-indigo-800 disabled:opacity-60">Enviar solicitud</button></div>
            </section>
        </div>
    @endif
</div>
