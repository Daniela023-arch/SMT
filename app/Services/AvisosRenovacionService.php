<?php

namespace App\Services;

use App\Mail\RenovacionProximaMail;
use App\Models\AvisoRenovacion;
use App\Models\ConfiguracionPlataforma;
use App\Models\SuscripcionTenant;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class AvisosRenovacionService
{
    public function __construct(private readonly PayPalSuscripcionService $paypal) {}

    /** Consulta PayPal para cada suscripción y registra un aviso por fecha de cobro. */
    public function enviar(): array
    {
        $resultado = ['enviados' => 0, 'fallidos' => 0, 'tardios' => 0, 'pendientes_revision' => 0];
        if (in_array(config('mail.default'), ['log', 'array'], true) && ! app()->environment('testing')) {
            Log::warning('Avisos de renovación detenidos: correo no configurado para entrega.');
            $resultado['fallidos']++;
            return $resultado;
        }

        $incertidumbre = AvisoRenovacion::query()->where('estado', 'enviando')->where('updated_at', '<', now()->subMinutes(30))->count();
        if ($incertidumbre > 0) {
            $resultado['pendientes_revision'] += $incertidumbre;
            Log::warning('Hay avisos de renovación con resultado incierto que necesitan revisión.', ['cantidad' => $incertidumbre]);
        }

        SuscripcionTenant::query()->where('proveedor', 'paypal')->where('estado', 'activa')
            ->whereNotNull('suscripcion_externa_id')->with(['tenant', 'plan'])
            ->chunkById(100, function ($suscripciones) use (&$resultado): void {
                foreach ($suscripciones as $suscripcion) {
                    try {
                        $this->procesar($suscripcion, $resultado);
                    } catch (Throwable $exception) {
                        $resultado['fallidos']++;
                        Log::warning('No se pudo preparar el aviso de renovación.', ['suscripcion_id' => $suscripcion->id, 'exception_class' => $exception::class]);
                    }
                }
            });
        return $resultado;
    }

    private function procesar(SuscripcionTenant $suscripcion, array &$resultado): void
    {
        $remoto = $this->paypal->sincronizarSuscripcion($suscripcion->suscripcion_externa_id);
        if (($remoto['status'] ?? null) !== 'ACTIVE') {
            return;
        }
        $fecha = data_get($remoto, 'billing_info.next_billing_time');
        if (! is_string($fecha) || trim($fecha) === '') {
            $resultado['pendientes_revision']++;
            Log::warning('Falta la fecha de renovación en PayPal.', ['suscripcion_id' => $suscripcion->id]);
            return;
        }
        $fechaCobro = CarbonImmutable::parse($fecha)->utc();
        $ahora = CarbonImmutable::now('UTC');
        if ($fechaCobro->lessThanOrEqualTo($ahora)) {
            $resultado['pendientes_revision']++;
            Log::warning('PayPal informó una fecha de renovación vencida que requiere revisión.', ['suscripcion_id' => $suscripcion->id]);
            return;
        }
        if ($fechaCobro->greaterThan($ahora->addDays(10))) {
            return;
        }
        $correo = trim((string) $suscripcion->tenant?->email);
        if (! filter_var($correo, FILTER_VALIDATE_EMAIL) || ! $suscripcion->plan) {
            $resultado['pendientes_revision']++;
            Log::warning('Falta un destinatario válido o un plan para el aviso de renovación.', ['suscripcion_id' => $suscripcion->id]);
            return;
        }
        $fechaDb = $fechaCobro->format('Y-m-d H:i:s');
        $db = DB::connection((new AvisoRenovacion)->getConnectionName());
        $db->table('avisos_renovacion')->insertOrIgnore([
            'suscripcion_id' => $suscripcion->id, 'fecha_cobro' => $fechaDb, 'email' => $correo,
            'estado' => 'pendiente', 'intentos' => 0, 'created_at' => now(), 'updated_at' => now(),
        ]);
        $aviso = AvisoRenovacion::query()->where('suscripcion_id', $suscripcion->id)->where('fecha_cobro', $fechaDb)->firstOrFail();
        $tomado = AvisoRenovacion::query()->whereKey($aviso->id)->whereIn('estado', ['pendiente', 'fallido'])
            ->update(['estado' => 'enviando', 'email' => $correo, 'intentos' => DB::raw('intentos + 1'), 'updated_at' => now()]);
        if (! $tomado) {
            return;
        }
        try {
            // Verificar otra vez el estado local evita notificar una cancelación registrada durante la consulta.
            if (! SuscripcionTenant::query()->whereKey($suscripcion->id)->where('estado', 'activa')->exists()) {
                $aviso->update(['estado' => 'cancelado']);
                return;
            }
            $contacto = ConfiguracionPlataforma::query()->where('clave', 'correo_soporte')->value('valor') ?: config('mail.from.address');
            Mail::to($correo)->send(new RenovacionProximaMail(
                negocio: (string) $suscripcion->tenant->nombre,
                plan: (string) $suscripcion->plan->nombre,
                fechaCobro: $fechaCobro->setTimezone('America/Mexico_City')->format('d/m/Y H:i'),
                periodicidad: (string) $suscripcion->plan->periodicidad,
                urlSuscripcion: route('tenant.mi-suscripcion'),
                correoContacto: (string) $contacto,
            ));
            $aviso->update(['estado' => 'enviado', 'enviado_at' => now()]);
            $resultado['enviados']++;
            if ($fechaCobro->lessThan($ahora->addDays(5))) {
                $resultado['tardios']++;
                Log::warning('El aviso de renovación se envió con menos de cinco días de anticipación.', ['suscripcion_id' => $suscripcion->id]);
            }
        } catch (Throwable $exception) {
            $aviso->update(['estado' => 'fallido']);
            throw $exception;
        }
    }
}
