<?php

namespace Database\Seeders;

use App\Models\ConfiguracionInventario;
use App\Models\ConfiguracionTenant;
use App\Models\Permiso;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Seeder;
use RuntimeException;

class TenantDatabaseSeeder extends Seeder
{
    public function run(?int $tenantId = null, bool $seedBusinessDefaults = true): void
    {
        if ($tenantId === null || $tenantId < 1) {
            throw new RuntimeException('Se requiere el ID central del tenant para sembrar sus valores iniciales.');
        }

        // Permissions are platform-owned reference data. Copy their stable IDs
        // so the tenant-local role_permission foreign keys remain consistent.
        $permissions = Permiso::on('central')->orderBy('id')->get(['id', 'clave', 'descripcion', 'created_at', 'updated_at']);
        if ($permissions->isEmpty()) {
            throw new RuntimeException('El catálogo central de permisos está vacío; no se puede preparar el tenant.');
        }

        $tenantConnection = DB::connection('tenant');
        foreach ($permissions as $permission) {
            $localId = $tenantConnection->table('permisos')->where('clave', $permission->clave)->value('id');
            if ($localId !== null && (int) $localId !== (int) $permission->id) {
                throw new RuntimeException('El catálogo local de permisos tiene IDs incompatibles; se cancela el seed para proteger sus relaciones.');
            }

            $tenantConnection->table('permisos')->updateOrInsert(
                ['id' => $permission->id],
                [
                    'clave' => $permission->clave,
                    'descripcion' => $permission->descripcion,
                    'created_at' => $permission->created_at,
                    'updated_at' => $permission->updated_at,
                ],
            );
        }

        $maxPermissionId = (int) ($tenantConnection->table('permisos')->max('id') ?? 0);
        if ($maxPermissionId > 0) {
            $tenantConnection->selectOne("select setval(pg_get_serial_sequence('permisos', 'id'), ?, true)", [$maxPermissionId]);
        }

        if ($seedBusinessDefaults) {
            ConfiguracionInventario::on('tenant')->firstOrCreate(
                ['tenant_id' => $tenantId],
                [
                    'permitir_stock_negativo' => false,
                    'controlar_lotes' => false,
                    'controlar_caducidad' => false,
                    'controlar_series' => false,
                ],
            );

            ConfiguracionTenant::on('tenant')->firstOrCreate(
                ['tenant_id' => $tenantId],
                ['preferencias' => ['tema' => 'sistema']],
            );
        }
    }
}
