<section class="w-full">
    @include('partials.settings-heading')

    <x-settings.layout :heading="__('Mi suscripción')" :subheading="__('Consulta tu plan y el estado de su renovación.')">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-700 dark:bg-slate-900">
        @if ($suscripcion)
            @php
                $estado = $cancelada ? 'cancelada' : $suscripcion->estado;
                $etiquetaEstado = match ($estado) {
                    'activa', 'activo' => 'Activa', 'cancelada' => 'Cancelada', 'vencida' => 'Vencida',
                    'pendiente' => 'Pendiente', 'prueba' => 'En prueba', default => ucfirst(str_replace('_', ' ', $estado)),
                };
                $estiloEstado = match ($estado) {
                    'activa', 'activo' => 'bg-emerald-50 text-emerald-800 dark:bg-emerald-950 dark:text-emerald-200',
                    'cancelada', 'vencida' => 'bg-rose-50 text-rose-800 dark:bg-rose-950 dark:text-rose-200',
                    default => 'bg-amber-50 text-amber-800 dark:bg-amber-950 dark:text-amber-200',
                };
            @endphp
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div><p class="text-sm text-slate-500 dark:text-slate-400">Plan contratado</p><h2 class="mt-1 text-xl font-bold text-slate-900 dark:text-white">{{ $suscripcion->plan?->nombre ?? 'Plan no disponible' }}</h2></div>
                <span class="rounded-full px-3 py-1 text-sm font-semibold {{ $estiloEstado }}">{{ $etiquetaEstado }}</span>
            </div>
            <dl class="mt-6 grid gap-4 border-t border-slate-100 pt-5 text-sm dark:border-slate-700 sm:grid-cols-2">
                <div><dt class="text-slate-500 dark:text-slate-400">Duración del plan</dt><dd class="mt-1 font-semibold text-slate-900 dark:text-white">{{ match (mb_strtolower($suscripcion->plan?->periodicidad ?? '')) { 'mensual', 'mes' => '1 mes', 'trimestral', 'trimestre' => '3 meses', 'anual', 'año', 'ano' => '1 año', default => 'No disponible' } }}</dd></div>
                <div><dt class="text-slate-500 dark:text-slate-400">Fin del periodo actual</dt><dd class="mt-1 font-semibold text-slate-900 dark:text-white">{{ $suscripcion->fin_at?->format('d/m/Y') ?? 'No disponible' }}</dd></div>
                @if ($estado === 'cancelada' && $suscripcion->cancelada_at)
                    <div><dt class="text-slate-500 dark:text-slate-400">Fecha de cancelación</dt><dd class="mt-1 font-semibold text-slate-900 dark:text-white">{{ $suscripcion->cancelada_at->format('d/m/Y') }}</dd></div>
                @endif
            </dl>
            @if ($estado === 'cancelada')
                <p class="mt-5 rounded-xl bg-rose-50 p-4 text-sm leading-6 text-rose-800 dark:bg-rose-950/50 dark:text-rose-200">La renovación está cancelada. Si tienes un periodo pagado, podrás usarlo hasta su fecha de fin.</p>
            @elseif ($suscripcion->proveedor === 'paypal' && $suscripcion->suscripcion_externa_id)
                <p class="mt-5 text-sm leading-6 text-slate-600 dark:text-slate-300">Al cancelar se detendrán las próximas renovaciones. El periodo que ya hayas pagado se conservará hasta su fecha de fin.</p>
                @error('pago')<p class="mt-4 text-sm text-red-700" role="alert">{{ $message }}</p>@enderror
                <button type="button" wire:click="cancelar" wire:confirm="¿Quieres cancelar la renovación automática de tu suscripción?" wire:loading.attr="disabled" class="mt-5 rounded-xl bg-rose-700 px-5 py-3 text-sm font-bold text-white hover:bg-rose-800 disabled:opacity-50">Cancelar renovación</button>
            @else
                <div class="mt-5 rounded-xl bg-amber-50 p-4 text-sm leading-6 text-amber-900 dark:bg-amber-950/50 dark:text-amber-200">
                    @if ($solicitud?->estado === 'pendiente')
                        <p class="font-semibold">Solicitud de cancelación pendiente</p>
                        <p class="mt-1">Enviada el {{ $solicitud->solicitada_at->format('d/m/Y H:i') }}. El equipo revisará tu solicitud. Tu suscripción aún no está cancelada.</p>
                    @else
                        @if ($solicitud?->estado === 'atendida')
                            <p class="font-semibold">Tu solicitud anterior fue atendida</p>
                            <p class="mt-1">El estado actual de tu suscripción aparece arriba. Si necesitas otra revisión, puedes enviar una nueva solicitud.</p>
                        @else
                            <p class="font-semibold">Solicitar cancelación</p>
                            <p class="mt-1">El equipo revisará tu solicitud. Enviarla no cancela la suscripción ni detiene cobros automáticamente.</p>
                        @endif
                        @error('solicitud')<p class="mt-3 text-rose-700" role="alert">{{ $message }}</p>@enderror
                        <button type="button" wire:click="solicitarCancelacion" wire:confirm="¿Quieres enviar una solicitud de cancelación? La suscripción no se cancelará automáticamente." wire:loading.attr="disabled" class="mt-4 rounded-xl bg-rose-700 px-4 py-2.5 text-sm font-bold text-white hover:bg-rose-800 disabled:opacity-50">Solicitar cancelación</button>
                    @endif
                </div>
            @endif
        @else
            <h2 class="font-bold text-slate-900 dark:text-white">Sin suscripción registrada</h2>
            <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">No encontramos una suscripción para este negocio. Contacta a soporte si necesitas ayuda.</p>
        @endif
    </section>
    <p class="mt-6 text-sm text-slate-600 dark:text-slate-300">¿Necesitas solicitar un reembolso? Consulta nuestra <a href="{{ route('public.reembolsos') }}" class="font-semibold text-blue-700 underline underline-offset-4 dark:text-blue-300">política de reembolsos</a>.</p>
    </x-settings.layout>
</section>
