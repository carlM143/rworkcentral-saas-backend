<?php

namespace App\Http\Middleware;

use App\Models\SuperAdmin;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Use after auth:sanctum on Super Admin routes: only an active Super Admin
 * account gets through (a company admin or employee token does not).
 */
class EnsureSuperAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof SuperAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        if (! $user->is_active) {
            // Disabled while signed in: end this session too.
            $user->currentAccessToken()?->delete();

            return response()->json([
                'success' => false,
                'message' => 'This Super Admin account is disabled.',
            ], 403);
        }

        return $next($request);
    }
}
