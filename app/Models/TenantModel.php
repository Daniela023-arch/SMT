<?php

namespace App\Models;

use App\Services\TenantConnectionContext;
use Illuminate\Database\Eloquent\Model;

/** Operational model: shared connection by default, isolated when explicitly scoped. */
abstract class TenantModel extends Model
{
    public function getConnectionName(): ?string
    {
        $explicitConnection = parent::getConnectionName();
        if ($explicitConnection !== null) {
            return $explicitConnection;
        }

        if (app(TenantConnectionContext::class)->active()) {
            return 'tenant';
        }

        return null;
    }
}
