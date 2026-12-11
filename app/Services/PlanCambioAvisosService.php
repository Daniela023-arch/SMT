<?php

namespace App\Services;

use App\Mail\PlanPriceUpdatedMail;
use App\Models\PlanCambioAviso;
use App\Models\PlanCambioPrecio;
use App\Models\PlanSuscripcion;
use App\Models\SuscripcionTenant;
use Illuminate\Support\Facades\Mail;
use Throwable;

class PlanCambioAvisosService
{
    /** Envía solo avisos de cambios confirmados. Los fallidos pueden reintentarse. */
    public function enviarPendientes(PlanCambioPrecio $cambio): array
    {
        if ($cambio->estado !== 'confirmado' || $cambio->paypal_confirmado_at === null) {
            return ['enviados' => 0, 'fallidos' => 0];
        }
        if (in_array(config('mail.default'), ['log', 'array'], true)) {
            return ['enviados' => 0, 'fallidos' => $cambio->avisos()->whereIn('estado', ['pendiente', 'fallido'])->count()];
        }

        $plan = PlanSuscripcion::query()->findOrFail($cambio->plan_id);
        $resultado = ['enviados' => 0, 'fallidos' => 0];
        foreach ($cambio->avisos()->whereIn('estado', ['pendiente', 'fallido'])->get() as $aviso) {
            $reclamado = PlanCambioAviso::query()->whereKey($aviso->getKey())
                ->whereIn('estado', ['pendiente', 'fallido'])->update(['estado' => 'enviando']);
            if (! $reclamado) {
                continue;
            }
            $aviso->refresh();
            try {
                $suscripcion = SuscripcionTenant::query()->with('tenant')->findOrFail($aviso->suscripcion_id);
                Mail::to($aviso->email)->send(new PlanPriceUpdatedMail(
                    tenantName: $suscripcion->tenant->nombre,
                    planName: $plan->nombre,
                    newPrice: (string) $cambio->precio_nuevo,
                    currency: $cambio->moneda,
                    periodicity: $plan->periodicidad,
                    paidUntil: $suscripcion->pagosSuscripcion()->where('estado', 'pagado')->exists() ? $suscripcion->fin_at?->format('d/m/Y') : null,
                    contactUrl: 'mailto:'.(\App\Models\ConfiguracionPlataforma::query()->where('clave', 'correo_soporte')->value('valor') ?: config('mail.from.address')),
                ));
                $aviso->update(['estado' => 'enviado', 'intentos' => $aviso->intentos + 1, 'enviado_at' => now()]);
                $resultado['enviados']++;
            } catch (Throwable $exception) {
                \Illuminate\Support\Facades\Log::warning('Falló un aviso de cambio de plan.', ['aviso_id' => $aviso->getKey(), 'exception_class' => $exception::class]);
                $aviso->update(['estado' => 'fallido', 'intentos' => $aviso->intentos + 1]);
                $resultado['fallidos']++;
            }
        }
        return $resultado;
    }
}
