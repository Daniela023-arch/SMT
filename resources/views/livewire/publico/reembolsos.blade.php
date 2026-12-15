<main class="bg-slate-50 px-4 py-16 sm:py-20">
    <article class="mx-auto max-w-4xl rounded-3xl border border-slate-200 bg-white p-7 shadow-sm sm:p-10">
        <p class="text-sm font-bold uppercase tracking-[0.18em] text-indigo-700">Pagos y suscripciones</p>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950 sm:text-4xl">Política de reembolsos</h1>
        <p class="mt-4 text-base leading-7 text-slate-600">Si necesitas solicitar un reembolso de tu suscripción a MULTIVERSE, puedes escribirnos. Revisamos cada solicitud de forma individual, respetando los derechos y obligaciones aplicables.</p>

        <div class="mt-8 space-y-7 text-sm leading-7 text-slate-600 sm:text-base">
            <section><h2 class="text-lg font-bold text-slate-900">Cómo solicitarlo</h2><p class="mt-2">Envía un correo a <a class="break-all font-semibold text-indigo-700 underline underline-offset-2" href="mailto:{{ $correo }}?subject=Solicitud%20de%20reembolso">{{ $correo }}</a> con el asunto «Solicitud de reembolso». Incluye el nombre del negocio, el correo asociado a la cuenta, la fecha y el importe del pago, su referencia si la tienes y una breve explicación de lo ocurrido.</p><p class="mt-2">No envíes contraseñas, códigos de acceso ni datos completos de tarjetas por correo.</p></section>
            <section><h2 class="text-lg font-bold text-slate-900">Revisión de la solicitud</h2><p class="mt-2">El equipo revisará la información del pago y las circunstancias de tu solicitud. Si hace falta información para identificar el pago o atender el caso, te la solicitaremos por el mismo medio. Te comunicaremos la respuesta por correo.</p><p class="mt-2">La revisión individual no limita los reembolsos, devoluciones o demás derechos que correspondan conforme a la legislación aplicable.</p></section>
            <section><h2 class="text-lg font-bold text-slate-900">Cancelación de la renovación</h2><p class="mt-2">Cancelar la renovación detiene los próximos cobros de la suscripción. La cancelación y la solicitud de reembolso son trámites distintos: si también solicitas un reembolso, contáctanos por correo para revisar tu caso.</p></section>
            <section><h2 class="text-lg font-bold text-slate-900">Contacto</h2><p class="mt-2">Para dudas sobre un pago o una solicitud, escribe a <a class="break-all font-semibold text-indigo-700 underline underline-offset-2" href="mailto:{{ $correo }}">{{ $correo }}</a>. También puedes consultar los <a href="{{ route('public.terminos') }}" class="font-semibold text-indigo-700 underline underline-offset-2">términos y condiciones</a>.</p></section>
        </div>
    </article>
</main>
