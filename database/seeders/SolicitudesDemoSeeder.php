<?php

namespace Database\Seeders;

use App\Models\PlanSuscripcion;
use App\Models\SolicitudInventario;
use App\Models\TipoInventario;
use Illuminate\Database\Seeder;
use RuntimeException;

class SolicitudesDemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException('Las solicitudes de demostración solo se pueden crear en APP_ENV=local.');
        }

        $tipoId = TipoInventario::query()->where('nombre', 'Ferretería')->value('id');
        $plan = PlanSuscripcion::query()->where('activo', true)->orderBy('precio')->first();

        foreach ([
            ['nombre_negocio' => 'Ferretería Los Pinos', 'email_contacto' => 'andrea.rios@lospinos.local'],
            ['nombre_negocio' => 'Grupo Ferretero del Norte', 'email_contacto' => 'luis.marquez@ferreteronorte.local'],
            ['nombre_negocio' => 'Ferretería Industrial Oriente', 'email_contacto' => 'sofia.leon@industrialoriente.local'],
        ] as $datos) {
            $solicitud = SolicitudInventario::query()->firstOrCreate(
                ['email_contacto' => $datos['email_contacto']],
                [
                    ...$datos,
                    'tipo_inventario_id' => $tipoId,
                    'plan_suscripcion_id' => $plan?->getKey(),
                    'estado' => 'pendiente',
                    'observaciones' => 'Registro de demostración local para probar la revisión de solicitudes.'
                        . ($plan ? "\nPlan solicitado: {$plan->nombre} ({$plan->periodicidad})" : ''),
                ],
            );

            if ($solicitud->plan_suscripcion_id === null && $plan !== null) {
                $solicitud->update([
                    'plan_suscripcion_id' => $plan->getKey(),
                    'observaciones' => trim(($solicitud->observaciones ? $solicitud->observaciones."\n" : '')
                        . "Plan solicitado: {$plan->nombre} ({$plan->periodicidad})"),
                ]);
            }
        }
    }
}