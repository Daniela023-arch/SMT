<?php

namespace App\Services;

use App\Models\PagoSuscripcion;
use App\Models\PlanSuscripcion;
use App\Models\SuscripcionTenant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class PayPalSuscripcionService
{
    public function iniciar(SuscripcionTenant $suscripcion): string
    {
        $suscripcion->loadMissing(['tenant', 'plan']);
        $plan = $suscripcion->plan;
        if ($plan === null || (float) $plan->precio <= 0) {
            throw ValidationException::withMessages(['pago' => 'El plan seleccionado debe tener un precio mayor a cero.']);
        }

        if ($suscripcion->proveedor === 'paypal' && $suscripcion->suscripcion_externa_id) {
            $existing = $this->sincronizarSuscripcion($suscripcion->suscripcion_externa_id);
            if (in_array($existing['status'] ?? '', ['APPROVAL_PENDING', 'APPROVED', 'ACTIVE'], true)) {
                $approval = collect($existing['links'] ?? [])->firstWhere('rel', 'approve');
                if (! empty($approval['href'])) {
                    return (string) $approval['href'];
                }
                if (in_array($existing['status'], ['ACTIVE', 'APPROVED'], true)) {
                    throw ValidationException::withMessages(['pago' => 'PayPal ya registró esta suscripción. Espera la confirmación del pago o revisa su estado.']);
                }
            }
        }

        $planId = $this->asegurarPlan($plan);
        $payload = [
            'plan_id' => $planId,
            'custom_id' => 'tenant-'.$suscripcion->tenant_id.'-subscription-'.$suscripcion->getKey(),
            'application_context' => [
                'brand_name' => (string) config('services.paypal.brand_name', 'MULTIVERSE'),
                'locale' => 'es-MX',
                'user_action' => 'SUBSCRIBE_NOW',
                'return_url' => route('onboarding.show', ['paypal' => 'return']),
                'cancel_url' => route('onboarding.show', ['paypal' => 'cancelled']),
                'shipping_preference' => 'NO_SHIPPING',
            ],
        ];
        $response = $this->api('post', '/v1/billing/subscriptions', $payload, ['PayPal-Request-Id' => (string) Str::uuid()]);
        $data = $response->json();
        $approval = collect($data['links'] ?? [])->firstWhere('rel', 'approve');
        if (empty($data['id']) || empty($approval['href'])) {
            throw new RuntimeException('PayPal no devolvió el identificador o el enlace de aprobación de la suscripción.');
        }

        DB::transaction(function () use ($suscripcion, $data): void {
            $suscripcion->forceFill([
                'proveedor' => 'paypal',
                'suscripcion_externa_id' => (string) $data['id'],
                'estado' => 'pago_pendiente',
            ])->save();

            PagoSuscripcion::query()->create([
                'suscripcion_id' => $suscripcion->getKey(),
                'monto' => $suscripcion->plan->precio,
                'moneda' => mb_strtoupper($suscripcion->plan->moneda ?: 'MXN'),
                'estado' => 'pendiente',
            ]);
        });

        return (string) $approval['href'];
    }

    /** Cancela en PayPal y conserva la fecha hasta la que ya se pagó. */
    public function cancelar(SuscripcionTenant $suscripcion): void
    {
        if ($suscripcion->estado === 'cancelada') {
            return;
        }
        if ($suscripcion->proveedor !== 'paypal' || blank($suscripcion->suscripcion_externa_id)) {
            throw ValidationException::withMessages(['pago' => 'Esta suscripción no tiene una cuenta de PayPal vinculada.']);
        }

        $this->api('post', '/v1/billing/subscriptions/'.rawurlencode($suscripcion->suscripcion_externa_id).'/cancel', [
            'reason' => 'Cancelación solicitada por el administrador del negocio.',
        ]);

        SuscripcionTenant::query()->whereKey($suscripcion->getKey())->update([
            'estado' => 'cancelada',
            'cancelada_at' => now(),
        ]);
    }

    public function sincronizarSuscripcion(string $id): array
    {
        return $this->api('get', '/v1/billing/subscriptions/'.rawurlencode($id))->json();
    }

    /** Comprueba la vinculación antes de proponer cambios de precio en PayPal. */
    public function verificarVinculoPlan(SuscripcionTenant $suscripcion): bool
    {
        if ($suscripcion->proveedor !== 'paypal' || blank($suscripcion->suscripcion_externa_id)) {
            return false;
        }

        $suscripcion->loadMissing('plan');
        $field = config('services.paypal.mode', 'sandbox') === 'live' ? 'paypal_live_plan_id' : 'paypal_sandbox_plan_id';
        $esperado = $suscripcion->plan?->{$field};
        if (blank($esperado)) {
            return false;
        }

        $remoto = $this->sincronizarSuscripcion($suscripcion->suscripcion_externa_id);
        return ! ($remoto['plan_overridden'] ?? false) && isset($remoto['plan_id']) && hash_equals((string) $esperado, (string) $remoto['plan_id']);
    }

    /** Actualiza el precio de un plan remoto verificado; reintentar el mismo precio no crea otro cambio. */
    public function actualizarPrecioPlan(string $planId, string $precio, string $moneda, ?string $precioAnterior = null): void
    {
        if (! preg_match('/^P-[A-Za-z0-9]+$/', $planId) || ! is_numeric($precio) || bccomp($precio, '0', 2) <= 0) {
            throw ValidationException::withMessages(['precio' => 'El plan de PayPal o el precio no son válidos.']);
        }
        $plan = $this->api('get', '/v1/billing/plans/'.rawurlencode($planId))->json();
        $ciclos = collect($plan['billing_cycles'] ?? [])->where('tenure_type', 'REGULAR')->values();
        if ($ciclos->count() !== 1) {
            throw ValidationException::withMessages(['precio' => 'El plan de PayPal tiene ciclos que requieren revisión manual.']);
        }
        $ciclo = $ciclos->first();
        $actual = data_get($ciclo, 'pricing_scheme.fixed_price');
        if (! is_array($actual) || mb_strtoupper((string) ($actual['currency_code'] ?? '')) !== mb_strtoupper($moneda)
            || ! is_numeric($actual['value'] ?? null) || ! isset($ciclo['sequence'])) {
            throw ValidationException::withMessages(['precio' => 'No se pudo verificar el precio o la moneda del plan de PayPal.']);
        }
        if (bccomp((string) $actual['value'], $precio, 2) === 0) {
            return;
        }
        if ($precioAnterior !== null && bccomp((string) $actual['value'], $precioAnterior, 2) !== 0) {
            throw ValidationException::withMessages(['precio' => 'El precio en PayPal cambió por separado. Revisa el plan remoto antes de continuar.']);
        }
        $this->api('post', '/v1/billing/plans/'.rawurlencode($planId).'/update-pricing-schemes', [
            'pricing_schemes' => [[
                'billing_cycle_sequence' => (int) $ciclo['sequence'],
                'pricing_scheme' => ['fixed_price' => [
                    'value' => number_format((float) $precio, 2, '.', ''),
                    'currency_code' => mb_strtoupper($moneda),
                ]],
            ]],
        ]);
        $confirmado = $this->api('get', '/v1/billing/plans/'.rawurlencode($planId))->json();
        $cicloConfirmado = collect($confirmado['billing_cycles'] ?? [])->firstWhere('sequence', $ciclo['sequence']);
        $precioConfirmado = data_get($cicloConfirmado, 'pricing_scheme.fixed_price.value');
        $monedaConfirmada = data_get($cicloConfirmado, 'pricing_scheme.fixed_price.currency_code');
        if (! is_numeric($precioConfirmado) || bccomp((string) $precioConfirmado, $precio, 2) !== 0
            || mb_strtoupper((string) $monedaConfirmada) !== mb_strtoupper($moneda)) {
            throw ValidationException::withMessages(['precio' => 'PayPal aún no confirma el nuevo precio. Revisa y reintenta el cambio pendiente.']);
        }
    }

    public function verificarWebhook(array $evento, array $headers): bool
    {
        $webhookId = (string) config('services.paypal.webhook_id');
        if ($webhookId === '') {
            return false;
        }

        $response = $this->api('post', '/v1/notifications/verify-webhook-signature', [
            'auth_algo' => $headers['auth_algo'] ?? '',
            'cert_url' => $headers['cert_url'] ?? '',
            'transmission_id' => $headers['transmission_id'] ?? '',
            'transmission_sig' => $headers['transmission_sig'] ?? '',
            'transmission_time' => $headers['transmission_time'] ?? '',
            'webhook_id' => $webhookId,
            'webhook_event' => $evento,
        ]);

        $verificationStatus = (string) $response->json('verification_status', '');
        if ($verificationStatus !== 'SUCCESS') {
            Log::warning('PayPal rechazó la firma de un webhook.', [
                'event_id' => $evento['id'] ?? null,
                'event_type' => $evento['event_type'] ?? null,
                'http_status' => $response->status(),
                'verification_status' => $verificationStatus ?: 'sin estado',
                'debug_id' => $response->json('debug_id'),
            ]);
        }

        return $verificationStatus === 'SUCCESS';
    }

    public function procesarEvento(array $evento): void
    {
        $tipo = (string) ($evento['event_type'] ?? '');
        $resource = $evento['resource'] ?? [];
        $subscriptionId = (string) ($resource['id'] ?? '');

        if ($tipo === 'PAYMENT.SALE.COMPLETED') {
            $subscriptionId = (string) (
                $resource['billing_agreement_id']
                ?? data_get($resource, 'supplementary_data.related_ids.subscription_id', '')
            );
            if ($subscriptionId !== '') {
                $this->registrarPagoConfirmado($subscriptionId, $resource, $evento);
            }

            return;
        }

        if ($subscriptionId === '') {
            return;
        }

        $subscription = SuscripcionTenant::query()
            ->where('proveedor', 'paypal')
            ->where('suscripcion_externa_id', $subscriptionId)
            ->first();
        if ($subscription === null) {
            return;
        }

        $states = [
            'BILLING.SUBSCRIPTION.ACTIVATED' => 'pago_autorizado',
            'BILLING.SUBSCRIPTION.SUSPENDED' => 'suspendida',
            'BILLING.SUBSCRIPTION.CANCELLED' => 'cancelada',
            'BILLING.SUBSCRIPTION.EXPIRED' => 'vencida',
        ];
        if ($tipo === 'BILLING.SUBSCRIPTION.ACTIVATED') {
            // La autorización no debe revertir un pago que ya se confirmó.
            SuscripcionTenant::query()->whereKey($subscription->getKey())
                ->whereIn('estado', ['pago_pendiente', 'pago_autorizado', 'personalizacion_pendiente'])
                ->update(['estado' => 'pago_autorizado']);
            return;
        }
        if (isset($states[$tipo])) {
            $subscription->forceFill([
                'estado' => $states[$tipo],
                'cancelada_at' => $tipo === 'BILLING.SUBSCRIPTION.CANCELLED' ? now() : $subscription->cancelada_at,
            ])->save();
        }

        if ($tipo === 'BILLING.SUBSCRIPTION.PAYMENT.FAILED') {
            $subscription->forceFill(['estado' => 'pago_fallido'])->save();
        }
    }

    private function registrarPagoConfirmado(string $subscriptionId, array $sale, array $evento): void
    {
        $reference = (string) ($sale['id'] ?? '');
        if ($reference === '') {
            throw new RuntimeException('El evento de PayPal no contiene el identificador del pago.');
        }

        DB::transaction(function () use ($subscriptionId, $sale, $evento, $reference): void {
            $subscription = SuscripcionTenant::query()
                ->with(['tenant', 'plan'])
                ->where('proveedor', 'paypal')
                ->where('suscripcion_externa_id', $subscriptionId)
                ->lockForUpdate()
                ->first();
            if ($subscription === null) {
                return;
            }

            $payment = PagoSuscripcion::query()->where('referencia_externa', $reference)->lockForUpdate()->first();
            if ($payment?->estado === 'pagado') {
                return;
            }

            $amountData = $sale['amount'] ?? [];
            $amount = (float) ($amountData['total'] ?? $amountData['value'] ?? 0);
            $currency = mb_strtoupper((string) ($amountData['currency'] ?? $amountData['currency_code'] ?? ''));
            if ($amount <= 0 || $currency === '') {
                throw new RuntimeException('El evento confirmado de PayPal no incluye monto y moneda válidos.');
            }
            if ($currency !== mb_strtoupper($subscription->plan->moneda ?: 'MXN')) {
                throw new RuntimeException('La moneda del pago de PayPal no coincide con la suscripción.');
            }

            $pending = PagoSuscripcion::query()
                ->where('suscripcion_id', $subscription->getKey())
                ->where('estado', 'pendiente')
                ->latest('id')
                ->lockForUpdate()
                ->first();
            $paymentValues = [
                'suscripcion_id' => $subscription->getKey(),
                'monto' => $amount,
                'moneda' => $currency,
                'estado' => 'pagado',
                'referencia_externa' => $reference,
                'pagado_at' => $sale['create_time'] ?? $evento['create_time'] ?? now(),
            ];
            if ($payment !== null) {
                $payment->update($paymentValues);
            } elseif ($pending !== null) {
                $pending->update($paymentValues);
            } else {
                PagoSuscripcion::query()->create($paymentValues);
            }

            $inicio = $subscription->fin_at?->isFuture() ? $subscription->fin_at->copy() : now();
            $fechaFin = match (mb_strtolower($subscription->plan->periodicidad)) {
                'mensual', 'mes' => $inicio->copy()->addMonth(),
                'trimestral', 'trimestre' => $inicio->copy()->addMonths(3),
                'anual', 'año', 'ano' => $inicio->copy()->addYear(),
                default => throw new RuntimeException('El plan tiene una periodicidad no compatible con PayPal.'),
            };
            $subscription->forceFill([
                'estado' => $subscription->estado === 'cancelada' ? 'cancelada' : 'activa',
                'inicio_at' => $subscription->inicio_at ?? now(),
                'fin_at' => $fechaFin,
            ])->save();
            $subscription->tenant()->update(['estado' => 'activo']);
        });
    }

    private function asegurarPlan(PlanSuscripcion $plan): string
    {
        $mode = config('services.paypal.mode', 'sandbox') === 'live' ? 'live' : 'sandbox';
        $productField = 'paypal_'.$mode.'_product_id';
        $planField = 'paypal_'.$mode.'_plan_id';
        $fingerprintField = 'paypal_'.$mode.'_fingerprint';
        [$unit, $count] = match (mb_strtolower($plan->periodicidad)) {
            'mensual', 'mes' => ['MONTH', 1],
            'trimestral', 'trimestre' => ['MONTH', 3],
            'anual', 'año', 'ano' => ['YEAR', 1],
            default => throw ValidationException::withMessages(['plan' => 'PayPal acepta aquí planes mensuales, trimestrales o anuales.']),
        };
        $currency = mb_strtoupper($plan->moneda ?: 'MXN');
        $fingerprint = hash('sha256', implode('|', [$plan->getKey(), $plan->nombre, number_format((float) $plan->precio, 2, '.', ''), $currency, $unit, $count]));
        if ($plan->{$planField} && $plan->{$fingerprintField} === $fingerprint) {
            return (string) $plan->{$planField};
        }

        $productId = $plan->{$productField};
        if (! $productId) {
            $product = $this->api('post', '/v1/catalogs/products', [
                'name' => mb_substr($plan->nombre, 0, 127),
                'description' => mb_substr('Suscripción MULTIVERSE: '.$plan->nombre, 0, 127),
                'type' => 'SERVICE',
            ], ['PayPal-Request-Id' => (string) Str::uuid()])->json();
            $productId = $product['id'] ?? null;
            if (! $productId) {
                throw new RuntimeException('PayPal no devolvió el identificador del producto del plan.');
            }
            $plan->forceFill([$productField => $productId])->save();
        }

        $remotePlan = $this->api('post', '/v1/billing/plans', [
            'product_id' => $productId,
            'name' => mb_substr($plan->nombre.' · '.mb_strtolower($plan->periodicidad), 0, 127),
            'description' => mb_substr('Plan MULTIVERSE para '.$plan->nombre, 0, 127),
            'status' => 'ACTIVE',
            'billing_cycles' => [[
                'frequency' => ['interval_unit' => $unit, 'interval_count' => $count],
                'tenure_type' => 'REGULAR',
                'sequence' => 1,
                'total_cycles' => 0,
                'pricing_scheme' => ['fixed_price' => [
                    'value' => number_format((float) $plan->precio, 2, '.', ''),
                    'currency_code' => $currency,
                ]],
            ]],
            'payment_preferences' => [
                'auto_bill_outstanding' => true,
                'setup_fee_failure_action' => 'CANCEL',
                'payment_failure_threshold' => 1,
            ],
        ], ['PayPal-Request-Id' => (string) Str::uuid()])->json();
        $remotePlanId = $remotePlan['id'] ?? null;
        if (! $remotePlanId) {
            throw new RuntimeException('PayPal no devolvió el identificador del plan de facturación.');
        }

        $plan->forceFill([
            $planField => $remotePlanId,
            $fingerprintField => $fingerprint,
        ])->save();

        return (string) $remotePlanId;
    }

    private function api(string $method, string $path, ?array $payload = null, array $headers = []): \Illuminate\Http\Client\Response
    {
        $clientId = (string) config('services.paypal.client_id');
        $secret = (string) config('services.paypal.client_secret');
        if ($clientId === '' || $secret === '') {
            throw ValidationException::withMessages(['pago' => 'Faltan PAYPAL_CLIENT_ID y PAYPAL_CLIENT_SECRET en el .env. Usa las credenciales Sandbox para las pruebas.']);
        }

        $base = $this->baseUrl();
        $tokenResponse = Http::asForm()->withBasicAuth($clientId, $secret)
            ->post($base.'/v1/oauth2/token', ['grant_type' => 'client_credentials']);
        if (! $tokenResponse->successful() || ! $tokenResponse->json('access_token')) {
            report(new RuntimeException('PayPal OAuth rechazó las credenciales (HTTP '.$tokenResponse->status().').'));
            throw ValidationException::withMessages(['pago' => 'PayPal no aceptó las credenciales. Verifica que Client ID y Secret sean del mismo entorno Sandbox.']);
        }

        $request = Http::withToken($tokenResponse->json('access_token'))->acceptJson()->asJson()->withHeaders($headers);
        $response = $request->{$method}($base.$path, $payload ?? []);
        if (! $response->successful()) {
            $description = collect($response->json('details', []))->pluck('description')->filter()->first()
                ?? $response->json('message');
            $safeDescription = is_string($description) ? mb_substr($description, 0, 180) : 'Error sin detalle.';
            report(new RuntimeException('PayPal API HTTP '.$response->status().': '.$safeDescription));
            throw ValidationException::withMessages(['pago' => 'PayPal rechazó la operación (HTTP '.$response->status().'). '.$safeDescription]);
        }

        return $response;
    }

    private function baseUrl(): string
    {
        return config('services.paypal.mode', 'sandbox') === 'live'
            ? 'https://api-m.paypal.com'
            : 'https://api-m.sandbox.paypal.com';
    }
}
