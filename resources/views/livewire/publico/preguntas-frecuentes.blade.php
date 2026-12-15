<main class="min-h-[60vh] bg-white text-[#21194b]">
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
</main>
