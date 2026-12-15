<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="MULTIVERSE ayuda a ferreterías a controlar productos, existencias, ventas y transferencias entre sucursales.">
    <title>{{ $title ?? 'MULTIVERSE | Inventario para ferreterías' }}</title>
    <link rel="icon" href="/images/multiverse-eclipse.png?v=2" type="image/png" />
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="public-site min-h-screen font-sans text-slate-900 antialiased">
    <header class="relative z-40 border-b border-white/10 bg-[#20194e] text-white">
        <div class="mx-auto flex min-h-[76px] max-w-7xl items-center justify-between gap-5 px-5 md:px-8">
            <a href="{{ route('home') }}" class="inline-flex shrink-0 items-center gap-2.5 text-xl font-extrabold tracking-tight text-white" wire:navigate>
                <x-app-logo-icon class="size-9 shrink-0" /><span>MULTIVERSE</span>
            </a>
            <nav class="hidden items-center gap-5 text-sm font-semibold text-violet-100 lg:flex xl:gap-8" aria-label="Navegación principal">
                <a class="transition hover:text-white" href="{{ route('home') }}#inicio">Inicio</a>
                <a class="transition hover:text-white" href="{{ route('home') }}#funcionalidades">Características</a>
                <a class="transition hover:text-white" href="{{ route('home') }}#planes">Planes</a>
                <a class="transition hover:text-white" href="{{ route('home') }}#ferreteria">Acerca de</a>
                <a class="transition hover:text-white" href="{{ route('public.preguntas') }}">Preguntas frecuentes</a>
                <a class="transition hover:text-white" href="{{ route('public.solicitar') }}" wire:navigate>Solicitar acceso</a>
            </nav>
            <div class="hidden items-center gap-3 lg:flex">
                <a href="{{ route('login') }}" wire:navigate class="rounded-full border border-white/70 px-5 py-2.5 text-sm font-bold text-white transition hover:bg-white/10">Iniciar sesión</a>
            </div>
            <details class="relative lg:hidden">
                <summary class="flex size-11 cursor-pointer list-none items-center justify-center rounded-xl border border-white/25 text-white [&::-webkit-details-marker]:hidden" aria-label="Abrir menú de navegación"><svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg></summary>
                <nav class="absolute right-0 top-14 grid w-64 gap-1 rounded-2xl border border-white/10 bg-[#29205f] p-3 text-sm font-semibold shadow-2xl" aria-label="Navegación móvil">
                    <a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('home') }}#inicio">Inicio</a><a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('home') }}#funcionalidades">Características</a><a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('home') }}#planes">Planes</a><a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('home') }}#ferreteria">Acerca de</a><a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('public.preguntas') }}">Preguntas frecuentes</a><a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('public.solicitar') }}" wire:navigate>Solicitar acceso</a><a class="rounded-lg px-3 py-2.5 hover:bg-white/10" href="{{ route('login') }}" wire:navigate>Iniciar sesión</a>
                </nav>
            </details>
        </div>
    </header>
    {{ $slot }}
    <footer class="bg-slate-950 text-white">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 md:grid-cols-3 md:px-8">
            <div><x-multiverse-logo class="h-9 w-auto rounded bg-white px-2 dark:bg-slate-900" /><p class="mt-3 max-w-sm text-sm leading-6 text-slate-400">Control de inventario, ventas y operación para ferreterías con una o varias sucursales.</p></div>
            <div><h2 class="font-semibold">Explora</h2><div class="mt-3 grid gap-2 text-sm text-slate-400"><a href="{{ route('home') }}#funcionalidades">Funcionalidades</a><a href="{{ route('home') }}#planes">Planes</a><a href="{{ route('public.preguntas') }}">Preguntas frecuentes</a><a href="{{ route('public.solicitar') }}" wire:navigate>Solicitar información</a><a href="{{ route('public.contacto') }}" wire:navigate>Contacto y horarios</a><a href="{{ route('public.privacidad') }}" wire:navigate>Aviso de privacidad</a><a href="{{ route('public.terminos') }}" wire:navigate>Términos y condiciones</a><a href="{{ route('public.reembolsos') }}" wire:navigate>Política de reembolsos</a></div></div>
            <p class="text-sm leading-6 text-slate-400">Atención: {{ \App\Models\ConfiguracionPlataforma::query()->where('clave', 'horario_atencion')->value('valor') ?: 'Lunes a viernes, 9:00 a.m. a 9:00 p.m.' }}<br><a class="underline underline-offset-4 hover:text-white" href="mailto:{{ \App\Models\ConfiguracionPlataforma::query()->where('clave', 'correo_soporte')->value('valor') ?: 'multiversgpt@gmail.com' }}">{{ \App\Models\ConfiguracionPlataforma::query()->where('clave', 'correo_soporte')->value('valor') ?: 'multiversgpt@gmail.com' }}</a><br><span class="mt-2 inline-block">Tu solicitud se revisa antes de activar un espacio de trabajo.</span></p>
        </div>
        <div class="border-t border-white/10 px-4 py-5 text-center text-xs text-slate-500">© {{ date('Y') }} MULTIVERSE. Todos los derechos reservados.</div>
    </footer>
    @if (request()->routeIs('home'))
        <x-tornillo :publico="true" />
    @endif
    <aside x-data="{ visible: false, dismiss() { try { localStorage.setItem('multiverse.cookie_notice', '1') } catch (error) {} this.visible = false } }" x-init="try { visible = localStorage.getItem('multiverse.cookie_notice') !== '1' } catch (error) { visible = true }" x-show="visible" x-cloak role="region" aria-label="Aviso sobre cookies" class="fixed inset-x-4 bottom-4 z-50 mx-auto max-w-4xl rounded-2xl border border-violet-100 bg-white p-5 text-slate-800 shadow-2xl sm:p-6">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div><h2 class="font-extrabold text-[#21194b]">Cookies y privacidad</h2><p class="mt-1 text-sm leading-6 text-slate-600">Usamos cookies necesarias para la sesión y la seguridad del sitio. Consulta nuestro <a href="{{ route('public.privacidad') }}" class="font-bold text-violet-700 underline underline-offset-4">aviso de privacidad</a> para conocer más.</p></div>
            <button type="button" @click="dismiss()" class="shrink-0 rounded-full bg-violet-700 px-6 py-3 text-sm font-bold text-white transition hover:bg-violet-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-violet-600 focus-visible:ring-offset-2">Entendido</button>
        </div>
    </aside>
    @livewireScripts
    <x-page-loader />
</body>
</html>
