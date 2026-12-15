<main class="bg-slate-50 px-4 py-16 sm:py-20">
    <div class="mx-auto max-w-4xl">
        <p class="text-sm font-bold uppercase tracking-[0.18em] text-indigo-700">Estamos para ayudarte</p>
        <h1 class="mt-3 text-3xl font-extrabold tracking-tight text-slate-950 sm:text-4xl">Contacto y horarios</h1>
        <p class="mt-4 max-w-2xl text-base leading-7 text-slate-600">Comunícate con el equipo de MULTIVERSE para resolver dudas sobre la plataforma o dar seguimiento a tu solicitud.</p>

        <div class="mt-9 grid gap-5 sm:grid-cols-2">
            <section class="rounded-3xl border border-slate-200 bg-white p-7 shadow-sm">
                <div class="grid size-12 place-items-center rounded-2xl bg-indigo-50 text-indigo-700" aria-hidden="true">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7.5 12 13l9-5.5M4.5 5.25h15A1.5 1.5 0 0 1 21 6.75v10.5a1.5 1.5 0 0 1-1.5 1.5h-15A1.5 1.5 0 0 1 3 17.25V6.75a1.5 1.5 0 0 1 1.5-1.5Z"/></svg>
                </div>
                <h2 class="mt-5 text-lg font-bold text-slate-900">Correo electrónico</h2>
                <a class="mt-2 inline-flex break-all font-semibold text-indigo-700 underline underline-offset-4" href="mailto:{{ $correo }}">{{ $correo }}</a>
            </section>
            <section class="rounded-3xl border border-slate-200 bg-white p-7 shadow-sm">
                <div class="grid size-12 place-items-center rounded-2xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7v5l3.25 2"/></svg>
                </div>
                <h2 class="mt-5 text-lg font-bold text-slate-900">Horario de atención</h2>
                <p class="mt-2 font-medium leading-6 text-slate-600">{{ $horario }} <span class="block text-sm">Hora del centro de México</span></p>
            </section>
        </div>

        <section class="mt-6 rounded-3xl border border-slate-200 bg-white p-7 shadow-sm"><h2 class="text-lg font-bold text-slate-900">Reclamaciones de derechos de autor</h2><p class="mt-2 text-sm leading-6 text-slate-600">Si consideras que algún contenido del servicio infringe tus derechos de autor, envíanos los detalles y la ubicación del contenido.</p><a class="mt-3 inline-flex break-all text-sm font-semibold text-indigo-700 underline underline-offset-4" href="mailto:{{ $correo }}?subject=Reclamaci%C3%B3n%20de%20derechos%20de%20autor">{{ $correo }}</a></section>

        <div class="mt-6 rounded-3xl border border-slate-200 bg-white p-7 shadow-sm sm:flex sm:items-center sm:justify-between sm:gap-6">
            <div><h2 class="text-lg font-bold text-slate-900">¿Quieres solicitar el sistema?</h2><p class="mt-1 text-sm leading-6 text-slate-600">Completa el formulario y el equipo se pondrá en contacto contigo.</p></div>
            <a href="{{ route('public.solicitar') }}" wire:navigate class="mt-5 inline-flex shrink-0 items-center justify-center rounded-xl bg-indigo-700 px-5 py-3 text-sm font-bold text-white transition hover:bg-indigo-800 sm:mt-0">Ir al formulario</a>
        </div>
    </div>
</main>
