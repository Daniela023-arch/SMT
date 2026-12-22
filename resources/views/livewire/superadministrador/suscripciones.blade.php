<div class="space-y-6 sm:space-y-8">
    @php
        $nombresEstado = [
            'activa' => 'Activa', 'activo' => 'Activa', 'prueba' => 'En prueba',
            'suspendida' => 'Suspendida', 'cancelada' => 'Cancelada', 'vencida' => 'Vencida',
            'pendiente' => 'Pendiente', 'pago_pendiente' => 'Pago pendiente',
            'pago_autorizado' => 'Pago autorizado', 'personalizacion_pendiente' => 'Configuración pendiente',
            'rechazada' => 'Rechazada',
        ];
        $nombreEstado = fn ($estado) => $nombresEstado[$estado] ?? ucfirst(str_replace('_', ' ', $estado ?? 'Sin estado'));
    @endphp
    <header class="flex flex-col justify-between gap-5 sm:flex-row sm:items-end">
        <div>
            <p class="text-xs font-bold uppercase tracking-[.16em] text-blue-700 dark:text-blue-300">Comercial y cobranza</p>
            <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-900 dark:text-white sm:text-3xl">Suscripciones</h1>
            <p class="mt-2 max-w-2xl text-sm text-slate-500 dark:text-zinc-400">Revisa el plan y estado de cada negocio, sus fechas y los pagos registrados.</p>
        </div>
        <button type="button" wire:click="abrirCrear" class="inline-flex items-center justify-center gap-2 rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">
            <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
            Nueva suscripción
        </button>
    </header>

    @if($solicitudesCancelacion->isNotEmpty())
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-5 dark:border-amber-900 dark:bg-amber-950/30" aria-label="Solicitudes de cancelación pendientes">
            <h2 class="font-bold text-amber-950 dark:text-amber-100">Solicitudes de cancelación pendientes ({{ $solicitudesCancelacion->count() }})</h2>
            <p class="mt-1 text-sm text-amber-900 dark:text-amber-200">Revisa cada caso. Marcar una solicitud como atendida no cancela la suscripción ni detiene cobros.</p>
            <div class="mt-4 space-y-3">
                @foreach($solicitudesCancelacion as $solicitud)
                    <div wire:key="solicitud-cancelacion-{{ $solicitud->id }}" class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-4 dark:bg-slate-900">
                        <div><p class="font-semibold text-slate-900 dark:text-white">{{ $solicitud->tenant?->nombre ?? 'Negocio no disponible' }}</p><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ $solicitud->suscripcion?->plan?->nombre ?? 'Plan no disponible' }} · Solicitada el {{ $solicitud->solicitada_at->format('d/m/Y H:i') }}</p></div>
                        <div class="flex flex-wrap gap-2"><button type="button" wire:click="seleccionar({{ $solicitud->suscripcion_id }})" class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold dark:border-slate-600">Revisar suscripción</button><button type="button" wire:click="atenderSolicitud({{ $solicitud->id }})" wire:confirm="¿Ya atendiste la solicitud? Esta acción no cancela la suscripción ni detiene cobros." class="rounded-lg bg-amber-800 px-3 py-2 text-sm font-semibold text-white hover:bg-amber-900">Marcar atendida</button></div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <section class="grid gap-3 sm:grid-cols-2 xl:grid-cols-3" aria-label="Resumen de suscripciones">
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <p class="text-sm font-medium text-slate-500 dark:text-zinc-400">Suscripciones registradas</p><p class="mt-2 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">{{ number_format($resumen['total']) }}</p><p class="mt-1 text-xs text-slate-500 dark:text-zinc-500">Incluye todos los estados</p>
        </article>
        <article class="rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4 shadow-sm dark:border-emerald-900/70 dark:bg-emerald-950/20">
            <p class="text-sm font-medium text-emerald-800 dark:text-emerald-300">Activas</p><p class="mt-2 text-2xl font-bold tracking-tight text-emerald-800 dark:text-emerald-300">{{ number_format($resumen['activas']) }}</p><p class="mt-1 text-xs text-emerald-800/70 dark:text-emerald-300/70">Suscripciones con estado activo</p>
        </article>
        <article class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4 shadow-sm dark:border-amber-900/70 dark:bg-amber-950/20">
            <p class="text-sm font-medium text-amber-800 dark:text-amber-300">Por vencer</p><p class="mt-2 text-2xl font-bold tracking-tight text-amber-800 dark:text-amber-300">{{ number_format($resumen['porVencer']) }}</p><p class="mt-1 text-xs text-amber-800/70 dark:text-amber-300/70">Durante los próximos 30 días</p>
        </article>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex flex-col gap-4 border-b border-slate-100 p-4 dark:border-zinc-800 sm:flex-row sm:items-end sm:justify-between sm:px-5">
            <div><h2 class="font-bold text-slate-900 dark:text-white">Suscripciones por negocio</h2><p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Busca un negocio, revisa su estado y abre los detalles para administrarlo.</p><p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">{{ $suscripciones->total() }} {{ $suscripciones->total() === 1 ? 'resultado' : 'resultados' }}</p></div>
            <div class="grid gap-2 sm:grid-cols-[minmax(220px,1fr)_170px]">
                <label class="sr-only" for="buscar-suscripcion">Buscar negocio</label><div class="relative"><svg viewBox="0 0 24 24" class="pointer-events-none absolute left-3 top-1/2 size-4 -translate-y-1/2 text-slate-400" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg><input id="buscar-suscripcion" wire:model.live.debounce.300ms="buscar" placeholder="Buscar negocio" class="w-full rounded-xl border-slate-300 py-2.5 pl-9 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-zinc-700 dark:bg-zinc-950"></div>
                <label class="sr-only" for="filtro-estado">Filtrar estado</label><select id="filtro-estado" wire:model.live="estadoFiltro" class="rounded-xl border-slate-300 py-2.5 text-sm focus:border-indigo-500 focus:ring-indigo-500 dark:border-zinc-700 dark:bg-zinc-950"><option value="todos">Todos los estados</option><option value="activa">Activas</option><option value="prueba">En prueba</option><option value="suspendida">Suspendidas</option><option value="cancelada">Canceladas</option><option value="vencida">Vencidas</option><option value="pendiente">Pendientes</option><option value="pago_pendiente">Pago pendiente</option><option value="pago_autorizado">Pago autorizado</option><option value="personalizacion_pendiente">Configuración pendiente</option><option value="rechazada">Rechazadas</option></select>
            </div>
        </div>

        <details class="border-b border-slate-100 px-5 py-3 text-sm dark:border-zinc-800">
            <summary class="cursor-pointer font-semibold text-blue-700 dark:text-blue-300">¿Qué significan los estados?</summary>
            <p class="mt-2 max-w-4xl leading-6 text-slate-600 dark:text-zinc-300">Activa: el plan figura como activo. Cancelada: la suscripción está cancelada; revisa su fecha de fin. Pago pendiente o autorizado: el proceso de pago aún está en curso. Configuración pendiente: falta completar la configuración del negocio. Suspendida o vencida: requiere revisión.</p>
        </details>
        <div class="divide-y divide-slate-100 dark:divide-zinc-800">
            @forelse($suscripciones as $suscripcion)
                @php
                    $badgeEstado = match ($suscripcion->estado) {
                        'activa' => 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300',
                        'prueba' => 'bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300',
                        'suspendida' => 'bg-amber-50 text-amber-800 dark:bg-amber-500/10 dark:text-amber-300',
                        'cancelada' => 'bg-rose-50 text-rose-700 dark:bg-rose-500/10 dark:text-rose-300',
                        default => 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300',
                    };
                    $totalPagado = (float) $suscripcion->pagosSuscripcion->where('estado', 'pagado')->where('moneda', 'MXN')->sum('monto');
                @endphp
                <article wire:key="suscripcion-{{ $suscripcion->id }}" class="grid gap-4 p-5 transition hover:bg-slate-50/80 dark:hover:bg-zinc-800/40 md:grid-cols-2 xl:grid-cols-[minmax(0,1.5fr)_minmax(125px,.7fr)_minmax(130px,.7fr)_minmax(130px,.7fr)_auto] xl:items-center">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-500/10 dark:text-blue-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 5.5v15M8 7h8m-8 4h8"/></svg></span>
                        <div class="min-w-0"><h3 class="break-words text-sm font-bold text-slate-900 dark:text-white">{{ $suscripcion->tenant?->nombre ?? 'Negocio no disponible' }}</h3><p class="mt-1 break-words text-xs text-slate-500 dark:text-zinc-400">Plan: {{ $suscripcion->plan?->nombre ?? 'No disponible' }}</p></div>
                    </div>
                    <div><p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Estado del plan</p><span class="mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-bold {{ $badgeEstado }}">{{ $nombreEstado($suscripcion->estado) }}</span></div>
                    <div><p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Fin del periodo</p><p class="mt-1 text-sm font-medium text-slate-700 dark:text-zinc-200">{{ $suscripcion->fin_at?->format('d/m/Y') ?? 'Sin fecha registrada' }}</p><p class="text-xs text-slate-500 dark:text-zinc-500">Inicio: {{ $suscripcion->inicio_at?->format('d/m/Y') ?? 'Sin fecha' }}</p></div>
                    <div><p class="text-[11px] font-semibold uppercase tracking-wide text-slate-500">Pagado en MXN</p><p class="mt-1 text-sm font-bold text-slate-800 dark:text-zinc-100">${{ number_format($totalPagado, 2) }}</p><p class="text-xs text-slate-500 dark:text-zinc-500">Total histórico confirmado</p></div>
                    <button type="button" wire:click="seleccionar({{ $suscripcion->id }})" aria-label="Ver detalles de {{ $suscripcion->tenant?->nombre ?? 'la suscripción' }}" class="inline-flex items-center justify-center gap-2 rounded-xl border border-slate-200 px-3.5 py-2.5 text-sm font-bold text-slate-700 transition hover:border-indigo-200 hover:bg-indigo-50 hover:text-indigo-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 dark:border-zinc-700 dark:text-zinc-200 dark:hover:border-indigo-800 dark:hover:bg-indigo-950/40 dark:hover:text-indigo-300">Ver detalles<svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></button>
                </article>
            @empty
                <div class="grid min-h-64 place-items-center p-8 text-center"><div><span class="mx-auto grid size-12 place-items-center rounded-2xl bg-slate-100 text-slate-500 dark:bg-zinc-800 dark:text-zinc-300"><svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M4 5.5A2.5 2.5 0 0 1 6.5 3H20v15H6.5A2.5 2.5 0 0 0 4 20.5z"/><path d="M4 5.5v15"/></svg></span><h3 class="mt-3 font-bold text-slate-900 dark:text-white">No encontramos suscripciones</h3><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Ajusta la búsqueda o registra una nueva suscripción.</p><button type="button" wire:click="abrirCrear" class="mt-4 rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-indigo-800">Crear suscripción</button></div></div>
            @endforelse
        </div>
        @if($suscripciones->hasPages())<div class="border-t border-slate-100 p-4 dark:border-zinc-800">{{ $suscripciones->links(data: ['scrollTo' => false]) }}</div>@endif
    </section>

    @if($mostrarCrear)
        <div class="fixed inset-0 z-[100] flex items-end justify-center bg-slate-950/50 p-0 backdrop-blur-sm sm:items-center sm:p-5" wire:click.self="cerrarCrear" wire:keydown.escape.window="cerrarCrear" aria-labelledby="crear-suscripcion-title" aria-modal="true" role="dialog">
            <form wire:submit="crearSuscripcion" class="w-full max-w-xl overflow-hidden rounded-t-3xl border border-slate-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900 sm:rounded-3xl">
                <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-5 dark:border-zinc-800 sm:px-6"><div><p class="text-[11px] font-bold uppercase tracking-[.16em] text-blue-700 dark:text-blue-300">Alta comercial</p><h2 id="crear-suscripcion-title" class="mt-1 text-xl font-bold text-slate-950 dark:text-white">Nueva suscripción</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Asigna un plan inicial a un negocio activo.</p></div><button type="button" wire:click="cerrarCrear" class="grid size-9 shrink-0 place-items-center rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 dark:border-zinc-700 dark:hover:bg-zinc-800" aria-label="Cerrar"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header>
                <div class="space-y-4 p-5 sm:p-6">
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700 dark:text-zinc-200">Negocio<select wire:model="tenantNuevoId" class="rounded-xl border-slate-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950"><option value="0">Selecciona un negocio</option>@foreach($tenantsActivos as $tenant)<option value="{{ $tenant->id }}">{{ $tenant->nombre }}</option>@endforeach</select>@error('tenantNuevoId')<span class="text-xs font-normal text-rose-600">{{ $message }}</span>@enderror</label>
                    <label class="grid gap-1.5 text-sm font-semibold text-slate-700 dark:text-zinc-200">Plan<select wire:model="planNuevoId" class="rounded-xl border-slate-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950"><option value="0">Selecciona un plan disponible</option>@foreach($planesActivos as $plan)<option value="{{ $plan->id }}">{{ $plan->nombre }} · ${{ number_format((float) $plan->precio, 2) }} {{ $plan->moneda }} / {{ $plan->periodicidad }}</option>@endforeach</select>@error('planNuevoId')<span class="text-xs font-normal text-rose-600">{{ $message }}</span>@enderror</label>
                    <p class="rounded-xl border border-blue-100 bg-blue-50/70 p-3 text-xs leading-5 text-blue-900 dark:border-blue-900 dark:bg-blue-950/30 dark:text-blue-200">La suscripción iniciará hoy y su vigencia se calculará según la periodicidad del plan.</p>
                </div>
                <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/50 sm:flex-row sm:justify-end sm:px-6"><button type="button" wire:click="cerrarCrear" class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">Cancelar</button><button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-indigo-800 disabled:opacity-60"><span wire:loading.remove wire:target="crearSuscripcion">Crear suscripción</span><span wire:loading wire:target="crearSuscripcion">Guardando…</span></button></footer>
            </form>
        </div>
    @endif

    @if($mostrarDetalle && $suscripcionActual)
        <div class="fixed inset-0 z-[100] flex items-end justify-center bg-slate-950/50 p-0 backdrop-blur-sm sm:items-center sm:p-5" wire:click.self="cerrarDetalle" wire:keydown.escape.window="cerrarDetalle" aria-labelledby="detalle-suscripcion-title" aria-modal="true" role="dialog">
            <section class="flex max-h-[94vh] w-full max-w-4xl flex-col overflow-hidden rounded-t-3xl border border-slate-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900 sm:rounded-3xl">
                <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-5 dark:border-zinc-800 sm:px-6"><div><p class="text-[11px] font-bold uppercase tracking-[.16em] text-blue-700 dark:text-blue-300">Administración de cuenta</p><h2 id="detalle-suscripcion-title" class="mt-1 text-xl font-bold text-slate-950 dark:text-white">{{ $suscripcionActual->tenant?->nombre ?? 'Tenant eliminado' }}</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">{{ $suscripcionActual->plan?->nombre ?? 'Sin plan' }} · Inicio {{ $suscripcionActual->inicio_at?->format('d/m/Y') ?? '—' }}</p></div><button type="button" wire:click="cerrarDetalle" class="grid size-9 shrink-0 place-items-center rounded-xl border border-slate-200 text-slate-500 hover:bg-slate-50 dark:border-zinc-700 dark:hover:bg-zinc-800" aria-label="Cerrar"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg></button></header>
                <div class="overflow-y-auto p-5 sm:p-6">
                    <div class="mb-5 grid gap-3 sm:grid-cols-3"><div class="rounded-xl border border-slate-200 p-3 dark:border-zinc-700"><p class="text-xs text-slate-500 dark:text-zinc-400">Estado</p><p class="mt-1 font-bold text-slate-900 dark:text-white">{{ $nombreEstado($suscripcionActual->estado) }}</p></div><div class="rounded-xl border border-slate-200 p-3 dark:border-zinc-700"><p class="text-xs text-slate-500 dark:text-zinc-400">Vigente hasta</p><p class="mt-1 font-bold text-slate-900 dark:text-white">{{ $suscripcionActual->fin_at?->format('d/m/Y') ?? 'Sin vencimiento' }}</p></div><div class="rounded-xl border border-slate-200 p-3 dark:border-zinc-700"><p class="text-xs text-slate-500 dark:text-zinc-400">Pagos confirmados</p><p class="mt-1 font-bold text-slate-900 dark:text-white">${{ number_format((float) $suscripcionActual->pagosSuscripcion->where('estado', 'pagado')->where('moneda', 'MXN')->sum('monto'), 2) }} MXN</p></div></div>
                    <div class="grid gap-6 lg:grid-cols-2">
                        <section class="rounded-2xl border border-slate-200 p-4 dark:border-zinc-700 sm:p-5"><h3 class="font-bold text-slate-900 dark:text-white">Plan y vigencia</h3><p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Actualiza el estado comercial y la fecha final.</p><div class="mt-4 space-y-3"><label class="grid gap-1 text-sm font-semibold">Plan<select wire:model="nuevoPlanId" class="rounded-xl border-slate-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">@foreach($planes as $plan)<option value="{{ $plan->id }}">{{ $plan->nombre }} @unless($plan->activo)(inactivo)@endunless</option>@endforeach</select></label><label class="grid gap-1 text-sm font-semibold">Estado<select wire:model="nuevoEstado" class="rounded-xl border-slate-300 text-sm dark:border-zinc-700 dark:bg-zinc-950">@unless(in_array($nuevoEstado, ['activa', 'prueba', 'suspendida', 'cancelada', 'vencida'], true))<option value="{{ $nuevoEstado }}">{{ $nombreEstado($nuevoEstado) }} (estado actual)</option>@endunless<option value="activa">Activa</option><option value="prueba">Prueba</option><option value="suspendida">Suspendida</option><option value="cancelada">Cancelada</option><option value="vencida">Vencida</option></select></label><label class="grid gap-1 text-sm font-semibold">Vigente hasta<input type="date" wire:model="finAt" class="rounded-xl border-slate-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"><span class="text-xs font-normal text-slate-500">Vacío significa sin fecha de vencimiento.</span></label>@error('finAt')<span class="text-xs text-rose-600">{{ $message }}</span>@enderror<button type="button" wire:click="guardarCambios" class="w-full rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-indigo-800">Guardar cambios</button></div></section>
                        <section class="rounded-2xl border border-slate-200 p-4 dark:border-zinc-700 sm:p-5">
                            <h3 class="font-bold text-slate-900 dark:text-white">Historial de pagos</h3>
                            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Los cobros aparecen aquí cuando PayPal confirma cada pago.</p>
                            <div class="mt-4 max-h-[25rem] space-y-2 overflow-y-auto">
                                @forelse($suscripcionActual->pagosSuscripcion->sortByDesc('created_at') as $pago)
                                    <div class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 px-3 py-3 dark:border-zinc-800">
                                        <div class="min-w-0">
                                            <p class="truncate text-xs font-semibold text-slate-700 dark:text-zinc-200">{{ $pago->referencia_externa ?? 'Cobro automático PayPal' }}</p>
                                            <p class="mt-1 text-[11px] text-slate-500">{{ $pago->pagado_at?->format('d/m/Y H:i') ?? 'Pendiente de confirmación' }}</p>
                                        </div>
                                        <div class="shrink-0 text-right">
                                            <span @class(['inline-flex rounded-full px-2 py-0.5 text-[10px] font-bold', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' => $pago->estado === 'pagado', 'bg-amber-50 text-amber-800 dark:bg-amber-500/10 dark:text-amber-300' => $pago->estado === 'pendiente', 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300' => ! in_array($pago->estado, ['pagado', 'pendiente'], true)])>{{ ucfirst($pago->estado) }}</span>
                                            <strong class="mt-1 block text-sm text-slate-900 dark:text-white">${{ number_format((float) $pago->monto, 2) }} {{ $pago->moneda }}</strong>
                                        </div>
                                    </div>
                                @empty
                                    <p class="rounded-xl bg-slate-50 p-3 text-xs text-slate-500 dark:bg-zinc-950 dark:text-zinc-400">PayPal aún no ha enviado cobros para esta suscripción.</p>
                                @endforelse
                            </div>
                        </section>
                    </div>
                </div>
                <footer class="border-t border-slate-100 bg-slate-50/70 px-5 py-3 text-right dark:border-zinc-800 dark:bg-zinc-950/50 sm:px-6"><button type="button" wire:click="cerrarDetalle" class="rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">Cerrar</button></footer>
            </section>
        </div>
    @endif
</div>
