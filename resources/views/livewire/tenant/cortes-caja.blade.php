<div class="mx-auto max-w-5xl space-y-5">
    <header><h1 class="text-2xl font-bold text-slate-950 dark:text-white">Solicitudes de corte de caja</h1><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Revisa los cortes que corresponden a tus sucursales.</p></header>
    @if(session('resultado_corte'))<div role="status" class="rounded-xl bg-blue-50 p-4 text-blue-900">{{ session('resultado_corte') }}</div>@endif
    @if($errors->any())<div role="alert" class="rounded-xl bg-rose-50 p-4 text-rose-800">{{ $errors->first() }}</div>@endif
    @forelse($solicitudes as $solicitud)
        <article wire:key="corte-{{ $solicitud->id }}" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
            <h2 class="font-bold text-slate-950 dark:text-white">{{ $solicitud->turno->usuario?->name ?? 'Vendedor' }} · {{ $solicitud->turno->almacen?->nombre ?? 'Almacén' }}</h2>
            <p class="mt-1 text-sm text-slate-500">Solicitado {{ $solicitud->solicitada_at?->format('d/m/Y H:i') }} · Ventas {{ $solicitud->ventas_confirmadas }} · Cancelaciones {{ $solicitud->ventas_canceladas }}</p>
            <p class="mt-3 font-semibold text-blue-700">Total esperado: ${{ number_format((float) $solicitud->total_esperado, 2) }} MXN</p>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">@foreach($solicitud->pagos_por_metodo ?? [] as $metodo => $monto){{ ucfirst($metodo) }}: ${{ number_format((float) $monto, 2) }}@if(!$loop->last) · @endif @endforeach</p>
            <form wire:submit="revisar({{ $solicitud->id }})" class="mt-4 flex flex-wrap items-end gap-3"><label class="text-sm font-semibold">Total contado (efectivo y comprobantes)<input wire:model="totales.{{ $solicitud->id }}" type="number" min="0" step="0.01" required class="mt-1 block rounded-lg border border-slate-300 bg-white px-3 py-2 dark:bg-slate-950"></label><button type="submit" wire:loading.attr="disabled" class="rounded-lg bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white">Verificar y aprobar</button></form>
        </article>
    @empty
        <div class="rounded-2xl border border-slate-200 bg-white p-6 text-slate-600 dark:bg-slate-900 dark:text-slate-300">No tienes solicitudes de corte pendientes.</div>
    @endforelse
</div>
