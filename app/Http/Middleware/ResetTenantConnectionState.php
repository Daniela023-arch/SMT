<?php

namespace App\Http\Middleware;

use App\Services\TenantConnectionLifecycle;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Prevent dynamic tenant connection state from leaking across HTTP requests. */
class ResetTenantConnectionState
{
    public function handle(Request $request, Closure $next): Response
    {
        $lifecycle = app(TenantConnectionLifecycle::class);
        $lifecycle->reset();

        try {
            return $next($request);
        } finally {
            $lifecycle->reset();
        }
    }
}
