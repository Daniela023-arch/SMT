<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Safe PostgreSQL database/role provisioning primitives for the staged
 * database-per-tenant migration. This service deliberately does not mark a
 * tenant active or run tenant migrations until a tenant migration set exists.
 */
class TenantDatabaseService
{
    public function databaseNameFor(int $tenantId, string $slug): string
    {
        if ($tenantId < 1) {
            throw new RuntimeException('El identificador del tenant debe ser positivo.');
        }

        $prefix = $this->safePrefix((string) config('database.tenant_database_prefix', 'tenant'));
        $normalized = Str::of($slug)->ascii()->lower()->replaceMatches('/[^a-z0-9]+/', '_')->trim('_')->value();
        $normalized = $normalized !== '' ? $normalized : 'negocio';
        $suffix = '_'.$tenantId;
        $available = 63 - strlen($prefix) - 1 - strlen($suffix);
        $normalized = substr($normalized, 0, max(1, $available));

        return $prefix.'_'.$normalized.$suffix;
    }

    public function roleNameFor(int $tenantId): string
    {
        if ($tenantId < 1) {
            throw new RuntimeException('El identificador del tenant debe ser positivo.');
        }

        return $this->safePrefix((string) config('database.tenant_role_prefix', 'tn_app')).'_'.$tenantId;
    }

    /**
     * Run work on an isolated tenant connection and always restore the prior
     * connection configuration. Avoid returning raw connections whose tenant
     * credentials could remain configured for a later request or queued job.
     *
     * @template TResult
     * @param callable(Connection): TResult $callback
     * @return TResult
     */
    public function withTenantConnection(Tenant $tenant, callable $callback, bool $allowProvisioning = false): mixed
    {
        $allowedStatuses = $allowProvisioning ? ['provisioning', 'database_created'] : ['ready'];
        if (! in_array($tenant->provisioning_status, $allowedStatuses, true)) {
            throw new RuntimeException($allowProvisioning
                ? 'El tenant no está en un estado que permita preparar su esquema.'
                : 'La base de datos del tenant no está aprovisionada.');
        }

        if (blank($tenant->database_name)
            || blank($tenant->database_username)
            || blank($tenant->database_password)) {
            throw new RuntimeException('La base de datos del tenant no está aprovisionada.');
        }

        $keys = [
            'database',
            'username',
            'password',
            'host',
            'port',
            'search_path',
            'sslmode',
        ];
        $previous = [];
        $previousDefaultConnection = config('database.default');
        foreach ($keys as $key) {
            $previous[$key] = config("database.connections.tenant.{$key}");
        }

        config([
            'database.connections.tenant.database' => $tenant->database_name,
            'database.connections.tenant.username' => $tenant->database_username,
            'database.connections.tenant.password' => $tenant->database_password,
            // DB::table() and DB::transaction() must follow the active tenant
            // too; central Eloquent models keep their explicit `central` alias.
            'database.default' => 'tenant',
        ]);
        DB::purge('tenant');

        try {
            return app(TenantConnectionContext::class)->runFor(
                (int) $tenant->getKey(),
                fn () => $callback(DB::connection('tenant')),
            );
        } finally {
            DB::purge('tenant');
            $restore = [];
            foreach ($previous as $key => $value) {
                $restore["database.connections.tenant.{$key}"] = $value;
            }
            $restore['database.default'] = $previousDefaultConnection;
            config($restore);
        }
    }

    /**
     * Create an isolated database and login role. A retry reuses the stored
     * identifiers and password; partial resources are retained for retry and
     * are never dropped automatically.
     */
    public function provisionDatabase(Tenant $tenant): void
    {
        if ($tenant->exists === false || $tenant->getKey() === null) {
            throw new RuntimeException('Guarda primero el tenant en la base central.');
        }

        if (blank(config('database.connections.tenant_provisioner.username'))
            || blank(config('database.connections.tenant_provisioner.password'))) {
            throw new RuntimeException('Falta configurar la credencial independiente de aprovisionamiento de PostgreSQL.');
        }

        $runtimeUsername = (string) config('database.connections.central.username');
        $provisionerUsername = (string) config('database.connections.tenant_provisioner.username');
        if ($runtimeUsername !== '' && hash_equals($runtimeUsername, $provisionerUsername)) {
            throw new RuntimeException('La cuenta de aprovisionamiento debe ser distinta de la cuenta central de ejecución.');
        }

        $provisioner = DB::connection('tenant_provisioner');
        try {
            $privileges = $provisioner->selectOne(
                'select rolsuper, rolcreatedb, rolcreaterole from pg_roles where rolname = current_user',
            );
        } catch (\Throwable $exception) {
            DB::purge('tenant_provisioner');
            throw new RuntimeException('No se pudieron verificar los privilegios de aprovisionamiento PostgreSQL.', previous: $exception);
        }
        if ($privileges === null || $privileges->rolsuper || ! $privileges->rolcreatedb || ! $privileges->rolcreaterole) {
            DB::purge('tenant_provisioner');
            throw new RuntimeException('El aprovisionador debe tener CREATEDB y CREATEROLE, y no debe ser superusuario.');
        }

        $tenant->database_name ??= $this->databaseNameFor((int) $tenant->getKey(), (string) $tenant->slug);
        $tenant->database_username ??= $this->roleNameFor((int) $tenant->getKey());
        $tenant->database_password ??= Str::random(64);
        $tenant->provisioning_status = 'provisioning';
        $tenant->provisioning_error = null;
        $tenant->save();

        $database = $this->identifier((string) $tenant->database_name);
        $role = $this->identifier((string) $tenant->database_username);

        try {
            $roleExists = $provisioner->selectOne('select 1 from pg_roles where rolname = ?', [$tenant->database_username]) !== null;
            $quotedPassword = $provisioner->getPdo()->quote((string) $tenant->database_password);
            if (! $roleExists) {
                $provisioner->unprepared("CREATE ROLE {$role} LOGIN NOSUPERUSER NOCREATEDB NOCREATEROLE NOINHERIT PASSWORD {$quotedPassword}");
            } else {
                // A retry may find a role created by an earlier attempt. Do
                // not try to reset its password with CREATEROLE privileges:
                // PostgreSQL correctly limits that operation to role owners.
                // Verify least privilege instead, then the tenant connection
                // below proves that the encrypted credential still matches.
                $existingRole = $provisioner->selectOne(
                    'select rolcanlogin, rolsuper, rolcreatedb, rolcreaterole, rolinherit from pg_roles where rolname = ?',
                    [$tenant->database_username],
                );
                if ($existingRole === null || ! $existingRole->rolcanlogin || $existingRole->rolsuper
                    || $existingRole->rolcreatedb || $existingRole->rolcreaterole || $existingRole->rolinherit) {
                    throw new RuntimeException('El rol PostgreSQL que ya existe no cumple los permisos mínimos requeridos.');
                }
            }

            // PostgreSQL requires the creating role to be able to SET ROLE to
            // the requested database owner. CREATEROLE gives the provisioner
            // ADMIN OPTION over roles it created; grant a temporary SET path
            // and remove it immediately after database ownership is assigned.
            $provisioner->unprepared("GRANT {$role} TO CURRENT_USER WITH SET TRUE, INHERIT FALSE");
            try {
                $databaseExists = $provisioner->selectOne('select 1 from pg_database where datname = ?', [$tenant->database_name]) !== null;
                if (! $databaseExists) {
                    $provisioner->unprepared("CREATE DATABASE {$database} OWNER {$role}");
                } else {
                    $provisioner->unprepared("ALTER DATABASE {$database} OWNER TO {$role}");
                }
            } finally {
                $provisioner->unprepared("REVOKE {$role} FROM CURRENT_USER");
            }

            $this->withTenantConnection($tenant, function (Connection $tenantConnection) use ($database, $role): void {
                $tenantConnection->unprepared('REVOKE CONNECT, TEMPORARY ON DATABASE '.$database.' FROM PUBLIC');
                $tenantConnection->unprepared('REVOKE ALL ON SCHEMA public FROM PUBLIC');
                $tenantConnection->unprepared("GRANT USAGE, CREATE ON SCHEMA public TO {$role}");
                $tenantConnection->unprepared("ALTER SCHEMA public OWNER TO {$role}");
                $tenantConnection->selectOne('select 1');
            }, allowProvisioning: true);

            // No status transition to ready here: tenant schema migrations,
            // seeders and the tenant administrator still must be completed.
            $tenant->provisioning_status = 'database_created';
            $tenant->save();
        } catch (\Throwable $exception) {
            $tenant->provisioning_status = 'failed';
            $tenant->provisioning_error = 'Falló el aprovisionamiento de la base de datos. Consulta el registro técnico protegido.';
            $tenant->save();

            Log::error('Falló el aprovisionamiento PostgreSQL de un tenant.', [
                'tenant_id' => $tenant->getKey(),
                'exception_class' => $exception::class,
            ]);
            throw new RuntimeException('No se pudo aprovisionar la base de datos del tenant. Los recursos parciales se conservaron para permitir un reintento seguro.', previous: $exception);
        } finally {
            DB::purge('tenant_provisioner');
        }
    }

    private function safePrefix(string $prefix): string
    {
        $prefix = strtolower((string) preg_replace('/[^a-zA-Z0-9_]+/', '_', $prefix));
        $prefix = trim($prefix, '_');

        if ($prefix === '' || ! preg_match('/^[a-z][a-z0-9_]*$/', $prefix)) {
            throw new RuntimeException('El prefijo de base de datos no es válido.');
        }

        return substr($prefix, 0, 24);
    }

    private function identifier(string $identifier): string
    {
        if (strlen($identifier) > 63 || ! preg_match('/^[a-z][a-z0-9_]*$/', $identifier)) {
            throw new RuntimeException('Se rechazó un identificador PostgreSQL inválido.');
        }

        return '"'.$identifier.'"';
    }
}
