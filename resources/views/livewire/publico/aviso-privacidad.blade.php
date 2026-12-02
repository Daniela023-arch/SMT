<main class="bg-slate-50 px-4 py-16 sm:py-20">
    <article class="mx-auto max-w-4xl rounded-3xl border border-slate-200 bg-white p-7 shadow-sm sm:p-10">
        <p class="text-sm font-bold uppercase tracking-[0.18em] text-indigo-700">Información pública</p>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950 sm:text-4xl">Aviso de privacidad</h1>
        <p class="mt-3 text-sm text-slate-500">Última actualización: {{ now()->format('d/m/Y') }}</p>

        <div class="mt-8 space-y-7 text-sm leading-7 text-slate-600 sm:text-base">
            <section><h2 class="text-lg font-bold text-slate-900">Responsable y contacto</h2><p class="mt-2">MULTIVERSE recibe y trata los datos que compartes mediante el formulario público de solicitud del sistema. Para consultas relacionadas con tus datos personales, puedes escribir a <a class="font-semibold text-indigo-700 underline underline-offset-2" href="mailto:{{ $correo }}">{{ $correo }}</a>.</p></section>
            <section><h2 class="text-lg font-bold text-slate-900">Datos que recopilamos</h2><p class="mt-2">El formulario puede solicitar nombre del negocio, nombre de la persona responsable, correo electrónico, teléfono, plan de interés, descripción de la operación y comentarios adicionales. También registramos que aceptaste este aviso al enviar la solicitud.</p></section>
            <section><h2 class="text-lg font-bold text-slate-900">Finalidad</h2><p class="mt-2">Usamos esos datos para recibir, revisar y dar seguimiento a tu solicitud, comunicarnos contigo y preparar información sobre la configuración y el plan que elegiste. Enviar el formulario no crea automáticamente una cuenta ni genera un cobro.</p></section>
            <section><h2 class="text-lg font-bold text-slate-900">Control de tus datos</h2><p class="mt-2">Puedes escribir al correo de contacto para consultar dudas o solicitar acceso, corrección o eliminación de la información que enviaste, sujeto a las obligaciones aplicables. Incluye en tu mensaje el correo utilizado en el formulario y el folio de solicitud, si lo tienes.</p></section>
            <section><h2 class="text-lg font-bold text-slate-900">Cambios a este aviso</h2><p class="mt-2">Si este aviso cambia, publicaremos aquí la versión vigente y actualizaremos la fecha indicada al inicio.</p></section>
        </div>

        <div class="mt-9 border-t border-slate-100 pt-6"><a href="{{ route('public.solicitar') }}" wire:navigate class="font-semibold text-indigo-700 underline underline-offset-4">Volver al formulario de solicitud</a></div>
    </article>
</main>
