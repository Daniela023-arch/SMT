<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Models\TenantUser;
use App\Services\TenantDatabaseService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Opens the authenticated tenant DB before role checks and Livewire execution. */
class EnsureAuthenticatedTenantDatabase
{
    public function __construct(private readonly TenantDatabaseService $databases) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user instanceof TenantUser) {
            return $next($request);
        }

        $tenant = Tenant::on('central')->find($user->tenant_id);
        if ($tenant === null || $tenant->provisioning_status !== 'ready') {
            abort(Response::HTTP_SERVICE_UNAVAILABLE, 'La base de datos de este negocio aún no está lista.');
        }

        $request->attributes->set('tenant_id', (int) $tenant->getKey());

        return $this->databases->withTenantConnection($tenant, fn () => $next($request));
    }
}
