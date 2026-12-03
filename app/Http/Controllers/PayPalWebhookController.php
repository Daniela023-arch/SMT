<?php

namespace App\Http\Controllers;

use App\Models\EventoWebhook;
use App\Services\PayPalSuscripcionService;
use App\Services\WebhookService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PayPalWebhookController
{
    public function __invoke(Request $request, PayPalSuscripcionService $paypal, WebhookService $webhooks): Response
    {
        $evento = json_decode($request->getContent(), true);
        if (! is_array($evento)) {
            return response('Evento JSON no válido', Response::HTTP_BAD_REQUEST);
        }
        $headers = [
            'auth_algo' => $request->header('paypal-auth-algo'),
            'cert_url' => $request->header('paypal-cert-url'),
            'transmission_id' => $request->header('paypal-transmission-id'),
            'transmission_sig' => $request->header('paypal-transmission-sig'),
            'transmission_time' => $request->header('paypal-transmission-time'),
        ];

        try {
            if (! $paypal->verificarWebhook($evento, $headers)) {
                \Illuminate\Support\Facades\Log::warning('PayPal webhook sin firma válida; presencia de encabezados de verificación.', [
                    'event_id' => $evento['id'] ?? null,
                    'event_type' => $evento['event_type'] ?? null,
                    'headers_present' => collect($headers)->map(fn ($value) => filled($value))->all(),
                ]);

                return response('Firma no válida', Response::HTTP_UNAUTHORIZED);
            }

            $externalId = (string) ($evento['id'] ?? '');
            $type = (string) ($evento['event_type'] ?? '');
            if ($externalId === '' || $type === '') {
                return response('Evento incompleto', Response::HTTP_BAD_REQUEST);
            }

            $record = $webhooks->recibir('paypal', $externalId, $type, $evento);
            if (! $webhooks->iniciarProcesamiento($record)) {
                return response()->noContent();
            }

            try {
                $paypal->procesarEvento($evento);
                $webhooks->marcarProcesado($record);
            } catch (Throwable $exception) {
                $webhooks->marcarFallido($record, $exception->getMessage());
                throw $exception;
            }
        } catch (Throwable $exception) {
            report($exception);
            return response('No se pudo procesar el evento', Response::HTTP_INTERNAL_SERVER_ERROR);
        }

        return response()->noContent();
    }
}

