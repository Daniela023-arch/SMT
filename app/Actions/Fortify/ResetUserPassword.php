<?php

namespace App\Actions\Fortify;

use App\Concerns\PasswordValidationRules;
use App\Models\User;
use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\TenantDatabaseService;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\ResetsUserPasswords;

class ResetUserPassword implements ResetsUserPasswords
{
    use PasswordValidationRules;

    public function __construct(private readonly TenantDatabaseService $databases) {}

    /**
     * Validate and reset the user's forgotten password.
     *
     * @param  array<string, string>  $input
     */
    public function reset(User $user, array $input): void
    {
        Validator::make($input, [
            'password' => $this->passwordRules(),
        ])->validate();

        $reset = fn () => $user->forceFill(['password' => $input['password']])->save();
        if ($user instanceof TenantUser) {
            $tenant = Tenant::on('central')->findOrFail($user->tenant_id);
            $this->databases->withTenantConnection($tenant, $reset);

            return;
        }

        $reset();
    }
}
