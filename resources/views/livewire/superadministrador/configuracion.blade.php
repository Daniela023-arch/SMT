<div class="mx-auto max-w-6xl space-y-8">
    <header class="relative overflow-hidden rounded-3xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8 dark:border-zinc-800 dark:bg-zinc-900">
        <div class="absolute -right-10 -top-16 size-52 rounded-full bg-indigo-100/70 blur-3xl dark:bg-indigo-900/30"></div>
        <div class="relative flex flex-col justify-between gap-5 sm:flex-row sm:items-center">
            <div class="flex items-start gap-4">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-indigo-700 text-white shadow-lg shadow-indigo-900/20">
                    <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15.25a3.25 3.25 0 1 0 0-6.5 3.25 3.25 0 0 0 0 6.5Z"/><path stroke-linecap="round" stroke-linejoin="round" d="m19.4 15 .1.1a1.8 1.8 0 1 1-2.55 2.55l-.1-.1a1.8 1.8 0 0 0-3.07 1.27v.28a1.8 1.8 0 1 1-3.6 0v-.15a1.8 1.8 0 0 0-3.07-1.27l-.1.1a1.8 1.8 0 1 1-2.55-2.55l.1-.1a1.8 1.8 0 0 0-1.27-3.07H3a1.8 1.8 0 1 1 0-3.6h.15a1.8 1.8 0 0 0 1.27-3.07l-.1-.1a1.8 1.8 0 1 1 2.55-2.55l.1.1a1.8 1.8 0 0 0 3.07-1.27V3a1.8 1.8 0 1 1 3.6 0v.15a1.8 1.8 0 0 0 3.07 1.27l.1-.1a1.8 1.8 0 1 1 2.55 2.55l-.1.1a1.8 1.8 0 0 0 1.27 3.07H21a1.8 1.8 0 1 1 0 3.6h-.15A1.8 1.8 0 0 0 19.4 15Z"/></svg>
                </span>
                <div>
                    <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-700 dark:text-indigo-300">Panel global</p>
                    <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-950 sm:text-3xl dark:text-white">Configuración de plataforma</h1>
                    <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600 dark:text-zinc-400">Administra la identidad y la información pública que ven las personas antes de solicitar MULTIVERSE.</p>
                </div>
            </div>
            <span class="inline-flex w-fit items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3.5 py-2 text-xs font-bold text-emerald-800 dark:border-emerald-900 dark:bg-emerald-950/50 dark:text-emerald-300"><span class="size-2 rounded-full bg-emerald-500"></span> Configuración global</span>
        </div>
    </header>

    <form wire:submit="guardar" class="space-y-6">
        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="border-b border-slate-100 px-6 py-5 sm:px-8 dark:border-zinc-800">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-blue-50 text-blue-700 dark:bg-blue-950/50 dark:text-blue-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7.5h16M7 4v3.5m10-3.5v3.5M5.5 5.5h13A1.5 1.5 0 0 1 20 7v12a1.5 1.5 0 0 1-1.5 1.5h-13A1.5 1.5 0 0 1 4 19V7a1.5 1.5 0 0 1 1.5-1.5Z"/><path stroke-linecap="round" d="M8 11h3m-3 4h8"/></svg></span>
                    <div><h2 class="font-bold text-slate-950 dark:text-white">Identidad de la plataforma</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Nombre y zona horaria usados en la operación global.</p></div>
                </div>
            </div>
            <div class="grid gap-5 p-6 sm:grid-cols-2 sm:p-8">
                <label class="grid gap-2 text-sm font-semibold text-slate-800 dark:text-zinc-200">Nombre comercial
                    <input wire:model="nombreComercial" autocomplete="organization" class="min-h-12 rounded-xl border-slate-300 bg-white px-3.5 text-sm font-normal text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-600 focus:ring-indigo-600 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    @error('nombreComercial')<span class="text-xs font-medium text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-2 text-sm font-semibold text-slate-800 dark:text-zinc-200">Zona horaria
                    <select wire:model="zonaHoraria" class="min-h-12 rounded-xl border-slate-300 bg-white px-3.5 text-sm font-normal text-slate-900 shadow-sm focus:border-indigo-600 focus:ring-indigo-600 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white"><option value="America/Mexico_City">Ciudad de México</option><option value="America/Tijuana">Tijuana</option><option value="America/Cancun">Cancún</option><option value="America/Monterrey">Monterrey</option><option value="UTC">UTC</option></select>
                    <span class="text-xs font-normal text-slate-500 dark:text-zinc-400">Se aplica a las fechas y horas de la plataforma.</span>
                    @error('zonaHoraria')<span class="text-xs font-medium text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-zinc-800 dark:bg-zinc-900">
            <div class="border-b border-slate-100 px-6 py-5 sm:px-8 dark:border-zinc-800">
                <div class="flex items-start gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-violet-50 text-violet-700 dark:bg-violet-950/50 dark:text-violet-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3.5 6.5h17v12h-17zM4 7l8 6 8-6"/></svg></span>
                    <div><h2 class="font-bold text-slate-950 dark:text-white">Contacto y atención</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">Estos datos aparecen en el sitio público y en el aviso de privacidad.</p></div>
                </div>
            </div>
            <div class="grid gap-5 p-6 sm:grid-cols-2 sm:p-8">
                <label class="grid gap-2 text-sm font-semibold text-slate-800 dark:text-zinc-200">Correo de contacto y soporte
                    <input type="email" wire:model="correoSoporte" autocomplete="email" placeholder="soporte@tuempresa.com" class="min-h-12 rounded-xl border-slate-300 bg-white px-3.5 text-sm font-normal text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-600 focus:ring-indigo-600 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    <span class="text-xs font-normal text-slate-500 dark:text-zinc-400">También se usa como remitente cuando el correo saliente está configurado.</span>
                    @error('correoSoporte')<span class="text-xs font-medium text-red-600">{{ $message }}</span>@enderror
                </label>
                <label class="grid gap-2 text-sm font-semibold text-slate-800 dark:text-zinc-200">Horario de atención pública
                    <input wire:model="horarioAtencion" placeholder="Lunes a viernes, 9:00 a.m. a 9:00 p.m." class="min-h-12 rounded-xl border-slate-300 bg-white px-3.5 text-sm font-normal text-slate-900 shadow-sm placeholder:text-slate-400 focus:border-indigo-600 focus:ring-indigo-600 dark:border-zinc-700 dark:bg-zinc-950 dark:text-white">
                    <span class="text-xs font-normal text-slate-500 dark:text-zinc-400">Se muestra en la página de contacto del sitio.</span>
                    @error('horarioAtencion')<span class="text-xs font-medium text-red-600">{{ $message }}</span>@enderror
                </label>
            </div>
        </section>

        <aside class="flex flex-col gap-4 rounded-2xl border border-indigo-100 bg-indigo-50/80 p-5 sm:flex-row sm:items-center dark:border-indigo-900/70 dark:bg-indigo-950/30">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white text-indigo-700 shadow-sm dark:bg-zinc-900 dark:text-indigo-300"><svg viewBox="0 0 24 24" class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 11v5m0-8h.01"/></svg></span>
            <p class="text-sm leading-6 text-indigo-950 dark:text-indigo-100">Los cambios se aplican a toda la plataforma. La información de contacto también queda visible para quienes visiten el sitio público.</p>
        </aside>

        <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end">
            <a href="{{ route('public.contacto') }}" target="_blank" rel="noopener" class="inline-flex min-h-12 items-center justify-center rounded-xl border border-slate-300 bg-white px-5 text-sm font-bold text-slate-700 transition hover:bg-slate-50 dark:border-zinc-700 dark:bg-zinc-900 dark:text-zinc-200 dark:hover:bg-zinc-800">Ver contacto público</a>
            <button type="submit" wire:loading.attr="disabled" wire:target="guardar" class="inline-flex min-h-12 items-center justify-center gap-2 rounded-xl bg-indigo-700 px-6 text-sm font-bold text-white shadow-sm transition hover:bg-indigo-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-indigo-600 focus-visible:ring-offset-2 disabled:cursor-wait disabled:opacity-60">
                <svg wire:loading.remove wire:target="guardar" viewBox="0 0 24 24" class="size-4" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14m-6-6 6 6-6 6"/></svg>
                <span wire:loading.remove wire:target="guardar">Guardar configuración</span><span wire:loading wire:target="guardar">Guardando…</span>
            </button>
        </div>
    </form>
</div>
