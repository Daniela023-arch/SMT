<?php

namespace App\Services;

use App\Models\Tenant;
use Database\Seeders\TenantDatabaseSeeder;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class TenantMigrationService
{
    public function __construct(private readonly TenantDatabaseService $databases) {}

    public function migrate(Tenant $tenant, bool $pretend = false): string
    {
        return $this->databases->withTenantConnection(
            $tenant,
            fn (): string => $this->run($pretend),
        );
    }

    /**
     * Apply the tenant baseline, create its local FK anchor, and seed only the
     * tenant permission catalog. This intentionally does not activate the tenant.
     */
    public function migrateInitial(Tenant $tenant, bool $seedBusinessDefaults = true): string
    {
        return $this->databases->withTenantConnection(
            $tenant,
            function (Connection $connection) use ($tenant, $seedBusinessDefaults): string {
                $output = $this->run(pretend: false);
                $connection->table('tenants')->insertOrIgnore(['id' => $tenant->getKey()]);
                $connection->transaction(
                    fn () => app(TenantDatabaseSeeder::class)->run((int) $tenant->getKey(), $seedBusinessDefaults),
                );

                return $output;
            },
            allowProvisioning: true,
        );
    }

    private function run(bool $pretend): string
    {
        $path = database_path('migrations/tenant');
        $migrations = is_dir($path) ? glob($path.DIRECTORY_SEPARATOR.'*.php') : [];

        if ($migrations === []) {
            throw new RuntimeException('No hay migraciones de tenant definidas; se cancela para no dejar una base vacía como lista.');
        }

        $arguments = [
            '--database' => 'tenant',
            '--path' => $path,
            '--realpath' => true,
            '--force' => true,
        ];

        if ($pretend) {
            $arguments['--pretend'] = true;
        }

        $exitCode = Artisan::call('migrate', $arguments);
        $output = Artisan::output();

        if ($exitCode !== 0) {
            throw new RuntimeException('Laravel no pudo completar las migraciones de tenant.');
        }

        return $output;
    }

    /** @return array<int, array{tenant_id:int, success:bool, output?:string, error?:string}> */
    public function migrateAll(bool $pretend = false): array
    {
        $tenants = Tenant::on('central')
            ->where('provisioning_status', 'ready')
            ->whereNotNull('database_name')
            ->orderBy('id')
            ->get();

        $results = [];
        foreach ($tenants as $tenant) {
            try {
                $results[] = [
                    'tenant_id' => (int) $tenant->getKey(),
                    'success' => true,
                    'output' => $this->migrate($tenant, $pretend),
                ];
            } catch (\Throwable $exception) {
                Log::error('Falló la migración de una base tenant.', [
                    'tenant_id' => $tenant->getKey(),
                    'exception_class' => $exception::class,
                ]);
                $results[] = [
                    'tenant_id' => (int) $tenant->getKey(),
                    'success' => false,
                    'error' => 'Falló la actualización; revisa el log técnico protegido.',
                ];
            }
        }

        return $results;
    }
}
