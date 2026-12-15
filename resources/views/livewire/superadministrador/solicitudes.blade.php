<div class="space-y-6" wire:keydown.escape.window="cerrarDetalle">
    <header class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-sm font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">Admisión de nuevos clientes</p>
            <h1 class="mt-1 text-3xl font-extrabold tracking-tight text-slate-950 dark:text-white">Solicitudes</h1>
            <p class="mt-2 text-sm text-slate-500 dark:text-zinc-400">Revisa la información y aprueba el acceso inicial de cada negocio.</p>
        </div>
        <span class="rounded-full bg-amber-50 px-4 py-2 text-sm font-bold text-amber-800 dark:bg-amber-500/15 dark:text-amber-300">{{ $pendientes }} pendientes</span>
    </header>

    @if($correoEstado)
        @php($correoEnviado = $correoEstado === 'enviado')
        <section role="status" @class(['rounded-2xl border p-5', 'border-emerald-200 bg-emerald-50 text-emerald-950 dark:border-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-100' => $correoEnviado, 'border-amber-200 bg-amber-50 text-amber-950 dark:border-amber-900 dark:bg-amber-950/30 dark:text-amber-100' => ! $correoEnviado])>
            <h2 class="font-bold">{{ $correoEnviado ? 'Tenant creado y correo enviado' : 'Tenant creado; falta entregar el acceso' }}</h2>
            @if($correoEnviado)
                <p class="mt-1 text-sm">Enviamos las credenciales iniciales a {{ $credencialesEmail }}. Al ingresar, deberá cambiar la contraseña temporal.</p>
            @elseif($correoEstado === 'aprovisionamiento_pendiente')
                <p class="mt-1 text-sm">La base de datos todavía no está lista. No se envió un acceso que no podría iniciar sesión.</p>
            @else
                <p class="mt-1 text-sm">La solicitud quedó aprobada, pero no se entregó el correo. Revisa el mensaje de abajo, completa SMTP y pulsa “Reintentar envío”.</p>
                <div class="mt-4 grid gap-3 sm:grid-cols-2">
                    <div class="rounded-xl bg-white/70 p-3 text-sm dark:bg-black/20"><span class="block text-xs opacity-70">Correo</span><strong>{{ $credencialesEmail }}</strong></div>
                    @if($passwordTemporal)
                        <div class="rounded-xl bg-white/70 p-3 text-sm dark:bg-black/20"><span class="block text-xs opacity-70">Contraseña temporal</span><strong class="font-mono">{{ $passwordTemporal }}</strong></div>
                    @endif
                </div>
                @if($passwordTemporal)
                    <div class="mt-3 flex flex-wrap items-center gap-4">
                        <button type="button" wire:click="reenviarCorreoAcceso" class="rounded-lg bg-amber-800 px-3 py-2 text-xs font-bold text-white disabled:opacity-50" wire:loading.attr="disabled">Reintentar envío</button>
                        <button type="button" wire:click="$set('passwordTemporal', null)" class="text-xs font-bold underline underline-offset-4">Ocultar contraseña temporal</button>
                    </div>
                    @error('correo')<p class="mt-2 text-xs font-semibold text-red-700">{{ $message }}</p>@enderror
                @endif
            @endif
        </section>
    @endif

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
        <div class="border-b border-slate-100 bg-slate-50/70 p-5 dark:border-zinc-800 dark:bg-zinc-950/30 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><h2 class="text-base font-bold text-slate-950 dark:text-white">Buscar solicitudes</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Encuentra un negocio por nombre o correo y filtra por estado.</p></div>
                <span class="rounded-full bg-white px-3 py-1 text-xs font-semibold text-slate-600 ring-1 ring-slate-200 dark:bg-zinc-900 dark:text-zinc-300 dark:ring-zinc-700">{{ $solicitudes->total() }} {{ $solicitudes->total() === 1 ? 'resultado' : 'resultados' }}</span>
            </div>
            <div class="mt-5 grid items-end gap-3 md:grid-cols-[minmax(0,1fr)_minmax(180px,240px)_auto]">
                <div><label for="buscar-solicitudes" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Negocio o correo</label><div class="relative"><svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-slate-400"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg><input id="buscar-solicitudes" wire:model.live.debounce.300ms="buscar" type="search" class="w-full rounded-xl border-slate-300 bg-white py-2.5 pl-10 pr-4 text-sm text-slate-900 placeholder:text-slate-400 focus:border-indigo-500 focus:ring-indigo-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white" placeholder="Ej. Ferretería o correo"></div></div>
                <div><label for="estado-solicitudes" class="mb-1.5 block text-xs font-semibold text-slate-700 dark:text-zinc-300">Estado</label><select id="estado-solicitudes" wire:model.live="estadoFiltro" class="w-full rounded-xl border-slate-300 bg-white py-2.5 text-sm text-slate-900 focus:border-indigo-500 focus:ring-indigo-500 dark:border-zinc-700 dark:bg-zinc-900 dark:text-white"><option value="pendiente">Pendientes</option><option value="aprobada">Aprobadas</option><option value="rechazada">Rechazadas</option><option value="todas">Todas</option></select></div>
                <button type="button" wire:click="restablecerFiltros" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-100 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800">Restablecer</button>
            </div>
        </div>
        <div class="divide-y divide-slate-100 dark:divide-zinc-800">
            @forelse($solicitudes as $solicitud)
                <div wire:key="solicitud-{{ $solicitud->id }}" class="grid w-full gap-3 p-4 text-left transition hover:bg-indigo-50/60 dark:hover:bg-indigo-950/20 sm:grid-cols-[minmax(0,1fr)_auto_auto] sm:items-center sm:px-6">
                    <span class="min-w-0">
                        <strong class="block truncate text-sm text-slate-950 dark:text-white">{{ $solicitud->nombre_negocio }}</strong>
                        <span class="mt-1 block truncate text-xs text-slate-500 dark:text-zinc-400">{{ $solicitud->email_contacto }} · {{ $solicitud->tipoInventario?->nombre }}</span>
                        @if($solicitud->planSuscripcion)
                            <span class="mt-1 block truncate text-xs font-semibold text-indigo-700 dark:text-indigo-300">{{ $solicitud->planSuscripcion->nombre }} · {{ ucfirst($solicitud->planSuscripcion->periodicidad) }}</span>
                        @endif
                    </span>
                    <span @class(['w-fit rounded-full px-3 py-1 text-xs font-bold', 'bg-amber-50 text-amber-700 dark:bg-amber-500/15 dark:text-amber-300' => $solicitud->estado === 'pendiente', 'bg-emerald-50 text-emerald-700 dark:bg-emerald-500/15 dark:text-emerald-300' => $solicitud->estado === 'aprobada', 'bg-slate-100 text-slate-600 dark:bg-zinc-800 dark:text-zinc-300' => $solicitud->estado === 'rechazada'])>{{ ucfirst($solicitud->estado) }}</span>
                    <div class="flex items-center justify-between gap-3 text-xs text-slate-500 dark:text-zinc-400 sm:justify-end"><span>{{ $solicitud->created_at?->format('d/m/Y') }}</span><button type="button" wire:click="seleccionar({{ $solicitud->id }})" class="rounded-xl bg-indigo-700 px-4 py-2.5 text-xs font-bold text-white transition hover:bg-indigo-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2">Ver solicitud <span aria-hidden="true">→</span></button></div>
                </div>
            @empty
                <p class="p-10 text-center text-sm text-slate-500 dark:text-zinc-400">No hay solicitudes con estos filtros.</p>
            @endforelse
        </div>
        <div class="border-t border-slate-100 p-4 dark:border-zinc-800">{{ $solicitudes->links(data: ['scrollTo' => false]) }}</div>
    </section>

    @if($solicitudActual)
        <div class="fixed inset-0 z-[100] flex items-center justify-center overflow-y-auto bg-slate-950/60 p-3 backdrop-blur-sm sm:p-6" role="dialog" aria-modal="true" aria-labelledby="solicitud-modal-title" wire:click.self="cerrarDetalle">
            <section class="relative my-auto flex max-h-[94vh] w-full max-w-4xl flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-2xl dark:border-zinc-700 dark:bg-zinc-900">
                <header class="flex items-start justify-between gap-4 border-b border-slate-100 bg-slate-50/80 px-5 py-4 dark:border-zinc-800 dark:bg-zinc-950/50 sm:px-7">
                    <div class="flex min-w-0 items-center gap-3">
                        <span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-indigo-100 text-lg font-extrabold text-indigo-700 dark:bg-indigo-500/15 dark:text-indigo-300">{{ mb_strtoupper(mb_substr($solicitudActual->nombre_negocio, 0, 1)) }}</span>
                        <div class="min-w-0">
                            <p class="text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">Solicitud de {{ $solicitudActual->tipoInventario?->nombre ?? 'negocio' }}</p>
                            <h2 id="solicitud-modal-title" class="mt-0.5 truncate text-lg font-extrabold text-slate-950 dark:text-white">{{ $solicitudActual->nombre_negocio }}</h2>
                            <p class="truncate text-sm text-slate-500 dark:text-zinc-400">{{ $solicitudActual->email_contacto }}</p>
                        </div>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <span @class(['rounded-full px-3 py-1.5 text-xs font-bold', 'bg-amber-100 text-amber-800 dark:bg-amber-500/15 dark:text-amber-300' => $solicitudActual->estado === 'pendiente', 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/15 dark:text-emerald-300' => $solicitudActual->estado === 'aprobada', 'bg-slate-200 text-slate-700 dark:bg-zinc-800 dark:text-zinc-300' => $solicitudActual->estado === 'rechazada'])>{{ ucfirst($solicitudActual->estado) }}</span>
                        <button type="button" wire:click="cerrarDetalle" aria-label="Cerrar detalle" class="grid size-9 place-items-center rounded-xl border border-slate-200 text-slate-500 transition hover:bg-white hover:text-slate-900 dark:border-zinc-700 dark:hover:bg-zinc-800 dark:hover:text-white">✕</button>
                    </div>
                </header>

                <div class="space-y-5 overflow-y-auto p-5 sm:p-7">
                    @if($correoYaRegistrado)
                        <div role="alert" class="rounded-2xl border border-amber-300 bg-amber-50 px-4 py-3 text-sm leading-6 text-amber-950 dark:border-amber-800 dark:bg-amber-950/40 dark:text-amber-100"><strong class="block">El correo ya está registrado</strong>Este correo ya pertenece a otra cuenta. Para crear un negocio nuevo, solicita otra dirección de correo y envía una nueva solicitud.</div>
                    @endif
                    @error('adminEmail')<div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm font-semibold text-rose-700 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-300">{{ $message }}</div>@enderror
                    @php($camposSolicitud = $datosSolicitud['campos'])
                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white dark:border-zinc-800 dark:bg-zinc-900">
                        <div class="border-b border-slate-100 px-5 py-4 dark:border-zinc-800">
                            <h3 class="text-base font-extrabold text-slate-950 dark:text-white">Datos de la solicitud</h3>
                            <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Información proporcionada por el negocio al solicitar acceso.</p>
                        </div>
                        <dl class="grid gap-x-6 gap-y-4 px-5 py-4 sm:grid-cols-2">
                            <div class="min-w-0"><dt class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Negocio</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900 dark:text-white">{{ $solicitudActual->nombre_negocio }}</dd></div>
                            <div class="min-w-0"><dt class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Persona responsable</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900 dark:text-white">{{ $camposSolicitud['Responsable'] ?? 'No proporcionado' }}</dd></div>
                            <div class="min-w-0"><dt class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Correo electrónico</dt><dd class="mt-1 break-all text-sm font-semibold text-slate-900 dark:text-white">{{ $solicitudActual->email_contacto }}</dd></div>
                            <div class="min-w-0"><dt class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Teléfono</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900 dark:text-white">{{ $camposSolicitud['Teléfono'] ?? 'No proporcionado' }}</dd></div>
                            <div class="min-w-0"><dt class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Plan solicitado</dt><dd class="mt-1 break-words text-sm font-semibold text-slate-900 dark:text-white">@if($solicitudActual->planSuscripcion) {{ $solicitudActual->planSuscripcion->nombre }} · ${{ number_format((float) $solicitudActual->planSuscripcion->precio, 2) }} {{ $solicitudActual->planSuscripcion->moneda }} / {{ $solicitudActual->planSuscripcion->periodicidad }} @else <span class="text-rose-700 dark:text-rose-300">No registrado en esta solicitud</span> @endif</dd></div>
                            <div><dt class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Fecha de solicitud</dt><dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-white">{{ $solicitudActual->created_at?->format('d/m/Y H:i') ?? 'No disponible' }}</dd></div>
                            <div><dt class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Aviso de privacidad</dt><dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-white">{{ isset($camposSolicitud['Aviso de privacidad aceptado']) ? 'Aceptado · '.$camposSolicitud['Aviso de privacidad aceptado'] : 'Sin registro en esta solicitud' }}</dd></div>
                            <div><dt class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Términos y condiciones</dt><dd class="mt-1 text-sm font-semibold text-slate-900 dark:text-white">{{ $solicitudActual?->terminos_aceptados_at ? 'Aceptados por '.$solicitudActual->terminos_aceptados_por.' ('.$solicitudActual->terminos_aceptados_email.') · '.$solicitudActual->terminos_aceptados_at.' · versión '.$solicitudActual->terminos_version : 'Sin registro en esta solicitud' }}</dd></div>
                        </dl>
                        <div class="space-y-3 border-t border-slate-100 px-5 py-4 dark:border-zinc-800">
                            <div><h4 class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Descripción de la operación</h4><p class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-700 dark:text-zinc-300">{{ $camposSolicitud['Descripción'] ?? 'No proporcionada' }}</p></div>
                            <div><h4 class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Comentarios adicionales</h4><p class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-700 dark:text-zinc-300">{{ $camposSolicitud['Comentarios'] ?? 'Sin comentarios adicionales' }}</p></div>
                            @if($datosSolicitud['texto_anterior'] !== '')
                                <div class="rounded-xl bg-slate-50 p-3 dark:bg-zinc-950"><h4 class="text-xs font-semibold text-slate-500 dark:text-zinc-400">Información registrada anteriormente</h4><p class="mt-1 whitespace-pre-line break-words text-sm leading-6 text-slate-700 dark:text-zinc-300">{{ $datosSolicitud['texto_anterior'] }}</p></div>
                            @endif
                        </div>
                    </section>

                    @if(! $solicitudActual->planSuscripcion)
                        <p class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-700 dark:border-rose-900 dark:bg-rose-950/30 dark:text-rose-300">Esta solicitud no tiene un plan registrado. Solicita al negocio que vuelva a enviarla con un plan seleccionado.</p>
                    @endif
                    @error('solicitud')<p class="text-sm font-semibold text-rose-700 dark:text-rose-300">{{ $message }}</p>@enderror

                    @if($solicitudActual->estado === 'pendiente')
                        <section class="space-y-4">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-indigo-700 dark:text-indigo-300">Configuración de acceso</p>
                                <h3 class="mt-1 text-base font-extrabold text-slate-950 dark:text-white">Administrador y módulos</h3>
                            </div>
                            <label class="grid gap-1.5 text-sm font-semibold text-slate-800 dark:text-zinc-200">Administrador inicial<input wire:model.live="adminNombre" class="rounded-xl border-slate-300 bg-white px-3 py-2.5 text-sm font-normal dark:border-zinc-700 dark:bg-zinc-950" placeholder="Nombre de la persona responsable">@error('adminNombre')<span class="text-xs text-red-600">{{ $message }}</span>@enderror</label>

                            <fieldset class="rounded-2xl border border-slate-200 bg-white p-4 dark:border-zinc-800 dark:bg-zinc-900 sm:p-5">
                                <legend class="px-1 text-sm font-bold text-slate-900 dark:text-white">Accesos del administrador</legend>
                                <p class="text-xs leading-5 text-slate-500 dark:text-zinc-400">Selecciona los accesos del negocio. Las secciones incluidas están disponibles para el administrador.</p>
                                <h4 class="mt-4 text-sm font-bold text-slate-900 dark:text-white">Módulos principales</h4>
                                <div class="mt-2 grid gap-2 sm:grid-cols-2">
                                    @foreach(['Mi negocio', 'Reportes', 'Compras'] as $seccion)
                                        <div class="flex min-h-12 items-center gap-3 rounded-xl border border-slate-200 px-3 dark:border-zinc-700"><span class="grid size-6 shrink-0 place-items-center rounded-full bg-emerald-50 text-xs font-bold text-emerald-700 dark:bg-emerald-950 dark:text-emerald-300" aria-hidden="true">✓</span><span class="flex-1 text-sm font-semibold text-slate-800 dark:text-zinc-100">{{ $seccion }}</span><span class="text-[11px] font-medium text-slate-500 dark:text-zinc-400">Incluido</span></div>
                                    @endforeach
                                    @foreach($modulosDisponibles->filter(fn ($modulo) => ! str_starts_with($modulo->clave, 'inventario_')) as $modulo)
                                        <label @class(['flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border px-3 transition', 'border-indigo-300 bg-indigo-50/60 dark:border-indigo-700 dark:bg-indigo-950/30' => in_array($modulo->clave, $modulos, true), 'border-slate-200 hover:border-indigo-300 dark:border-zinc-700' => ! in_array($modulo->clave, $modulos, true)])>
                                            <input type="checkbox" wire:model.live="modulos" value="{{ $modulo->clave }}" class="size-4 rounded border-slate-300 text-indigo-700 focus:ring-indigo-500"><span class="text-sm font-semibold text-slate-800 dark:text-zinc-100">{{ match ($modulo->clave) { 'sucursales' => 'Sucursales', 'stock' => 'Inventario', 'ventas' => 'Punto de venta', default => $modulo->nombre } }}</span>
                                        </label>
                                    @endforeach
                                </div>
                                <div class="mt-5 rounded-xl border border-slate-200 bg-slate-50 p-4 dark:border-zinc-700 dark:bg-zinc-950">
                                    <h4 class="text-sm font-bold text-slate-900 dark:text-white">Opciones de inventario</h4>
                                    <p class="mt-1 text-xs text-slate-500 dark:text-zinc-400">Estas opciones pertenecen a Inventario.</p>
                                    <div class="mt-3 grid gap-2 sm:grid-cols-2">
                                    @foreach($modulosDisponibles->filter(fn ($modulo) => str_starts_with($modulo->clave, 'inventario_')) as $modulo)
                                        <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 bg-white px-3 py-3 dark:border-zinc-700 dark:bg-zinc-900">
                                            <input type="checkbox" wire:model.live="modulos" value="{{ $modulo->clave }}" class="size-4 rounded border-slate-300 text-indigo-700 focus:ring-indigo-500">
                                            <span class="text-sm font-semibold text-slate-800 dark:text-zinc-100">{{ $modulo->nombre }}</span>
                                        </label>
                                    @endforeach
                                    </div>
                                </div>
                                <p class="mt-3 text-xs leading-5 text-slate-500 dark:text-zinc-400">Inventario y punto de venta necesitan Sucursales. Las categorías y la carga CSV forman parte de Inventario. La opción de ubicaciones permite registrar pasillos y estantes.</p>
                                @error('modulos')<p class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                            </fieldset>
                        </section>

                        <details class="rounded-xl border border-rose-200 bg-rose-50/50 p-4 dark:border-rose-900/70 dark:bg-rose-950/15">
                            <summary class="cursor-pointer text-sm font-bold text-rose-800 dark:text-rose-300">Rechazar solicitud</summary>
                            <div class="mt-3 space-y-3">
                                <div>
                                    <label for="motivo-rechazo" class="block text-sm font-semibold text-slate-800 dark:text-zinc-200">Motivo del rechazo</label>
                                    <p id="ayuda-motivo-rechazo" class="mt-1 text-xs leading-5 text-slate-500 dark:text-zinc-400">Indica por qué no se puede aprobar esta solicitud.</p>
                                    <textarea id="motivo-rechazo" wire:model="motivoRechazo" rows="3" aria-describedby="ayuda-motivo-rechazo" class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm leading-6 text-slate-900 placeholder:text-slate-400 focus:border-rose-400 focus:outline-none focus:ring-2 focus:ring-rose-100 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white" placeholder="Escribe aquí el motivo del rechazo"></textarea>
                                    @error('motivoRechazo')<p role="alert" class="mt-2 text-xs text-red-600">{{ $message }}</p>@enderror
                                </div>
                                <button type="button" wire:click="rechazar" wire:confirm="¿Marcar esta solicitud como rechazada?" class="rounded-xl border border-rose-200 bg-white px-5 py-2.5 text-sm font-bold text-rose-700 transition hover:bg-rose-100 dark:border-rose-900 dark:bg-zinc-950 dark:text-rose-300">Confirmar rechazo</button>
                            </div>
                        </details>
                    @else
                        <p class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700 dark:border-zinc-800 dark:bg-zinc-950 dark:text-zinc-300">Esta solicitud ya fue <strong>{{ $solicitudActual->estado }}</strong>.</p>
                    @endif
                </div>

                @if($solicitudActual->estado === 'pendiente')
                    <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 bg-white px-5 py-4 dark:border-zinc-800 dark:bg-zinc-900 sm:px-7">
                        <button type="button" wire:click="cerrarDetalle" class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-bold text-slate-700 transition hover:bg-slate-50 dark:border-zinc-700 dark:text-zinc-200 dark:hover:bg-zinc-800">Cancelar</button>
                        <button type="button" wire:click="aprobar" wire:confirm="¿Aprobar la solicitud con el plan que eligió el negocio y crear su acceso?" class="rounded-xl bg-indigo-700 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-indigo-800 disabled:cursor-not-allowed disabled:opacity-50" @disabled(! $solicitudActual->planSuscripcion || $modulosDisponibles->isEmpty() || $correoYaRegistrado)>Aprobar y crear tenant</button>
                    </footer>
                @endif
            </section>
        </div>
    @endif
</div>
