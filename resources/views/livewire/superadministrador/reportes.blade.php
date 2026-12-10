<div class="space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-4"><div><p class="text-sm font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">Visibilidad de plataforma</p><h1 class="mt-1 text-3xl font-extrabold">Reportes globales</h1><p class="mt-2 text-sm text-slate-500 dark:text-zinc-400">Indicadores calculados a partir de altas, suscripciones, pagos y auditoría.</p></div><button wire:click="exportar" class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-indigo-800">Exportar tenants CSV</button></header>
    <div class="flex flex-wrap items-end gap-3 rounded-2xl border border-slate-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900"><label class="grid gap-1 text-xs font-bold">Desde<input wire:model="desde" type="date" class="rounded-xl border-slate-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label><label class="grid gap-1 text-xs font-bold">Hasta<input wire:model="hasta" type="date" class="rounded-xl border-slate-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label><label class="grid gap-1 text-xs font-bold">Negocio<input wire:model="buscarTenant" type="search" maxlength="100" placeholder="Nombre del negocio" class="rounded-xl border-slate-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"></label><label class="grid gap-1 text-xs font-bold">Estado<select wire:model="estadoTenant" class="rounded-xl border-slate-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"><option value="">Todos</option><option value="activo">Activo</option><option value="inactivo">Inactivo</option><option value="suspendido">Suspendido</option><option value="pendiente">Pendiente</option><option value="configuracion_pendiente">Configuración pendiente</option></select></label><button wire:click="$refresh" class="rounded-xl border border-indigo-200 px-4 py-2.5 text-sm font-bold text-indigo-800 dark:border-indigo-900 dark:text-indigo-300">Aplicar filtros</button><p class="w-full text-xs text-slate-500">Nombre y estado filtran las estadísticas y la exportación de negocios; los demás indicadores usan el periodo.</p>@error('desde')<span class="text-xs text-red-600">{{ $message }}</span>@enderror @error('hasta')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</div>
    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">@foreach([['Nuevos tenants', $tenantsNuevos], ['Nuevas suscripciones', $suscripcionesNuevas], ['Ingresos registrados', '$'.number_format($ingresos, 2).' MXN'], ['Pagos registrados', $pagosRegistrados], ['Acciones auditadas', $accionesAdmin]] as [$label, $value])<article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900"><p class="text-xs font-medium text-slate-500">{{ $label }}</p><p class="mt-2 text-2xl font-extrabold">{{ $value }}</p></article>@endforeach</div>
    <div class="grid gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900"><h2 class="font-bold">Tenants por estado</h2><div class="mt-4 space-y-3">@forelse($tenantsPorEstado as $item)<div class="flex items-center justify-between rounded-xl bg-slate-50 p-3 text-sm dark:bg-zinc-800"><span>{{ ucfirst($item->estado) }}</span><strong>{{ number_format($item->total) }}</strong></div>@empty<p class="text-sm text-slate-500">Sin datos.</p>@endforelse</div></section>
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-zinc-800 dark:bg-zinc-900"><h2 class="font-bold">Tenants por tipo de negocio</h2><div class="mt-4 space-y-3">@forelse($tenantsPorTipo as $item)<div class="flex items-center justify-between rounded-xl bg-slate-50 p-3 text-sm dark:bg-zinc-800"><span>{{ $item->tipo }}</span><strong>{{ number_format($item->total) }}</strong></div>@empty<p class="text-sm text-slate-500">Sin datos.</p>@endforelse</div></section>
    </div>
    <label class="grid max-w-md gap-1.5 text-sm font-semibold text-slate-700 dark:text-zinc-200">Negocio para usuarios y registro administrativo
        <select wire:model.live="tenantId" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm dark:border-zinc-700 dark:bg-zinc-950"><option value="">Todos los negocios</option>@foreach($tenants as $tenant)<option value="{{ $tenant->id }}">{{ $tenant->nombre }}</option>@endforeach</select>
    </label>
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
            <div class="border-t border-slate-100 p-4">{{ $usuarios->links() }}</div>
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
            <div class="border-t border-slate-100 p-4">{{ $auditorias->links() }}</div>
        </div>
    </section>

</div>
