<?php

namespace Database\Seeders;

use App\Models\PagoSuscripcion;
use App\Models\SuscripcionTenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

class PagosSuscripcionDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Los pagos simulados solo se pueden crear en APP_ENV=local.');
        }

        $suscripciones = SuscripcionTenant::query()
            ->whereIn('estado', ['activa', 'activo', 'prueba'])
            ->whereNull('proveedor')
            ->whereNull('suscripcion_externa_id')
            ->whereHas('tenant', fn ($query) => $query->whereIn('slug', [
                'ferreteria-alfa',
                'ferreteria-beta',
                'grupo-ferretero-central',
            ]))
            ->with(['tenant:id,slug', 'plan:id,precio,moneda'])
            ->get();

        foreach ($suscripciones as $suscripcion) {
            for ($mesesAtras = 5; $mesesAtras >= 0; $mesesAtras--) {
                $fecha = Carbon::now()->startOfMonth()->subMonths($mesesAtras)->addDays(4);
                $referencia = sprintf('DEMO-PAGO-%s-SUS%d-%s', mb_strtoupper($suscripcion->tenant->slug), $suscripcion->getKey(), $fecha->format('Ym'));

                PagoSuscripcion::query()->updateOrCreate(
                    ['referencia_externa' => $referencia],
                    [
                        'suscripcion_id' => $suscripcion->getKey(),
                        'monto' => (float) ($suscripcion->plan?->precio ?? 0) > 0 ? $suscripcion->plan->precio : 499.00,
                        'moneda' => $suscripcion->plan?->moneda ?? 'MXN',
                        'estado' => 'pagado',
                        'origen' => 'simulado',
                        'registrado_por' => null,
                        'pagado_at' => $fecha,
                        'created_at' => $fecha,
                    ],
                );
            }
        }
    }
}
