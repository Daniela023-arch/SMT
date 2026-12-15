<main class="bg-white text-[#21194b]">
    <section id="inicio" class="relative overflow-hidden bg-[#20194e] text-white" style="background-image: radial-gradient(ellipse at 78% 80%, #6336bb 0%, #332178 38%, #20194e 78%);">
        <div class="relative z-10 mx-auto grid max-w-7xl items-center gap-8 px-5 pb-32 pt-14 sm:px-8 lg:min-h-[580px] lg:grid-cols-2 lg:gap-4 lg:pb-36 lg:pt-16">
            <div class="relative z-10 text-center lg:text-left">
                <p class="mb-5 text-xs font-extrabold uppercase tracking-[.2em] text-violet-200">Tu ferretería, conectada</p>
                <h1 class="mx-auto max-w-2xl text-4xl font-extrabold leading-[1.08] tracking-tight sm:text-5xl lg:mx-0 xl:text-[3.7rem]">Gestiona tu ferretería de <span class="text-[#c5b3ff]">forma sencilla</span> y desde la web</h1>
                <p class="mx-auto mt-6 max-w-xl text-base leading-7 text-violet-100 sm:text-lg lg:mx-0">MULTIVERSE reúne el punto de venta, el inventario y las sucursales de tu ferretería en un solo lugar.</p>
                <div class="mt-8 flex flex-col justify-center gap-3 sm:flex-row lg:justify-start">
                    <a href="{{ route('public.solicitar') }}" wire:navigate class="inline-flex items-center justify-center gap-3 rounded-full bg-gradient-to-r from-violet-400 to-violet-700 px-7 py-4 text-sm font-bold text-white shadow-lg shadow-violet-950/30 transition hover:brightness-110">Solicitar acceso <span aria-hidden="true" class="text-xl leading-none">→</span></a>
                    <a href="#funcionalidades" class="inline-flex items-center justify-center rounded-full border border-white/80 px-7 py-4 text-sm font-bold text-white transition hover:bg-white/10">Conocer más</a>
                </div>
            </div>
            <div class="relative mx-auto w-full max-w-2xl lg:max-w-none"><div class="pointer-events-none absolute inset-x-12 bottom-8 h-32 rounded-full bg-violet-400/25 blur-3xl"></div><img src="{{ asset('images/gatito-ferreteria-hero.png') }}" alt="Gatito con casco llevando una carretilla de herramientas" class="relative mx-auto h-auto w-full object-contain drop-shadow-2xl" fetchpriority="high"></div>
        </div>
        <svg class="pointer-events-none absolute bottom-0 left-0 h-28 w-full sm:h-36" viewBox="0 0 1440 180" preserveAspectRatio="none" aria-hidden="true"><defs><linearGradient id="landing-wave"><stop stop-color="#6535cf"/><stop offset=".55" stop-color="#b18afa"/><stop offset="1" stop-color="#8651e7"/></linearGradient></defs><path fill="url(#landing-wave)" d="M0 15Q150 35 300 115Q720 -65 1080 65T1440 25V180H0Z"/><path fill="#f4f0ff" d="M0 135Q210 220 500 160T1000 150T1440 115V180H0Z"/></svg>
    </section>

    <div class="bg-[#f4f0ff] pb-14">
        <section id="funcionalidades" aria-label="Características principales" class="relative z-20 mx-auto -mt-14 grid w-[90%] max-w-7xl overflow-hidden rounded-[1.75rem] border border-violet-100 bg-white shadow-xl shadow-violet-900/10 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ([['ventas','Punto de venta','Realiza ventas y consulta su historial.'],['inventario','Control de inventario','Administra productos, existencias y movimientos.'],['sucursales','Gestión de sucursales','Organiza tus almacenes y puntos de venta.'],['equipo','Accesos por negocio','Trabaja con tu equipo y asigna permisos.']] as [$icono,$titulo,$texto])
                <article class="flex items-start gap-4 border-b border-violet-100 p-6 last:border-b-0 sm:even:border-l lg:border-b-0 lg:border-r lg:last:border-r-0">
                    <span class="grid size-14 shrink-0 place-items-center rounded-2xl bg-violet-100 text-violet-700"><svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">@if($icono === 'ventas')<path d="M5 4h14v16l-3-2-4 2-4-2-3 2V4Zm4 5h6m-6 4h6"/>@elseif($icono === 'inventario')<path d="m12 3 9 5-9 5-9-5 9-5Zm-9 5v8l9 5 9-5V8M12 13v8"/>@elseif($icono === 'sucursales')<path d="M4 21V8l8-5 8 5v13M3 21h18M9 21v-7h6v7M8 9h.01M16 9h.01"/>@else<circle cx="9" cy="8" r="3"/><path d="M3 20v-1a6 6 0 0 1 12 0v1M16 5a3 3 0 0 1 0 6m2 3a5 5 0 0 1 3 5v1"/>@endif</svg></span>
                    <div><h2 class="font-extrabold text-[#21194b]">{{ $titulo }}</h2><p class="mt-1 text-sm leading-6 text-slate-600">{{ $texto }}</p></div>
                </article>
            @endforeach
        </section>
    </div>

    @if($promociones->isNotEmpty())
        <section aria-label="Promociones vigentes" class="mx-auto grid max-w-7xl gap-4 px-5 pt-12 sm:px-8 md:grid-cols-2">
            @foreach($promociones as $promocion)
                <article class="rounded-3xl border border-violet-100 bg-violet-50 p-6">
                    @if($promocion->etiqueta)<span class="rounded-full bg-violet-100 px-3 py-1 text-xs font-bold text-violet-800">{{ $promocion->etiqueta }}</span>@endif
                    <h2 class="mt-3 text-lg font-extrabold">{{ $promocion->titulo }}</h2><p class="mt-2 text-sm leading-6 text-slate-600">{{ $promocion->descripcion }}</p>
                    @if($promocion->texto_boton && $promocion->url_boton)<a href="{{ $promocion->url_boton }}" class="mt-4 inline-flex font-bold text-violet-700 underline underline-offset-4">{{ $promocion->texto_boton }} →</a>@endif
                </article>
            @endforeach
        </section>
    @endif

    <section id="ferreteria" class="mx-auto grid max-w-7xl items-center gap-10 px-5 py-20 sm:px-8 lg:grid-cols-2 lg:gap-20">
        <div><p class="text-xs font-extrabold uppercase tracking-[.2em] text-violet-700">Diseñado para ferreterías</p><h2 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Tu negocio, organizado en un solo lugar.</h2><p class="mt-5 text-base leading-7 text-slate-600">Consulta tus productos, registra ventas y conoce las existencias de tus sucursales desde una plataforma pensada para tu operación diaria.</p><a href="{{ route('public.solicitar') }}" wire:navigate class="mt-7 inline-flex rounded-full bg-violet-700 px-6 py-3 text-sm font-bold text-white transition hover:bg-violet-800">Cuéntanos sobre tu negocio →</a></div>
        <div class="grid grid-cols-2 gap-3 sm:gap-4">@foreach ([['01','Productos','Tu catálogo siempre a la mano'],['02','Existencias','Control por almacén'],['03','Ventas','Operaciones en un solo lugar'],['04','Equipo','Permisos para cada función']] as [$num,$titulo,$texto])<article class="rounded-3xl border border-violet-100 bg-violet-50/60 p-5 sm:p-6"><span class="text-xs font-extrabold text-violet-700">{{ $num }}</span><h3 class="mt-4 font-extrabold">{{ $titulo }}</h3><p class="mt-2 text-sm leading-5 text-slate-600">{{ $texto }}</p></article>@endforeach</div>
    </section>

    <section id="planes" class="bg-[#f7f5ff] px-5 py-20 sm:px-8"><div class="mx-auto max-w-7xl"><div class="mx-auto max-w-2xl text-center"><p class="text-xs font-extrabold uppercase tracking-[.2em] text-violet-700">Planes de suscripción</p><h2 class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Una solución para tu negocio</h2><p class="mt-4 leading-7 text-slate-600">Elige el plan y la periodicidad que mejor se adapten a tu ferretería.</p></div>
        @php
            $gruposPlanes = $planes->groupBy(function ($plan) {
                if (preg_match('/^(.+)\s+(mensual|trimestral|anual)$/iu', trim($plan->nombre), $partes)
                    && mb_strtolower($partes[2]) === mb_strtolower($plan->periodicidad)) {
                    return mb_strtolower(trim($partes[1]));
                }
                return 'plan-'.$plan->id;
            });
            $ordenPeriodos = ['mensual' => 0, 'trimestral' => 1, 'anual' => 2];
        @endphp
        <div class="mt-10 grid items-stretch gap-5 lg:grid-cols-3">
            @forelse($gruposPlanes as $claveGrupo => $grupo)
                @php
                    $opciones = $grupo->sortBy(fn ($plan) => $ordenPeriodos[mb_strtolower($plan->periodicidad)] ?? 3);
                    $primero = $opciones->first();
                    $nombrePlan = preg_match('/^plan-\d+$/', (string) $claveGrupo) ? $primero->nombre : preg_replace('/\s+(mensual|trimestral|anual)$/iu', '', $primero->nombre);
                    $mismosLimites = $opciones->map(fn ($plan) => implode('|', [$plan->limite_sucursales ?? 'sin', $plan->limite_usuarios ?? 'sin', $plan->limite_productos ?? 'sin']))->unique()->count() === 1;
                @endphp
                <article class="flex h-full flex-col overflow-hidden rounded-[1.75rem] border border-violet-100 bg-white shadow-sm transition hover:border-violet-200 hover:shadow-xl hover:shadow-violet-900/5">
                    <div class="border-b border-violet-100 bg-gradient-to-br from-white to-violet-50/70 px-6 py-6 sm:px-7">
                        <div class="flex items-start justify-between gap-3"><div><p class="text-[11px] font-extrabold uppercase tracking-[.18em] text-violet-600">Plan para tu ferretería</p><h3 class="mt-2 text-2xl font-extrabold tracking-tight text-[#21194b]">{{ $nombrePlan }}</h3></div><span class="grid size-11 shrink-0 place-items-center rounded-2xl bg-violet-100 text-violet-700" aria-hidden="true"><svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m12 3 9 5-9 5-9-5 9-5Zm-9 5v8l9 5 9-5V8M12 13v8"/></svg></span></div>
                        @if($mismosLimites)
                            <p class="mt-4 text-sm leading-6 text-slate-600">{{ $primero->limite_sucursales ? 'Hasta '.$primero->limite_sucursales.' '.($primero->limite_sucursales === 1 ? 'sucursal' : 'sucursales') : 'Sucursales sin límite' }} · {{ $primero->limite_usuarios ? $primero->limite_usuarios.' usuarios' : 'Usuarios sin límite' }}</p>
                        @else
                            <p class="mt-4 text-sm leading-6 text-slate-600">Las capacidades disponibles dependen de la periodicidad seleccionada.</p>
                        @endif
                    </div>
                    <div class="flex flex-1 flex-col px-6 py-5 sm:px-7">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Elige cómo pagar</p>
                        <div class="mt-3 flex-1 space-y-2">
                            @foreach($opciones as $plan)
                                <a href="{{ route('public.solicitar', ['plan_id' => $plan->id]) }}" wire:navigate class="group flex min-h-[76px] items-center justify-between gap-3 rounded-2xl border border-slate-100 bg-slate-50/70 px-4 py-3 transition hover:border-violet-300 hover:bg-violet-50 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-600" aria-label="Solicitar {{ $plan->nombre }} por {{ (float) $plan->precio > 0 ? '$'.number_format((float) $plan->precio, 2).' '.$plan->moneda : 'precio por confirmar' }}">
                                    <span class="min-w-0"><span class="block text-sm font-bold text-slate-800">{{ ucfirst($plan->periodicidad) }}</span><span class="mt-0.5 block text-xs text-slate-500">{{ match(mb_strtolower($plan->periodicidad)) { 'mensual' => 'Cada mes', 'trimestral' => 'Cada 3 meses', 'anual' => 'Cada año', default => 'Por periodo' } }}</span>@if(! $mismosLimites)<span class="mt-1 block text-xs text-slate-500">{{ $plan->limite_sucursales ? 'Hasta '.$plan->limite_sucursales.' sucursales' : 'Sucursales sin límite' }} · {{ $plan->limite_usuarios ? $plan->limite_usuarios.' usuarios' : 'Usuarios sin límite' }} · {{ $plan->limite_productos ? number_format($plan->limite_productos).' productos' : 'Productos sin límite' }}</span>@endif</span>
                                    <span class="shrink-0 text-right"><span class="block text-base font-extrabold text-violet-800">{{ (float) $plan->precio > 0 ? '$'.number_format((float) $plan->precio, 2) : 'Consultar' }}</span><span class="mt-0.5 block text-xs font-semibold text-violet-600 group-hover:text-violet-800">{{ $plan->moneda }} · Elegir →</span></span>
                                </a>
                            @endforeach
                        </div>
                        @if($mismosLimites)<div class="mt-5 border-t border-slate-100 pt-4 text-xs leading-6 text-slate-500"><span class="font-semibold text-violet-700">✓</span> {{ $primero->limite_productos ? number_format($primero->limite_productos).' productos' : 'Productos sin límite' }} <span class="mx-2 text-slate-300">·</span> <span class="font-semibold text-violet-700">✓</span> Accesos para tu equipo</div>@endif
                    </div>
                </article>
            @empty
                <p class="rounded-2xl border border-dashed border-violet-200 bg-white p-8 text-center text-slate-600 lg:col-span-3">Los planes están en actualización. <a href="{{ route('public.solicitar') }}" class="font-bold text-violet-700 underline">Solicita información</a>.</p>
            @endforelse
        </div>
        <div class="mt-8 grid gap-4 md:grid-cols-2"><article class="rounded-2xl border border-violet-100 bg-white p-6"><h3 class="font-extrabold">¿Necesitas cambiar tu suscripción?</h3><p class="mt-2 text-sm leading-6 text-slate-600">Solicita el cambio de plan o periodicidad por correo y te ayudaremos a gestionarlo.</p><a href="mailto:multiversgpt@gmail.com?subject=Solicitud%20de%20cambio%20de%20suscripci%C3%B3n" class="mt-3 inline-flex break-all text-sm font-bold text-violet-700 underline underline-offset-4">multiversgpt@gmail.com</a></article><article class="rounded-2xl border border-violet-100 bg-white p-6"><h3 class="font-extrabold">Requiere conexión a internet</h3><p class="mt-2 text-sm leading-6 text-slate-600">MULTIVERSE funciona en línea. Necesitas una conexión activa para iniciar sesión y usar el sistema.</p></article></div>
        <p class="mt-5 text-center text-xs text-slate-500">Enviar una solicitud no genera un cargo ni activa automáticamente una cuenta.</p>
    </div></section>
    <section id="preguntas-frecuentes" class="bg-white px-5 py-20 sm:px-8" aria-labelledby="preguntas-titulo">
        <div class="mx-auto max-w-4xl">
            <div class="mx-auto max-w-2xl text-center">
                <p class="text-xs font-extrabold uppercase tracking-[.2em] text-violet-700">Estamos para ayudarte</p>
                <h2 id="preguntas-titulo" class="mt-4 text-3xl font-extrabold tracking-tight sm:text-4xl">Preguntas frecuentes</h2>
                <p class="mt-4 leading-7 text-slate-600">Conoce cómo funciona MULTIVERSE y resuelve las dudas más comunes sobre tu cuenta y tu suscripción.</p>
            </div>
            <div class="mt-10 space-y-3">
                @foreach ([
                    ['¿Qué es MULTIVERSE?', 'Es una plataforma en línea para administrar las ventas, el inventario y las sucursales de tu ferretería.'],
                    ['¿Necesito internet para usar el sistema?', 'Sí. Necesitas una conexión activa a internet para iniciar sesión y utilizar MULTIVERSE.'],
                    ['¿Cómo solicito acceso?', 'Elige un plan y completa el formulario de solicitud. Revisaremos los datos y te enviaremos las instrucciones para continuar con el acceso.'],
                    ['¿Cómo puedo cambiar mi plan o la periodicidad?', 'Solicita el cambio por correo a nuestro equipo de atención. Te ayudaremos a revisar las opciones disponibles para tu negocio.'],
                    ['¿Puedo administrar varias sucursales?', 'Sí. Puedes organizar tus sucursales y consultar su operación de acuerdo con el límite de tu plan.'],
                    ['¿Puedo dar acceso a mi equipo?', 'Sí. El administrador puede crear cuentas para el personal y asignarles funciones y permisos según sus responsabilidades.'],
                    ['¿Cómo agrego mis productos?', 'Puedes registrar productos individualmente o importarlos mediante un archivo CSV desde el inventario.'],
                    ['¿Qué hago si olvidé mi contraseña?', 'En la pantalla de inicio de sesión selecciona «¿Olvidaste tu contraseña?» y sigue las instrucciones para recuperar el acceso.'],
                ] as [$pregunta, $respuesta])
                    <details class="group rounded-2xl border border-violet-100 bg-white shadow-sm open:border-violet-200 open:bg-violet-50/50">
                        <summary class="flex cursor-pointer list-none items-center justify-between gap-4 rounded-2xl px-5 py-5 text-left font-bold text-[#21194b] focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-600 sm:px-6 [&::-webkit-details-marker]:hidden">
                            <span>{{ $pregunta }}</span>
                            <span class="grid size-9 shrink-0 place-items-center rounded-full bg-violet-100 text-xl font-medium leading-none text-violet-700 transition-transform group-open:rotate-45" aria-hidden="true">+</span>
                        </summary>
                        <p class="px-5 pb-5 text-sm leading-7 text-slate-600 sm:px-6">{{ $respuesta }}</p>
                    </details>
                @endforeach
            </div>
            <p class="mt-8 text-center text-sm leading-6 text-slate-600">¿Tienes otra pregunta? <a href="{{ route('public.contacto') }}" wire:navigate class="font-bold text-violet-700 underline underline-offset-4 hover:text-violet-900">Contáctanos</a>.</p>
        </div>
    </section>
    <section class="bg-[#21194e] px-5 py-14 text-white sm:px-8"><div class="mx-auto flex max-w-7xl flex-col items-start justify-between gap-6 md:flex-row md:items-center"><div><h2 class="text-2xl font-extrabold">¿Listo para ordenar tu operación?</h2><p class="mt-2 text-violet-200">Conversemos sobre lo que necesita tu ferretería.</p></div><a href="{{ route('public.solicitar') }}" wire:navigate class="rounded-full bg-violet-500 px-6 py-3 text-sm font-bold text-white transition hover:bg-violet-400">Solicitar información →</a></div></section>
</main>