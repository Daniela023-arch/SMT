<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/** Copies a legacy tenant's operational rows to its isolated PostgreSQL DB. */
class TenantLegacyDataMigrationService
{
    private const IDENTITY_TABLES = ['users', 'roles', 'usuario_rol', 'rol_permiso'];

    public function __construct(
        private readonly TenantDatabaseService $databases,
        private readonly TenantMigrationService $migrations,
        private readonly TenantIdentityProvisioningService $identities,
    ) {}

    /** @return array{tenant_id:int,tenant:string,database:string,tables:array<string,int>,total_rows:int} */
    public function migrate(Tenant $tenant): array
    {
        $tenant->setConnection('central');
        $tenant->refresh();
        if ($tenant->provisioning_status !== 'legacy_shared') {
            throw new RuntimeException('Solo se pueden trasladar tenants que todavía usan la base compartida.');
        }

        $tenantId = (int) $tenant->getKey();
        $central = DB::connection('central');
        $report = app(TenantDataMigrationPlanner::class)->inspect($tenantId);
        if (! $report['copy_ready']) {
            throw new RuntimeException('El análisis de datos encontró relaciones ambiguas; no se inició la copia.');
        }

        $tenant->provisioning_status = 'provisioning';
        $tenant->provisioning_error = null;
        $tenant->save();

        try {
            $this->databases->provisionDatabase($tenant);
            $this->migrations->migrateInitial($tenant, seedBusinessDefaults: false);
            if (! $this->identities->provision($tenant)) {
                throw new RuntimeException('El tenant no tiene un administrador y roles locales completos.');
            }

            $copied = $this->databases->withTenantConnection(
                $tenant,
                fn (Connection $destination): array => $this->copyOperationalData($central, $destination, $tenantId),
                allowProvisioning: true,
            );

            $tenant->provisioning_status = 'ready';
            $tenant->provisioning_error = null;
            $tenant->provisioned_at = now();
            $tenant->save();

            return [
                'tenant_id' => $tenantId,
                'tenant' => (string) $tenant->nombre,
                'database' => (string) $tenant->database_name,
                'tables' => $copied,
                'total_rows' => array_sum($copied),
            ];
        } catch (Throwable $exception) {
            // The source rows are never deleted. Re-enable the legacy route so
            // the business remains usable while this isolated DB is repaired.
            $tenant->provisioning_status = 'legacy_shared';
            $tenant->provisioning_error = 'La migración de datos no terminó. El negocio sigue usando su base original; se puede reintentar.';
            $tenant->provisioned_at = null;
            $tenant->save();

            Log::error('Falló el traslado de datos de un tenant legado.', [
                'tenant_id' => $tenantId,
                'exception_class' => $exception::class,
            ]);

            throw new RuntimeException('No se completó el traslado. Los datos originales siguen intactos y el tenant continúa usando la base compartida.', previous: $exception);
        }
    }

    /** @return array<string,int> */
    private function copyOperationalData(Connection $source, Connection $destination, int $tenantId): array
    {
        $tables = [];
        if (! $destination->table('tenants')->where('id', $tenantId)->exists()) {
            throw new RuntimeException('No existe el ancla local del tenant en la base destino.');
        }

        $destination->transaction(function () use ($source, $destination, $tenantId, &$tables): void {
            foreach (TenantDataMigrationManifest::phases() as $phaseTables) {
                foreach ($phaseTables as $table) {
                    if (in_array($table, self::IDENTITY_TABLES, true)) {
                        continue;
                    }

                    $sourceColumns = $source->getSchemaBuilder()->getColumnListing($table);
                    $destinationColumns = $destination->getSchemaBuilder()->getColumnListing($table);
                    if (! in_array('tenant_id', $sourceColumns, true)
                        || ! in_array('tenant_id', $destinationColumns, true)
                        || ! in_array('id', $sourceColumns, true)
                        || ! in_array('id', $destinationColumns, true)) {
                        throw new RuntimeException("La tabla {$table} no cumple el esquema esperado para una copia segura.");
                    }

                    $columns = array_values(array_intersect($sourceColumns, $destinationColumns));
                    $rowsCopied = 0;
                    $source->table($table)
                        ->where('tenant_id', $tenantId)
                        ->orderBy('id')
                        ->chunkById(250, function ($rows) use ($source, $destination, $table, $tenantId, $columns, &$rowsCopied): void {
                            foreach ($rows as $sourceRow) {
                                $row = array_intersect_key((array) $sourceRow, array_flip($columns));
                                if ($table === 'auditoria') {
                                    $this->mapAuditActor($source, $row, $tenantId);
                                }

                                $existing = $destination->table($table)->where('id', $row['id'])->first();
                                if ($existing !== null) {
                                    foreach ($row as $column => $value) {
                                        if (! $this->sameValue($existing->{$column} ?? null, $value)) {
                                            throw new RuntimeException("{$table} #{$row['id']} ya existe con datos distintos en el destino.");
                                        }
                                    }
                                } else {
                                    $destination->table($table)->insert($row);
                                }
                                $rowsCopied++;
                            }
                        }, 'id');

                    $sourceCount = (int) $source->table($table)->where('tenant_id', $tenantId)->count();
                    $destinationCount = (int) $destination->table($table)->where('tenant_id', $tenantId)->count();
                    if ($sourceCount !== $destinationCount || $rowsCopied !== $sourceCount) {
                        throw new RuntimeException("La verificación de cantidad de {$table} no coincide.");
                    }
                    $tables[$table] = $destinationCount;

                    if ($destination->getDriverName() === 'pgsql' && $destinationCount > 0) {
                        $maxId = (int) $destination->table($table)->max('id');
                        $destination->selectOne("select setval(pg_get_serial_sequence('{$table}', 'id'), ?, true)", [$maxId]);
                    }
                }
            }
        });

        return $tables;
    }

    /** Keep a historical actor's name if the ID belongs to a platform/other tenant user. */
    private function mapAuditActor(Connection $source, array &$row, int $tenantId): void
    {
        if (empty($row['usuario_id'])) {
            $row['usuario_nombre_snapshot'] = null;

            return;
        }

        $actor = $source->table('users')->where('id', $row['usuario_id'])->first(['name', 'tenant_id']);
        if ($actor === null) {
            throw new RuntimeException('Una auditoría apunta a un usuario que ya no existe.');
        }

        if ((int) ($actor->tenant_id ?? 0) !== $tenantId) {
            $row['usuario_nombre_snapshot'] = (string) $actor->name;
            $row['usuario_id'] = null;
        } else {
            $row['usuario_nombre_snapshot'] = null;
        }
    }

    private function sameValue(mixed $left, mixed $right): bool
    {
        if ($left === null || $right === null) {
            return $left === $right;
        }

        if (is_bool($left)) {
            $left = $left ? '1' : '0';
        }
        if (is_bool($right)) {
            $right = $right ? '1' : '0';
        }

        return (string) $left === (string) $right;
    }
}
