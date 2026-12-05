<?php

namespace App\Services;

use App\Models\TenantUser;
use App\Models\User;
use RuntimeException;

/** Request/job-scoped marker consumed by tenant-owned Eloquent models. */
class TenantConnectionContext
{
    private ?int $tenantId = null;

    public function active(): bool
    {
        return $this->tenantId !== null;
    }

    public function tenantId(): ?int
    {
        return $this->tenantId;
    }

    /** Selects the user table in the same database as the current operation. */
    public function userModelClass(): string
    {
        return $this->active() ? TenantUser::class : User::class;
    }

    /** @template TResult @param callable(): TResult $callback @return TResult */
    public function runFor(int $tenantId, callable $callback): mixed
    {
        if ($tenantId < 1) {
            throw new RuntimeException('El contexto requiere un tenant válido.');
        }

        if ($this->tenantId !== null && $this->tenantId !== $tenantId) {
            throw new RuntimeException('No se permite cambiar de tenant dentro de la misma operación.');
        }

        $previous = $this->tenantId;
        $this->tenantId = $tenantId;

        try {
            return $callback();
        } finally {
            $this->tenantId = $previous;
        }
    }

    public function clear(): void
    {
        $this->tenantId = null;
    }
}
