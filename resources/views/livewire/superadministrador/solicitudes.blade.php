<div class="space-y-6">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div><p class="text-sm font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">Admisión de nuevos clientes</p><h1 class="mt-1 text-3xl font-extrabold tracking-tight">Solicitudes de contratación</h1><p class="mt-2 text-sm text-slate-500 dark:text-zinc-400">Revisa cada solicitud y aprovisiona su espacio de trabajo al aprobarla.</p></div>
        <span class="rounded-full bg-amber-50 px-4 py-2 text-sm font-bold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">{{ $pendientes }} pendientes</span>
    </header>

    @if($correoEstado)
        @php($correoEnviado = $correoEstado === 'enviado')
        <section role="status" @class(['rounded-2xl border p-5', 'border-emerald-200 bg-emerald-50 text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-100' => $correoEnviado, 'border-amber-200 bg-amber-50 text-amber-950 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100' => ! $correoEnviado])>
            <h2 class="font-bold">{{ $correoEnviado ? 'Tenant creado y correo enviado' : 'Tenant creado; falta entregar el acceso' }}</h2>
            @if($correoEnviado)
                <p class="mt-1 text-sm">Enviamos al administrador {{ $credencialesEmail }} sus credenciales. Al iniciar sesión, deberá cambiar su contraseña temporal.</p>
            @elseif($correoEstado === 'aprovisionamiento_pendiente')
                <p class="mt-1 text-sm">La base de datos del tenant todavía no está lista. No se envió un acceso que no podría iniciar sesión; reintenta el aprovisionamiento y vuelve a crear el acceso.</p>
            @elseif($correoEstado === 'smtp_credenciales_incompletas')
                <p class="mt-1 text-sm">SMTP ya está configurado, pero falta la contraseña de aplicación de Gmail en <code>MAIL_PASSWORD</code>. Agrégala al .env y usa “Reintentar envío”.</p>
                <div class="mt-4 grid gap-3 sm:grid-cols-2"><div class="rounded-xl bg-white/70 p-3 text-sm dark:bg-black/20"><span class="block text-xs opacity-70">Correo</span><strong>{{ $credencialesEmail }}</strong></div><div class="rounded-xl bg-white/70 p-3 text-sm dark:bg-black/20"><span class="block text-xs opacity-70">Contraseña temporal</span><strong class="font-mono">{{ $passwordTemporal }}</strong></div></div>
                <button type="button" wire:click="reenviarCorreoAcceso" class="mt-3 rounded-lg bg-amber-800 px-3 py-2 text-xs font-bold text-white disabled:opacity-50" wire:loading.attr="disabled">Reintentar envío</button>
                @error('correo')<p class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
            @else
                <p class="mt-1 text-sm">La solicitud quedó aprobada, pero no se entregó el correo. Revisa el mensaje de abajo, completa la configuración SMTP y pulsa “Reintentar envío”. La contraseña debe cambiarse al primer ingreso.</p>
                <div class="mt-4 grid gap-3 sm:grid-cols-2"><div class="rounded-xl bg-white/70 p-3 text-sm dark:bg-black/20"><span class="block text-xs opacity-70">Correo</span><strong>{{ $credencialesEmail }}</strong></div><div class="rounded-xl bg-white/70 p-3 text-sm dark:bg-black/20"><span class="block text-xs opacity-70">Contraseña temporal</span><strong class="font-mono">{{ $passwordTemporal }}</strong></div></div>
                <div class="mt-3 flex flex-wrap items-center gap-4"><button type="button" wire:click="reenviarCorreoAcceso" class="rounded-lg bg-amber-800 px-3 py-2 text-xs font-bold text-white disabled:opacity-50" wire:loading.attr="disabled">Reintentar envío</button><button type="button" wire:click="$set('passwordTemporal', null)" class="text-xs font-bold underline underline-offset-4">Ocultar contraseña temporal</button></div>
                @error('correo')<p class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
            @endif
        </section>
    @endif

    <div class="grid gap-6 xl:grid-cols-[.9fr_1.1fr]">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="flex flex-wrap gap-3 border-b border-slate-100 p-4 dark:border-zinc-800">
                <input wire:model.live.debounce.300ms="buscar" class="min-w-[220px] flex-1 rounded-xl border-slate-300 text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="Buscar negocio o correo">
                <select wire:model.live="estadoFiltro" class="rounded-xl border-slate-300 text-sm dark:border-zinc-700 dark:bg-zinc-950"><option value="pendiente">Pendientes</option><option value="aprobada">Aprobadas</option><option value="rechazada">Rechazadas</option><option value="todas">Todas</option></select>
            </div>
            <div class="divide-y divide-slate-100 dark:divide-zinc-800">
                @forelse($solicitudes as $solicitud)
                    <button type="button" wire:click="seleccionar({{ $solicitud->id }})" @class(['flex w-full items-center justify-between gap-4 p-4 text-left transition hover:bg-indigo-50/70 dark:hover:bg-indigo-950/20 sm:px-5', 'bg-indigo-50 dark:bg-indigo-950/30' => $solicitudSeleccionada === $solicitud->id])>
                        <span class="min-w-0"><strong class="block truncate text-sm">{{ $solicitud->nombre_negocio }}</strong><span class="mt-1 block truncate text-xs text-slate-500 dark:text-zinc-400">{{ $solicitud->email_contacto }} · {{ $solicitud->tipoInventario?->nombre }}</span></span>
                        <span class="shrink-0 text-right"><span @class(['rounded-full px-2.5 py-1 text-xs font-bold', 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' => $solicitud->estado === 'pendiente', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' => $solicitud->estado === 'aprobada', 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300' => $solicitud->estado === 'rechazada'])>{{ ucfirst($solicitud->estado) }}</span><span class="mt-1 block text-[11px] text-slate-500">{{ $solicitud->created_at?->format('d/m/Y') }}</span></span>
                    </button>
                @empty
                    <p class="p-10 text-center text-sm text-slate-500 dark:text-zinc-400">No hay solicitudes con estos filtros.</p>
                @endforelse
            </div>
            <div class="border-t border-slate-100 p-4 dark:border-zinc-800">{{ $solicitudes->links() }}</div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            @if($solicitudActual)
                <div class="border-b border-slate-100 bg-slate-50/70 p-5 dark:border-zinc-800 dark:bg-zinc-950/40 sm:p-6">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div class="flex min-w-0 items-center gap-3">
                            <span class="grid h-12 w-12 shrink-0 place-items-center rounded-2xl bg-indigo-100 text-lg font-extrabold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">{{ mb_strtoupper(mb_substr($solicitudActual->nombre_negocio, 0, 1)) }}</span>
                            <div class="min-w-0"><p class="text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">Solicitud de {{ $solicitudActual->tipoInventario?->nombre ?? 'negocio' }}</p><h2 class="mt-1 truncate text-xl font-extrabold tracking-tight text-slate-950 dark:text-white">{{ $solicitudActual->nombre_negocio }}</h2><p class="mt-1 break-all text-sm text-slate-600 dark:text-zinc-400">{{ $solicitudActual->email_contacto }}</p></div>
                        </div>
                        <span @class(['rounded-full px-3 py-1.5 text-xs font-bold', 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' => $solicitudActual->estado === 'pendiente', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300' => $solicitudActual->estado === 'aprobada', 'bg-slate-200 text-slate-700 dark:bg-zinc-800 dark:text-zinc-300' => $solicitudActual->estado === 'rechazada'])>{{ ucfirst($solicitudActual->estado) }}</span>
                    </div>
                    <div class="mt-4 rounded-xl border border-slate-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900"><div class="flex items-center gap-2 text-sm font-bold text-slate-900 dark:text-white"><span class="grid h-7 w-7 place-items-center rounded-lg bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300">i</span>Información de la solicitud</div><p class="mt-2 whitespace-pre-line text-sm leading-6 text-slate-600 dark:text-zinc-300">{{ $solicitudActual->observaciones ?: 'No se agregaron comentarios adicionales.' }}</p></div>
                </div>
                @if($solicitudActual->estado === 'pendiente')
                    <div class="space-y-5 p-5 sm:p-6">
                        <div><p class="text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">Paso 1 · Configuración</p><h3 class="mt-1 text-lg font-extrabold text-slate-950 dark:text-white">Aprobar y preparar el acceso</h3><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Define quién administrará el espacio, su plan y los módulos disponibles.</p></div>
                        <div class="grid gap-4 sm:grid-cols-2">
                            <label class="grid gap-1.5 text-sm font-semibold text-slate-800 dark:text-zinc-200 sm:col-span-2">Administrador inicial<input wire:model.live="adminNombre" class="rounded-xl border-slate-300 bg-white px-3 py-2.5 text-sm font-normal dark:border-zinc-700 dark:bg-zinc-950" placeholder="Nombre de la persona responsable">@error('adminNombre')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                            <label class="grid gap-1.5 text-sm font-semibold text-slate-800 dark:text-zinc-200 sm:col-span-2">Plan<select wire:model="planId" class="rounded-xl border-slate-300 bg-white px-3 py-2.5 text-sm font-normal dark:border-zinc-700 dark:bg-zinc-950"><option value="">Selecciona un plan activo</option>@foreach($planes as $plan)<option value="{{ $plan->id }}">{{ $plan->nombre }} · ${{ number_format((float) $plan->precio, 2) }} MXN / {{ $plan->periodicidad }}</option>@endforeach</select>@error('planId')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>
                        </div>
                        <fieldset class="rounded-2xl border border-slate-200 p-4 dark:border-zinc-800">
                            <legend class="flex w-full flex-wrap items-center justify-between gap-2 text-sm font-bold text-slate-900 dark:text-white"><span>Módulos autorizados</span><span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">{{ count($modulos) }} seleccionados</span></legend>
                            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Elige las funciones que tendrá disponibles este negocio.</p>
                            <div class="mt-3 grid gap-2 sm:grid-cols-2">@foreach($modulosDisponibles as $modulo)<label @class(['group flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border px-3 py-2.5 text-sm transition', 'border-indigo-300 bg-indigo-50/70 text-indigo-950 dark:border-indigo-700 dark:bg-indigo-950/40 dark:text-indigo-100' => in_array($modulo->clave, $modulos, true), 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 dark:border-zinc-700 dark:bg-zinc-950 dark:text-zinc-300'])><input type="checkbox" wire:model.live="modulos" value="{{ $modulo->clave }}" class="rounded border-slate-300 text-indigo-700 focus:ring-indigo-500">{{ $modulo->nombre }}</label>@endforeach</div>@error('modulos')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                        </fieldset>
                        <button type="button" wire:click="aprobar" wire:confirm="¿Aprobar y crear el tenant con este plan, módulos y administrador?" class="flex w-full items-center justify-center gap-2 rounded-xl bg-indigo-700 px-4 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-800 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:cursor-not-allowed disabled:opacity-50" @disabled($planes->isEmpty() || $modulosDisponibles->isEmpty())><span aria-hidden="true">✓</span>Aprobar y crear tenant</button>
                        @if($planes->isEmpty())<p class="text-xs text-amber-700">Crea al menos un plan antes de aprobar solicitudes.</p>@endif
                        @if($modulosDisponibles->isEmpty())<p class="text-xs text-amber-700">Activa módulos en el catálogo antes de aprobar solicitudes.</p>@endif
                        <details class="group rounded-xl border border-red-200/80 bg-red-50/40 p-4 dark:border-red-900/70 dark:bg-red-950/15"><summary class="cursor-pointer text-sm font-bold text-red-800 dark:text-red-300">Rechazar solicitud</summary><div class="mt-3 space-y-3"><label class="grid gap-1.5 text-sm font-semibold text-slate-800 dark:text-zinc-200">Motivo<textarea wire:model="motivoRechazo" rows="2" class="rounded-xl border-slate-300 bg-white text-sm dark:border-zinc-700 dark:bg-zinc-950" placeholder="Explica brevemente el motivo del rechazo"></textarea>@error('motivoRechazo')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label><button type="button" wire:click="rechazar" wire:confirm="¿Marcar esta solicitud como rechazada?" class="w-full rounded-xl border border-red-200 bg-white px-4 py-2.5 text-sm font-bold text-red-700 transition hover:bg-red-100 dark:border-red-900 dark:bg-zinc-950 dark:text-red-300 dark:hover:bg-red-950/40">Confirmar rechazo</button></div></details>
                    </div>
                @else
                    <div class="p-5 sm:p-6"><p class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300">Esta solicitud ya fue <strong>{{ $solicitudActual->estado }}</strong>.</p></div>
                @endif
            @else
                <div class="grid min-h-64 place-items-center text-center"><div><span class="mx-auto grid h-12 w-12 place-items-center rounded-2xl bg-indigo-50 text-xl text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">↗</span><h2 class="mt-4 font-bold">Selecciona una solicitud</h2><p class="mt-1 max-w-xs text-sm text-slate-500 dark:text-zinc-400">Aquí revisarás los datos y decidirás si se aprueba el acceso a MULTIVERSE.</p></div></div>
            @endif
        </section>
    </div>
</div>
