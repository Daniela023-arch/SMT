<div class="space-y-6">
    <header><p class="text-sm font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">Acceso y seguridad</p><h1 class="mt-1 text-3xl font-extrabold">Usuarios de la plataforma</h1><p class="mt-2 text-sm text-slate-500 dark:text-zinc-400">Consulta cuentas globales y de tenants, administra el acceso y genera enlaces de recuperación.</p></header>
    @if($enlaceRestablecimiento)
        <div class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-950/60 p-4" wire:click.self="cerrarEnlace" wire:keydown.escape.window="cerrarEnlace" role="dialog" aria-modal="true" aria-labelledby="restablecer-acceso-titulo">
            <section class="w-full max-w-lg overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900" x-data="{ copiado: false }">
                <header class="flex items-start justify-between gap-4 border-b border-slate-100 p-5 dark:border-zinc-800">
                    <div class="flex items-start gap-3"><span class="grid size-11 shrink-0 place-items-center rounded-xl bg-indigo-50 text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 15v2m-6 4h12a2 2 0 0 0 2-2v-7a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v7a2 2 0 0 0 2 2ZM8 10V7a4 4 0 1 1 8 0v3"/></svg></span><div><h2 id="restablecer-acceso-titulo" class="text-lg font-bold text-slate-950 dark:text-white">Restablecer acceso</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Enlace de recuperación para la cuenta seleccionada.</p></div></div>
                    <button type="button" wire:click="cerrarEnlace" aria-label="Cerrar" class="grid size-9 shrink-0 place-items-center rounded-lg text-xl text-slate-500 hover:bg-slate-100 dark:hover:bg-zinc-800">✕</button>
                </header>
                <div class="space-y-4 p-5"><div class="rounded-xl bg-slate-50 p-4 dark:bg-zinc-950"><p class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Correo de la cuenta</p><p class="mt-1 break-all text-sm font-bold text-slate-900 dark:text-white">{{ $emailRestablecimiento }}</p></div><p class="text-sm leading-6 text-slate-600 dark:text-zinc-300">Comparte este enlace directamente con la persona. El sistema no envió ningún correo.</p><div><label for="enlace-restablecimiento" class="mb-2 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Enlace de recuperación</label><input id="enlace-restablecimiento" x-ref="enlace" readonly value="{{ $enlaceRestablecimiento }}" onclick="this.select()" class="w-full rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-sm text-slate-700 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200"></div></div>
                <footer class="flex flex-wrap justify-end gap-2 border-t border-slate-100 bg-slate-50/70 p-4 dark:border-zinc-800 dark:bg-zinc-950/50"><button type="button" wire:click="cerrarEnlace" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200">Cerrar</button><button type="button" x-on:click="if (navigator.clipboard) { navigator.clipboard.writeText($refs.enlace.value).then(() => copiado = true).catch(() => $refs.enlace.select()) } else { $refs.enlace.select() }" class="rounded-xl bg-indigo-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-indigo-800"><span x-text="copiado ? 'Copiado' : 'Copiar enlace'"></span></button></footer>
            </section>
        </div>
    @endif
    @error('usuario')<p role="alert" class="rounded-xl bg-red-50 p-3 text-sm text-red-700 dark:bg-red-950/30 dark:text-red-300">{{ $message }}</p>@enderror
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="border-b border-slate-100 bg-slate-50/60 p-4 dark:border-zinc-800 dark:bg-zinc-900">
            <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-[minmax(220px,1.5fr)_repeat(3,minmax(150px,1fr))_auto]">
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600 dark:text-zinc-300"><span>Buscar usuario</span><input wire:model.live.debounce.300ms="buscar" placeholder="Nombre, correo o empresa" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-normal text-slate-900 placeholder:text-slate-400 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"></label>
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600 dark:text-zinc-300"><span>Estado de acceso</span><select wire:model.live="filtroEstado" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-normal text-slate-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"><option value="todos">Todos los estados</option><option value="activo">Activo</option><option value="inactivo">Bloqueado</option></select></label>
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600 dark:text-zinc-300"><span>Tenant</span><select wire:model.live="filtroTenant" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-normal text-slate-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"><option value="">Todos los tenants</option><option value="global">Plataforma global</option>@foreach($tenants as $tenant)<option value="{{ $tenant->id }}">{{ $tenant->nombre }}</option>@endforeach</select></label>
                <label class="grid gap-1.5 text-xs font-semibold text-slate-600 dark:text-zinc-300"><span>Rol</span><select wire:model.live="filtroRol" class="min-h-11 rounded-xl border border-slate-300 bg-white px-3 text-sm font-normal text-slate-900 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"><option value="">Todos los roles</option>@foreach($roles as $rol)<option value="{{ $rol->slug }}">{{ $rol->nombre }}</option>@endforeach</select></label>
                <div class="flex items-end"><button type="button" wire:click="limpiarFiltros" @disabled($buscar === '' && $filtroEstado === 'todos' && $filtroTenant === '' && $filtroRol === '') class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white px-3 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 disabled:cursor-not-allowed disabled:opacity-45 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-200 dark:hover:bg-zinc-800 sm:w-auto"><svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M3 12a9 9 0 1 0 2.6-6.4L3 8"/><path d="M3 3v5h5"/></svg>Restablecer</button></div>
            </div>
            <p class="mt-3 text-xs text-slate-500 dark:text-zinc-400">{{ number_format($usuarios->total()) }} {{ $usuarios->total() === 1 ? 'usuario coincide' : 'usuarios coinciden' }} con los filtros.</p>
        </div>
        @php($usuariosAgrupados = $usuarios->getCollection()->groupBy(fn ($usuario) => $usuario->tenant_id ?? 'global'))
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-zinc-800 dark:text-zinc-400"><tr><th class="p-4">Usuario</th><th class="p-4">Rol</th><th class="p-4">Tenant</th><th class="p-4">Acceso</th><th class="p-4">Acciones</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                    @forelse($usuariosAgrupados as $usuariosTenant)
                        @php($tenantGrupo = $usuariosTenant->first()->tenant)
                        <tr wire:key="grupo-tenant-{{ $tenantGrupo?->id ?? 'global' }}" class="bg-slate-50/80 dark:bg-zinc-800/60"><th colspan="5" class="px-4 py-3 text-left"><div class="flex flex-wrap items-center justify-between gap-2"><span class="flex items-center gap-2 font-bold text-slate-800 dark:text-zinc-100"><span class="grid size-8 place-items-center rounded-lg bg-white text-indigo-700 shadow-sm dark:bg-zinc-900 dark:text-indigo-300"><svg viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="1.7"><path d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6"/></svg></span>{{ $tenantGrupo?->nombre ?? 'Plataforma global' }}</span><span class="rounded-full bg-white px-2.5 py-1 text-[11px] font-semibold text-slate-500 dark:bg-zinc-900 dark:text-zinc-400">{{ $usuariosTenant->count() }} {{ $usuariosTenant->count() === 1 ? 'usuario' : 'usuarios' }}</span></div></th></tr>
                        @foreach($usuariosTenant as $usuario)
                            <tr wire:key="usuario-global-{{ $usuario->id }}">
                                <td class="p-4"><strong class="block">{{ $usuario->name }}</strong><span class="text-xs text-slate-500">{{ $usuario->email }}</span></td>
                                <td class="p-4">{{ $usuario->roles->pluck('nombre')->join(', ') ?: 'Sin rol asignado' }}</td>
                                <td class="p-4">{{ $tenantGrupo?->nombre ?? 'Plataforma global' }}</td>
                                <td class="p-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $usuario->activo ? 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' : 'bg-red-50 text-red-700 dark:bg-red-500/15 dark:text-red-300' }}">{{ $usuario->activo ? 'Activo' : 'Bloqueado' }}</span></td>
                                <td class="p-4"><div class="flex items-center gap-2"><button wire:click="generarEnlaceRestablecimiento({{ $usuario->id }})" class="rounded-lg border border-indigo-200 px-3 py-2 text-xs font-bold text-indigo-800 dark:border-indigo-900 dark:text-indigo-300">Restablecer acceso</button>@if((int) $usuario->id === (int) auth()->id())<span title="No puedes bloquear tu propia cuenta" class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-semibold text-slate-500 dark:bg-zinc-800 dark:text-zinc-400">Tu cuenta</span>@else<button wire:click="solicitarCambioActivo({{ $usuario->id }})" class="rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold transition hover:bg-slate-50 dark:border-zinc-700 dark:hover:bg-zinc-800">{{ $usuario->activo ? 'Bloquear' : 'Activar' }}</button>@endif</div></td>
                            </tr>
                        @endforeach
                    @empty
                        <tr><td colspan="5" class="p-10 text-center text-slate-500">No se encontraron usuarios.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $usuarios->links(data: ['scrollTo' => false]) }}</div>
    </section>
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="border-b border-slate-100 p-4 dark:border-zinc-800">
            <h2 class="font-bold text-slate-900 dark:text-white">Cuentas de los negocios</h2>
            <p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Cuentas registradas en las bases independientes. El administrador de cada negocio gestiona su acceso y contraseña.</p>
            @if($filtroRol !== '')<p class="mt-2 text-xs text-slate-500">El filtro por rol solo aplica a las cuentas de la tabla anterior.</p>@endif
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[600px] text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500 dark:bg-zinc-800 dark:text-zinc-400"><tr><th class="p-4">Correo</th><th class="p-4">Negocio</th><th class="p-4">Acceso</th></tr></thead>
                <tbody class="divide-y divide-slate-100 dark:divide-zinc-800">
                    @forelse($cuentasAisladas as $cuenta)
                        <tr wire:key="directorio-tenant-{{ $cuenta->id }}"><td class="p-4 font-semibold">{{ $cuenta->email }}</td><td class="p-4">{{ $cuenta->tenant?->nombre ?? 'Negocio no disponible' }}</td><td class="p-4"><span class="rounded-full px-2.5 py-1 text-xs font-bold {{ $cuenta->activo ? 'bg-emerald-50 text-emerald-700' : 'bg-red-50 text-red-700' }}">{{ $cuenta->activo ? 'Activo' : 'Inactivo' }}</span></td></tr>
                    @empty
                        <tr><td colspan="3" class="p-8 text-center text-slate-500">No se encontraron cuentas de negocios con estos filtros.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-4">{{ $cuentasAisladas->links(data: ['scrollTo' => false]) }}</div>
    </section>
    @if($usuarioCambioPendiente)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/50 p-4 backdrop-blur-sm" wire:click.self="cancelarCambioActivo" wire:keydown.escape="cancelarCambioActivo" role="dialog" aria-modal="true" aria-labelledby="confirmar-acceso-titulo">
            <section class="w-full max-w-md overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <header class="flex items-start gap-3 border-b border-slate-100 p-5 dark:border-zinc-800">
                    <span @class(['grid size-11 shrink-0 place-items-center rounded-xl', 'bg-amber-50 text-amber-700 dark:bg-amber-500/10 dark:text-amber-300' => $usuarioCambioPendiente->activo, 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/10 dark:text-emerald-300' => ! $usuarioCambioPendiente->activo])>
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 3 4 7v5c0 5 3.5 8 8 9 4.5-1 8-4 8-9V7l-8-4Z"/><path d="M12 8v4m0 4h.01"/></svg>
                    </span>
                    <div class="min-w-0 flex-1"><h2 id="confirmar-acceso-titulo" class="text-lg font-bold text-slate-950 dark:text-white">{{ $usuarioCambioPendiente->activo ? '¿Bloquear el acceso?' : '¿Reactivar el acceso?' }}</h2><p class="mt-1 text-sm leading-5 text-slate-600 dark:text-zinc-300">{{ $usuarioCambioPendiente->activo ? 'La persona no podrá iniciar sesión mientras su cuenta esté bloqueada.' : 'La persona podrá volver a iniciar sesión en la plataforma.' }}</p></div>
                    <button type="button" wire:click="cancelarCambioActivo" class="rounded-lg p-1.5 text-slate-500 transition hover:bg-slate-100 hover:text-slate-800 dark:hover:bg-zinc-800 dark:hover:text-white" aria-label="Cerrar confirmación"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
                </header>
                <div class="p-5">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-zinc-700 dark:bg-zinc-950"><p class="truncate font-semibold text-slate-900 dark:text-white">{{ $usuarioCambioPendiente->name }}</p><p class="mt-0.5 truncate text-sm text-slate-500 dark:text-zinc-400">{{ $usuarioCambioPendiente->email }}</p><p class="mt-2 text-xs text-slate-500 dark:text-zinc-400">{{ $usuarioCambioPendiente->tenant?->nombre ?? 'Plataforma global' }}</p></div>
                    @error('usuario')<p role="alert" class="mt-3 rounded-lg bg-rose-50 px-3 py-2 text-sm text-rose-700 dark:bg-rose-500/10 dark:text-rose-300">{{ $message }}</p>@enderror
                </div>
                <footer class="flex flex-col-reverse justify-end gap-2 border-t border-slate-100 bg-slate-50/70 p-4 sm:flex-row dark:border-zinc-800 dark:bg-zinc-950/50"><button type="button" wire:click="cancelarCambioActivo" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800">Cancelar</button><button type="button" wire:click="confirmarCambioActivo" wire:loading.attr="disabled" class="rounded-xl px-4 py-2.5 text-sm font-bold text-white transition disabled:opacity-50 {{ $usuarioCambioPendiente->activo ? 'bg-rose-700 hover:bg-rose-800' : 'bg-indigo-700 hover:bg-indigo-800' }}">{{ $usuarioCambioPendiente->activo ? 'Sí, bloquear cuenta' : 'Sí, reactivar cuenta' }}</button></footer>
            </section>
        </div>
    @endif
</div>
