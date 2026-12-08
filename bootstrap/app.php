<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\CheckRole;
use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureAuthenticatedTenantDatabase;
use App\Http\Middleware\EnsureEstablishmentAccess;
use App\Http\Middleware\EnsureModuleEnabled;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsurePlanLimit;
use App\Http\Middleware\EnsureSubscriptionActive;
use App\Http\Middleware\EnsureTenant;
use App\Http\Middleware\EnsureTenantActive;
use App\Http\Middleware\EnsureTenantOnboardingComplete;
use App\Http\Middleware\EnsureTenantResource;
use App\Http\Middleware\EnsureWarehouseAccess;
use App\Http\Middleware\ResetTenantConnectionState;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(ResetTenantConnectionState::class);
        $middleware->alias([
            'active' => EnsureActiveUser::class,
            'tenant.context' => EnsureAuthenticatedTenantDatabase::class,
            'password.changed' => EnsurePasswordChanged::class,
            'tenant' => EnsureTenant::class,
            'tenant.active' => EnsureTenantActive::class,
            'tenant.onboarding' => EnsureTenantOnboardingComplete::class,
            'subscription.active' => EnsureSubscriptionActive::class,
            'module' => EnsureModuleEnabled::class,
            'tenant.resource' => EnsureTenantResource::class,
            'plan.limit' => EnsurePlanLimit::class,
            'establishment' => EnsureEstablishmentAccess::class,
            'warehouse' => EnsureWarehouseAccess::class,
            'role' => CheckRole::class,
            'permission' => CheckPermission::class,
            'manager.module' => \App\Http\Middleware\EnsureManagerModule::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
