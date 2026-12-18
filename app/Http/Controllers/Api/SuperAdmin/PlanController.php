<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Requests\SuperAdmin\PlanRequest;
use App\Models\Plan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Super Admin: subscription plans (list, add, view, edit, delete).
 * GET|POST /api/super-admin/plans, GET|PUT|PATCH|DELETE /api/super-admin/plans/{id}
 */
class PlanController extends Controller
{
    /**
     * Every plan (shown and hidden), in display order.
     * ?active= 1 (shown) | 0 (hidden)
     * meta.modules: the modules a plan can open.
     */
    public function index(Request $request): JsonResponse
    {
        $request->validate(['active' => ['nullable', 'boolean']]);

        $plans = Plan::query()
            ->when($request->filled('active'), fn ($q) => $q->where('is_active', $request->boolean('active')))
            ->ordered()
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Plans retrieved.',
            'data' => $plans,
            'meta' => ['modules' => Plan::MODULES],
        ]);
    }

    public function store(PlanRequest $request): JsonResponse
    {
        $plan = $this->save(new Plan, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Plan added.',
            'data' => $plan,
        ], 201);
    }

    public function show(Plan $plan): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Plan retrieved.',
            'data' => $plan,
        ]);
    }

    /** PUT: send every field. PATCH: only the fields to change, e.g. { "is_active": false }. */
    public function update(PlanRequest $request, Plan $plan): JsonResponse
    {
        $plan = $this->save($plan, $request->validated());

        return response()->json([
            'success' => true,
            'message' => 'Plan saved.',
            'data' => $plan,
        ]);
    }

    /** Soft delete: the plan disappears from lists but old records keep its name. */
    public function destroy(Plan $plan): JsonResponse
    {
        $plan->delete();

        return response()->json([
            'success' => true,
            'message' => 'Plan deleted.',
        ]);
    }

    private function save(Plan $plan, array $data): Plan
    {
        // No promo % → no promo at all.
        if (array_key_exists('discount_percent', $data) && ! $data['discount_percent']) {
            $data['discount_percent'] = null;
            $data['discount_label'] = null;
            $data['discount_ends_at'] = null;
        }

        // Keep modules in the standard order.
        if (isset($data['modules'])) {
            $data['modules'] = array_values(array_intersect(Plan::MODULES, $data['modules']));
        }

        // A new plan goes to the end of the list.
        if (! $plan->exists && ! isset($data['sort_order'])) {
            $data['sort_order'] = (int) Plan::max('sort_order') + 1;
        }

        return DB::transaction(function () use ($plan, $data) {
            // Only one plan can be "Most popular".
            if (! empty($data['is_popular'])) {
                Plan::where('is_popular', true)
                    ->when($plan->exists, fn ($q) => $q->whereKeyNot($plan->getKey()))
                    ->update(['is_popular' => false]);
            }

            $plan->fill($data)->save();

            return $plan->fresh();
        });
    }
}
