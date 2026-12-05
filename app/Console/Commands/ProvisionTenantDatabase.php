<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\TenantDatabaseProvisioningService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class ProvisionTenantDatabase extends Command
{
    protected $signature = 'tenants:provision {tenantId : Tenant nuevo o aprovisionamiento fallido que se desea reintentar}';

    protected $description = 'Crea o reintenta la base aislada y el esquema de un tenant nuevo; nunca migra tenants heredados';

    public function handle(TenantDatabaseProvisioningService $provisioning): int
    {
        $tenant = Tenant::on('central')->find((int) $this->argument('tenantId'));
        if ($tenant === null) {
            $this->error('No existe ese tenant en la base central.');

            return self::FAILURE;
        }

        if (! in_array($tenant->provisioning_status, ['provisioning', 'database_created', 'failed'], true)) {
            $this->error('El tenant es heredado o no está listo para aprovisionar. No se tocó su información.');

            return self::FAILURE;
        }

        try {
            $tenant = $provisioning->prepareSchema($tenant);
        } catch (\Throwable $exception) {
            Log::warning('El reintento de aprovisionamiento tenant no terminó.', [
                'tenant_id' => $tenant->getKey(),
                'exception_class' => $exception::class,
            ]);
            $this->error('No se completó. La información central se conservó; revisa configuración y log protegido antes de reintentar.');

            return self::FAILURE;
        }

        if ($tenant->provisioning_status !== 'ready') {
            $this->warn('La base y el esquema existen, pero el tenant sigue pendiente porque falta su administrador local.');

            return self::FAILURE;
        }

        $this->info("Base aislada y esquema listos para tenant {$tenant->getKey()}. El estado comercial continúa: {$tenant->estado}.");

        return self::SUCCESS;
    }
}
