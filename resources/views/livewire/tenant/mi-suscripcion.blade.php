<div class="mx-auto max-w-3xl space-y-6 px-4 py-8">
    <div><a href="{{ route('dashboard') }}" wire:navigate class="text-sm font-semibold text-blue-700">← Volver al inicio</a><h1 class="mt-4 text-2xl font-bold text-slate-900 dark:text-white">Mi suscripción</h1><p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Consulta tu plan y administra su renovación.</p></div>
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900">
        @if ($suscripcion)
            <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ $suscripcion->plan?->nombre ?? 'Plan no disponible' }}</h2>
            <p class="mt-3 text-sm text-slate-600 dark:text-slate-300">Estado: {{ ucfirst($suscripcion->estado) }}</p>
            @if ($suscripcion->fin_at)<p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Fin del periodo actual: {{ $suscripcion->fin_at->format('d/m/Y') }}</p>@endif
            @if ($suscripcion->estado === 'cancelada' || $cancelada)
                <p class="mt-4 rounded-xl bg-emerald-50 p-4 text-sm text-emerald-800">La renovación está cancelada. Si tienes un periodo pagado, podrás usarlo hasta su fecha de fin.</p>
            @elseif ($suscripcion->proveedor === 'paypal' && $suscripcion->suscripcion_externa_id)
                <p class="mt-4 text-sm leading-6 text-slate-600 dark:text-slate-300">Al cancelar se detendrán las próximas renovaciones. El periodo que ya hayas pagado se conservará hasta su fecha de fin.</p>
                @error('pago')<p class="mt-4 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                <button type="button" wire:click="cancelar" wire:confirm="¿Quieres cancelar la renovación automática de tu suscripción?" wire:loading.attr="disabled" style="background-color: #be123c; color: #fff;" class="mt-5 rounded-xl bg-rose-700 px-5 py-3 text-sm font-bold text-white hover:bg-rose-800 disabled:opacity-50">Cancelar renovación</button>
            @else
                <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">Para consultar esta suscripción, contacta a soporte.</p>
            @endif
        @else
            <p class="text-sm text-slate-600 dark:text-slate-300">No encontramos una suscripción para este negocio.</p>
        @endif
    </section>
    <p class="text-sm text-slate-600 dark:text-slate-300">¿Necesitas solicitar un reembolso? Consulta nuestra <a href="{{ route('public.reembolsos') }}" class="font-semibold text-blue-700 underline underline-offset-4 dark:text-blue-300">política de reembolsos</a>.</p>
</div>
