<?php

namespace App\Http\Resources;

use App\Models\PlanChangeRequest;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Super Admin view of a tenant. `payments` only when asked (show, store, record payment).
 *
 * @mixin Tenant
 */
class TenantResource extends JsonResource
{
    public static $wrap = null;

    private bool $withPayments = false;

    public function withPayments(): static
    {
        $this->withPayments = true;

        return $this;
    }

    public function toArray(Request $request): array
    {
        $plan = $this->plan;

        $data = [
            'id' => $this->id,
            'company_name' => $this->company_name,
            'admin_name' => $this->admin_name,
            'admin_email' => $this->admin_email,
            'mobile' => $this->mobile,
            'plan' => $plan ? [
                'id' => $plan->id,
                'slug' => $plan->slug,
                'name' => $plan->name,
                'price' => $plan->price,
                'max_employees' => $plan->max_employees,
            ] : null,
            'status' => $this->status,
            'access' => $this->accessState(),
            'paid_until' => $this->paid_until?->toDateString(),
            'database' => $this->database,
            'created_at' => $this->created_at?->toDateString(),
            'employees' => $this->countEmployees(),
            'plan_request' => $this->pendingPlanRequest(),
        ];

        if ($this->withPayments) {
            $data['payments'] = $this->payments()
                ->orderByDesc('paid_at')
                ->orderByDesc('id')
                ->get()
                ->map(fn ($p) => [
                    'id' => $p->id,
                    'amount' => $p->amount,
                    'months' => $p->months,
                    'method' => $p->method,
                    'reference' => $p->reference,
                    'paid_at' => $p->paid_at?->toDateString(),
                    'period_start' => $p->period_start?->toDateString(),
                    'period_end' => $p->period_end?->toDateString(),
                ])
                ->all();
        }

        return $data;
    }

    /** Latest pending plan-change request, or null. */
    private function pendingPlanRequest(): ?array
    {
        $req = $this->planRequests()
            ->where('status', PlanChangeRequest::STATUS_PENDING)
            ->with('toPlan')
            ->latest('updated_at')
            ->latest('id')
            ->first();

        if (! $req) {
            return null;
        }

        return [
            'id' => $req->id,
            'to_plan_id' => $req->to_plan_id,
            'to_plan_name' => $req->toPlan?->name,
            'requested_by_name' => $req->requested_by_name,
            'requested_by_email' => $req->requested_by_email,
            'requested_at' => $req->updated_at?->toIso8601String(),
        ];
    }

    /** Active (status = 1) rows in the tenant database's employees table; null when unavailable. Never throws. */
    private function countEmployees(): ?int
    {
        if (! $this->database) {
            return null;
        }

        $original = tenant();

        try {
            tenancy()->initialize($this->resource);

            return (int) DB::table('employees')->where('status', 1)->count();
        } catch (Throwable) {
            return null;
        } finally {
            try {
                if ($original) {
                    tenancy()->initialize($original);
                } elseif (tenancy()->initialized) {
                    tenancy()->end();
                }
            } catch (Throwable $e) {
                Log::warning('Could not restore tenancy after counting employees: '.$e->getMessage());
            }
        }
    }
}
