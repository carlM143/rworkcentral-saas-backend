<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias `tenant`. Reads the X-Tenant header (TEN-0001) and initializes
 * tenancy, so the rest of the request (sign-in token included) runs against
 * that company's database.
 *
 * - `tenant` (required): no header or an unknown code answers 401. It never
 *   falls back to the central database.
 * - `tenant:optional`: no header or an unknown code continues with no tenant.
 */
class IdentifyTenantFromHeader
{
    public function handle(Request $request, Closure $next, string $mode = 'required'): Response
    {
        $code = trim((string) $request->header('X-Tenant', ''));
        $tenant = $code !== '' ? Tenant::find($code) : null;

        if (! $tenant) {
            if ($mode === 'optional') {
                // No tenant: make sure nothing from an earlier tenant is used.
                if (tenancy()->initialized) {
                    tenancy()->end();
                }

                return $next($request);
            }

            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        tenancy()->initialize($tenant);

        return $next($request);
    }
}
