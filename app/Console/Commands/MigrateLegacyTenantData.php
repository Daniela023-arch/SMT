<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\TenantLegacyDataMigrationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class MigrateLegacyTenantData extends Command
{
    protected $signature = 'tenants:migrate-legacy-data {tenantId? : ID de un tenant legado; omite para trasladar todos}';

    protected $description = 'Traslada de forma recuperable los datos de tenants desde la base compartida a bases aisladas';

    public function handle(TenantLegacyDataMigrationService $migration): int
    {
        $tenantId = $this->argument('tenantId');
        $tenants = Tenant::on('central')
            ->where('provisioning_status', 'legacy_shared')
            ->when($tenantId !== null, fn ($query) => $query->whereKey((int) $tenantId))
            ->orderBy('id')
            ->get();

        if ($tenants->isEmpty()) {
            $this->info('No hay tenants legados pendientes de traslado.');

            return self::SUCCESS;
        }

        $hasFailures = false;
        foreach ($tenants as $tenant) {
            try {
                $result = $migration->migrate($tenant);
                $this->info("Tenant {$result['tenant_id']} ({$result['tenant']}): listo en {$result['database']}; {$result['total_rows']} filas verificadas.");
            } catch (\Throwable $exception) {
                $hasFailures = true;
                Log::warning('Comando de migración legacy terminó un tenant con fallo recuperable.', [
                    'tenant_id' => $tenant->getKey(),
                    'exception_class' => $exception::class,
                ]);
                $this->error("Tenant {$tenant->getKey()}: no se trasladó; sigue usando la base compartida.");
            }
        }

        return $hasFailures ? self::FAILURE : self::SUCCESS;
    }
}
