<?php

namespace App\Http\Middleware;

use App\Models\Tenant as TenantModel;
use App\Services\TenantDatabaseService;
use App\Services\TenantConnectionContext;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureTenant
{
    public function __construct(private readonly TenantDatabaseService $databases) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || $user->tenant_id === null) {
            abort(Response::HTTP_FORBIDDEN, 'No tienes un tenant asignado.');
        }

        $tenant = $request->route('tenant');
        $tenantId = is_object($tenant) ? $tenant->getKey() : $tenant;

        if (is_string($tenantId) && ! ctype_digit($tenantId)) {
            $tenantId = TenantModel::query()->where('slug', $tenantId)->value('id');
        }

        if ($tenantId !== null && (string) $tenantId !== (string) $user->tenant_id) {
            abort(Response::HTTP_FORBIDDEN, 'No tienes acceso a este tenant.');
        }

        $tenant = TenantModel::query()->find($user->tenant_id);
        if ($tenant === null) {
            abort(Response::HTTP_FORBIDDEN, 'El tenant de tu cuenta ya no está disponible.');
        }

        $request->attributes->set('tenant_id', (int) $user->tenant_id);

        if (app(TenantConnectionContext::class)->active()) {
            abort_unless(app(TenantConnectionContext::class)->tenantId() === (int) $user->tenant_id, Response::HTTP_FORBIDDEN, 'No tienes acceso a este tenant.');

            return $next($request);
        }

        // Keep legacy tenants on the shared database until an approved data
        // migration moves them. New, provisioned tenants run the full request
        // inside their own database context.
        if ($tenant->provisioning_status === 'legacy_shared') {
            return $next($request);
        }

        if ($tenant->provisioning_status !== 'ready') {
            abort(Response::HTTP_SERVICE_UNAVAILABLE, 'La base de datos de este negocio aún no está lista.');
        }

        return $this->databases->withTenantConnection(
            $tenant,
            fn () => $next($request),
        );
    }
}
