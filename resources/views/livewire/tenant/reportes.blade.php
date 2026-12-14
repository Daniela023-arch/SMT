<style>
    .report-print-header, .report-print-footer, .report-print-note { display: none; }
    .report-chart-data { display: none; }
    .report-close-print-only { display: none; }
    @media print {
        @page {
            size: A4 landscape;
            margin: 12mm 13mm 16mm;
            @bottom-left { content: "MULTIVERSE · Reporte operativo"; color: #64748b; font: 8pt sans-serif; }
            @bottom-right { content: "Página " counter(page); color: #64748b; font: 8pt sans-serif; }
        }
        html, body { background: #fff !important; color: #172033 !important; font-family: Arial, sans-serif !important; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .multiverse-workspace-header, .no-print, .tornillo-asistente, [role="status"], .report-screen-header { display: none !important; }
        .report-print-hide { display: none !important; }
        .report-close-screen-only { display: none !important; }
        .report-close-print-only { display: block !important; }
        .multiverse-workspace-main { max-width: none !important; min-height: 0 !important; margin: 0 !important; padding: 0 !important; }
        #tenant-report-content { max-width: none !important; display: block !important; color: #172033 !important; }
        #tenant-report-content > * + * { margin-top: 10px !important; }
        .report-print-header { display: flex !important; align-items: center; justify-content: space-between; gap: 18px; border-bottom: 2px solid #244cce; padding: 0 0 10px; margin-bottom: 12px; }
        .report-print-brand { display: flex; align-items: center; gap: 14px; }
        .report-print-brand img { width: 30px !important; height: 30px !important; object-fit: contain; }
        .report-print-brand > span { white-space: nowrap; }
        .report-print-brand > span > span { color: #101d38 !important; font-size: 10pt !important; }
        .report-print-tenant { border-left: 1px solid #d7deeb; padding-left: 14px; color: #334155 !important; font-size: 10pt !important; font-weight: 700; }
        .report-print-kicker { margin-bottom: 3px; color: #3157ca !important; font-size: 8pt !important; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
        .report-print-title { color: #0f172a !important; font-size: 16pt !important; font-weight: 700; line-height: 1.15; letter-spacing: -.02em; }
        .report-print-meta { display: block !important; margin-top: 5px; color: #475569 !important; font-size: 8.5pt !important; }
        .report-summary { display: grid !important; grid-template-columns: repeat(4, minmax(0, 1fr)) !important; gap: 10px !important; margin: 12px 0 !important; }
        .report-kpi { min-height: 80px; border: 1px solid #d8e0ed !important; border-top: 3px solid #244cce !important; border-radius: 9px !important; padding: 10px 13px !important; background: #f8faff !important; }
        .report-kpi-profit { border-top-color: #07825c !important; background: #f3fbf7 !important; }
        .report-kpi-purchases { border-top-color: #d37b19 !important; background: #fffaf2 !important; }
        .report-kpi-stock { border-top-color: #50627f !important; background: #f7f9fc !important; }
        .report-kpi p:first-child { color: #53627b !important; font-size: 8pt !important; text-transform: uppercase; letter-spacing: .04em; }
        .report-kpi p:nth-child(2) { margin-top: 6px !important; font-size: 16pt !important; line-height: 1.1; color: #111827 !important; }
        .report-kpi-profit p:nth-child(2) { color: #087653 !important; }
        .report-kpi p:last-child { margin-top: 4px !important; font-size: 8pt !important; color: #526079 !important; }
        .report-chart { margin-top: 12px !important; }
        .report-cash-close { break-inside: avoid; margin-top: 10px !important; }
        .report-cash-close .report-close-values { display: grid !important; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 8px; }
        .report-cash-close .report-close-value { border: 1px solid #d8e0ed; border-radius: 7px; background: #f8faff; padding: 8px 10px; }
        .report-cash-close .report-close-value p:first-child { color: #53627b !important; font-size: 7pt !important; text-transform: uppercase; }
        .report-cash-close .report-close-value p:last-child { margin-top: 4px; color: #15213a !important; font-size: 13pt !important; font-weight: 700; }
        .report-cash-close .report-close-value .report-difference-negative { color: #b42318 !important; }
        .report-cash-close .report-close-value .report-difference-positive { color: #9a6700 !important; }
        .report-cash-close .report-close-value .report-difference-zero { color: #087653 !important; }
        .report-cost-note { padding: 6px 9px !important; border-color: #efd28f !important; background: #fff9e9 !important; color: #72500b !important; font-size: 7.5pt !important; }
        .report-chart-head { padding: 9px 13px !important; border-bottom: 1px solid #d8e0ed !important; background: #f6f8fc !important; }
        .report-chart-plot { height: 115px !important; padding: 8px 12px 5px !important; gap: 10px !important; background-image: linear-gradient(to top, #e6ebf3 1px, transparent 1px) !important; background-size: 100% 25% !important; }
        .report-chart-group { max-width: 70px; }
        .report-chart-bars { gap: 3px !important; }
        .report-chart-bar { border-radius: 3px 3px 0 0 !important; }
        .report-chart-bar.bg-blue-600 { background: #315ee8 !important; }
        .report-chart-bar.bg-emerald-600 { background: #07825c !important; }
        .report-chart-label { margin-top: 4px !important; color: #475569 !important; font-size: 7pt !important; }
        .report-chart-data { display: none !important; }
        .report-card { break-inside: auto; box-shadow: none !important; border: 1px solid #d8e0ed !important; border-radius: 8px !important; margin-top: 14px !important; background: #fff !important; overflow: visible !important; }
        .report-card > div:first-child { break-after: avoid; }
        .report-card thead { break-after: avoid; }
        .report-card tbody tr { break-inside: avoid; }
        .report-card > div:first-child { padding: 8px 12px !important; border-color: #d8e0ed !important; background: #f6f8fc !important; }
        .report-card h2 { color: #10244d !important; font-size: 10pt !important; }
        .report-card > div:first-child p { margin-top: 2px !important; font-size: 7.5pt !important; }
        .report-card p, .report-card td { color: #263449 !important; }
        .report-table-wrap { overflow: visible !important; }
        table { width: 100% !important; border-collapse: collapse !important; font-size: 8pt !important; }
        thead { display: table-header-group; }
        th { padding: 6px 8px !important; border-bottom: 1px solid #cbd5e1 !important; background: #edf2fa !important; color: #334155 !important; font-size: 7.5pt !important; }
        td { padding: 5px 8px !important; border-bottom: 1px solid #e6ebf2 !important; }
        tr { break-inside: avoid; }
        .report-page-break { break-before: auto; }
        .report-print-note { display: block !important; margin: 10px 0 0; color: #64748b !important; font-size: 8pt !important; line-height: 1.45; }
        .report-period-line { display: none !important; }
        .report-print-footer { display: none !important; }
    }
</style>

<div class="mx-auto max-w-7xl space-y-6" id="tenant-report-content">
    <div class="report-print-header">
        <div class="report-print-brand">
            <x-multiverse-logo alt="MULTIVERSE" />
            <p class="report-print-tenant">{{ auth()->user()->tenant?->nombre ?? 'Espacio de trabajo' }}</p>
        </div>
        <div class="text-right">
            <p class="report-print-kicker">Reporte administrativo</p>
            <h1 class="report-print-title">Reporte operativo</h1>
            <p class="report-print-meta">Periodo: {{ \Illuminate\Support\Carbon::parse($desdeReporte)->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($hastaReporte)->format('d/m/Y') }}</p>
            <p class="report-print-meta">{{ $almacenSeleccionado ? $almacenSeleccionado->establecimiento?->nombre.' · '.$almacenSeleccionado->nombre : 'Todos los almacenes permitidos' }} · {{ $resumenFiltros ?: 'Todas las operaciones' }} · Generado {{ now()->format('d/m/Y H:i') }}</p>
        </div>
    </div>
    <p class="report-print-note">Este documento muestra las filas visibles de cada tabla con los filtros y páginas seleccionados.</p>
    <header class="report-screen-header flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-blue-700 dark:text-blue-300">{{ auth()->user()->tenant?->nombre ?? 'MULTIVERSE' }}</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950 dark:text-white">Reportes operativos</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Consulta qué vendiste, qué compraste y cómo cambió el inventario.</p>
        </div>
        <div class="no-print flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-800">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v7H7z"/><path d="M18 11h.01"/></svg>
                Exportar a PDF
            </button>
        </div>
    </header>

    <form method="GET" action="{{ route('tenant.reportes') }}" wire:submit="aplicarFiltros" class="no-print rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:p-6">
        <input type="hidden" name="filtrar" value="1">
        <div class="mb-5 flex flex-wrap items-start justify-between gap-3 border-b border-slate-100 pb-4 dark:border-slate-800">
            <div><h2 class="text-lg font-bold text-slate-950 dark:text-white">¿Qué quieres consultar?</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">1. Elige las fechas y la sucursal. 2. Si necesitas más detalle, abre Más filtros. 3. Pulsa Aplicar filtros.</p></div>
            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-semibold text-blue-700 dark:bg-blue-950 dark:text-blue-300">Filtros del reporte</span>
        </div>
        <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4 sm:items-end">
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Desde
                <input type="date" wire:model="desdeFiltro" name="desdeFiltro" value="{{ $desdeFiltro }}" max="{{ now()->toDateString() }}" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                @error('desdeFiltro')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Hasta
                <input type="date" wire:model="hastaFiltro" name="hastaFiltro" value="{{ $hastaFiltro }}" max="{{ now()->toDateString() }}" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                @error('hastaFiltro')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Almacén / sucursal
                <select wire:model="almacenFiltro" name="almacenFiltro" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    <option value="">Todos los asignados</option>
                    @foreach($almacenes as $almacen)<option value="{{ $almacen->id }}" @selected((string) $almacenFiltro === (string) $almacen->id)>{{ $almacen->establecimiento?->nombre }} · {{ $almacen->nombre }}</option>@endforeach
                </select>
            </label>
        </div>
        <details class="mt-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700 dark:bg-slate-950/50" @if($categoriaFiltro || $proveedorFiltro || $metodoPagoFiltro || $productoFiltro || $vendedorFiltro || $tipoMovimientoFiltro || $estadoVentaFiltro !== 'todas' || $folioFiltro) open @endif>
            <summary class="cursor-pointer text-sm font-bold text-slate-800 dark:text-slate-100">Más filtros: producto, proveedor, vendedor y movimiento</summary>
            <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Por ejemplo: elige un vendedor para sus ventas o un proveedor para sus compras.</p>
            <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Categoría de producto
                <select wire:model="categoriaFiltro" name="categoriaFiltro" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"><option value="">Todas las categorías</option>@foreach($categorias as $categoria)<option value="{{ $categoria->id }}" @selected((string) $categoriaFiltro === (string) $categoria->id)>{{ $categoria->nombre }}</option>@endforeach</select>
            </label>
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Proveedor
                <select wire:model="proveedorFiltro" name="proveedorFiltro" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"><option value="">Todos los proveedores</option>@foreach($proveedores as $proveedor)<option value="{{ $proveedor->id }}" @selected((string) $proveedorFiltro === (string) $proveedor->id)>{{ $proveedor->nombre }}</option>@endforeach</select>
            </label>
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Forma de pago
                <select wire:model="metodoPagoFiltro" name="metodoPagoFiltro" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"><option value="">Todas las formas de pago</option><option value="efectivo" @selected($metodoPagoFiltro === 'efectivo')>Efectivo</option><option value="tarjeta" @selected($metodoPagoFiltro === 'tarjeta')>Tarjeta</option><option value="transferencia" @selected($metodoPagoFiltro === 'transferencia')>Transferencia</option><option value="otro" @selected($metodoPagoFiltro === 'otro')>Otro</option></select>
            </label>
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Estado de venta
                <select wire:model="estadoVentaFiltro" name="estadoVentaFiltro" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"><option value="todas" @selected($estadoVentaFiltro === 'todas')>Ventas y cancelaciones</option><option value="confirmada" @selected($estadoVentaFiltro === 'confirmada')>Solo ventas confirmadas</option><option value="cancelada" @selected($estadoVentaFiltro === 'cancelada')>Solo cancelaciones</option></select>
            </label>
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Producto<select wire:model="productoFiltro" name="productoFiltro" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"><option value="">Todos los productos</option>@foreach($productosFiltro as $producto)<option value="{{ $producto->id }}" @selected((string) $productoFiltro === (string) $producto->id)>{{ $producto->nombre }} · {{ $producto->sku }}</option>@endforeach</select></label>
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Vendedor<select wire:model="vendedorFiltro" name="vendedorFiltro" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"><option value="">Todos los vendedores</option>@foreach($vendedoresFiltro as $vendedor)<option value="{{ $vendedor->id }}" @selected((string) $vendedorFiltro === (string) $vendedor->id)>{{ $vendedor->name }}</option>@endforeach</select></label>
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Movimiento de inventario<select wire:model="tipoMovimientoFiltro" name="tipoMovimientoFiltro" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white"><option value="">Todos los movimientos</option><option value="entradas" @selected($tipoMovimientoFiltro === 'entradas')>Solo entradas</option><option value="salidas" @selected($tipoMovimientoFiltro === 'salidas')>Solo salidas</option></select></label>
        </div>
        <div class="mt-5 grid gap-4 rounded-2xl border border-slate-200 bg-slate-50/80 p-4 dark:border-slate-700 dark:bg-slate-950/70 md:grid-cols-[minmax(0,1fr)_auto] md:items-center">
            <div class="min-w-0">
                <label for="report-folio-filter" class="text-sm font-semibold text-slate-800 dark:text-slate-100">Búsqueda rápida por folio</label>
                <div class="relative mt-2 max-w-2xl">
                    <svg viewBox="0 0 24 24" class="pointer-events-none absolute left-3 top-1/2 size-5 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.8"/><path d="m16 16 4.5 4.5"/></svg>
                    <input id="report-folio-filter" type="search" wire:model="folioFiltro" name="folioFiltro" value="{{ $folioFiltro }}" maxlength="80" placeholder="Escribe un folio de venta o compra" class="w-full rounded-xl border border-slate-300 bg-white py-3 pl-10 pr-4 text-sm placeholder:text-slate-400 focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100 dark:border-slate-700 dark:bg-slate-900 dark:text-white dark:focus:ring-blue-950">
                </div>
            </div>
            <p class="text-xs leading-5 text-slate-500 dark:text-slate-400 md:max-w-56">Busca por folio dentro de las fechas y la sucursal seleccionadas.</p>
        </div>
        <p class="mt-3 text-xs leading-5 text-slate-500 dark:text-slate-400">Producto y categoría buscan operaciones que contienen esos artículos. Proveedor solo filtra compras; vendedor, forma de pago y estado solo filtran ventas. El tipo de movimiento solo filtra inventario. Los importes de ventas y compras corresponden a la operación completa.</p>
        </details>
        @error('productoFiltro')<p role="alert" class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
        @error('vendedorFiltro')<p role="alert" class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
        @error('tipoMovimientoFiltro')<p role="alert" class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
        @error('almacenFiltro')<p class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
        @error('categoriaFiltro')<p class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
        @error('proveedorFiltro')<p class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
        @error('metodoPagoFiltro')<p class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
        @error('folioFiltro')<p class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
        @error('estadoVentaFiltro')<p class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
        @error('rango')<p class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
        <div class="mt-5 flex flex-col gap-4 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center sm:justify-between">
            <div class="min-w-0 text-xs leading-5 text-slate-500 dark:text-slate-400">
                @if($filtrosPendientes)
                    <p class="font-medium text-amber-700 dark:text-amber-300">Hay cambios sin aplicar; el reporte mantiene los filtros anteriores.</p>
                @else
                    <p>Periodo: {{ \Illuminate\Support\Carbon::parse($desde)->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($hasta)->format('d/m/Y') }} · {{ $almacenSeleccionado ? $almacenSeleccionado->establecimiento?->nombre.' · '.$almacenSeleccionado->nombre : 'Todos los almacenes asignados' }}</p>
                    @if($resumenFiltros !== '')<p class="mt-1">{{ $resumenFiltros }}</p>@endif
                @endif
            </div>
            <div class="flex shrink-0 flex-wrap justify-end gap-2">
                <a href="{{ route('tenant.reportes') }}" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Restablecer</a>
                <button type="submit" wire:loading.attr="disabled" wire:target="aplicarFiltros" class="inline-flex items-center gap-2 rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 disabled:opacity-60">
                    <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h16l-6.5 7.5V19l-3 1v-7.5L4 5Z"/></svg>
                    <span wire:loading.remove wire:target="aplicarFiltros">Aplicar filtros</span><span wire:loading wire:target="aplicarFiltros">Aplicando…</span>
                </button>
            </div>
        </div>
    </form>

    <div class="report-period-line hidden print:block">
        <p class="text-sm text-slate-600">Periodo: {{ \Illuminate\Support\Carbon::parse($desdeReporte)->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($hastaReporte)->format('d/m/Y') }} · Generado {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    <nav class="no-print flex flex-wrap gap-2 text-xs font-semibold text-blue-700 dark:text-blue-300" aria-label="Ir a una sección del reporte">
        @if($verVentas && $tipoMovimiento === '' && $proveedorId === '')<a href="#reporte-ventas" class="rounded-lg bg-blue-50 px-3 py-2 dark:bg-blue-950">Ventas</a>@endif
        @if($verAlmacen && $tipoMovimiento === '' && $vendedorId === '' && $metodoPago === '' && $estadoVenta === 'todas')<a href="#reporte-compras" class="rounded-lg bg-blue-50 px-3 py-2 dark:bg-blue-950">Compras</a>@endif
        @if($verAlmacen && $proveedorId === '' && $vendedorId === '' && $metodoPago === '' && $estadoVenta === 'todas' && $folio === '')<a href="#reporte-movimientos" class="rounded-lg bg-blue-50 px-3 py-2 dark:bg-blue-950">Movimientos</a>@endif
    </nav>

    @if($verVentas && $tipoMovimiento === '' && $proveedorId === '')
        <section id="reporte-ventas" class="report-card report-page-break scroll-mt-40 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h2 class="font-bold text-slate-950 dark:text-white">Ventas y cancelaciones</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Muestra las 10 operaciones más recientes que coinciden con los filtros. El estado indica si la venta se confirmó o canceló.</p></div>
            <div class="report-table-wrap overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400"><tr><th class="px-5 py-3">Fecha</th><th class="px-5 py-3">Folio</th><th class="px-5 py-3">Estado</th><th class="px-5 py-3">Sucursal / almacén</th><th class="px-5 py-3">Atendió</th><th class="px-5 py-3 text-right">Total</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">@forelse($ventas as $venta)<tr><td class="whitespace-nowrap px-5 py-3">{{ $venta->created_at?->format('d/m/Y H:i') }}</td><td class="px-5 py-3 font-semibold">{{ $venta->folio }}</td><td class="px-5 py-3"><span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200' => $venta->estado === 'confirmada', 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-200' => $venta->estado === 'cancelada'])>{{ $venta->estado === 'confirmada' ? 'Confirmada' : 'Cancelada' }}</span></td><td class="px-5 py-3">{{ $venta->establecimiento?->nombre }} · {{ $venta->almacen?->nombre }}</td><td class="px-5 py-3">{{ $venta->usuario?->name ?? 'Usuario eliminado' }}</td><td class="whitespace-nowrap px-5 py-3 text-right font-semibold">${{ number_format((float) $venta->total, 2) }}</td></tr>@empty<tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No hay operaciones con estos filtros.</td></tr>@endforelse</tbody></table></div>
        </section>
    @endif

    @if($verAlmacen && $tipoMovimiento === '' && $vendedorId === '' && $metodoPago === '' && $estadoVenta === 'todas')
        <section id="reporte-compras" class="report-card report-page-break scroll-mt-40 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h2 class="font-bold text-slate-950 dark:text-white">Compras registradas</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Consulta cuándo se compró, a qué proveedor y cuánto se gastó. Usa las páginas para ver más compras.</p></div>
            <div class="report-table-wrap overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400"><tr><th class="px-5 py-3">Fecha / folio</th><th class="px-5 py-3">Proveedor</th><th class="px-5 py-3">Almacén</th><th class="px-5 py-3">Productos</th><th class="px-5 py-3 text-right">Gasto</th><th class="px-5 py-3">Registró</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">@forelse($compras ?? [] as $compra)<tr class="align-top"><td class="whitespace-nowrap px-5 py-3"><span class="font-semibold">{{ $compra->folio }}</span><span class="block text-xs text-slate-500">{{ $compra->fecha_compra?->format('d/m/Y') }}</span></td><td class="px-5 py-3">{{ $compra->proveedor?->nombre ?? 'Sin proveedor' }}</td><td class="px-5 py-3">{{ $compra->almacen?->nombre }}</td><td class="px-5 py-3"><ul class="space-y-1">@foreach($compra->detalles as $detalle)<li>{{ rtrim(rtrim(number_format((float) $detalle->cantidad, 4, '.', ','), '0'), '.') }} × {{ $detalle->producto?->nombre ?? 'Producto eliminado' }} <span class="text-slate-500">· ${{ number_format((float) $detalle->costo_unitario, 2) }} c/u</span></li>@endforeach</ul></td><td class="whitespace-nowrap px-5 py-3 text-right font-semibold">${{ number_format((float) $compra->subtotal, 2) }}</td><td class="px-5 py-3">{{ $compra->usuario?->name ?? 'Usuario eliminado' }}</td></tr>@empty<tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No hubo compras en este periodo.</td></tr>@endforelse</tbody></table></div>
            @if($compras)<div class="no-print px-5 py-4">{{ $compras->links(data: ['scrollTo' => false]) }}</div>@endif
        </section>

    @endif
    @if($verAlmacen && $proveedorId === '' && $vendedorId === '' && $metodoPago === '' && $estadoVenta === 'todas' && $folio === '')
        <section id="reporte-movimientos" class="report-card scroll-mt-40 overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h2 class="font-bold text-slate-950 dark:text-white">Entradas y salidas de inventario</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Muestra los 12 movimientos más recientes: entradas cuando llega mercancía y salidas cuando se vende o se retira.</p></div>
            <div class="report-table-wrap overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400"><tr><th class="px-5 py-3">Fecha</th><th class="px-5 py-3">Tipo</th><th class="px-5 py-3">Producto</th><th class="px-5 py-3">Almacén</th><th class="px-5 py-3 text-right">Cantidad</th><th class="px-5 py-3">Usuario</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">@forelse($movimientos as $movimiento)<tr><td class="whitespace-nowrap px-5 py-3">{{ $movimiento->created_at?->format('d/m/Y H:i') }}</td><td class="px-5 py-3">{{ str_replace('_', ' ', ucfirst($movimiento->tipo)) }}</td><td class="px-5 py-3">{{ $movimiento->producto?->nombre ?? 'Producto eliminado' }} <span class="text-xs text-slate-500">{{ $movimiento->producto?->sku }}</span></td><td class="px-5 py-3">{{ $movimiento->almacenDestino?->nombre ?? $movimiento->almacenOrigen?->nombre ?? '—' }}</td><td class="px-5 py-3 text-right">{{ rtrim(rtrim(number_format((float) $movimiento->cantidad, 3, '.', ','), '0'), '.') }}</td><td class="px-5 py-3">{{ $movimiento->usuario?->name ?? 'Sistema' }}</td></tr>@empty<tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No hubo movimientos en este periodo.</td></tr>@endforelse</tbody></table></div>
        </section>
    @endif
    <div class="report-print-footer">Reporte confidencial · {{ auth()->user()->tenant?->nombre ?? 'MULTIVERSE' }} · {{ now()->format('d/m/Y H:i') }}</div>
    <p class="no-print text-xs text-slate-500 dark:text-slate-400">Al exportar, elige “Guardar como PDF” en el diálogo de impresión del navegador.</p>
</div>
