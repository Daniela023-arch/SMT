<div class="space-y-8">
    <div>
        <p class="text-xs font-bold uppercase tracking-[.2em] text-blue-700">Supervisión de plataforma</p>
        <h1 class="mt-2 text-3xl font-bold tracking-tight text-slate-950">Supervisión global</h1>
        <p class="mt-2 text-sm text-slate-600">Consulta las personas, sucursales y movimientos de cada tenant desde una sola pantalla.</p>
    </div>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="flex flex-col justify-between gap-3 border-b border-slate-100 p-5 sm:flex-row sm:items-center dark:border-zinc-800">
            <div><h2 class="font-bold text-slate-900 dark:text-white">Filtrar supervisión</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Tenant y periodo se aplican a los registros globales.</p></div>
            <button type="button" wire:click="limpiarFiltros" class="inline-flex items-center justify-center gap-2 self-start rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200 dark:hover:bg-zinc-800 sm:self-auto"><svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.6-6.4L3 8"/><path d="M3 3v5h5"/></svg>Restablecer filtros</button>
        </div>
        <div class="grid gap-3 p-5 sm:grid-cols-2 xl:grid-cols-3">
            <label class="grid gap-1.5 text-xs font-semibold text-slate-600 dark:text-zinc-300"><span>Tenant</span><select wire:model.live="tenantId" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-normal text-slate-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"><option value="">Todos los tenants</option>@foreach($tenants as $tenant)<option value="{{ $tenant->id }}">{{ $tenant->nombre }}</option>@endforeach</select></label>
            <label class="grid gap-1.5 text-xs font-semibold text-slate-600 dark:text-zinc-300"><span>Desde</span><input wire:model.live="desde" type="date" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-normal text-slate-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"></label>
            <label class="grid gap-1.5 text-xs font-semibold text-slate-600 dark:text-zinc-300"><span>Hasta</span><input wire:model.live="hasta" type="date" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-normal text-slate-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"></label>
            <div class="sm:col-span-2 xl:col-span-3">
                <p class="mb-2 text-xs font-semibold text-slate-500 dark:text-zinc-400">Periodos rápidos</p>
                <div class="flex flex-wrap gap-2">
                    @foreach(['hoy' => 'Hoy', '7' => '7 días', '30' => '30 días', '90' => '90 días', 'todo' => 'Todo el historial'] as $periodo => $etiqueta)
                        <button type="button" wire:click="actualizarPeriodo('{{ $periodo }}')" @class(['rounded-lg border px-3 py-2 text-xs font-semibold transition', 'border-indigo-200 bg-indigo-50 text-indigo-800 dark:border-indigo-900 dark:bg-indigo-500/10 dark:text-indigo-200' => $periodoRapido === $periodo, 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300 dark:hover:bg-zinc-800' => $periodoRapido !== $periodo])>{{ $etiqueta }}</button>
                    @endforeach
                    @if($desde !== '' && $hasta !== '' && $desde > $hasta)<span role="alert" class="self-center text-xs font-semibold text-rose-700 dark:text-rose-300">La fecha inicial debe ser anterior a la fecha final.</span>@endif
                </div>
            </div>
        </div>
    </section>

    <section class="space-y-3">
        <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-end">
            <div><h2 class="text-xl font-bold text-slate-900">Personas del tenant</h2><p class="text-sm text-slate-500">Consulta sus roles, estado y asignaciones. No se modifican cuentas desde esta vista.</p></div>
            <span class="text-xs font-medium text-slate-500">{{ number_format($usuarios->total()) }} personas</span>
        </div>
        <div class="grid gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-3 dark:border-zinc-800 dark:bg-zinc-900"><label class="grid gap-1.5 text-xs font-semibold text-slate-600 dark:text-zinc-300"><span>Buscar persona</span><input wire:model.live.debounce.300ms="buscarUsuario" type="search" placeholder="Nombre o correo" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-normal text-slate-900 placeholder:text-slate-400 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"></label><label class="grid gap-1.5 text-xs font-semibold text-slate-600 dark:text-zinc-300"><span>Rol asignado</span><select wire:model.live="filtroRolUsuario" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-normal text-slate-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"><option value="">Todos los roles</option>@foreach($rolesUsuario as $rol)<option value="{{ $rol->slug }}">{{ $rol->nombre }}</option>@endforeach</select></label><label class="grid gap-1.5 text-xs font-semibold text-slate-600 dark:text-zinc-300"><span>Estado de cuenta</span><select wire:model.live="filtroEstadoUsuario" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-normal text-slate-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"><option value="todos">Todos</option><option value="activo">Activo</option><option value="inactivo">Inactivo</option></select></label></div>
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="overflow-x-auto"><table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-4 py-3">Persona</th><th class="px-4 py-3">Tenant</th><th class="px-4 py-3">Rol</th><th class="px-4 py-3">Sucursales</th><th class="px-4 py-3">Almacenes asignados</th><th class="px-4 py-3">Cuenta</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($usuarios as $usuario)
                        @php $rolTenant = $usuario->roles->first(fn ($rol) => (int) $rol->tenant_id === (int) $usuario->tenant_id); @endphp
                        <tr>
                            <td class="px-4 py-3"><span class="block font-semibold text-slate-900">{{ $usuario->name }}</span><span class="text-xs text-slate-500">{{ $usuario->email }}</span></td>
                            <td class="px-4 py-3 font-medium">{{ $usuario->tenant?->nombre ?? 'Tenant eliminado' }}</td>
                            <td class="px-4 py-3">{{ $rolTenant?->nombre ?? 'Sin rol' }}</td>
                            <td class="max-w-56 px-4 py-3 text-slate-600">{{ $usuario->establecimientos->pluck('nombre')->join(', ') ?: 'Sin asignación' }}</td>
                            <td class="max-w-56 px-4 py-3 text-slate-600">{{ $usuario->almacenesAsignados->pluck('nombre')->join(', ') ?: '—' }}</td>
                            <td class="px-4 py-3"><span @class(['rounded-full px-2.5 py-1 text-xs font-semibold', 'bg-emerald-50 text-emerald-800' => $usuario->activo, 'bg-slate-100 text-slate-600' => ! $usuario->activo])>{{ $usuario->activo ? 'Activo' : 'Inactivo' }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">No hay personas para el tenant o la búsqueda seleccionada.</td></tr>
                    @endforelse
                </tbody>
            </table></div>
            <div class="border-t border-slate-100 p-4">{{ $usuarios->links(data: ['scrollTo' => false]) }}</div>
        </div>
    </section>

    <section class="space-y-3">
        <div><h2 class="text-xl font-bold text-slate-900">Registro administrativo</h2><p class="text-sm text-slate-500">Cambios de configuración y acciones registradas en la bitácora.</p></div>
        <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="divide-y divide-slate-100">
                @forelse($auditorias as $evento)
                    <article class="grid gap-2 px-5 py-4 sm:grid-cols-[1fr_auto] sm:items-center"><div><p class="font-semibold text-slate-900">{{ str_replace('_', ' ', $evento->accion) }} <span class="font-normal text-slate-500">· {{ $evento->entidad ?? 'Evento' }}</span></p><p class="mt-1 text-xs text-slate-500">{{ $evento->tenant?->nombre ?? 'Plataforma' }} · {{ $evento->usuario?->name ?? 'Sistema' }}</p></div><time class="text-xs text-slate-500">{{ $evento->created_at?->format('d/m/Y H:i') }}</time></article>
                @empty<p class="p-6 text-center text-sm text-slate-500">Sin eventos para los filtros seleccionados.</p>@endforelse
            </div>
            <div class="border-t border-slate-100 p-4">{{ $auditorias->links(data: ['scrollTo' => false]) }}</div>
        </div>
    </section>

    <section class="space-y-3">
        <div><h2 class="text-xl font-bold text-slate-900">Movimientos de inventario</h2><p class="text-sm text-slate-500">Entradas, salidas, ajustes y transferencias registradas.</p></div>
        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm"><table class="w-full min-w-[760px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Fecha</th><th class="px-4 py-3">Tenant</th><th class="px-4 py-3">Movimiento</th><th class="px-4 py-3">Producto</th><th class="px-4 py-3">Almacén</th><th class="px-4 py-3">Usuario</th></tr></thead><tbody class="divide-y divide-slate-100">
            @forelse($movimientos as $movimiento)<tr><td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $movimiento->created_at?->format('d/m/Y H:i') }}</td><td class="px-4 py-3 font-medium">{{ $movimiento->tenant?->nombre }}</td><td class="px-4 py-3">{{ str_replace('_', ' ', $movimiento->tipo) }} · {{ $movimiento->cantidad }}</td><td class="px-4 py-3">{{ $movimiento->producto?->sku }} · {{ $movimiento->producto?->nombre }}</td><td class="px-4 py-3">{{ $movimiento->almacenOrigen?->nombre ?? $movimiento->almacenDestino?->nombre }}</td><td class="px-4 py-3">{{ $movimiento->usuario?->name ?? 'Sistema' }}</td></tr>@empty<tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Sin movimientos para los filtros seleccionados.</td></tr>@endforelse
        </tbody></table><div class="border-t border-slate-100 p-4">{{ $movimientos->links(data: ['scrollTo' => false]) }}</div></div>
    </section>

    <section class="space-y-3">
        <div><h2 class="text-xl font-bold text-slate-900">Ventas</h2><p class="text-sm text-slate-500">Consulta global de ventas sin controles para modificarlas.</p></div>
        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm"><table class="w-full min-w-[700px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Fecha</th><th class="px-4 py-3">Tenant</th><th class="px-4 py-3">Folio</th><th class="px-4 py-3">Sucursal / almacén</th><th class="px-4 py-3">Usuario</th><th class="px-4 py-3 text-right">Total</th><th class="px-4 py-3">Estado</th></tr></thead><tbody class="divide-y divide-slate-100">
            @forelse($ventas as $venta)<tr><td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $venta->created_at?->format('d/m/Y H:i') }}</td><td class="px-4 py-3 font-medium">{{ $venta->tenant?->nombre }}</td><td class="px-4 py-3">{{ $venta->folio }}</td><td class="px-4 py-3">{{ $venta->establecimiento?->nombre }} · {{ $venta->almacen?->nombre }}</td><td class="px-4 py-3">{{ $venta->usuario?->name }}</td><td class="px-4 py-3 text-right">${{ number_format((float) $venta->total, 2) }}</td><td class="px-4 py-3">{{ $venta->estado }}</td></tr>@empty<tr><td colspan="7" class="px-4 py-8 text-center text-slate-500">Sin ventas para los filtros seleccionados.</td></tr>@endforelse
        </tbody></table><div class="border-t border-slate-100 p-4">{{ $ventas->links(data: ['scrollTo' => false]) }}</div></div>
    </section>

    <section class="space-y-3">
        <div><h2 class="text-xl font-bold text-slate-900">Transferencias entre almacenes</h2><p class="text-sm text-slate-500">Seguimiento global de solicitudes, autorizaciones y recepciones.</p></div>
        <div class="overflow-x-auto rounded-2xl border border-slate-200 bg-white shadow-sm"><table class="w-full min-w-[760px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="px-4 py-3">Fecha</th><th class="px-4 py-3">Tenant</th><th class="px-4 py-3">Folio</th><th class="px-4 py-3">Ruta</th><th class="px-4 py-3">Solicitante</th><th class="px-4 py-3">Estado</th></tr></thead><tbody class="divide-y divide-slate-100">
            @forelse($transferencias as $transferencia)<tr><td class="whitespace-nowrap px-4 py-3 text-slate-500">{{ $transferencia->created_at?->format('d/m/Y H:i') }}</td><td class="px-4 py-3 font-medium">{{ $transferencia->tenant?->nombre }}</td><td class="px-4 py-3">{{ $transferencia->folio }}</td><td class="px-4 py-3">{{ $transferencia->almacenOrigen?->nombre }} → {{ $transferencia->almacenDestino?->nombre }}</td><td class="px-4 py-3">{{ $transferencia->solicitante?->name }}</td><td class="px-4 py-3">{{ str_replace('_', ' ', $transferencia->estado) }}</td></tr>@empty<tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Sin transferencias para los filtros seleccionados.</td></tr>@endforelse
        </tbody></table><div class="border-t border-slate-100 p-4">{{ $transferencias->links(data: ['scrollTo' => false]) }}</div></div>
    </section>
</div>
