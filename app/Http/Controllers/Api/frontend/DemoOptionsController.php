<?php

namespace App\Http\Controllers\Api\frontend;

use App\Http\Controllers\Controller;
use App\Models\DemoServiceArea;
use Illuminate\Http\JsonResponse;

/**
 * Website › Request a demo: choices that Super Admin can change.
 * GET /api/demo-options
 */
class DemoOptionsController extends Controller
{
    public function index(): JsonResponse
    {
        $areas = DemoServiceArea::query()->where('active', true)->ordered()
            ->get(['code', 'name'])
            ->map(fn ($a) => ['value' => $a->code, 'label' => $a->name])
            ->values();

        return response()->json([
            'success' => true,
            'message' => 'Demo options.',
            'data' => ['areas' => $areas],
        ]);
    }
}
