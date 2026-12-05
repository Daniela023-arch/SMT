<style>
    .report-print-header, .report-print-footer { display: none; }
    .report-chart-data { display: none; }
    .report-close-print-only { display: none; }
    @media print {
        @page {
            size: A4 landscape;
            margin: 12mm 13mm 16mm;
            @bottom-left { content: "MULTIVERSE · Reporte operativo"; color: #64748b; font: 8pt sans-serif; }
            @bottom-right { content: "Página " counter(page); color: #64748b; font: 8pt sans-serif; }
        }
        html, body { background: #fff !important; color: #172033 !important; print-color-adjust: exact; -webkit-print-color-adjust: exact; }
        .multiverse-workspace-header, .no-print, [role="status"], .report-screen-header { display: none !important; }
        .report-print-hide { display: none !important; }
        .report-close-screen-only { display: none !important; }
        .report-close-print-only { display: block !important; }
        .multiverse-workspace-main { max-width: none !important; min-height: 0 !important; margin: 0 !important; padding: 0 !important; }
        #tenant-report-content { max-width: none !important; display: block !important; color: #172033 !important; }
        #tenant-report-content > * + * { margin-top: 10px !important; }
        .report-print-header { display: flex !important; align-items: center; justify-content: space-between; gap: 20px; border-bottom: 3px solid #244cce; padding: 0 0 11px; margin-bottom: 14px; }
        .report-print-brand { display: flex; align-items: center; gap: 14px; }
        .report-print-brand img { width: 145px; height: auto; }
        .report-print-tenant { border-left: 1px solid #d7deeb; padding-left: 14px; color: #334155 !important; font-size: 10pt !important; font-weight: 700; }
        .report-print-kicker { margin-bottom: 3px; color: #3157ca !important; font-size: 8pt !important; font-weight: 700; letter-spacing: .1em; text-transform: uppercase; }
        .report-print-title { color: #0f172a !important; font-size: 21pt !important; line-height: 1.1; letter-spacing: -.02em; }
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
        .report-card { break-inside: avoid; box-shadow: none !important; border: 1px solid #d8e0ed !important; border-radius: 9px !important; margin-top: 10px !important; background: #fff !important; }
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
        .report-page-break { break-before: page; }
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
            <p class="report-print-meta">{{ $almacenSeleccionado ? $almacenSeleccionado->establecimiento?->nombre.' · '.$almacenSeleccionado->nombre : 'Todos los almacenes permitidos' }} · Generado {{ now()->format('d/m/Y H:i') }}</p>
        </div>
    </div>
    <header class="report-screen-header flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
        <div>
            <p class="text-sm font-semibold text-blue-700 dark:text-blue-300">{{ auth()->user()->tenant?->nombre ?? 'MULTIVERSE' }}</p>
            <h1 class="mt-1 text-3xl font-bold tracking-tight text-slate-950 dark:text-white">Reportes operativos</h1>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Ventas, compras, utilidad bruta estimada e inventario en el periodo seleccionado.</p>
        </div>
        <div class="no-print flex flex-wrap gap-2">
            <button type="button" onclick="window.print()" class="inline-flex items-center gap-2 rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-800">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M7 8V3h10v5M7 17H5a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><path d="M7 14h10v7H7z"/><path d="M18 11h.01"/></svg>
                Exportar a PDF
            </button>
        </div>
    </header>

    <form wire:submit="aplicarFiltros" class="no-print rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="grid gap-4 sm:grid-cols-3 sm:items-end">
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Desde
                <input type="date" wire:model="desdeFiltro" max="{{ now()->toDateString() }}" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                @error('desdeFiltro')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Hasta
                <input type="date" wire:model="hastaFiltro" max="{{ now()->toDateString() }}" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                @error('hastaFiltro')<span class="mt-1 block text-xs text-rose-600">{{ $message }}</span>@enderror
            </label>
            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Almacén / sucursal
                <select wire:model="almacenFiltro" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                    <option value="">Todos los asignados</option>
                    @foreach($almacenes as $almacen)<option value="{{ $almacen->id }}">{{ $almacen->establecimiento?->nombre }} · {{ $almacen->nombre }}</option>@endforeach
                </select>
            </label>
        </div>
        @error('almacenFiltro')<p class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
        @error('rango')<p class="mt-3 text-sm text-rose-600">{{ $message }}</p>@enderror
        <div class="mt-4 flex flex-wrap justify-end gap-2 border-t border-slate-100 pt-4 dark:border-slate-800">
            <button type="button" wire:click="limpiarFiltros" wire:loading.attr="disabled" wire:target="limpiarFiltros,aplicarFiltros" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 disabled:opacity-60 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Restablecer</button>
            <button type="submit" wire:loading.attr="disabled" wire:target="aplicarFiltros" class="inline-flex items-center gap-2 rounded-xl bg-blue-700 px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-blue-800 disabled:opacity-60">
                <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 5h16l-6.5 7.5V19l-3 1v-7.5L4 5Z"/></svg>
                <span wire:loading.remove wire:target="aplicarFiltros">Aplicar filtros</span><span wire:loading wire:target="aplicarFiltros">Aplicando…</span>
            </button>
        </div>
        @if($filtrosPendientes)
            <p class="mt-3 text-right text-xs font-medium text-amber-700 dark:text-amber-300">Hay cambios sin aplicar. El reporte todavía muestra los filtros anteriores.</p>
        @else
            <p class="mt-3 text-right text-xs text-slate-500 dark:text-slate-400">Mostrando {{ \Illuminate\Support\Carbon::parse($desde)->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($hasta)->format('d/m/Y') }} · {{ $almacenSeleccionado ? $almacenSeleccionado->establecimiento?->nombre.' · '.$almacenSeleccionado->nombre : 'Todos los almacenes asignados' }}</p>
        @endif
    </form>

    <div class="report-period-line hidden print:block">
        <p class="text-sm text-slate-600">Periodo: {{ \Illuminate\Support\Carbon::parse($desdeReporte)->format('d/m/Y') }} – {{ \Illuminate\Support\Carbon::parse($hastaReporte)->format('d/m/Y') }} · Generado {{ now()->format('d/m/Y H:i') }}</p>
    </div>

    <section class="report-summary grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @if($verVentas)
            <article class="report-card report-kpi rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"><p class="text-sm font-medium text-slate-500 dark:text-slate-400">Ventas confirmadas</p><p class="mt-2 text-2xl font-bold text-slate-950 dark:text-white">{{ $numeroVentas }}</p><p class="mt-1 text-sm font-semibold text-slate-700 dark:text-slate-200">${{ number_format($totalVentas, 2) }} MXN</p></article>
            <article class="report-card report-kpi report-kpi-profit rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"><p class="text-sm font-medium text-slate-500 dark:text-slate-400">Utilidad bruta estimada</p><p class="mt-2 text-2xl font-bold {{ $utilidadBruta >= 0 ? 'text-emerald-700 dark:text-emerald-300' : 'text-rose-700 dark:text-rose-300' }}">${{ number_format($utilidadBruta, 2) }} MXN</p><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">En ventas con costo histórico registrado</p></article>
        @endif
        @if($verAlmacen)
            <article class="report-card report-kpi report-kpi-purchases rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"><p class="text-sm font-medium text-slate-500 dark:text-slate-400">Compras registradas</p><p class="mt-2 text-2xl font-bold text-slate-950 dark:text-white">{{ $numeroCompras }}</p><p class="mt-1 text-sm font-semibold text-slate-700 dark:text-slate-200">Gasto: ${{ number_format($gastoCompras, 2) }} MXN</p></article>
            <article class="report-card report-kpi report-kpi-stock rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"><p class="text-sm font-medium text-slate-500 dark:text-slate-400">Valor actual del inventario</p><p class="mt-2 text-2xl font-bold text-blue-700 dark:text-blue-300">${{ number_format($valorInventario, 2) }} MXN</p><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Existencias actuales × costo promedio</p></article>
        @endif
    </section>

    @if($grafica->isNotEmpty())
        <section class="report-card report-chart overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="report-chart-head flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-5 py-4 dark:border-slate-800">
                <div><h2 class="font-bold text-slate-950 dark:text-white">Tendencia mensual</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Comparativo de ventas y compras · últimos 12 meses del periodo</p></div>
                <div class="flex items-center gap-4 text-xs font-semibold text-slate-600 dark:text-slate-300" aria-label="Leyenda de la gráfica">
                    @if($graficaVentas)<span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-blue-600"></span>Ventas</span>@endif
                    @if($graficaCompras)<span class="flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-emerald-600"></span>Compras</span>@endif
                </div>
            </div>
            <div data-chart-root class="report-chart-plot flex h-56 items-end gap-3 bg-[linear-gradient(to_top,#e9eef5_1px,transparent_1px)] bg-[length:100%_25%] px-5 pt-4 sm:gap-5" role="img" aria-label="Gráfica de barras mensual que compara ventas y compras">
                @foreach($grafica as $fila)
                    <div class="report-chart-group flex h-full min-w-0 flex-1 flex-col items-center justify-end" wire:key="report-chart-{{ $fila['periodo'] }}">
                        <div class="report-chart-bars flex h-full w-full items-end justify-center gap-1.5">
                            @if($graficaVentas)<div data-chart-bar class="report-chart-bar origin-bottom w-1/3 max-w-8 rounded-t-md bg-blue-600 transition-[height] duration-500" style="height: {{ $fila['ventas_altura'] }}%" title="Ventas {{ $fila['periodo'] }}: ${{ number_format($fila['ventas'], 2) }} MXN"></div>@endif
                            @if($graficaCompras)<div data-chart-bar class="report-chart-bar origin-bottom w-1/3 max-w-8 rounded-t-md bg-emerald-600 transition-[height] duration-500" style="height: {{ $fila['compras_altura'] }}%" title="Compras {{ $fila['periodo'] }}: ${{ number_format($fila['compras'], 2) }} MXN"></div>@endif
                        </div>
                        <span class="report-chart-label mt-2 text-xs font-medium text-slate-500 dark:text-slate-400">{{ $fila['periodo'] }}</span>
                    </div>
                @endforeach
            </div>
            <table class="report-chart-data"><thead><tr><th>Mes</th>@if($graficaVentas)<th class="text-right">Ventas</th>@endif @if($graficaCompras)<th class="text-right">Compras</th>@endif @if($graficaVentas)<th class="text-right">Utilidad bruta estimada</th>@endif</tr></thead><tbody>@foreach($grafica as $fila)<tr><td>{{ $fila['periodo'] }}</td>@if($graficaVentas)<td class="text-right">${{ number_format($fila['ventas'], 2) }}</td>@endif @if($graficaCompras)<td class="text-right">${{ number_format($fila['compras'], 2) }}</td>@endif @if($graficaVentas)<td class="text-right">${{ number_format($fila['utilidad'], 2) }}</td>@endif</tr>@endforeach</tbody></table>
        </section>
    @endif

    @if($verVentas)
        <section class="report-card report-cash-close overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-3 dark:border-slate-800">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div><h2 class="font-bold text-slate-950 dark:text-white">Cierre de caja</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Efectivo esperado según los pagos en efectivo registrados durante el periodo.</p></div>
                    @if($cierreCaja)<span class="rounded-full bg-emerald-100 px-3 py-1 text-xs font-bold text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200">Cierre registrado</span>@else<span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-bold text-amber-800 dark:bg-amber-950 dark:text-amber-200">Pendiente</span>@endif
                </div>
            </div>
            <div class="p-5">
                @if($cierreCaja)
                    <div class="report-close-values grid gap-3 sm:grid-cols-3">
                        <div class="report-close-value rounded-xl bg-slate-50 p-4 dark:bg-slate-950"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Efectivo esperado</p><p class="mt-1 text-xl font-bold text-slate-950 dark:text-white">${{ number_format((float) $cierreCaja->efectivo_esperado, 2) }} MXN</p></div>
                        <div class="report-close-value rounded-xl bg-slate-50 p-4 dark:bg-slate-950"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Efectivo contado</p><p class="mt-1 text-xl font-bold text-slate-950 dark:text-white">${{ number_format((float) $cierreCaja->efectivo_contado, 2) }} MXN</p></div>
                        @php $claseDiferencia = (float) $cierreCaja->diferencia < 0 ? 'report-difference-negative' : ((float) $cierreCaja->diferencia > 0 ? 'report-difference-positive' : 'report-difference-zero'); @endphp
                        <div class="report-close-value rounded-xl bg-slate-50 p-4 dark:bg-slate-950"><p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Diferencia</p><p class="{{ $claseDiferencia }} mt-1 text-xl font-bold">${{ number_format((float) $cierreCaja->diferencia, 2) }} MXN</p></div>
                    </div>
                    <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">Registró {{ $cierreCaja->usuario?->name ?? 'Usuario eliminado' }} · {{ $cierreCaja->created_at?->format('d/m/Y H:i') }}@if($cierreCaja->notas) · {{ $cierreCaja->notas }}@endif</p>
                    <div class="report-close-print-only mt-2 text-xs text-slate-500">Almacén: {{ $almacenSeleccionado?->establecimiento?->nombre }} · {{ $almacenSeleccionado?->nombre }}</div>
                @else
                    <div class="report-close-values grid gap-3 sm:grid-cols-3">
                        <div class="report-close-value rounded-xl bg-blue-50 p-4 dark:bg-blue-950/40"><p class="text-xs font-semibold uppercase tracking-wide text-blue-700 dark:text-blue-300">Efectivo esperado</p><p class="mt-1 text-xl font-bold text-blue-900 dark:text-white">${{ number_format($efectivoEsperado, 2) }} MXN</p></div>
                        <div class="report-close-value report-close-screen-only rounded-xl bg-slate-50 p-4 dark:bg-slate-950 sm:col-span-2">
                            @if($almacenId !== '')
                                <form wire:submit="guardarCierreCaja" class="grid gap-3 sm:grid-cols-[1fr_1.5fr_auto] sm:items-end">
                                    <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Efectivo contado
                                        <input wire:model="efectivoContado" type="number" min="0" step="0.01" required placeholder="0.00" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                                    </label>
                                    <label class="text-xs font-semibold text-slate-700 dark:text-slate-200">Observación <span class="font-normal text-slate-500">(opcional)</span>
                                        <input wire:model="notasCierre" type="text" maxlength="1000" placeholder="Diferencia, entrega de turno…" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3 py-2.5 text-sm dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                                    </label>
                                    <button type="submit" wire:loading.attr="disabled" wire:target="guardarCierreCaja" class="rounded-lg bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-60"><span wire:loading.remove wire:target="guardarCierreCaja">Registrar cierre</span><span wire:loading wire:target="guardarCierreCaja">Guardando…</span></button>
                                </form>
                                @error('efectivoContado')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                                @error('cierreCaja')<p class="mt-2 text-xs text-rose-600">{{ $message }}</p>@enderror
                                <p class="mt-2 text-xs text-slate-500">La diferencia se calcula como efectivo contado menos efectivo esperado. El cierre guardado no se puede repetir para el mismo almacén y periodo.</p>
                            @else
                                <p class="text-sm font-medium text-slate-700 dark:text-slate-200">Selecciona un almacén en los filtros para contar y cerrar una caja individual.</p>
                            @endif
                        </div>
                        <div class="report-close-print-only report-close-value rounded-xl bg-amber-50 p-4"><p class="text-xs font-semibold uppercase tracking-wide text-amber-700">Estado del cierre</p><p class="mt-1 text-base font-bold text-amber-900">Pendiente de conteo físico</p></div>
                    </div>
                    @if($almacenId !== '')<p class="report-close-screen-only mt-2 text-xs text-slate-500">Almacén: {{ $almacenSeleccionado?->establecimiento?->nombre }} · {{ $almacenSeleccionado?->nombre }}</p>@endif
                @endif
            </div>
        </section>
    @endif

    @if($verVentas && $lineasSinCosto > 0)
        <p class="report-cost-note rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-200">{{ $lineasSinCosto }} línea(s) de ventas históricas no tienen costo guardado y no se incluyen en la utilidad bruta estimada.</p>
    @endif
    @if($verAlmacen)
        <section class="report-card report-print-hide grid gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900 sm:grid-cols-2">
            <div><p class="text-sm text-slate-500 dark:text-slate-400">Unidades recibidas en el periodo</p><p class="mt-1 text-xl font-bold text-emerald-700 dark:text-emerald-300">{{ number_format($entradas, 3) }}</p></div>
            <div><p class="text-sm text-slate-500 dark:text-slate-400">Unidades descontadas o dadas de baja</p><p class="mt-1 text-xl font-bold text-slate-900 dark:text-white">{{ number_format($salidas, 3) }}</p></div>
        </section>
    @endif

    @if($verVentas)
        <section class="report-card report-page-break overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h2 class="font-bold text-slate-950 dark:text-white">Ventas del periodo</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Hasta 10 ventas confirmadas más recientes.</p></div>
            <div class="report-table-wrap overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400"><tr><th class="px-5 py-3">Fecha</th><th class="px-5 py-3">Folio</th><th class="px-5 py-3">Sucursal / almacén</th><th class="px-5 py-3">Atendió</th><th class="px-5 py-3 text-right">Total</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">@forelse($ventas as $venta)<tr><td class="whitespace-nowrap px-5 py-3">{{ $venta->created_at?->format('d/m/Y H:i') }}</td><td class="px-5 py-3 font-semibold">{{ $venta->folio }}</td><td class="px-5 py-3">{{ $venta->establecimiento?->nombre }} · {{ $venta->almacen?->nombre }}</td><td class="px-5 py-3">{{ $venta->usuario?->name ?? 'Usuario eliminado' }}</td><td class="whitespace-nowrap px-5 py-3 text-right font-semibold">${{ number_format((float) $venta->total, 2) }}</td></tr>@empty<tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No hubo ventas confirmadas en este periodo.</td></tr>@endforelse</tbody></table></div>
        </section>
    @endif

    @if($verAlmacen)
        <section class="report-card report-page-break overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h2 class="font-bold text-slate-950 dark:text-white">Compras y recepciones</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Hasta 10 compras más recientes dentro del periodo.</p></div>
            <div class="report-table-wrap overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400"><tr><th class="px-5 py-3">Fecha</th><th class="px-5 py-3">Folio</th><th class="px-5 py-3">Proveedor</th><th class="px-5 py-3">Almacén</th><th class="px-5 py-3 text-right">Gasto</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">@forelse($compras as $compra)<tr><td class="whitespace-nowrap px-5 py-3">{{ $compra->fecha_compra?->format('d/m/Y') }}</td><td class="px-5 py-3 font-semibold">{{ $compra->folio }}</td><td class="px-5 py-3">{{ $compra->proveedor?->nombre ?? 'Sin proveedor' }}</td><td class="px-5 py-3">{{ $compra->almacen?->nombre }}</td><td class="whitespace-nowrap px-5 py-3 text-right font-semibold">${{ number_format((float) $compra->subtotal, 2) }}</td></tr>@empty<tr><td colspan="5" class="px-5 py-8 text-center text-slate-500">No hubo compras en este periodo.</td></tr>@endforelse</tbody></table></div>
        </section>

        <section class="report-card overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="border-b border-slate-200 px-5 py-4 dark:border-slate-800"><h2 class="font-bold text-slate-950 dark:text-white">Movimientos de inventario</h2><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Hasta 12 movimientos más recientes.</p></div>
            <div class="report-table-wrap overflow-x-auto"><table class="min-w-full divide-y divide-slate-200 text-left text-sm dark:divide-slate-800"><thead class="bg-slate-50 text-xs uppercase text-slate-500 dark:bg-slate-950 dark:text-slate-400"><tr><th class="px-5 py-3">Fecha</th><th class="px-5 py-3">Tipo</th><th class="px-5 py-3">Producto</th><th class="px-5 py-3">Almacén</th><th class="px-5 py-3 text-right">Cantidad</th><th class="px-5 py-3">Usuario</th></tr></thead><tbody class="divide-y divide-slate-100 dark:divide-slate-800">@forelse($movimientos as $movimiento)<tr><td class="whitespace-nowrap px-5 py-3">{{ $movimiento->created_at?->format('d/m/Y H:i') }}</td><td class="px-5 py-3">{{ str_replace('_', ' ', ucfirst($movimiento->tipo)) }}</td><td class="px-5 py-3">{{ $movimiento->producto?->nombre ?? 'Producto eliminado' }} <span class="text-xs text-slate-500">{{ $movimiento->producto?->sku }}</span></td><td class="px-5 py-3">{{ $movimiento->almacenDestino?->nombre ?? $movimiento->almacenOrigen?->nombre ?? '—' }}</td><td class="px-5 py-3 text-right">{{ number_format((float) $movimiento->cantidad, 3) }}</td><td class="px-5 py-3">{{ $movimiento->usuario?->name ?? 'Sistema' }}</td></tr>@empty<tr><td colspan="6" class="px-5 py-8 text-center text-slate-500">No hubo movimientos en este periodo.</td></tr>@endforelse</tbody></table></div>
        </section>
    @endif
    <div class="report-print-footer">Reporte confidencial · {{ auth()->user()->tenant?->nombre ?? 'MULTIVERSE' }} · {{ now()->format('d/m/Y H:i') }}</div>
    <p class="no-print text-xs text-slate-500 dark:text-slate-400">Al exportar, elige “Guardar como PDF” en el diálogo de impresión del navegador.</p>
</div>
