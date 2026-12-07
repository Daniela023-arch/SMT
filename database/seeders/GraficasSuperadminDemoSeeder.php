<?php

namespace Database\Seeders;

use App\Models\PlanSuscripcion;
use App\Models\SuscripcionTenant;
use App\Models\Tenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

class GraficasSuperadminDemoSeeder extends Seeder
{
    private const TENANTS_DEMO = [
        'ferreteria-alfa' => 5,
        'ferreteria-beta' => 3,
        'grupo-ferretero-central' => 1,
    ];

    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Los datos de gráficas solo se pueden crear en APP_ENV=local.');
        }

        $planes = PlanSuscripcion::query()->where('activo', true)->get()->keyBy('periodicidad');
        if ($planes->isEmpty()) {
            throw new RuntimeException('Ejecuta PlanesDemoSeeder antes de crear datos para las gráficas.');
        }

        $periodicidades = ['mensual', 'trimestral', 'anual'];
        $indiceTenant = 0;

        foreach (self::TENANTS_DEMO as $slug => $mesesAtrasAlta) {
            $tenant = Tenant::query()->where('slug', $slug)->first();
            if ($tenant === null) {
                continue;
            }

            $alta = Carbon::now()->startOfMonth()->subMonths($mesesAtrasAlta)->addDays(5 + $indiceTenant);
            Tenant::query()->whereKey($tenant->getKey())->update([
                'created_at' => $alta,
                'updated_at' => $alta,
            ]);

            foreach (range(5, 1) as $mesesAtras) {
                $fechaInicio = Carbon::now()->startOfMonth()->subMonths($mesesAtras)->addDays(4 + $indiceTenant);
                $periodicidad = $periodicidades[($mesesAtras + $indiceTenant) % count($periodicidades)];
                $plan = $planes->get($periodicidad) ?? $planes->first();
                $fechaFin = $fechaInicio->copy()->addMonth()->subDay()->endOfDay();
                $referencia = sprintf('DEMO-HIST-%s-%s', mb_strtoupper($slug), $fechaInicio->format('Ym'));

                SuscripcionTenant::query()->updateOrCreate(
                    ['proveedor' => 'demo', 'suscripcion_externa_id' => $referencia],
                    [
                        'tenant_id' => $tenant->getKey(),
                        'plan_id' => $plan->getKey(),
                        'estado' => $mesesAtras % 2 === 0 ? 'cancelada' : 'vencida',
                        'inicio_at' => $fechaInicio,
                        'fin_at' => $fechaFin,
                        'cancelada_at' => $fechaFin,
                        'created_at' => $fechaInicio,
                        'updated_at' => $fechaFin,
                    ],
                );
            }

            $indiceTenant++;
        }
    }
}