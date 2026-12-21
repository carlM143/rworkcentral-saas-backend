<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\PlanChangeRequest;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * HRIS Billing page: the company's subscription, payments, plans, and the plan change request.
 * GET /api/admin/billing, POST /api/admin/billing/plan-request
 */
class BillingController extends Controller
{
    public function show(): JsonResponse
    {
        /** @var Tenant $tenant */
        $tenant = Tenant::findOrFail(tenant()->getTenantKey());
        $plan = $tenant->plan_id ? Plan::withTrashed()->find($tenant->plan_id) : null;

        $plans = Plan::query()->active()->ordered()->get()
            ->map(fn (Plan $p) => $this->planView($p, $tenant->plan_id))->values();

        $payments = $tenant->payments()->orderByDesc('paid_at')->orderByDesc('id')->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'amount' => (float) $p->amount,
                'months' => (int) $p->months,
                'paid_at' => $p->paid_at?->toDateString(),
                'period_start' => $p->period_start?->toDateString(),
                'period_end' => $p->period_end?->toDateString(),
                'method' => $p->method,
                'reference' => $p->reference,
            ])->values();

        return response()->json([
            'success' => true,
            'message' => 'Billing retrieved.',
            'data' => [
                'company_name' => $tenant->company_name,
                'status' => $tenant->status,
                'access' => $tenant->accessState(),
                'paid_until' => $tenant->paid_until?->toDateString(),
                'next_payment' => $plan ? [
                    'amount' => (float) $plan->effective_price,
                    'due_on' => $tenant->paid_until?->toDateString(),
                ] : null,
                'plan' => $plan ? $this->planView($plan, $tenant->plan_id) : null,
                'employees' => [
                    'used' => DB::table('employees')->where('status', 1)->count(),
                    'limit' => $plan ? (int) $plan->max_employees : 0,
                ],
                'plans' => $plans,
                'payments' => $payments,
                'pending_request' => $this->pendingView($tenant->planRequests()->where('status', PlanChangeRequest::STATUS_PENDING)->latest('updated_at')->latest('id')->first()),
                'payment_instructions' => (string) config('billing.payment_instructions'),
            ],
        ]);
    }

    public function requestPlan(Request $request): JsonResponse
    {
        $tenant = Tenant::findOrFail(tenant()->getTenantKey());

        $data = $request->validate([
            'plan_id' => [
                'required', 'integer',
                Rule::exists(Plan::class, 'id')->where(fn ($q) => $q->where('is_active', true)->whereNull('deleted_at')),
                ...($tenant->plan_id ? [Rule::notIn([$tenant->plan_id])] : []),
            ],
        ], [
            'plan_id.not_in' => 'You are already on this plan.',
            'plan_id.exists' => 'This plan is not available.',
        ]);

        $user = $request->user();

        $fields = [
            'from_plan_id' => $tenant->plan_id,
            'to_plan_id' => $data['plan_id'],
            'requested_by_name' => (string) $user->name,
            'requested_by_email' => (string) $user->email,
        ];

        // One pending request per company: a new one replaces the target of the open one.
        // Locked on the central connection so concurrent requests cannot create two.
        $row = DB::connection(config('tenancy.database.central_connection'))->transaction(function () use ($tenant, $fields) {
            $pending = $tenant->planRequests()
                ->where('status', PlanChangeRequest::STATUS_PENDING)
                ->latest('updated_at')->latest('id')
                ->lockForUpdate()
                ->first();

            if ($pending) {
                $pending->update($fields);

                return $pending;
            }

            return $tenant->planRequests()->create($fields + ['status' => PlanChangeRequest::STATUS_PENDING]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Plan change requested.',
            'data' => $this->pendingView($row->load('toPlan')),
        ], 201);
    }

    private function planView(Plan $p, ?int $currentId): array
    {
        return [
            'id' => $p->id,
            'slug' => $p->slug,
            'name' => $p->name,
            'price' => (float) $p->price,
            'effective_price' => (float) $p->effective_price,
            'is_discount_active' => (bool) $p->is_discount_active,
            'discount_percent' => (int) $p->discount_percent,
            'discount_label' => $p->discount_label,
            'max_employees' => (int) $p->max_employees,
            'modules' => array_values($p->modules ?? []),
            'is_current' => $currentId !== null && $p->id === (int) $currentId,
        ];
    }

    private function pendingView(?PlanChangeRequest $r): ?array
    {
        if (! $r) {
            return null;
        }

        return [
            'id' => $r->id,
            'to_plan_id' => $r->to_plan_id,
            'to_plan_name' => $r->toPlan?->name,
            'requested_at' => $r->updated_at?->toIso8601String(),
        ];
    }
}
