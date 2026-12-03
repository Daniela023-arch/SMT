<x-layouts::auth :title="'Nueva contraseña'">
    <div class="space-y-7">
        <header class="text-center">
            <span class="mx-auto mb-4 grid size-12 place-items-center rounded-2xl bg-blue-50 text-blue-700 ring-1 ring-blue-100 dark:bg-blue-950/50 dark:text-blue-300 dark:ring-blue-900">
                <svg viewBox="0 0 24 24" class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 4v3"/></svg>
            </span>
            <p class="text-xs font-bold uppercase tracking-[.18em] text-blue-700 dark:text-blue-300">Seguridad de tu cuenta</p>
            <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-950 dark:text-white sm:text-3xl">Crea una nueva contraseña</h1>
            <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-slate-600 dark:text-slate-300">Elige una contraseña segura para recuperar el acceso a tu cuenta.</p>
        </header>

        <x-auth-session-status class="text-center" :status="session('status')" />

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800 dark:border-rose-900 dark:bg-rose-950/50 dark:text-rose-200">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}" class="space-y-5">
            @csrf
            <input type="hidden" name="token" value="{{ request()->route('token') }}">

            <flux:input
                name="email"
                value="{{ request('email') }}"
                label="Correo electrónico"
                type="email"
                required
                autocomplete="email"
                placeholder="nombre@correo.com"
            />

            <flux:input
                name="password"
                label="Nueva contraseña"
                type="password"
                required
                autocomplete="new-password"
                placeholder="Escribe tu nueva contraseña"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <flux:input
                name="password_confirmation"
                label="Confirmar contraseña"
                type="password"
                required
                autocomplete="new-password"
                placeholder="Vuelve a escribir la contraseña"
                passwordrules="{{ \Illuminate\Validation\Rules\Password::defaults()->toPasswordRulesString() }}"
                viewable
            />

            <div class="space-y-4 pt-1">
                <flux:button type="submit" variant="primary" class="w-full !bg-blue-700 !text-white hover:!bg-blue-800" data-test="reset-password-button">
                    Guardar nueva contraseña
                </flux:button>
                <p class="text-center text-sm text-slate-500 dark:text-slate-400">¿Recordaste tu contraseña? <a href="{{ route('login') }}" class="font-semibold text-blue-700 underline-offset-4 hover:underline dark:text-blue-300">Volver a iniciar sesión</a></p>
            </div>
        </form>
    </div>
</x-layouts::auth>
