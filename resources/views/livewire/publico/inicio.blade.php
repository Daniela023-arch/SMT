<main>
    <section id="inicio" class="overflow-hidden bg-gradient-to-br from-slate-50 via-white to-indigo-50">
        <div class="mx-auto grid max-w-7xl items-center gap-12 px-4 py-16 md:px-8 lg:grid-cols-[.95fr_1.05fr] lg:py-24">
            <div>
                <span class="inline-flex items-center gap-2 rounded-full border border-indigo-100 bg-white px-4 py-2 text-xs font-bold text-indigo-800 shadow-sm"><span class="h-2 w-2 rounded-full bg-emerald-500"></span> MULTITENANT · MULTISUCURSAL · EN LA NUBE</span>
                <h1 class="mt-6 max-w-2xl text-4xl font-extrabold leading-[1.06] tracking-tight text-slate-950 md:text-6xl">Controla tu inventario. <span class="text-indigo-700">Haz crecer tu negocio.</span></h1>
                <p class="mt-6 max-w-xl text-lg leading-8 text-slate-600">Administra productos, existencias, ventas y transferencias entre sucursales desde una plataforma pensada para la operación diaria de una ferretería.</p>
                <div class="mt-8 flex flex-wrap gap-3"><a href="#planes" class="rounded-full border border-slate-300 bg-white px-6 py-3 font-semibold text-slate-800 hover:border-indigo-300">Conocer planes</a><a href="{{ route('public.solicitar') }}" wire:navigate class="rounded-full bg-indigo-700 px-6 py-3 font-semibold text-white shadow-lg shadow-indigo-900/15 hover:bg-indigo-800">Solicitar mi sistema <span aria-hidden="true">→</span></a></div>
                <div class="mt-9 flex flex-wrap gap-x-6 gap-y-3 text-sm font-medium text-slate-600"><span>✓ Datos aislados por negocio</span><span>✓ Sucursales y almacenes</span></div>
            </div>
            <div class="relative mx-auto w-full max-w-2xl rounded-[2rem] border border-slate-200 bg-white p-4 shadow-2xl shadow-indigo-950/10 md:p-6">
                <div class="flex items-center justify-between border-b border-slate-100 pb-4"><div><p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Resumen del negocio</p><p class="mt-1 font-bold">Ferretería Central</p></div><span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-bold text-emerald-700">● Operación activa</span></div>
                <div class="mt-5 grid grid-cols-2 gap-3 md:grid-cols-3"><div class="rounded-2xl bg-indigo-50 p-4"><p class="text-xs text-slate-500">Productos</p><p class="mt-2 text-2xl font-extrabold">1,284</p><p class="mt-1 text-xs text-indigo-700">Catálogo central</p></div><div class="rounded-2xl bg-emerald-50 p-4"><p class="text-xs text-slate-500">Sucursales</p><p class="mt-2 text-2xl font-extrabold">04</p><p class="mt-1 text-xs text-emerald-700">Almacenes vinculados</p></div><div class="col-span-2 rounded-2xl bg-amber-50 p-4 md:col-span-1"><p class="text-xs text-slate-500">Alertas de stock</p><p class="mt-2 text-2xl font-extrabold">12</p><p class="mt-1 text-xs text-amber-700">Requieren atención</p></div></div>
                <div class="mt-4 rounded-2xl border border-slate-100 p-4"><div class="flex items-center justify-between"><div><p class="font-semibold">Movimientos recientes</p><p class="text-xs text-slate-500">Actividad entre almacenes</p></div><span class="text-xs font-semibold text-indigo-700">Ver inventario →</span></div><div class="mt-4 space-y-3"><div class="flex items-center justify-between text-sm"><span class="flex items-center gap-2"><span class="grid h-8 w-8 place-items-center rounded-lg bg-slate-100">↗</span>Traspaso · Tornillo 1/4</span><span class="font-semibold text-slate-600">En tránsito</span></div><div class="flex items-center justify-between text-sm"><span class="flex items-center gap-2"><span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-50 text-emerald-700">✓</span>Venta · Pintura vinílica</span><span class="font-semibold text-slate-600">Completada</span></div><div class="flex items-center justify-between text-sm"><span class="flex items-center gap-2"><span class="grid h-8 w-8 place-items-center rounded-lg bg-amber-50 text-amber-700">!</span>Stock bajo · Broca 3/8</span><span class="font-semibold text-slate-600">Sucursal Norte</span></div></div></div>
                <div class="pointer-events-none absolute -bottom-5 -left-5 -z-10 h-32 w-32 rounded-full bg-indigo-200/60 blur-2xl"></div>
            </div>
        </div>
    </section>

    @if($promociones->isNotEmpty())
        <section aria-label="Promociones vigentes" class="mx-auto grid max-w-7xl gap-4 px-4 pt-10 md:grid-cols-2 md:px-8">
            @foreach($promociones as $promocion)
                <article class="rounded-2xl border border-indigo-100 bg-indigo-50/70 p-5 sm:p-6">
                    @if($promocion->etiqueta)<span class="rounded-full bg-indigo-100 px-2.5 py-1 text-xs font-bold text-indigo-800">{{ $promocion->etiqueta }}</span>@endif
                    <h2 class="mt-3 text-lg font-bold">{{ $promocion->titulo }}</h2>
                    <p class="mt-2 text-sm leading-6 text-slate-600">{{ $promocion->descripcion }}</p>
                    @if($promocion->texto_boton && $promocion->url_boton)<a href="{{ $promocion->url_boton }}" class="mt-4 inline-flex font-semibold text-indigo-700 underline underline-offset-4">{{ $promocion->texto_boton }} →</a>@endif
                </article>
            @endforeach
        </section>
    @endif

    <section id="funcionalidades" class="mx-auto max-w-7xl px-4 py-20 md:px-8">
        <div class="max-w-2xl"><span class="text-sm font-bold uppercase tracking-wider text-indigo-700">Operación conectada</span><h2 class="mt-3 text-3xl font-extrabold tracking-tight md:text-4xl">Todo tu inventario, con contexto de cada sucursal</h2><p class="mt-4 leading-7 text-slate-600">Consulta el catálogo compartido y conserva el control de existencias, movimientos y permisos en cada ubicación.</p></div>
        <div class="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([['stock','Existencias por almacén','Consulta cantidades, mínimos y movimientos asociados a cada ubicación.'],['transfer','Transferencias trazables','Registra envíos entre sucursales y da seguimiento a su recepción.'],['sales','Ventas e historial','Mantén los movimientos de venta vinculados con el inventario.'],['roles','Roles y permisos','Organiza el acceso del equipo según su responsabilidad.']] as [$icon,$title,$text])
                <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm transition hover:-translate-y-1 hover:shadow-lg">
                    <span class="grid h-11 w-11 place-items-center rounded-xl bg-indigo-50 text-indigo-700" aria-hidden="true">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            @if($icon === 'stock')
                                <path d="M3.75 7.5 12 3l8.25 4.5L12 12 3.75 7.5Z"/><path d="M3.75 7.5v9L12 21l8.25-4.5v-9M12 12v9"/><path d="m7.9 5.25 8.2 4.5"/>
                            @elseif($icon === 'transfer')
                                <path d="M4 7h14m0 0-3-3m3 3-3 3M20 17H6m0 0 3 3m-3-3 3-3"/><path d="M4 7v3m16 4v3"/>
                            @elseif($icon === 'sales')
                                <path d="M6 3.75h12v16.5l-3-1.9-3 1.9-3-1.9-3 1.9V3.75Z"/><path d="M9 8h6m-6 4h6m-6 4h3"/>
                            @else
                                <path d="M12 3 20 6v5.5c0 4.3-3 7.5-8 9.5-5-2-8-5.2-8-9.5V6l8-3Z"/><path d="m8.8 11.8 2.1 2.1 4.5-4.5"/>
                            @endif
                        </svg>
                    </span>
                    <h3 class="mt-5 font-bold">{{ $title }}</h3><p class="mt-2 text-sm leading-6 text-slate-600">{{ $text }}</p>
                </article>
            @endforeach
        </div>
    </section>

    <section id="ferreteria" class="border-y border-slate-200 bg-slate-50 py-20"><div class="mx-auto grid max-w-7xl items-center gap-10 px-4 md:px-8 lg:grid-cols-2"><div><span class="text-sm font-bold uppercase tracking-wider text-indigo-700">Diseñado para ferreterías</span><h2 class="mt-3 text-3xl font-extrabold tracking-tight md:text-4xl">Del tornillo más pequeño a la operación completa</h2><p class="mt-4 leading-7 text-slate-600">Organiza un catálogo ferretero amplio, administra unidades y existencias, y conserva visibilidad de lo que ocurre en cada punto de venta y almacén.</p><a href="{{ route('public.solicitar') }}" wire:navigate class="mt-7 inline-flex rounded-full bg-indigo-700 px-6 py-3 font-semibold text-white hover:bg-indigo-800">Cuéntanos de tu operación →</a></div><div class="grid grid-cols-2 gap-3">@foreach ([['01','Catálogo central','Productos consistentes en todo el negocio'],['02','Stock por ubicación','Existencia visible en cada almacén'],['03','Movimiento controlado','Ventas, ajustes y transferencias'],['04','Acceso por función','Equipo con permisos definidos']] as [$num,$title,$body])<div class="rounded-2xl border border-slate-200 bg-white p-5"><span class="text-xs font-extrabold text-indigo-700">{{ $num }}</span><h3 class="mt-4 font-bold">{{ $title }}</h3><p class="mt-2 text-sm leading-5 text-slate-600">{{ $body }}</p></div>@endforeach</div></div></section>

    <section id="planes" class="mx-auto max-w-7xl px-4 py-20 md:px-8"><div class="mx-auto max-w-2xl text-center"><span class="text-sm font-bold uppercase tracking-wider text-indigo-700">Planes de suscripción</span><h2 class="mt-3 text-3xl font-extrabold tracking-tight md:text-4xl">Una modalidad para cada etapa del negocio</h2><p class="mt-4 text-slate-600">El precio y el alcance se confirman según la configuración y las necesidades de tu operación.</p></div><div class="mt-10 grid gap-5 md:grid-cols-3">
        @forelse ($planes as $plan)
            <article class="flex flex-col rounded-3xl border border-slate-200 bg-white p-7 shadow-sm"><h3 class="text-xl font-bold">{{ $plan->nombre }}</h3><p class="mt-4 text-3xl font-extrabold">{{ (float) $plan->precio > 0 ? '$'.number_format((float) $plan->precio, 2) : 'Precio por confirmar' }} <span class="text-sm font-medium text-slate-500">{{ $plan->periodicidad === 'mensual' ? 'MXN / mes' : ($plan->periodicidad === 'trimestral' ? 'MXN / trimestre' : 'MXN / año') }}</span></p><p class="mt-3 flex-1 text-sm leading-6 text-slate-600">Plan de suscripción para la operación de tu ferretería. Revisaremos contigo las sucursales, módulos y configuración antes de activar el servicio.</p><ul class="mt-6 space-y-2 text-sm text-slate-700"><li>✓ Inventario por almacén</li><li>✓ {{ $plan->limite_sucursales ? "Hasta ".$plan->limite_sucursales." sucursales" : "Sucursales sin límite" }}</li><li>✓ Roles para el equipo</li><li>✓ Hasta {{ $plan->limite_usuarios ? $plan->limite_usuarios.' usuarios' : 'usuarios sin límite' }}</li><li>✓ Hasta {{ $plan->limite_productos ? number_format($plan->limite_productos).' productos' : 'productos sin límite' }}</li></ul><a href="{{ route('public.solicitar', ['plan_id' => $plan->id]) }}" wire:navigate class="mt-7 rounded-full border border-indigo-200 px-5 py-3 text-center font-semibold text-indigo-800 hover:bg-indigo-50">Solicitar plan</a></article>
        @empty
            <p class="mt-10 rounded-2xl border border-dashed border-slate-300 p-8 text-center text-slate-600 md:col-span-3">Los planes están en actualización. <a href="{{ route('public.solicitar') }}" class="font-semibold text-indigo-700 underline">Solicita información</a>.</p>
        @endforelse
    </div>
        <section aria-labelledby="condiciones-servicio" class="mt-8 grid gap-4 md:grid-cols-2">
            <h3 id="condiciones-servicio" class="sr-only">Información importante del servicio</h3>
            <article class="rounded-2xl border border-slate-200 bg-slate-50 p-5 sm:p-6">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-indigo-100 text-indigo-800" aria-hidden="true">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 5.5h16v13H4z"/><path d="m4.5 7 7.5 6 7.5-6"/></svg>
                    </span>
                    <div>
                        <h3 class="font-bold text-slate-900">¿Necesitas cambiar tu suscripción?</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Solicita el cambio de plan o periodicidad por correo y te ayudaremos a gestionarlo.</p>
                        <a href="mailto:multiversgpt@gmail.com?subject=Solicitud%20de%20cambio%20de%20suscripci%C3%B3n" class="mt-3 inline-flex break-all font-semibold text-indigo-700 underline underline-offset-4">multiversgpt@gmail.com</a>
                    </div>
                </div>
            </article>
            <article class="rounded-2xl border border-slate-200 bg-slate-50 p-5 sm:p-6">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-emerald-100 text-emerald-800" aria-hidden="true">
                        <svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 10.5a10.5 10.5 0 0 1 14 0M8 13.5a6 6 0 0 1 8 0m-5 3a2.2 2.2 0 0 1 2 0"/><circle cx="12" cy="19" r=".7" fill="currentColor" stroke="none"/></svg>
                    </span>
                    <div>
                        <h3 class="font-bold text-slate-900">Requiere conexión a internet</h3>
                        <p class="mt-2 text-sm leading-6 text-slate-600">MULTIVERSE funciona en línea. Necesitas una conexión activa a internet para iniciar sesión y usar el sistema.</p>
                    </div>
                </div>
            </article>
        </section>
        <p class="mt-5 text-center text-xs text-slate-500">El envío de una solicitud no genera un cargo ni activa automáticamente una cuenta.</p>
    </section>

    <section class="border-y border-slate-200 bg-[#F1F5F9] px-4 py-14 text-slate-950"><div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-6 md:flex-row md:items-center md:px-8"><div><h2 class="text-2xl font-extrabold">¿Listo para ordenar tu operación?</h2><p class="mt-2 text-slate-600">Platícanos cuántas sucursales y almacenes necesitas administrar.</p></div><a href="{{ route('public.solicitar') }}" wire:navigate class="rounded-full bg-indigo-700 px-6 py-3 font-bold text-white shadow-sm transition hover:bg-indigo-800">Solicitar información →</a></div></section>
</main>
