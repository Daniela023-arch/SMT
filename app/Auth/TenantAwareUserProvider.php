<?php

namespace App\Auth;

use App\Models\Tenant;
use App\Models\TenantUser;
use App\Models\TenantUserDirectory;
use App\Models\User;
use App\Services\TenantDatabaseService;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;

/** Resolves platform accounts centrally and tenant accounts through the directory. */
class TenantAwareUserProvider extends EloquentUserProvider
{
    public function __construct(
        \Illuminate\Contracts\Hashing\Hasher $hasher,
        string $model,
        private readonly TenantDatabaseService $databases,
    ) {
        parent::__construct($hasher, $model);
    }

    public function retrieveById($identifier)
    {
        if (! is_numeric($identifier) || (int) $identifier < 1) {
            return null;
        }

        $id = (int) $identifier;
        $central = $this->centralConnection();
        $platformUser = User::on($central)->whereNull('tenant_id')->find($id);
        if ($platformUser !== null) {
            return $platformUser;
        }

        $directory = TenantUserDirectory::on($central)->where('tenant_user_id', $id)->first();
        if ($directory !== null) {
            $tenantUser = $this->retrieveTenantUser($directory);
            if ($tenantUser !== null) {
                return $tenantUser;
            }

            $legacyUser = User::on($central)->whereKey($id)->where('tenant_id', $directory->tenant_id)->first();
            $tenant = Tenant::on($central)->find($directory->tenant_id);

            return $tenant?->provisioning_status === 'legacy_shared' ? $legacyUser : null;
        }

        // Compatibility window: accounts of tenants not yet migrated remain
        // authenticated from the shared database.
        $legacyUser = User::on($central)->whereKey($id)->whereNotNull('tenant_id')->first();
        if ($legacyUser === null) {
            return null;
        }

        $tenant = Tenant::on($central)->find($legacyUser->tenant_id);

        return $tenant?->provisioning_status === 'legacy_shared' ? $legacyUser : null;
    }

    public function retrieveByCredentials(#[\SensitiveParameter] array $credentials)
    {
        $email = mb_strtolower(trim((string) ($credentials['email'] ?? $credentials['username'] ?? '')));
        if ($email === '') {
            return null;
        }

        $central = $this->centralConnection();
        $platformUser = User::on($central)->whereNull('tenant_id')->whereRaw('lower(email) = ?', [$email])->first();
        if ($platformUser !== null) {
            return $platformUser;
        }

        $directory = TenantUserDirectory::on($central)->where('email', $email)->first();
        if ($directory !== null) {
            $tenantUser = $this->retrieveTenantUser($directory);
            if ($tenantUser !== null) {
                return $tenantUser;
            }

            $legacyUser = User::on($central)->whereKey($directory->tenant_user_id)
                ->where('tenant_id', $directory->tenant_id)
                ->whereRaw('lower(email) = ?', [$email])
                ->first();
            $tenant = Tenant::on($central)->find($directory->tenant_id);

            return $tenant?->provisioning_status === 'legacy_shared' ? $legacyUser : null;
        }

        $legacyUser = User::on($central)->whereRaw('lower(email) = ?', [$email])->whereNotNull('tenant_id')->first();
        if ($legacyUser === null) {
            return null;
        }

        $tenant = Tenant::on($central)->find($legacyUser->tenant_id);

        return $tenant?->provisioning_status === 'legacy_shared' ? $legacyUser : null;
    }

    public function retrieveByToken($identifier, #[\SensitiveParameter] $token)
    {
        $user = $this->retrieveById($identifier);
        if (! $user) {
            return null;
        }

        $rememberToken = $user->getRememberToken();

        return $rememberToken && hash_equals($rememberToken, $token) ? $user : null;
    }

    public function updateRememberToken(Authenticatable $user, #[\SensitiveParameter] $token)
    {
        if (! $user instanceof TenantUser) {
            parent::updateRememberToken($user, $token);

            return;
        }

        $user->tenant_id === null ? null : $this->withTenant($user, function () use ($user, $token): void {
            $user->setRememberToken($token);
            $user->save();
        });
    }

    public function rehashPasswordIfRequired(Authenticatable $user, #[\SensitiveParameter] array $credentials, bool $force = false)
    {
        if (! $user instanceof TenantUser) {
            parent::rehashPasswordIfRequired($user, $credentials, $force);

            return;
        }

        $this->withTenant($user, fn () => parent::rehashPasswordIfRequired($user, $credentials, $force));
    }

    private function retrieveTenantUser(TenantUserDirectory $directory): ?TenantUser
    {
        if (! $directory->activo) {
            return null;
        }

        $tenant = Tenant::on($this->centralConnection())->find($directory->tenant_id);
        if ($tenant === null || $tenant->provisioning_status !== 'ready') {
            return null;
        }

        return $this->databases->withTenantConnection($tenant, fn () => TenantUser::query()
            ->whereKey($directory->tenant_user_id)
            ->where('tenant_id', $directory->tenant_id)
            ->whereRaw('lower(email) = ?', [mb_strtolower($directory->email)])
            ->where('activo', true)
            ->first());
    }

    private function withTenant(TenantUser $user, callable $callback): mixed
    {
        $tenant = Tenant::on($this->centralConnection())->find($user->tenant_id);
        if ($tenant === null || $tenant->provisioning_status !== 'ready') {
            return null;
        }

        return $this->databases->withTenantConnection($tenant, $callback);
    }

    private function centralConnection(): string
    {
        return app()->environment('testing')
            ? (string) config('database.testing_central_connection', config('database.default'))
            : 'central';
    }
}
