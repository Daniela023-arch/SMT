<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Read-only inventory of legacy rows before the database-per-tenant cutover. */
class TenantDataMigrationPlanner
{
    private const CENTRAL_TABLES = [
        'asignaciones_promocion',
        'cache',
        'cache_locks',
        'configuraciones_plataforma',
        'eventos_webhook',
        'failed_jobs',
        'job_batches',
        'jobs',
        'modulos',
        'modulos_tenant',
        'pagos_suscripcion',
        'password_reset_tokens',
        'planes_suscripcion',
        'permisos',
        'promociones_publicas',
        'promociones_suscripcion',
        'sessions',
        'solicitudes_inventario',
        'suscripciones_tenant',
        'tenants',
        'tenant_user_directory',
        'tipos_inventario',
    ];

    private const MIXED_TABLES = ['idempotencias', 'roles', 'users'];

    private const TENANT_CHILD_TABLES = [
        'rol_permiso' => ['parent' => 'roles', 'foreign_key' => 'rol_id'],
    ];

    public function classifyTable(string $table, bool $hasTenantId): string
    {
        if (in_array($table, self::MIXED_TABLES, true)) {
            return 'mixed';
        }

        if (in_array($table, self::CENTRAL_TABLES, true)) {
            return 'central';
        }

        if (isset(self::TENANT_CHILD_TABLES[$table])) {
            return 'tenant_child';
        }

        if ($hasTenantId) {
            return 'tenant';
        }

        return 'review';
    }

    /**
     * @return array{
     *   tenant:array{id:int,name:string,slug:string},
     *   tables:array<int,array{table:string,category:string,rows:int|null,global_rows?:int}>,
     *   tenant_child_relationships:array<int,array{table:string,parent:string,foreign_key:string,rows:int}>,
     *   tenant_fk_issues:array<int,array{table:string,parent:string,foreign_key:string,rows:int}>,
     *   foreign_key_reviews:array<int,array{table:string,parent:string,constraint:string,columns:string}>
     * }
     */
    public function inspect(int $tenantId): array
    {
        if ($tenantId < 1) {
            throw new RuntimeException('Indica un ID de tenant válido.');
        }

        $connection = DB::connection('central');
        $tenant = $connection->table('tenants')->select(['id', 'nombre', 'slug'])->where('id', $tenantId)->first();
        if ($tenant === null) {
            throw new RuntimeException('No existe ese tenant en la base central.');
        }

        $schema = $connection->getConfig('search_path') ?: 'public';
        $columns = $connection->table('information_schema.columns')
            ->select(['table_name', 'column_name'])
            ->where('table_schema', $schema)
            ->orderBy('table_name')
            ->get()
            ->groupBy('table_name');

        $tableReports = [];
        foreach ($columns as $table => $tableColumns) {
            if ($table === 'migrations') {
                continue;
            }

            $hasTenantId = $tableColumns->contains(fn (object $column): bool => $column->column_name === 'tenant_id');
            $category = $this->classifyTable((string) $table, $hasTenantId);

            if ($category === 'tenant_child') {
                $relation = self::TENANT_CHILD_TABLES[$table];
                $rows = $connection->table($table.' as child')
                    ->join($relation['parent'].' as parent', 'child.'.$relation['foreign_key'], '=', 'parent.id')
                    ->where('parent.tenant_id', $tenantId)
                    ->count();
                $globalRows = $connection->table($table.' as child')
                    ->join($relation['parent'].' as parent', 'child.'.$relation['foreign_key'], '=', 'parent.id')
                    ->whereNull('parent.tenant_id')
                    ->count();
                $tableReports[] = [
                    'table' => (string) $table,
                    'category' => $category,
                    'rows' => (int) $rows,
                    'global_rows' => (int) $globalRows,
                ];
                continue;
            }

            if (! $hasTenantId) {
                $report = ['table' => (string) $table, 'category' => $category, 'rows' => null];
                if ($category === 'central') {
                    $report['global_rows'] = (int) $connection->table($table)->count();
                }
                $tableReports[] = $report;
                continue;
            }

            $query = $connection->table($table)->where('tenant_id', $tenantId);
            $rows = $query->count();
            $report = ['table' => (string) $table, 'category' => $category, 'rows' => (int) $rows];

            if ($category === 'mixed') {
                $report['global_rows'] = (int) $connection->table($table)->whereNull('tenant_id')->count();
            }

            $tableReports[] = $report;
        }

        [$tenantChildRelationships, $tenantFkIssues, $foreignKeyReviews] = $this->inspectForeignKeys($connection, $schema, $columns, $tenantId);
        $identityMapping = app(TenantIdentityMigrationPlanner::class)->inspect($connection, $tenantId);

        $copyPlan = $this->buildCopyPlan($tableReports, $tenantChildRelationships, $tenantFkIssues, $foreignKeyReviews);
        foreach ([
            'assignments_to_other_tenant_users' => 'hay asignaciones del tenant a usuarios globales o de otro tenant',
            'tenant_users_with_global_assignments' => 'hay usuarios del tenant con asignaciones de rol globales sin tenant_id',
            'assignments_to_other_tenant_roles' => 'hay asignaciones del tenant a roles globales o de otro tenant',
            'tenant_roles_with_global_assignments' => 'hay roles del tenant con asignaciones globales sin tenant_id',
            'duplicate_tenant_emails' => 'hay correos duplicados dentro del tenant',
            'emails_shared_with_platform_users' => 'hay correos de tenant que pertenecen a usuarios globales de plataforma',
            'emails_shared_between_tenants' => 'hay correos compartidos entre tenants que no se pueden localizar de forma unívoca',
        ] as $counter => $description) {
            if ($identityMapping[$counter] > 0) {
                $copyPlan['blockers'][] = "Identidades: {$description} ({$identityMapping[$counter]}); revisar las referencias antes de copiar.";
            }
        }
        $copyPlan['blockers'] = array_values(array_unique($copyPlan['blockers']));
        $copyPlan['ready'] = $copyPlan['blockers'] === [];

        return [
            'tenant' => ['id' => (int) $tenant->id, 'name' => (string) $tenant->nombre, 'slug' => (string) $tenant->slug],
            'tables' => $tableReports,
            'tenant_child_relationships' => $tenantChildRelationships,
            'tenant_fk_issues' => $tenantFkIssues,
            'foreign_key_reviews' => $foreignKeyReviews,
            'identity_mapping' => $identityMapping,
            'copy_plan' => $copyPlan['phases'],
            'copy_blockers' => $copyPlan['blockers'],
            'copy_ready' => $copyPlan['ready'],
        ];
    }

    /**
     * Build a copy outline. Ambiguous or unmapped data keeps migration blocked,
     * even if the aggregate counts look clean.
     *
     * @param list<array{table:string,category:string,rows:int|null,global_rows?:int}> $tableReports
     * @param list<array{table:string,parent:string,foreign_key:string,rows:int}> $tenantChildRelationships
     * @param list<array{table:string,parent:string,foreign_key:string,rows:int}> $tenantFkIssues
     * @param list<array{table:string,parent:string,constraint:string,columns:string}> $foreignKeyReviews
     * @return array{phases:array<string,list<array{table:string,rows:int}>>,blockers:list<string>,ready:bool}
     */
    public function buildCopyPlan(array $tableReports, array $tenantChildRelationships = [], array $tenantFkIssues = [], array $foreignKeyReviews = []): array
    {
        $byName = collect($tableReports)->keyBy('table');
        $phases = [];
        $listed = [];
        $blockers = [];

        foreach (TenantDataMigrationManifest::phases() as $phase => $tables) {
            $phases[$phase] = [];
            foreach ($tables as $table) {
                $listed[] = $table;
                if (! $byName->has($table)) {
                    $blockers[] = "{$table}: tabla del manifiesto no existe en la base compartida; revisar el esquema antes de copiar.";
                    continue;
                }

                $report = $byName->get($table);
                if (in_array($report['category'], ['tenant', 'tenant_child', 'mixed'], true)) {
                    $phases[$phase][] = ['table' => $table, 'rows' => (int) ($report['rows'] ?? 0)];
                }

                if ($report['category'] === 'mixed') {
                    if (in_array($table, ['users', 'roles'], true)) {
                        // Their tenant_id defines ownership. Null-tenant rows
                        // stay central and are not part of this tenant's copy.
                        continue;
                    }
                    if ($table === 'idempotencias' && (int) ($report['global_rows'] ?? 0) === 0) {
                        continue;
                    }

                    $blockers[] = "{$table}: tabla mixta; definir qué filas van a cada base y cómo preservar sus referencias.";
                } elseif ($report['category'] === 'review') {
                    $blockers[] = "{$table}: tabla sin clasificación segura o regla explícita de pertenencia.";
                }
            }
        }

        $excluded = TenantDataMigrationManifest::excludedOrRequiresSeparatePlan();
        foreach ($tableReports as $report) {
            if (in_array($report['category'], ['tenant', 'tenant_child'], true)
                && ! in_array($report['table'], $listed, true)) {
                $blockers[] = "{$report['table']}: tabla operativa no incluida en el orden de copia.";
            }
            if ($report['category'] === 'review'
                && ! in_array($report['table'], $listed, true)
                && ! in_array($report['table'], $excluded, true)) {
                $blockers[] = "{$report['table']}: tabla sin clasificar fuera del manifiesto.";
            }
        }

        foreach ($tenantChildRelationships as $relation) {
            if (! in_array($relation['table'], $listed, true)) {
                $blockers[] = "{$relation['table']}: detalle sin tenant_id; agregar una regla de copia por {$relation['parent']}.{$relation['foreign_key']}.";
            }
        }

        foreach ($tenantFkIssues as $issue) {
            // Historical audit rows can point to global actors. The migration
            // service preserves their display name and clears that FK locally.
            if ($issue['table'] === 'auditoria' && $issue['parent'] === 'users' && $issue['foreign_key'] === 'usuario_id') {
                continue;
            }

            $blockers[] = "{$issue['table']}: hay {$issue['rows']} relaciones cuyo padre es global o pertenece a otro tenant.";
        }

        foreach ($foreignKeyReviews as $review) {
            $blockers[] = "{$review['table']}: la FK compuesta {$review['constraint']} hacia {$review['parent']} ({$review['columns']}) requiere una regla de migración explícita.";
        }

        return [
            'phases' => $phases,
            'blockers' => array_values(array_unique($blockers)),
            'ready' => $blockers === [],
        ];
    }

    /**
     * Count FK-linked detail rows whose table has no tenant_id and detect
     * tenant_id rows pointing to a parent owned by another tenant or a global
     * row (tenant_id NULL), both of which require an explicit migration rule.
     * Values are never selected, only aggregate counts.
     *
     * @param \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, object>> $columns
     * @return array{0:array<int,array{table:string,parent:string,foreign_key:string,rows:int}>,1:array<int,array{table:string,parent:string,foreign_key:string,rows:int}>,2:array<int,array{table:string,parent:string,constraint:string,columns:string}>}
     */
    private function inspectForeignKeys($connection, string $schema, $columns, int $tenantId): array
    {
        $foreignKeys = collect($connection->select(<<<'SQL'
            select child.relname as child_table,
                   constraint_row.conname as constraint_name,
                   child_column.attname as child_column,
                   parent.relname as parent_table,
                   parent_column.attname as parent_column,
                   child_key.ordinality as key_position
            from pg_constraint as constraint_row
            join pg_class as child on child.oid = constraint_row.conrelid
            join pg_namespace as child_schema on child_schema.oid = child.relnamespace
            join pg_class as parent on parent.oid = constraint_row.confrelid
            cross join lateral unnest(constraint_row.conkey) with ordinality as child_key(attnum, ordinality)
            cross join lateral unnest(constraint_row.confkey) with ordinality as parent_key(attnum, ordinality)
            join pg_attribute as child_column on child_column.attrelid = child.oid and child_column.attnum = child_key.attnum
            join pg_attribute as parent_column on parent_column.attrelid = parent.oid and parent_column.attnum = parent_key.attnum
            where constraint_row.contype = 'f'
              and child_schema.nspname = ?
              and child_key.ordinality = parent_key.ordinality
            order by child.relname, constraint_row.conname, child_key.ordinality
            SQL, [$schema]))
            ->groupBy(fn (object $key): string => $key->child_table.'|'.$key->constraint_name);

        $tenantChildRelationships = [];
        $tenantFkIssues = [];
        $foreignKeyReviews = [];

        foreach ($foreignKeys as $keyColumns) {
            // Composite constraints need a dedicated mapping rule; keep the
            // copy plan blocked instead of guessing which column identifies rows.
            if ($keyColumns->count() !== 1) {
                $key = $keyColumns->first();
                $childTable = (string) $key->child_table;
                $parentTable = (string) $key->parent_table;
                $childHasTenantId = $columns->has($childTable)
                    && $columns->get($childTable)->contains(fn (object $column): bool => $column->column_name === 'tenant_id');
                $parentHasTenantId = $columns->has($parentTable)
                    && $columns->get($parentTable)->contains(fn (object $column): bool => $column->column_name === 'tenant_id');
                $tenantPair = $keyColumns->first(fn (object $column): bool => $column->child_column === 'tenant_id'
                    && $column->parent_column === 'tenant_id');
                $tenantBoundPairs = $tenantPair !== null
                    ? $keyColumns->reject(fn (object $column): bool => $column->child_column === 'tenant_id' && $column->parent_column === 'tenant_id')->values()
                    : collect();

                // Standard tenant composite FKs (local_id, tenant_id) ->
                // (id, tenant_id) explicitly bind both records to one tenant.
                // Verify existing rows instead of treating that protection as
                // an unresolved cross-tenant relationship.
                if ($childHasTenantId && $parentHasTenantId && $tenantPair !== null && $tenantBoundPairs->count() === 1
                    && $this->classifyTable($childTable, $childHasTenantId) !== 'central') {
                    $fkPair = $tenantBoundPairs->first();
                    $rows = $connection->table($childTable.' as child')
                        ->leftJoin($parentTable.' as parent', function ($join) use ($keyColumns): void {
                            foreach ($keyColumns as $pair) {
                                $join->on('child.'.$pair->child_column, '=', 'parent.'.$pair->parent_column);
                            }
                        })
                        ->where('child.tenant_id', $tenantId)
                        ->whereNotNull('child.'.$fkPair->child_column)
                        ->whereNull('parent.tenant_id')
                        ->count();

                    if ($rows > 0) {
                        $tenantFkIssues[] = [
                            'table' => $childTable,
                            'parent' => $parentTable,
                            'foreign_key' => $fkPair->child_column.', tenant_id',
                            'rows' => (int) $rows,
                        ];
                    }

                    continue;
                }

                if ($parentHasTenantId && $this->classifyTable($childTable, $childHasTenantId) !== 'central') {
                    $foreignKeyReviews[] = [
                        'table' => $childTable,
                        'parent' => $parentTable,
                        'constraint' => (string) $key->constraint_name,
                        'columns' => $keyColumns->pluck('child_column')->map(fn ($column) => (string) $column)->implode(', '),
                    ];
                }
                continue;
            }

            $key = $keyColumns->first();
            $childTable = (string) $key->child_table;
            $parentTable = (string) $key->parent_table;
            $childHasTenantId = $columns->has($childTable)
                && $columns->get($childTable)->contains(fn (object $column): bool => $column->column_name === 'tenant_id');
            $parentHasTenantId = $columns->has($parentTable)
                && $columns->get($parentTable)->contains(fn (object $column): bool => $column->column_name === 'tenant_id');

            // A central table may legitimately reference a tenant-owned actor
            // or subscription. Such a relation is not tenant data to copy.
            if (! $parentHasTenantId || $this->classifyTable($childTable, $childHasTenantId) === 'central') {
                continue;
            }

            if (! $childHasTenantId) {
                $rows = $connection->table($childTable.' as child')
                    ->join($parentTable.' as parent', 'child.'.$key->child_column, '=', 'parent.'.$key->parent_column)
                    ->where('parent.tenant_id', $tenantId)
                    ->count();

                $tenantChildRelationships[] = [
                    'table' => $childTable,
                    'parent' => $parentTable,
                    'foreign_key' => (string) $key->child_column,
                    'rows' => (int) $rows,
                ];

                continue;
            }

            $rows = $connection->table($childTable.' as child')
                ->join($parentTable.' as parent', 'child.'.$key->child_column, '=', 'parent.'.$key->parent_column)
                ->where('child.tenant_id', $tenantId)
                ->where(function ($query): void {
                    $query->whereNull('parent.tenant_id')
                        ->orWhereColumn('parent.tenant_id', '<>', 'child.tenant_id');
                })
                ->count();

            if ($rows > 0) {
                $tenantFkIssues[] = [
                    'table' => $childTable,
                    'parent' => $parentTable,
                    'foreign_key' => (string) $key->child_column,
                    'rows' => (int) $rows,
                ];
            }
        }

        return [$tenantChildRelationships, $tenantFkIssues, $foreignKeyReviews];
    }
}
