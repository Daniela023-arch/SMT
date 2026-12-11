<?php

namespace App\Services;

use App\Models\PlanCambioPrecio;
use App\Models\PlanSuscripcion;
use App\Models\SuscripcionTenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

class PlanPrecioCambioService
{
    public function __construct(private PayPalSuscripcionService $paypal, private PlanCambioAvisosService $avisos) {}

    /** Registra el intento antes de contactar PayPal, para poder reconciliarlo. */
    public function iniciar(PlanSuscripcion $plan, string $precio): PlanCambioPrecio
    {
        if (bccomp($precio, '0', 2) <= 0) {
            throw ValidationException::withMessages(['precio' => 'El precio debe ser mayor a cero.']);
        }
        $suscripciones = $plan->suscripciones()->with('tenant')
            ->whereNotIn('estado', ['cancelada', 'vencida', 'rechazada'])
            ->where(fn ($q) => $q->whereNull('fin_at')->orWhere('fin_at', '>=', now())->orWhere('proveedor', 'paypal'))->get();
        $field = config('services.paypal.mode', 'sandbox') === 'live' ? 'paypal_live_plan_id' : 'paypal_sandbox_plan_id';
        $remoteId = $plan->{$field};
        foreach ($suscripciones as $suscripcion) {
            if (! filter_var($suscripcion->tenant?->email, FILTER_VALIDATE_EMAIL)) {
                throw ValidationException::withMessages(['precio' => 'Hay un negocio sin correo válido para recibir el aviso.']);
            }
            if ($suscripcion->proveedor && $suscripcion->proveedor !== 'paypal') {
                throw ValidationException::withMessages(['precio' => 'Hay suscripciones con otro proveedor que requieren revisión antes de cambiar el precio.']);
            }
            if ($suscripcion->proveedor === 'paypal' && ! $this->paypal->verificarVinculoPlan($suscripcion)) {
                throw ValidationException::withMessages(['precio' => 'Una suscripción está vinculada a otro plan de PayPal. Revisa su vinculación antes de cambiar el precio.']);
            }
        }
        // Un plan remoto puede afectar otros clientes. Rechazamos si otra suscripción
        // local apunta a ese mismo plan aunque pertenezca a otro plan de la aplicación.
        if ($remoteId) {
            $otras = SuscripcionTenant::query()->where('proveedor', 'paypal')->whereNotNull('suscripcion_externa_id')
                ->where('plan_id', '<>', $plan->getKey())->whereNotIn('estado', ['cancelada', 'vencida', 'rechazada'])->get();
            foreach ($otras as $otra) {
                $remoto = $this->paypal->sincronizarSuscripcion($otra->suscripcion_externa_id);
                if (($remoto['plan_id'] ?? null) === $remoteId) {
                    throw ValidationException::withMessages(['precio' => 'El plan de PayPal también está vinculado a otro plan local; se requiere revisión.']);
                }
            }
        }
        return DB::connection($plan->getConnectionName())->transaction(function () use ($plan, $precio, $suscripciones, $remoteId): PlanCambioPrecio {
            $actual = PlanSuscripcion::query()->whereKey($plan->getKey())->lockForUpdate()->firstOrFail();
            if (bccomp((string) $actual->precio, (string) $plan->precio, 2) !== 0 || PlanCambioPrecio::query()->where('plan_id', $plan->getKey())->whereIn('estado', ['pendiente', 'procesando', 'fallido'])->exists()) {
                throw ValidationException::withMessages(['precio' => 'Ya existe un cambio pendiente o el plan fue modificado.']);
            }
            $cambio = PlanCambioPrecio::query()->create(['plan_id' => $plan->getKey(), 'precio_anterior' => $actual->precio, 'precio_nuevo' => $precio, 'moneda' => $actual->moneda ?: 'MXN', 'paypal_modo' => config('services.paypal.mode', 'sandbox') === 'live' ? 'live' : 'sandbox', 'paypal_plan_id' => $remoteId]);
            foreach ($suscripciones as $suscripcion) {
                $cambio->avisos()->create(['suscripcion_id' => $suscripcion->getKey(), 'email' => $suscripcion->tenant->email]);
            }
            return $cambio;
        });
    }

    public function procesar(PlanCambioPrecio $cambio): array
    {
        $tomado = PlanCambioPrecio::query()->whereKey($cambio->getKey())->whereIn('estado', ['pendiente', 'fallido'])->update(['estado' => 'procesando']);
        if (! $tomado) {
            throw ValidationException::withMessages(['precio' => 'El cambio ya está en proceso o fue confirmado.']);
        }
        $cambio->refresh();
        try {
            $plan = PlanSuscripcion::query()->findOrFail($cambio->plan_id);
            $modo = config('services.paypal.mode', 'sandbox') === 'live' ? 'live' : 'sandbox';
            $field = $modo === 'live' ? 'paypal_live_plan_id' : 'paypal_sandbox_plan_id';
            if ($cambio->paypal_modo !== $modo || (string) $cambio->paypal_plan_id !== (string) $plan->{$field}
                || bccomp((string) $plan->precio, (string) $cambio->precio_anterior, 2) !== 0) {
                throw ValidationException::withMessages(['precio' => 'El entorno, el plan o el precio cambió desde que se preparó esta solicitud. Revisa el cambio antes de reintentarlo.']);
            }
            $actuales = $plan->suscripciones()->with('tenant')->whereNotIn('estado', ['cancelada', 'vencida', 'rechazada'])
                ->where(fn ($q) => $q->whereNull('fin_at')->orWhere('fin_at', '>=', now())->orWhere('proveedor', 'paypal'))->get();
            $destinatarios = $cambio->avisos()->get()->keyBy('suscripcion_id');
            if ($actuales->count() !== $destinatarios->count()) {
                throw ValidationException::withMessages(['precio' => 'Las suscripciones cambiaron desde que se preparó el aviso; revisa el cambio antes de continuarlo.']);
            }
            foreach ($actuales as $actual) {
                $aviso = $destinatarios->get($actual->getKey());
                if (! $aviso || mb_strtolower((string) $aviso->email) !== mb_strtolower((string) $actual->tenant?->email)
                    || ($actual->proveedor && $actual->proveedor !== 'paypal')) {
                    throw ValidationException::withMessages(['precio' => 'Cambió un destinatario o proveedor; revisa el cambio antes de continuarlo.']);
                }
            }
            foreach ($plan->suscripciones()->where('proveedor', 'paypal')->whereNotNull('suscripcion_externa_id')->whereNotIn('estado', ['cancelada', 'vencida', 'rechazada'])->get() as $suscripcion) {
                if (! $this->paypal->verificarVinculoPlan($suscripcion)) {
                    throw ValidationException::withMessages(['precio' => 'Una suscripción cambió de plan o tiene un precio personalizado en PayPal. Revisa antes de continuar.']);
                }
            }
            if ($plan->{$field}) {
                foreach (SuscripcionTenant::query()->where('proveedor', 'paypal')->whereNotNull('suscripcion_externa_id')->where('plan_id', '<>', $plan->getKey())->whereNotIn('estado', ['cancelada', 'vencida', 'rechazada'])->get() as $otra) {
                    $remoto = $this->paypal->sincronizarSuscripcion($otra->suscripcion_externa_id);
                    if (($remoto['plan_id'] ?? null) === $plan->{$field}) {
                        throw ValidationException::withMessages(['precio' => 'El plan remoto también pertenece a otro plan local.']);
                    }
                }
                $this->paypal->actualizarPrecioPlan((string) $plan->{$field}, (string) $cambio->precio_nuevo, $cambio->moneda, (string) $cambio->precio_anterior);
            }
            DB::connection($plan->getConnectionName())->transaction(function () use ($plan, $cambio, $field): void {
                $data = ['precio' => $cambio->precio_nuevo];
                if ($plan->{$field}) {
                    [$unit, $count] = match (mb_strtolower($plan->periodicidad)) {
                        'mensual' => ['MONTH', 1], 'trimestral' => ['MONTH', 3], 'anual' => ['YEAR', 1],
                        default => throw new \RuntimeException('Periodicidad no compatible con PayPal.'),
                    };
                    $fingerprint = config('services.paypal.mode', 'sandbox') === 'live' ? 'paypal_live_fingerprint' : 'paypal_sandbox_fingerprint';
                    $data[$fingerprint] = hash('sha256', implode('|', [$plan->getKey(), $plan->nombre, number_format((float) $cambio->precio_nuevo, 2, '.', ''), mb_strtoupper($plan->moneda ?: 'MXN'), $unit, $count]));
                }
                $plan->update($data);
                $cambio->update(['estado' => 'confirmado', 'paypal_confirmado_at' => now()]);
            });
        } catch (Throwable $exception) {
            $cambio->update(['estado' => 'fallido']);
            throw $exception;
        }
        return $this->avisos->enviarPendientes($cambio->refresh());
    }
}
