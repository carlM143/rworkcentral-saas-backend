<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Alias `tenant.active`. Use after `tenant`. A company whose subscription is
 * awaiting payment, suspended or past paid_until answers 402.
 */
class EnsureTenantActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = tenant();

        // Fail closed: `tenant` must run first.
        if (! $tenant instanceof Tenant) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthenticated.',
            ], 401);
        }

        $state = $tenant->accessState();

        if ($state !== 'open') {
            return self::paymentRequired($state);
        }

        return $next($request);
    }

    /** The 402 body for a pending or ended subscription. */
    public static function paymentRequired(string $state): JsonResponse
    {
        if ($state === 'pending') {
            return response()->json([
                'success' => false,
                'subscription' => 'pending',
                'message' => 'Your subscription is awaiting payment.',
                'payment_instructions' => (string) config('billing.payment_instructions'),
            ], 402);
        }

        return response()->json([
            'success' => false,
            'subscription' => 'ended',
            'message' => 'Your subscription has ended. Please contact us to renew.',
            'payment_instructions' => (string) config('billing.payment_instructions'),
        ], 402);
    }
}
