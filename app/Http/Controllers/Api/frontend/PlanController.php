<?php

namespace App\Http\Controllers\Api\frontend;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;

/**
 * Public website: plans shown on the pricing page (no sign-in).
 * GET /api/plans
 */
class PlanController extends Controller
{
    public function index(): JsonResponse
    {
        $plans = Plan::active()->ordered()->get()
            ->makeHidden(['sort_order', 'created_at', 'updated_at']);

        return response()->json([
            'success' => true,
            'message' => 'Plans retrieved.',
            'data' => $plans,
        ]);
    }
}
