<!DOCTYPE html>
<html lang="es">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-slate-50 antialiased dark:bg-slate-950">
        <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10 sm:px-6">
            <div class="mb-6">
                <a href="{{ route('home') }}" class="inline-flex rounded-xl outline-none transition hover:opacity-80 focus-visible:ring-2 focus-visible:ring-blue-600" aria-label="MULTIVERSE, ir al inicio">
                    <x-multiverse-logo class="h-9 w-auto" />
                </a>
            </div>

            <main class="w-full max-w-md overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-xl shadow-slate-900/5 dark:border-slate-800 dark:bg-slate-900">
                <div class="px-6 py-8 sm:px-9 sm:py-9">{{ $slot }}</div>
            </main>
        </div>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
        <x-page-loader />
    </body>
</html>
