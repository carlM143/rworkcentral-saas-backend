<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias([
            'privilege' => \App\Http\Middleware\EnsurePrivilege::class,
            // Super Admin portal: use after auth:sanctum
            'super-admin' => \App\Http\Middleware\EnsureSuperAdmin::class,
            // HRIS: X-Tenant header -> tenant database (tenant, tenant:optional)
            'tenant' => \App\Http\Middleware\IdentifyTenantFromHeader::class,
            // HRIS: 402 when the company's subscription is pending or ended
            'tenant.active' => \App\Http\Middleware\EnsureTenantActive::class,
            // HRIS: 403 when the plan does not include the route's module (use after auth:sanctum)
            'plan.module' => \App\Http\Middleware\EnsurePlanModule::class,
        ]);

        // The tenant must be known before auth:sanctum looks up the token,
        // because HRIS tokens live in the tenant database. Final order:
        // IdentifyTenantFromHeader, EnsureTenantActive, then authentication.
        $middleware->prependToPriorityList(
            before: \Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests::class,
            prepend: \App\Http\Middleware\EnsureTenantActive::class,
        );
        $middleware->prependToPriorityList(
            before: \App\Http\Middleware\EnsureTenantActive::class,
            prepend: \App\Http\Middleware\IdentifyTenantFromHeader::class,
        );

        // Response time and query count on every API call (finds slow pages).
        // Maintenance mode and password expiry (Settings › System Settings)
        // read the tenant database, so they run in the tenant route group
        // (routes/api.php), not here.
        $middleware->api(append: [
            \App\Http\Middleware\LogSlowRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
