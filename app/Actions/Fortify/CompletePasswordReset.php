<?php

namespace App\Actions\Fortify;

use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\TenantDatabaseService;
use Illuminate\Contracts\Auth\StatefulGuard;
use Laravel\Fortify\Actions\CompletePasswordReset as FortifyCompletePasswordReset;

class CompletePasswordReset extends FortifyCompletePasswordReset
{
    public function __construct(private readonly TenantDatabaseService $databases) {}

    public function __invoke(StatefulGuard $guard, $user)
    {
        if (! $user instanceof TenantUser) {
            parent::__invoke($guard, $user);

            return;
        }

        $tenant = Tenant::on('central')->findOrFail($user->tenant_id);
        $this->databases->withTenantConnection($tenant, fn () => parent::__invoke($guard, $user));
    }
}
