<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantUserDirectory;
use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Copies only the new tenant's initial accounts/roles into its isolated DB. */
class TenantIdentityProvisioningService
{
    public function __construct(private readonly TenantDatabaseService $databases) {}

    /**
     * @return bool True when a tenant-local administrator and directory entries
     *              exist; false when account setup has not been completed yet.
     */
    public function provision(Tenant $tenant): bool
    {
        $tenantId = (int) $tenant->getKey();
        $testCentral = (string) config('database.testing_central_connection', config('database.default'));
        $central = app()->environment('testing') ? DB::connection($testCentral) : DB::connection('central');
        $usersQuery = app()->environment('testing') ? User::on($testCentral) : User::on('central');
        $users = $usersQuery->where('tenant_id', $tenantId)->orderBy('id')->get();
        $roles = $central->table('roles')->where('tenant_id', $tenantId)->orderBy('id')->get();

        if ($users->isEmpty() || $roles->isEmpty()) {
            return false;
        }

        $roleIds = $roles->pluck('id')->all();
        $adminRoleIds = $roles->where('slug', 'admin')->pluck('id')->all();
        if ($adminRoleIds === [] || ! $central->table('usuario_rol')
            ->where('tenant_id', $tenantId)
            ->whereIn('usuario_id', $users->pluck('id'))
            ->whereIn('rol_id', $adminRoleIds)
            ->exists()) {
            return false;
        }

        $assignments = $central->table('usuario_rol')
            ->where('tenant_id', $tenantId)
            ->whereIn('usuario_id', $users->pluck('id'))
            ->whereIn('rol_id', $roleIds)
            ->orderBy('id')
            ->get();

        $rolePermissions = $central->table('rol_permiso')
            ->join('roles', 'roles.id', '=', 'rol_permiso.rol_id')
            ->where('roles.tenant_id', $tenantId)
            ->select('rol_permiso.rol_id', 'rol_permiso.permiso_id')
            ->orderBy('rol_permiso.rol_id')
            ->orderBy('rol_permiso.permiso_id')
            ->get();

        $directoryEntries = $users->map(fn (User $user): array => [
            'tenant_id' => $tenantId,
            'tenant_user_id' => (int) $user->getKey(),
            'email' => mb_strtolower((string) $user->email),
            'activo' => (bool) $user->activo,
        ])->all();

        foreach ($directoryEntries as $entry) {
            $emailOwner = TenantUserDirectory::query()->where('email', $entry['email'])->first();
            if ($emailOwner !== null
                && ((int) $emailOwner->tenant_id !== $tenantId
                    || (int) $emailOwner->tenant_user_id !== $entry['tenant_user_id'])) {
                throw new RuntimeException('El correo ya está vinculado a otro usuario tenant en el directorio central.');
            }
        }

        $this->databases->withTenantConnection(
            $tenant,
            function (Connection $connection) use ($tenantId, $users, $roles, $assignments, $rolePermissions): void {
                $connection->transaction(function () use ($connection, $tenantId, $users, $roles, $assignments, $rolePermissions): void {
                    foreach ($users as $user) {
                        $this->insertOrVerify($connection, 'users', (int) $user->getKey(), [
                            'name' => $user->name,
                            'email' => $user->email,
                            'email_verified_at' => $user->getRawOriginal('email_verified_at'),
                            'password' => $user->getRawOriginal('password'),
                            'remember_token' => $user->getRawOriginal('remember_token'),
                            'created_at' => $user->getRawOriginal('created_at'),
                            'updated_at' => $user->getRawOriginal('updated_at'),
                            'tenant_id' => $tenantId,
                            'activo' => $user->activo,
                            'debe_cambiar_password' => $user->debe_cambiar_password,
                            'puede_ver_punto_venta' => $user->puede_ver_punto_venta,
                            'puede_ver_almacen' => $user->puede_ver_almacen,
                        ]);
                    }

                    foreach ($roles as $role) {
                        $this->insertOrVerify($connection, 'roles', (int) $role->id, [
                            'tenant_id' => $tenantId,
                            'nombre' => $role->nombre,
                            'slug' => $role->slug,
                            'es_sistema' => $role->es_sistema,
                            'created_at' => $role->created_at,
                            'updated_at' => $role->updated_at,
                        ]);
                    }

                    foreach ($rolePermissions as $permission) {
                        if (! $connection->table('permisos')->where('id', $permission->permiso_id)->exists()) {
                            throw new RuntimeException('Falta un permiso local necesario para copiar los roles tenant.');
                        }
                        $connection->table('rol_permiso')->insertOrIgnore([
                            'rol_id' => $permission->rol_id,
                            'permiso_id' => $permission->permiso_id,
                        ]);
                    }

                    foreach ($assignments as $assignment) {
                        $existing = $connection->table('usuario_rol')->where('id', $assignment->id)->first();
                        $attributes = [
                            'usuario_id' => $assignment->usuario_id,
                            'rol_id' => $assignment->rol_id,
                            'tenant_id' => $tenantId,
                        ];
                        if ($existing !== null && collect($attributes)->contains(fn ($value, $key): bool => (string) $existing->{$key} !== (string) $value)) {
                            throw new RuntimeException('La asignación de rol local no coincide; se detuvo para evitar alterar permisos.');
                        }
                        $samePair = $connection->table('usuario_rol')
                            ->where('usuario_id', $assignment->usuario_id)
                            ->where('rol_id', $assignment->rol_id)
                            ->first();
                        if ($samePair !== null && (int) $samePair->id !== (int) $assignment->id) {
                            throw new RuntimeException('La asignación de rol ya existe con otro ID; se detuvo para preservar las relaciones.');
                        }
                        $connection->table('usuario_rol')->insertOrIgnore(['id' => $assignment->id] + $attributes);
                    }

                    if ($connection->getDriverName() === 'pgsql') {
                        foreach (['users', 'roles', 'usuario_rol'] as $table) {
                            $max = (int) ($connection->table($table)->max('id') ?? 0);
                            if ($max > 0) {
                                $connection->selectOne("select setval(pg_get_serial_sequence('{$table}', 'id'), ?, true)", [$max]);
                            }
                        }
                    }
                });
            },
            allowProvisioning: true,
        );

        $central->transaction(function () use ($directoryEntries): void {
            foreach ($directoryEntries as $entry) {
                TenantUserDirectory::query()->updateOrCreate(
                    ['tenant_id' => $entry['tenant_id'], 'tenant_user_id' => $entry['tenant_user_id']],
                    ['email' => $entry['email'], 'activo' => $entry['activo']],
                );
            }
        });

        return true;
    }

    /** Insert an identity row once; retries must not silently overwrite local differences. */
    private function insertOrVerify(Connection $connection, string $table, int $id, array $attributes): void
    {
        $existing = $connection->table($table)->where('id', $id)->first();
        if ($existing !== null) {
            foreach ($attributes as $key => $value) {
                if ((string) ($existing->{$key} ?? '') !== (string) ($value ?? '')) {
                    throw new RuntimeException("El registro local {$table} #{$id} no coincide; se detuvo el reintento.");
                }
            }

            return;
        }

        $connection->table($table)->insert(['id' => $id] + $attributes);
    }
}
