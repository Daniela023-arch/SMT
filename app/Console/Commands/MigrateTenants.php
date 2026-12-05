<?php

namespace App\Console\Commands;

use App\Models\Tenant;
use App\Services\TenantMigrationService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class MigrateTenants extends Command
{
    protected $signature = 'tenants:migrate {tenantId? : ID de un tenant; omite para actualizar todos} {--pretend : Mostrar las consultas sin aplicarlas}';

    protected $description = 'Ejecuta las migraciones aisladas en una o todas las bases de datos tenant listas';

    public function handle(TenantMigrationService $migrations): int
    {
        $tenantId = $this->argument('tenantId');
        $pretend = (bool) $this->option('pretend');

        if ($tenantId !== null) {
            $tenant = Tenant::on('central')
                ->whereKey((int) $tenantId)
                ->where('provisioning_status', 'ready')
                ->first();

            if ($tenant === null) {
                $this->error('El tenant no existe o todavía no tiene una base aprovisionada y lista.');

                return self::FAILURE;
            }

            try {
                $output = $migrations->migrate($tenant, $pretend);
                $this->line($output !== '' ? $output : 'No había migraciones nuevas.');

                return self::SUCCESS;
            } catch (\Throwable $exception) {
                Log::error('Falló la migración de una base tenant.', [
                    'tenant_id' => $tenant->getKey(),
                    'exception_class' => $exception::class,
                ]);
                $this->error('No se completó la migración. Consulta el log técnico protegido.');

                return self::FAILURE;
            }
        }

        $results = $migrations->migrateAll($pretend);
        if ($results === []) {
            $this->info('No hay tenants con base de datos lista para actualizar.');

            return self::SUCCESS;
        }

        foreach ($results as $result) {
            if ($result['success']) {
                $this->info("Tenant {$result['tenant_id']}: actualizado.");
                if ($result['output'] !== '') {
                    $this->line($result['output']);
                }
            } else {
                $this->error("Tenant {$result['tenant_id']}: falló; consulta el log técnico protegido.");
            }
        }

        return collect($results)->every(fn (array $result): bool => $result['success'])
            ? self::SUCCESS
            : self::FAILURE;
    }
}
