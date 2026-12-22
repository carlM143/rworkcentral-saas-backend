<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Http\Resources\TenantResource;
use App\Models\PlanChangeRequest;
use App\Models\Tenant;
use App\Models\TenantPayment;
use App\Tenancy\TenantProvisioner;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use RuntimeException;

/**
 * Super Admin: tenants (client companies).
 * GET|POST /api/super-admin/tenants, GET|PUT /api/super-admin/tenants/{tenant}
 * POST /api/super-admin/tenants/{tenant}/payments, POST .../resend-invite
 */
class TenantController extends Controller
{
    /** ?search= ?access=open|pending|ended ?plan_id= ?per_page= (1-100, default 10). meta.counts ignores ?access. */
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'access' => ['nullable', Rule::in(['open', 'pending', 'ended'])],
            'plan_id' => ['nullable', 'integer'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $base = Tenant::query()
            ->when($request->filled('search'), function (Builder $q) use ($request) {
                $term = '%'.addcslashes(mb_strtolower($request->string('search')->toString()), '\\%_').'%';
                $q->where(function (Builder $w) use ($term) {
                    foreach (['id', 'company_name', 'admin_name', 'admin_email'] as $col) {
                        $w->orWhereRaw("lower(`{$col}`) like ?", [$term]);
                    }
                });
            })
            ->when($request->filled('plan_id'), fn (Builder $q) => $q->where('plan_id', $request->integer('plan_id')));

        $counts = [
            'all' => (clone $base)->count(),
            'open' => $this->accessScope(clone $base, 'open')->count(),
            'pending' => $this->accessScope(clone $base, 'pending')->count(),
            'ended' => $this->accessScope(clone $base, 'ended')->count(),
        ];

        $page = $this->accessScope($base, $request->input('access'))
            ->with('plan')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10));

        return response()->json([
            'success' => true,
            'message' => 'Tenants retrieved.',
            'data' => TenantResource::collection($page->getCollection())->resolve($request),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'counts' => $counts,
            ],
        ]);
    }

    public function show(Request $request, Tenant $tenant): JsonResponse
    {
        return $this->respond($request, $tenant, 'Tenant retrieved.');
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'company_name' => ['required', 'string', 'max:255'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255'],
            'mobile' => ['nullable', 'string', 'max:30'],
            'plan_id' => ['required', 'integer', $this->activePlanRule()],
        ]);

        try {
            $provisioner = app(TenantProvisioner::class);
            $tenant = $provisioner->provision($data, $request->user());
        } catch (RuntimeException $e) {
            // The message can hold DB host, user or SQL details: log it, never send it.
            Log::error('Tenant provisioning failed', [
                'company_name' => $data['company_name'],
                'admin_email' => $data['admin_email'],
                'exception' => $e,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Could not create the tenant. Please try again or check the server log.',
            ], 500);
        }

        $sent = $provisioner->inviteSent;

        return $this->respond(
            $request,
            $tenant->fresh(),
            $sent
                ? 'Tenant created. The admin was sent an invite.'
                : 'Tenant created, but the invite email could not be sent. Use Resend invite.',
            201,
            ['invite_sent' => $sent],
        );
    }

    public function update(Request $request, Tenant $tenant): JsonResponse
    {
        $data = $request->validate([
            'company_name' => ['sometimes', 'required', 'string', 'max:255'],
            'admin_name' => ['sometimes', 'required', 'string', 'max:255'],
            'mobile' => ['sometimes', 'nullable', 'string', 'max:30'],
            'plan_id' => ['sometimes', 'required', 'integer', $this->activePlanRule()],
            'status' => ['sometimes', 'required', Rule::in([Tenant::STATUS_ACTIVE, Tenant::STATUS_SUSPENDED])],
        ]);

        // Turning on follows the payment: paid up → active, otherwise waiting for the first payment.
        if (($data['status'] ?? null) === Tenant::STATUS_ACTIVE) {
            $paid = $tenant->paid_until !== null
                && $tenant->paid_until->toDateString() >= now()->toDateString();
            $data['status'] = $paid ? Tenant::STATUS_ACTIVE : Tenant::STATUS_PENDING;
        }

        $planChanged = isset($data['plan_id']) && (int) $data['plan_id'] !== (int) $tenant->plan_id;

        DB::connection(config('tenancy.database.central_connection'))->transaction(function () use ($tenant, $data, $planChanged) {
            $tenant->update($data);

            // Applying a plan settles the company's open plan request.
            if ($planChanged) {
                $tenant->planRequests()
                    ->where('status', PlanChangeRequest::STATUS_PENDING)
                    ->update(['status' => PlanChangeRequest::STATUS_DONE, 'resolved_at' => now()]);
            }
        });

        return $this->respond($request, $tenant->fresh(), 'Tenant saved.');
    }

    /** POST /tenants/{tenant}/plan-request/dismiss */
    public function dismissPlanRequest(Request $request, Tenant $tenant): JsonResponse
    {
        $count = $tenant->planRequests()
            ->where('status', PlanChangeRequest::STATUS_PENDING)
            ->update(['status' => PlanChangeRequest::STATUS_DISMISSED, 'resolved_at' => now()]);

        if ($count === 0) {
            return response()->json(['success' => false, 'message' => 'No pending plan request.'], 404);
        }

        return $this->respond($request, $tenant->fresh(), 'Plan request dismissed.');
    }

    public function recordPayment(Request $request, Tenant $tenant): JsonResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:0'],
            'months' => ['nullable', 'integer', 'min:1', 'max:12'],
            // The app runs in UTC but the Super Admin is in Manila (UTC+8): the browser's "today"
            // can be tomorrow in UTC, so allow one day ahead.
            'paid_at' => ['nullable', 'date', 'before_or_equal:'.now()->addDay()->toDateString()],
            'method' => ['nullable', 'string', 'max:20'],
            'reference' => ['nullable', 'string', 'max:100'],
        ]);

        $months = (int) ($data['months'] ?? 1);
        $today = now()->startOfDay();
        $start = $tenant->paid_until && $tenant->paid_until->startOfDay()->gt($today)
            ? $tenant->paid_until->copy()->startOfDay()
            : $today;
        $end = $start->copy()->addMonthsNoOverflow($months);

        DB::connection(config('tenancy.database.central_connection'))->transaction(function () use ($tenant, $data, $months, $start, $end, $request, $today) {
            TenantPayment::create([
                'tenant_id' => $tenant->id,
                'amount' => $data['amount'],
                'months' => $months,
                'paid_at' => $data['paid_at'] ?? $today->toDateString(),
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'method' => $data['method'] ?? 'manual',
                'reference' => $data['reference'] ?? null,
                'recorded_by' => $request->user()->id,
            ]);

            $tenant->update([
                'paid_until' => $end->toDateString(),
                'status' => Tenant::STATUS_ACTIVE,
            ]);
        });

        return $this->respond($request, $tenant->fresh(), 'Payment recorded.', 201);
    }

    public function resendInvite(Tenant $tenant): JsonResponse
    {
        app(TenantProvisioner::class)->sendInvite($tenant);

        return response()->json(['success' => true, 'message' => 'Invite sent.']);
    }

    private function respond(Request $request, Tenant $tenant, string $message, int $status = 200, array $extra = []): JsonResponse
    {
        $tenant->load('plan');

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => (new TenantResource($tenant))->withPayments()->resolve($request),
        ] + $extra, $status);
    }

    /** Active, not soft-deleted plan. */
    private function activePlanRule()
    {
        return Rule::exists('plans', 'id')->where(fn ($q) => $q->where('is_active', true)->whereNull('deleted_at'));
    }

    private function accessScope(Builder $query, ?string $access): Builder
    {
        $today = now()->toDateString();

        return match ($access) {
            'open' => $query->where('status', Tenant::STATUS_ACTIVE)->whereNotNull('paid_until')->whereDate('paid_until', '>=', $today),
            'pending' => $query->where('status', Tenant::STATUS_PENDING),
            'ended' => $query->where('status', '!=', Tenant::STATUS_PENDING)->where(function (Builder $q) use ($today) {
                $q->where('status', '!=', Tenant::STATUS_ACTIVE)
                    ->orWhereNull('paid_until')
                    ->orWhereDate('paid_until', '<', $today);
            }),
            default => $query,
        };
    }
}
