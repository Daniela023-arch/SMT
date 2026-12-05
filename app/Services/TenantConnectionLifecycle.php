<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Clears dynamic tenant credentials and disconnects tenant database handles. */
class TenantConnectionLifecycle
{
    public function reset(): void
    {
        app(TenantConnectionContext::class)->clear();
        DB::purge('tenant');
        DB::purge('tenant_provisioner');

        config([
            'database.connections.tenant.database' => '',
            'database.connections.tenant.username' => '',
            'database.connections.tenant.password' => '',
        ]);

        DB::purge('tenant');
    }
}
