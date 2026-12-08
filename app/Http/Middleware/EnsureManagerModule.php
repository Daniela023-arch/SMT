<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
class EnsureManagerModule
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();
        abort_unless($user && $user->puedeAccederModuloGerente($module), 403, 'No tienes acceso a este módulo.');
        return $next($request);
    }
}
