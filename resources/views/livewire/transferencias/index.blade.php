<div class="mx-auto max-w-7xl space-y-7 p-4 sm:p-6">
    @php
        $rolesTransferencia = auth()->user()->roles()->wherePivot('tenant_id', auth()->user()->tenant_id)->pluck('roles.slug')->all();
        $esAdminTransferencia = in_array('admin', $rolesTransferencia, true);
        $esGerenteTransferencia = in_array('gerente', $rolesTransferencia, true);
        $esAlmacenTransferencia = in_array('almacen', $rolesTransferencia, true);
    @endphp

    <header>
        <p class="text-sm font-semibold text-blue-700 dark:text-blue-300">Operación entre almacenes</p>
        <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-950 dark:text-white sm:text-3xl">Traspasos</h1>
        <p class="mt-2 max-w-2xl text-sm text-slate-600 dark:text-slate-300">Solicita mercancía, sigue su envío y registra lo que va llegando al almacén de destino.</p>
    </header>

    @if($errors->any())
        <div role="alert" class="rounded-xl border border-rose-300 bg-rose-50 p-4 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/40 dark:text-rose-200">
            <p class="font-semibold">Revisa la información del traspaso.</p>
            <ul class="mt-1 list-inside list-disc">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    @if(auth()->user()->roles()->whereIn('roles.slug', ['admin', 'gerente', 'almacen'])->wherePivot('tenant_id', auth()->user()->tenant_id)->exists())
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex flex-col gap-3 border-b border-slate-200 bg-slate-50/80 px-5 py-4 dark:border-slate-800 dark:bg-slate-950/50 sm:flex-row sm:items-center">
                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-100 text-blue-700 dark:bg-blue-950 dark:text-blue-300">
                    <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h13l-3-3m6 13H7l3 3"/><path d="M17 4l3 3-3 3M7 14l-3 3 3 3"/></svg>
                </span>
                <div><h2 class="font-bold text-slate-950 dark:text-white">Solicitar un producto</h2><p class="mt-0.5 text-sm text-slate-600 dark:text-slate-300">Indica de qué almacén sale, a cuál llegará y cuántas piezas necesitas.</p></div>
                <span class="sm:ml-auto rounded-full border border-blue-200 bg-white px-3 py-1 text-xs font-semibold text-blue-800 dark:border-blue-900 dark:bg-slate-900 dark:text-blue-200">Nueva solicitud</span>
            </div>

            <form wire:submit="solicitar" class="space-y-5 p-5">
                <div class="grid gap-4 md:grid-cols-2">
                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100">Almacén de origen
                        <select wire:model="almacenOrigenId" required class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="0">Selecciona el almacén que enviará</option>
                            @foreach($almacenes as $almacen)<option value="{{ $almacen->id }}">{{ $almacen->establecimiento?->nombre }} · {{ $almacen->nombre }}</option>@endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100">Almacén de destino
                        <select wire:model="almacenDestinoId" required class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white">
                            <option value="0">Selecciona el almacén que recibirá</option>
                            @foreach($almacenes as $almacen)<option value="{{ $almacen->id }}">{{ $almacen->establecimiento?->nombre }} · {{ $almacen->nombre }}</option>@endforeach
                        </select>
                    </label>
                </div>

                <div class="grid gap-4 rounded-xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/50 md:grid-cols-[minmax(0,1.5fr)_minmax(180px,.7fr)_minmax(200px,1fr)] md:items-end">
                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100">Producto
                        <select wire:model="productoId" required class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                            <option value="">Selecciona el producto solicitado</option>
                            @foreach($productos as $producto)<option value="{{ $producto->id }}">{{ $producto->sku }} · {{ $producto->nombre }}</option>@endforeach
                        </select>
                    </label>
                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100">Cantidad solicitada
                        <input wire:model="cantidadSolicitada" type="number" min="0.0001" step="0.0001" required placeholder="0.0000" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                    </label>
                    <label class="block text-sm font-semibold text-slate-800 dark:text-slate-100">Motivo <span class="font-normal text-slate-500">(opcional)</span>
                        <input wire:model="motivo" type="text" maxlength="1000" placeholder="Ej. Reabastecer sucursal" class="mt-1.5 w-full rounded-xl border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-900 placeholder:text-slate-400 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-900 dark:text-white">
                    </label>
                </div>

                <div class="flex flex-col justify-between gap-3 border-t border-slate-100 pt-4 dark:border-slate-800 sm:flex-row sm:items-center">
                    <p class="text-xs text-slate-500 dark:text-slate-400">La solicitud debe autorizarse antes de registrar el envío.</p>
                    <button type="submit" wire:loading.attr="disabled" wire:target="solicitar" class="inline-flex items-center justify-center gap-2 rounded-xl bg-blue-700 px-5 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-blue-800 disabled:cursor-wait disabled:opacity-60">
                        <svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 5v14M5 12h14"/></svg>
                        <span wire:loading.remove wire:target="solicitar">Enviar solicitud</span><span wire:loading wire:target="solicitar">Enviando…</span>
                    </button>
                </div>
            </form>
        </section>
    @endif

    <section class="space-y-4">
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div><h2 class="text-lg font-bold text-slate-950 dark:text-white">Seguimiento de traspasos</h2><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Revisa el estado, lo enviado y las cantidades recibidas.</p></div>
            <span class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">{{ $transferencias->total() }} en total</span>
        </div>

        @forelse($transferencias as $transferencia)
            @php
                $puedeDespachar = ($esAdminTransferencia || $esGerenteTransferencia || $esAlmacenTransferencia) && ($esAdminTransferencia || $this->puedeOperarAlmacen((int) $transferencia->almacen_origen_id));
                $puedeRecibir = ($esAdminTransferencia || $esGerenteTransferencia || $esAlmacenTransferencia) && ($esAdminTransferencia || $this->puedeOperarAlmacen((int) $transferencia->almacen_destino_id));
                $estadoTransferencia = match ($transferencia->estado) {
                    'solicitada' => 'Pendiente de autorización',
                    'aprobada' => 'Autorizada · pendiente de envío',
                    'en_transito' => 'En tránsito',
                    'recibida_parcial' => 'Recepción parcial',
                    'completada' => 'Completada',
                    'rechazada' => 'Rechazada',
                    'cancelada' => 'Cancelada',
                    default => str_replace('_', ' ', ucfirst($transferencia->estado)),
                };
                $estadoColor = match ($transferencia->estado) {
                    'completada' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
                    'rechazada', 'cancelada' => 'bg-rose-100 text-rose-800 dark:bg-rose-950 dark:text-rose-200',
                    'en_transito', 'recibida_parcial' => 'bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200',
                    default => 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
                };
            @endphp
            <article wire:key="transferencia-{{ $transferencia->id }}" class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <header class="flex flex-col justify-between gap-3 border-b border-slate-200 p-5 dark:border-slate-800 sm:flex-row sm:items-start">
                    <div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><h3 class="font-bold text-slate-950 dark:text-white">{{ $transferencia->folio }}</h3><span class="rounded-full px-3 py-1 text-xs font-semibold {{ $estadoColor }}">{{ $estadoTransferencia }}</span></div><p class="mt-2 text-sm font-medium text-slate-700 dark:text-slate-200">{{ $transferencia->almacenOrigen?->nombre }} <span class="mx-1 text-blue-600">→</span> {{ $transferencia->almacenDestino?->nombre }}</p><p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Solicitó {{ $transferencia->solicitante?->name ?? 'Usuario' }} · {{ $transferencia->created_at?->format('d/m/Y H:i') }}</p></div>
                    <div class="flex shrink-0 flex-wrap gap-2">
                        @if($transferencia->estado === 'solicitada' && ($esAdminTransferencia || $esGerenteTransferencia))
                            <button type="button" wire:click="autorizar({{ $transferencia->id }})" class="rounded-lg bg-blue-700 px-3.5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Autorizar</button>
                            <button type="button" wire:click="cancelar({{ $transferencia->id }})" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Cancelar</button>
                        @elseif($transferencia->estado === 'aprobada' && $puedeDespachar)
                            <button type="button" wire:click="despachar({{ $transferencia->id }})" class="rounded-lg bg-blue-700 px-3.5 py-2 text-sm font-semibold text-white hover:bg-blue-800">Registrar envío</button>
                        @elseif(in_array($transferencia->estado, ['aprobada'], true) && ($esAdminTransferencia || $esGerenteTransferencia))
                            <button type="button" wire:click="cancelar({{ $transferencia->id }})" class="rounded-lg border border-slate-300 px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-200 dark:hover:bg-slate-800">Cancelar</button>
                        @endif
                    </div>
                </header>

                @if($transferencia->estado === 'solicitada' && ($esAdminTransferencia || $esGerenteTransferencia))
                    <div class="flex flex-col gap-2 border-b border-slate-200 bg-amber-50/60 px-5 py-3 dark:border-slate-800 dark:bg-amber-950/20 sm:flex-row sm:items-end">
                        <label class="flex-1 text-xs font-semibold text-slate-700 dark:text-slate-200">Motivo para rechazar<input wire:model="motivoRechazo" type="text" placeholder="Indica por qué se rechaza" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm font-normal dark:border-slate-700 dark:bg-slate-950 dark:text-white"></label>
                        <button type="button" wire:click="rechazar({{ $transferencia->id }})" class="rounded-lg border border-rose-300 px-3.5 py-2 text-sm font-semibold text-rose-800 hover:bg-rose-100 dark:border-rose-900 dark:text-rose-200 dark:hover:bg-rose-950">Rechazar solicitud</button>
                    </div>
                @endif

                <div class="overflow-x-auto px-5 py-4">
                    <table class="w-full min-w-[640px] text-left text-sm">
                        <thead class="text-xs font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400"><tr><th class="pb-3 pr-4">Producto</th><th class="pb-3 px-3 text-right">Solicitado</th><th class="pb-3 px-3 text-right">Enviado</th><th class="pb-3 pl-3 text-right">Recibido</th></tr></thead>
                        <tbody>
                            @foreach($transferencia->detalles as $detalle)
                                <tr wire:key="transferencia-detalle-{{ $detalle->id }}" class="border-t border-slate-100 text-slate-700 dark:border-slate-800 dark:text-slate-200">
                                    <td class="py-3 pr-4"><p class="font-semibold text-slate-900 dark:text-white">{{ $detalle->producto?->nombre ?? 'Producto' }}</p><p class="mt-0.5 font-mono text-xs text-slate-500 dark:text-slate-400">{{ $detalle->producto?->sku }}</p></td>
                                    <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $detalle->cantidad_solicitada, 4) }}</td>
                                    <td class="px-3 py-3 text-right tabular-nums">{{ number_format((float) $detalle->cantidad_enviada, 4) }}</td>
                                    <td class="pl-3 py-3 text-right font-semibold tabular-nums">{{ number_format((float) $detalle->cantidad_recibida, 4) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if(in_array($transferencia->estado, ['en_transito', 'recibida_parcial'], true) && $puedeRecibir)
                    <section class="border-t border-blue-100 bg-blue-50/60 p-5 dark:border-blue-950 dark:bg-blue-950/20">
                        <div class="mb-4"><h4 class="font-bold text-slate-950 dark:text-white">Registrar productos recibidos</h4><p class="mt-1 text-sm text-slate-600 dark:text-slate-300">Captura lo que llegó en esta entrega. Puedes registrar una recepción parcial si aún falta mercancía.</p></div>
                        @error('recepciones')<p role="alert" class="mb-3 text-sm font-medium text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror
                        <div class="space-y-2">
                            @foreach($transferencia->detalles as $detalle)
                                @php($pendiente = max(0, (float) $detalle->cantidad_enviada - (float) $detalle->cantidad_recibida))
                                @if($pendiente > 0)
                                    <label wire:key="recepcion-{{ $detalle->id }}" class="grid gap-2 rounded-xl border border-blue-100 bg-white p-3 dark:border-slate-700 dark:bg-slate-900 sm:grid-cols-[minmax(0,1fr)_auto_150px] sm:items-center">
                                        <span class="min-w-0"><span class="block truncate text-sm font-semibold text-slate-900 dark:text-white">{{ $detalle->producto?->nombre }}</span><span class="font-mono text-xs text-slate-500 dark:text-slate-400">{{ $detalle->producto?->sku }}</span></span>
                                        <span class="text-xs text-slate-600 dark:text-slate-300">Pendiente: <strong class="tabular-nums">{{ number_format($pendiente, 4) }}</strong></span>
                                        <span class="text-xs font-semibold text-slate-700 dark:text-slate-200">Llegó ahora<input aria-label="Cantidad recibida ahora de {{ $detalle->producto?->nombre }}" type="number" min="0" max="{{ $pendiente }}" step="0.0001" wire:model="recepciones.{{ $detalle->id }}" placeholder="0.0000" class="mt-1 w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-right text-sm tabular-nums text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-600/20 dark:border-slate-700 dark:bg-slate-950 dark:text-white"></span>
                                    </label>
                                @endif
                            @endforeach
                        </div>
                        <div class="mt-4 flex justify-end"><button type="button" wire:click="recibir({{ $transferencia->id }})" wire:loading.attr="disabled" wire:target="recibir" class="rounded-xl bg-blue-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-800 disabled:opacity-60"><span wire:loading.remove wire:target="recibir">Registrar llegada</span><span wire:loading wire:target="recibir">Guardando recepción…</span></button></div>
                    </section>
                @endif
            </article>
        @empty
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-5 py-12 text-center dark:border-slate-700 dark:bg-slate-900"><span class="mx-auto grid size-12 place-items-center rounded-2xl bg-blue-50 text-blue-700 dark:bg-blue-950 dark:text-blue-300"><svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 7h13l-3-3m6 13H7l3 3"/><path d="M17 4l3 3-3 3M7 14l-3 3 3 3"/></svg></span><p class="mt-3 font-semibold text-slate-800 dark:text-slate-100">Aún no hay traspasos</p><p class="mt-1 text-sm text-slate-500 dark:text-slate-400">Cuando solicites o recibas mercancía, su seguimiento aparecerá aquí.</p></div>
        @endforelse

        {{ $transferencias->links(data: ['scrollTo' => false]) }}
    </section>
</div>
