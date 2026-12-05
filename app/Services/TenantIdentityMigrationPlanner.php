<?php

namespace App\Services;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

/** Read-only ownership checks for users, roles, and their legacy pivot rows. */
class TenantIdentityMigrationPlanner
{
    /** @return array<string, int> Aggregate counts only; never returns identity values. */
    public function inspect(Connection $connection, int $tenantId): array
    {
        $users = $connection->table('users');
        $roles = $connection->table('roles');
        $assignments = $connection->table('usuario_rol');

        $tenantAssignments = (clone $assignments)->where('usuario_rol.tenant_id', $tenantId);

        return [
            'tenant_users' => (int) (clone $users)->where('tenant_id', $tenantId)->count(),
            'global_users' => (int) (clone $users)->whereNull('tenant_id')->count(),
            'tenant_roles' => (int) (clone $roles)->where('tenant_id', $tenantId)->count(),
            'global_roles' => (int) (clone $roles)->whereNull('tenant_id')->count(),
            'tenant_role_assignments' => (int) (clone $tenantAssignments)->count(),
            'global_role_assignments' => (int) (clone $assignments)->whereNull('usuario_rol.tenant_id')->count(),
            'assignments_to_other_tenant_users' => (int) (clone $tenantAssignments)
                ->join('users', 'users.id', '=', 'usuario_rol.usuario_id')
                ->where(fn ($query) => $query->whereNull('users.tenant_id')->orWhere('users.tenant_id', '<>', $tenantId))
                ->count(),
            'tenant_users_with_global_assignments' => (int) $connection->table('usuario_rol')
                ->join('users', 'users.id', '=', 'usuario_rol.usuario_id')
                ->where('users.tenant_id', $tenantId)
                ->whereNull('usuario_rol.tenant_id')
                ->count(),
            'assignments_to_other_tenant_roles' => (int) (clone $tenantAssignments)
                ->join('roles', 'roles.id', '=', 'usuario_rol.rol_id')
                ->where(fn ($query) => $query->whereNull('roles.tenant_id')->orWhere('roles.tenant_id', '<>', $tenantId))
                ->count(),
            'tenant_roles_with_global_assignments' => (int) $connection->table('usuario_rol')
                ->join('roles', 'roles.id', '=', 'usuario_rol.rol_id')
                ->where('roles.tenant_id', $tenantId)
                ->whereNull('usuario_rol.tenant_id')
                ->count(),
            'duplicate_tenant_emails' => (int) $connection->query()
                ->fromSub(
                    $connection->table('users')
                        ->select('email')
                        ->where('tenant_id', $tenantId)
                        ->whereNotNull('email')
                        ->groupBy('email')
                        ->havingRaw('COUNT(*) > 1'),
                    'duplicate_emails',
                )
                ->count(),
            'emails_shared_with_platform_users' => (int) $connection->table('users as tenant_users')
                ->join('users as platform_users', function ($join): void {
                    $join->on(DB::raw('lower(platform_users.email)'), '=', DB::raw('lower(tenant_users.email)'));
                })
                ->where('tenant_users.tenant_id', $tenantId)
                ->whereNull('platform_users.tenant_id')
                ->whereNotNull('tenant_users.email')
                ->whereNotNull('platform_users.email')
                ->distinct('tenant_users.id')
                ->count('tenant_users.id'),
            'emails_shared_between_tenants' => (int) $connection->query()
                ->fromSub(
                    $connection->table('users')
                        ->select('email')
                        ->whereNotNull('tenant_id')
                        ->whereNotNull('email')
                        ->groupBy('email')
                        ->havingRaw('COUNT(DISTINCT tenant_id) > 1'),
                    'shared_emails',
                )
                ->count(),
        ];
    }
}
