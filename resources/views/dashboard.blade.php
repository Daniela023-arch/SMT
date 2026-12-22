<x-layouts::app :title="'Inicio | '.$tenant->nombre">
    @php
        $brand = $tenant->configuracionTenant?->color_primario ?: '#173d83';
    @endphp

    <div class="space-y-7" style="--tenant-primary: {{ $brand }}">
        <header class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="text-sm font-semibold" style="color: var(--tenant-primary)">
                    @if ($esGerente) Panel de gerente · {{ $sucursalesEnAlcance }} sucursal(es) asignada(s)
                    @elseif ($esAdmin) Administración del tenant
                    @elseif ($esAlmacen) Operación de almacén · {{ $almacenesOperativos->count() }} almacén(es) asignado(s)
                    @else Ferretería multisucursal @endif
                </p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">{{ $esGerente ? 'Panel del gerente' : ($esAlmacen ? 'Panel de almacén' : 'Panel de '.$tenant->nombre) }}</h1>
                <p class="mt-2 text-sm text-slate-500 dark:text-slate-400">
                    @if ($esGerente) Supervisa personal, ventas e inventario únicamente en las sucursales que tienes asignadas.
                    @elseif ($esAdmin && $personalActivo === 0) No tienes personal operativo activo. Puedes encargarte directamente de ventas e inventario desde cada almacén.
                    @elseif ($esAdmin) Supervisa el tenant y entra a ventas o inventario de cualquiera de tus almacenes.
                    @elseif ($esAlmacen) Consulta y opera solo los almacenes que te asignaron.
                    @else Resumen de operación, inventario y actividad reciente. @endif
                </p>
            </div>
            @if ($esAdmin || $esGerente)
                <a href="{{ route('tenant.usuarios') }}" wire:navigate class="inline-flex items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">{{ $personalActivo > 0 ? 'Administrar personal' : 'Agregar personal' }}</a>
            @endif
        </header>

        @if ($esAdmin)
            <div><a href="{{ route('tenant.mi-suscripcion') }}" wire:navigate class="inline-flex rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-white">Administrar mi suscripción</a></div>
        @endif

        @if ($esAdmin && $personalActivo === 0 && ($puedeVerAlmacen || $puedeVerPuntoVenta))
            <section class="flex flex-col justify-between gap-4 rounded-2xl border border-blue-200 bg-blue-50 p-5 dark:border-blue-900 dark:bg-blue-950/40 sm:flex-row sm:items-center">
                <div><h2 class="font-bold text-blue-950 dark:text-blue-100">El administrador está a cargo de la operación</h2><p class="mt-1 text-sm text-blue-900 dark:text-blue-200">Abre el inventario para registrar existencias o entra al punto de venta para atender una compra. Puedes agregar gerente o encargados cuando lo necesites.</p></div>
                <a href="{{ route('establecimientos.index') }}" wire:navigate class="shrink-0 rounded-lg bg-blue-700 px-4 py-2.5 text-center text-sm font-semibold text-white transition hover:bg-blue-800">Ver almacenes</a>
            </section>
        @endif

        @if ($esGerente)
            <section class="rounded-2xl border border-indigo-200 bg-indigo-50 p-5 dark:border-indigo-900 dark:bg-indigo-950/40">
                <h2 class="font-bold text-indigo-950 dark:text-indigo-100">Tu espacio de gerencia</h2>
                <p class="mt-1 text-sm text-indigo-900 dark:text-indigo-200">Puedes organizar al personal y operar las sucursales asignadas. Los planes, cobros y configuración general siguen bajo control del administrador del tenant.</p>
            </section>
        @endif

        @if($esAdmin)
            <section class="space-y-4" aria-label="Resumen del negocio">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-slate-950 dark:text-white">Resumen del negocio</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">
                            @if($desde) Del {{ $desde->format('d/m/Y') }} al {{ $ahora->format('d/m/Y') }} @else Todo el tiempo @endif · Todas las sucursales
                        </p>
                    </div>
                </div>
                <div class="flex flex-wrap gap-2" role="group" aria-label="Filtrar resumen por periodo">
                    @foreach(['hoy' => 'Hoy', 'semana' => 'Últimos 7 días', 'mes' => 'Este mes', 'todos' => 'Todo el tiempo'] as $valor => $nombre)
                        <a href="{{ route('dashboard', ['periodo' => $valor]) }}" wire:navigate @if($periodo === $valor) aria-current="true" @endif class="rounded-full border px-4 py-2.5 text-sm font-semibold transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500 focus-visible:ring-offset-2 {{ $periodo === $valor ? 'border-blue-700 bg-blue-700 text-white' : 'border-slate-200 bg-white text-slate-600 hover:border-blue-300 hover:bg-blue-50 hover:text-blue-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800' }}">{{ $nombre }}</a>
                    @endforeach
                </div>
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-5">
                    @foreach ([
                        ['Productos activos', number_format($totalProductos), 'Catálogo actual', '▦'],
                        ['Movimientos', number_format($movimientosPeriodo), $etiquetaPeriodo, '↗'],
                        ['Ventas confirmadas', number_format($resumenVentas), '$'.number_format($importeVentas, 2).' MXN', '$'],
                        ['Cancelaciones', number_format($resumenCancelaciones), '$'.number_format($importeCancelaciones, 2).' MXN', '×'],
                        ['Compras', number_format($resumenCompras), '$'.number_format($importeCompras, 2).' MXN', '▣'],
                    ] as [$label, $value, $caption, $icon])
                        <article class="min-w-0 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <div class="flex items-start justify-between gap-2"><p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $label }}</p><span class="grid size-9 shrink-0 place-items-center rounded-xl text-lg" style="background: color-mix(in srgb, var(--tenant-primary) 10%, white); color: var(--tenant-primary)" aria-hidden="true">{{ $icon }}</span></div>
                            <p class="mt-3 text-2xl font-bold tracking-tight text-slate-950 dark:text-white">{{ $value }}</p>
                            <p class="mt-1 text-xs font-medium text-slate-500 dark:text-slate-400">{{ $caption }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif

        @if(!$esAdmin && ($puedeVerAlmacen || ($puedeVerPuntoVenta && ! $esAlmacen)))<section aria-label="Indicadores principales" class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @if($puedeVerAlmacen)
            @foreach ([
                ['Registros en catálogo', number_format($totalProductos), 'Productos activos', '▦'],
                ['Movimientos registrados', number_format($movimientos->count()), 'Actividad reciente de inventario', '↗'],
            ] as [$label, $value, $caption, $icon])
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-4">
                        <div>
                            <p class="text-sm font-medium text-slate-500 dark:text-slate-400">{{ $label }}</p>
                            <p class="mt-3 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">{{ $value }}</p>
                            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $caption }}</p>
                        </div>
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl text-xl" style="background: color-mix(in srgb, var(--tenant-primary) 10%, white); color: var(--tenant-primary)" aria-hidden="true">{{ $icon }}</span>
                    </div>
                </article>
            @endforeach
            @endif
            @if($puedeVerPuntoVenta && ! $esAlmacen)
                <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                    <div class="flex items-start justify-between gap-4"><div><p class="text-sm font-medium text-slate-500 dark:text-slate-400">Ventas confirmadas hoy</p><p class="mt-3 text-3xl font-bold tracking-tight text-slate-900 dark:text-white">{{ number_format($ventasHoyCantidad) }}</p><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">${{ number_format($ventasHoyTotal, 2) }} MXN</p></div><span class="grid size-11 shrink-0 place-items-center rounded-xl text-xl" style="background: color-mix(in srgb, var(--tenant-primary) 10%, white); color: var(--tenant-primary)" aria-hidden="true">$</span></div>
                </article>
            @endif
        </section>@endif

        @if($esAdmin)
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900" aria-label="Último corte de caja">
                <div class="flex flex-wrap items-start justify-between gap-3"><div><h2 class="font-bold text-slate-950 dark:text-white">Último corte de caja</h2><p class="mt-1 text-sm text-slate-500">Resultado más reciente de todas las sucursales.</p></div>@if($ultimoCorte)<span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700">{{ ucfirst($ultimoCorte->estado) }}</span>@endif</div>
                @if($ultimoCorte)
                    <p class="mt-4 text-sm text-slate-500">Almacén: {{ $ultimoCorte->turno?->almacen?->nombre ?? 'Sin nombre' }}</p>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ([['Fondo inicial', '$'.number_format((float) ($ultimoCorte->turno?->fondo_inicial ?? 0), 2).' MXN'], ['Ventas confirmadas', $ultimoCorte->ventas_confirmadas.' · $'.number_format((float) $ultimoCorte->importe_ventas, 2)], ['Canceladas', $ultimoCorte->ventas_canceladas.' · $'.number_format((float) $ultimoCorte->importe_cancelado, 2)], ['Total esperado', '$'.number_format((float) $ultimoCorte->total_esperado, 2).' MXN'], ['Total conciliado', $ultimoCorte->total_contado !== null ? '$'.number_format((float) $ultimoCorte->total_contado, 2).' MXN' : 'Pendiente de revisión'], ['Diferencia', $ultimoCorte->diferencia !== null ? '$'.number_format((float) $ultimoCorte->diferencia, 2).' MXN' : 'Pendiente']] as [$titulo, $valor])
                            <div class="rounded-xl bg-slate-50 p-3 dark:bg-slate-950"><p class="text-xs font-semibold text-slate-500">{{ $titulo }}</p><p class="mt-1 font-bold text-slate-950 dark:text-white">{{ $valor }}</p></div>
                        @endforeach
                    </div>
                    <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">Pagos: @forelse($ultimoCorte->pagos_por_metodo ?? [] as $metodo => $monto){{ ucfirst($metodo) }} ${{ number_format((float) $monto, 2) }}@if(!$loop->last) · @endif @empty Sin pagos @endforelse</p>
                    <p class="mt-2 text-xs text-slate-500">Solicitó {{ $ultimoCorte->turno?->usuario?->name ?? 'Usuario eliminado' }} · {{ $ultimoCorte->solicitada_at?->format('d/m/Y H:i') }}@if($ultimoCorte->revisada_at) · Revisó {{ $ultimoCorte->revisor?->name ?? 'Usuario eliminado' }} el {{ $ultimoCorte->revisada_at->format('d/m/Y H:i') }}@endif</p>
                @else
                    <p class="mt-4 text-sm text-slate-500">Aún no hay cortes de caja registrados.</p>
                @endif
            </section>
        @endif

        @if($puedeVerAlmacen)<section aria-label="Resumen de operación" class="space-y-4">
            <div><h2 class="text-lg font-bold text-slate-950 dark:text-white">Resumen de operación</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Consulta las alertas y los movimientos recientes.</p></div>
            <div class="grid gap-5 lg:grid-cols-2">
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                <div class="mb-4 flex items-start justify-between gap-3">
                    <div>
                        <h2 class="font-semibold text-slate-900 dark:text-white">Artículos que requieren atención</h2>
                        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Productos en el mínimo o por debajo de su existencia mínima.</p>
                    </div>
                    @if($puedeVerAlmacen)<a href="{{ route('establecimientos.index') }}" wire:navigate class="shrink-0 text-sm font-semibold hover:underline" style="color: var(--tenant-primary)">Ver inventarios</a>@endif
                </div>
                @forelse ($productosBajoStock as $producto)
                    <div class="flex items-center justify-between gap-4 border-t border-slate-100 py-3 dark:border-slate-800">
                        <div class="min-w-0"><p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $producto->nombre }}</p><p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ $producto->sku }}</p></div>
                        <div class="shrink-0 text-right"><p class="text-sm font-semibold text-amber-700 dark:text-amber-300">{{ number_format((float) $producto->existencia_actual, 0) }} disponibles</p><p class="text-xs text-slate-500 dark:text-slate-400">Mínimo {{ number_format((float) $producto->stock_minimo, 0) }}</p></div>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center dark:border-slate-700 dark:bg-slate-950"><p class="text-sm font-medium text-slate-700 dark:text-slate-200">Sin alertas de stock.</p><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">No hay productos activos debajo de su mínimo.</p></div>
                @endforelse
            </article>

            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
                <div class="mb-4"><h2 class="font-semibold text-slate-900 dark:text-white">Movimientos recientes</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Entradas, salidas y otros movimientos del negocio.</p></div>
                @forelse ($movimientos as $movimiento)
                    <div class="flex items-center gap-3 border-t border-slate-100 py-3 dark:border-slate-800">
                        <span class="grid size-9 shrink-0 place-items-center rounded-full text-sm font-bold" style="background: color-mix(in srgb, var(--tenant-primary) 10%, white); color: var(--tenant-primary)" aria-hidden="true">{{ strtoupper(substr($movimiento->tipo, 0, 1)) }}</span>
                        <div class="min-w-0 flex-1"><p class="truncate text-sm font-medium text-slate-800 dark:text-slate-100">{{ $movimiento->producto?->nombre ?? 'Producto eliminado' }}</p><p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">{{ str_replace('_', ' ', ucfirst($movimiento->tipo)) }} · {{ $movimiento->created_at?->diffForHumans() }}</p></div>
                        <span class="shrink-0 text-sm font-semibold text-slate-700 dark:text-slate-200">{{ number_format((float) $movimiento->cantidad, 0) }}</span>
                    </div>
                @empty
                    <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center dark:border-slate-700 dark:bg-slate-950"><p class="text-sm font-medium text-slate-700 dark:text-slate-200">Aún no hay operaciones.</p><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Los movimientos aparecerán aquí cuando se registren.</p></div>
                @endforelse
            </article>
            </div>
        </section>@endif

        @if (($esAdmin || $esGerente || $esAlmacen) && ($puedeVerAlmacen || $puedeVerPuntoVenta))
            <section class="space-y-4">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div><h2 class="text-lg font-bold text-slate-950 dark:text-white">{{ $esGerente ? 'Operación de tus sucursales' : ($esAlmacen ? 'Mis almacenes asignados' : 'Ventas e inventario por almacén') }}</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $esAlmacen ? 'Elige el almacén en el que vas a trabajar.' : 'Entra directamente a la caja o al inventario de una ubicación.' }}</p></div>
                    <span class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200">{{ $almacenesOperativos->count() }} almacén(es)</span>
                </div>
                @forelse ($almacenesOperativos as $almacen)
                    <article class="flex flex-col justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:flex-row sm:items-center">
                        <div><p class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400">{{ $almacen->establecimiento?->nombre }}</p><h3 class="mt-1 font-bold text-slate-950 dark:text-white">{{ $almacen->nombre }}</h3><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Código {{ $almacen->codigo }}</p></div>
                        <div class="flex flex-wrap gap-2">
                            @if($puedeVerAlmacen)<a href="{{ route('inventario.show', [$almacen->establecimiento_id, $almacen->id]) }}" wire:navigate class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800">Abrir inventario</a>@endif
                            @if ($puedeVerPuntoVenta && ($esAdmin || $esGerente))
                                <a href="{{ route('ventas.index', [$almacen->establecimiento_id, $almacen->id]) }}" wire:navigate class="inline-flex items-center justify-center rounded-lg bg-emerald-700 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-800">Abrir punto de venta</a>
                            @endif
                        </div>
                    </article>
                @empty
                    <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-9 text-center dark:border-slate-700 dark:bg-slate-900"><p class="font-semibold text-slate-800 dark:text-slate-100">Aún no hay almacenes disponibles</p><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $esGerente ? 'Puedes agregar un almacén a tus sucursales asignadas. Si no aparece la sucursal, pide al administrador que te la asigne.' : 'Crea una sucursal y su almacén desde Sucursales para empezar a operar.' }}</p>@if ($esAdmin || $esGerente)<a href="{{ route('establecimientos.index') }}" wire:navigate class="mt-4 inline-flex rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white">{{ $esGerente ? 'Administrar mis sucursales' : 'Configurar sucursales' }}</a>@endif</div>
                @endforelse
            </section>
        @endif


    </div>
</x-layouts::app>
