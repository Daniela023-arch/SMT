<?php

namespace App\Services;

use App\Models\Tenant;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/** Retryable first phase of provisioning; readiness still requires user/admin setup. */
class TenantDatabaseProvisioningService
{
    public function __construct(
        private readonly TenantDatabaseService $databases,
        private readonly TenantMigrationService $migrations,
        private readonly TenantIdentityProvisioningService $identities,
    ) {}

    public function prepareSchema(Tenant $tenant): Tenant
    {
        if (! $tenant->exists || $tenant->getKey() === null) {
            throw new RuntimeException('Guarda primero el tenant en la base central.');
        }

        // Ensure the central metadata writes remain on the platform connection.
        $tenant->setConnection('central');

        try {
            $this->databases->provisionDatabase($tenant);
            $this->migrations->migrateInitial($tenant);
            $identitiesReady = $this->identities->provision($tenant);

            $tenant->provisioning_status = $identitiesReady ? 'ready' : 'database_created';
            $tenant->provisioning_error = $identitiesReady
                ? null
                : 'La base y el esquema están listos; falta crear y asignar el administrador tenant.';
            $tenant->provisioned_at = $identitiesReady ? now() : null;
            $tenant->save();
        } catch (\Throwable $exception) {
            $tenant->provisioning_status = 'failed';
            $tenant->provisioning_error = 'No se completó la preparación del esquema tenant. Se puede reintentar.';
            $tenant->save();

            Log::error('Falló la preparación de esquema tenant.', [
                'tenant_id' => $tenant->getKey(),
                'exception_class' => $exception::class,
            ]);

            throw new RuntimeException('No se pudo preparar la base de datos del tenant. Los datos centrales se conservaron y el proceso puede reintentarse.', previous: $exception);
        }

        return $tenant;
    }
}
