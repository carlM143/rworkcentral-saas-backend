<?php

namespace App\Http\Middleware;

use App\Support\PlanAccess;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 403 when the tenant's plan does not include the module that owns this
 * API path. Use as plan.module:admin or plan.module:employee, after auth.
 */
class EnsurePlanModule
{
    public function handle(Request $request, Closure $next, string $area): Response
    {
        // Classify by the matched route template: the router matches the decoded
        // path, so $request->path() may be percent-encoded and dodge the map.
        $uri = $request->route()?->uri() ?? $request->decodedPath();
        $path = preg_replace('#^api/'.preg_quote($area, '#').'/?#', '', $uri);

        if (! PlanAccess::allowsPath($area, (string) $path)) {
            return response()->json(['message' => 'This module is not included in your plan.'], 403);
        }

        return $next($request);
    }
}
