<?php

namespace App\Http\Controllers\Api\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Checkout;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Super Admin › Payments: every website checkout paid (or tried) through HitPay.
 * GET /api/super-admin/payments
 *   ?search=   reference, company, admin name / email, HitPay payment id, tenant code
 *   ?status=   pending | paid | failed | expired
 *   ?method=   qr | card
 *   ?per_page= 1-100 (default 10)
 */
class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', Rule::in(Checkout::STATUSES)],
            'method' => ['nullable', Rule::in(['qr', 'card'])],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        // Open checkouts whose time is up are shown as expired (no HitPay call here).
        Checkout::where('status', Checkout::STATUS_PENDING)->where('expires_at', '<', now()->subMinute())
            ->update(['status' => Checkout::STATUS_EXPIRED]);

        $page = Checkout::query()
            ->with('tenant:id,company_name,status,paid_until')
            ->when($request->filled('search'), function (Builder $q) use ($request) {
                $term = '%'.addcslashes($request->string('search')->trim()->toString(), '\\%_').'%';
                $q->where(fn (Builder $w) => $w
                    ->where('reference', 'like', $term)
                    ->orWhere('company_name', 'like', $term)
                    ->orWhere('admin_name', 'like', $term)
                    ->orWhere('admin_email', 'like', $term)
                    ->orWhere('hitpay_payment_id', 'like', $term)
                    ->orWhere('tenant_id', 'like', $term));
            })
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->input('status')))
            ->when($request->filled('method'), fn (Builder $q) => $q->where('method', $request->input('method')))
            ->latest()
            ->orderByDesc('id')
            ->paginate($request->integer('per_page', 10));

        $counts = Checkout::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $monthPaid = Checkout::where('status', Checkout::STATUS_PAID)->where('paid_at', '>=', now()->startOfMonth());

        return response()->json([
            'success' => true,
            'message' => 'Payments retrieved.',
            'data' => $page->getCollection()->map(fn (Checkout $c) => [
                'id' => $c->id,
                'reference' => $c->reference,
                'company_name' => $c->company_name,
                'admin_name' => $c->admin_name,
                'admin_email' => $c->admin_email,
                'plan_name' => $c->plan_name,
                'amount' => (float) $c->amount,
                'currency' => $c->currency,
                'status' => $c->status,
                'method' => $c->method,
                'hitpay_payment_id' => $c->hitpay_payment_id,
                'tenant_id' => $c->tenant_id,
                'error' => $c->error,
                'paid_at' => $c->paid_at?->toIso8601String(),
                'created_at' => $c->created_at?->toIso8601String(),
            ])->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'per_page' => $page->perPage(),
                'total' => $page->total(),
                'counts' => [
                    'all' => (int) $counts->sum(),
                    'paid' => (int) ($counts['paid'] ?? 0),
                    'pending' => (int) ($counts['pending'] ?? 0),
                    'failed' => (int) ($counts['failed'] ?? 0),
                    'expired' => (int) ($counts['expired'] ?? 0),
                ],
                'month_total' => (float) (clone $monthPaid)->sum('amount'),
                'month_count' => (clone $monthPaid)->count(),
                'sandbox' => (bool) config('services.hitpay.sandbox'),
            ],
        ]);
    }
}
