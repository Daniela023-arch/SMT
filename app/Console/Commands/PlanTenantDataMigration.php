<?php

namespace App\Console\Commands;

use App\Services\TenantDataMigrationPlanner;
use Illuminate\Console\Command;

class PlanTenantDataMigration extends Command
{
    protected $signature = 'tenants:plan-data-migration {tenantId : ID del tenant registrado en la base central}';

    protected $description = 'Cuenta registros por tenant y señala tablas heredadas que requieren clasificación; no modifica datos';

    public function handle(TenantDataMigrationPlanner $planner): int
    {
        try {
            $report = $planner->inspect((int) $this->argument('tenantId'));
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }

        $tenant = $report['tenant'];
        $this->info("Tenant {$tenant['id']} · {$tenant['name']} ({$tenant['slug']})");
        $this->newLine();
        $this->table(['Tabla', 'Clasificación', 'Filas del tenant', 'Filas globales'], array_map(
            fn (array $row): array => [
                $row['table'],
                $row['category'],
                $row['rows'] === null ? ($row['category'] === 'central' ? '—' : 'Revisar FK') : number_format($row['rows']),
                isset($row['global_rows']) ? number_format($row['global_rows']) : '—',
            ],
            $report['tables'],
        ));

        $identity = $report['identity_mapping'];
        $this->newLine();
        $this->info('Resumen de identidades (solo conteos; no se muestran nombres, correos ni contraseñas)');
        $this->table(['Dato', 'Cantidad'], [
            ['Usuarios vinculados al tenant', number_format($identity['tenant_users'])],
            ['Usuarios globales (tenant_id vacío)', number_format($identity['global_users'])],
            ['Roles vinculados al tenant', number_format($identity['tenant_roles'])],
            ['Roles globales (tenant_id vacío)', number_format($identity['global_roles'])],
            ['Asignaciones de rol del tenant', number_format($identity['tenant_role_assignments'])],
            ['Asignaciones globales sin tenant', number_format($identity['global_role_assignments'])],
            ['Correos duplicados en el tenant', number_format($identity['duplicate_tenant_emails'])],
            ['Correos compartidos entre tenants', number_format($identity['emails_shared_between_tenants'])],
        ]);

        if ($report['tenant_child_relationships'] !== []) {
            $this->newLine();
            $this->info('Detalles sin tenant_id, vinculados por FK');
            $this->table(['Tabla detalle', 'Tabla padre', 'FK local', 'Filas relacionadas'], array_map(
                fn (array $row): array => [$row['table'], $row['parent'], $row['foreign_key'], number_format($row['rows'])],
                $report['tenant_child_relationships'],
            ));
        }

        if ($report['tenant_fk_issues'] !== []) {
            $this->newLine();
            $this->error('Se detectaron relaciones a datos globales o de otro tenant; no se debe ejecutar el corte de datos.');
            $this->table(['Tabla hija', 'Tabla padre', 'FK', 'Filas cruzadas'], array_map(
                fn (array $row): array => [$row['table'], $row['parent'], $row['foreign_key'], number_format($row['rows'])],
                $report['tenant_fk_issues'],
            ));
        } else {
            $this->info('No se detectaron llaves foráneas que crucen entre tenants.');
        }

        if ($report['foreign_key_reviews'] !== []) {
            $this->newLine();
            $this->error('Hay llaves foráneas compuestas que requieren una regla explícita antes de copiar:');
            $this->table(['Tabla hija', 'Tabla padre', 'Restricción', 'Columnas'], array_map(
                fn (array $row): array => [$row['table'], $row['parent'], $row['constraint'], $row['columns']],
                $report['foreign_key_reviews'],
            ));
        }

        $this->newLine();
        $this->info('Orden propuesto de copia (solo informativo)');
        foreach ($report['copy_plan'] as $phase => $tables) {
            $this->line($phase.': '.($tables === []
                ? 'sin tablas detectadas'
                : implode(', ', array_map(fn (array $table): string => $table['table'].' ('.number_format($table['rows']).')', $tables))));
        }

        if ($report['copy_blockers'] !== []) {
            $this->newLine();
            $this->error('La copia de datos todavía no está autorizada técnicamente:');
            foreach ($report['copy_blockers'] as $blocker) {
                $this->line('• '.$blocker);
            }
        } else {
            $this->info('El origen no tiene bloqueos de clasificación conocidos; el migrador verifica destino y respaldo durante la copia.');
        }

        $this->comment('Solo se consultaron metadatos y conteos; no se leen valores ni se modifican registros. Este orden no ejecuta la copia.');

        return $report['copy_ready'] ? self::SUCCESS : self::FAILURE;
    }
}
