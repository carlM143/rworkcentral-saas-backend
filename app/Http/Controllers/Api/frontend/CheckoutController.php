<?php

namespace App\Http\Controllers\Api\frontend;

use App\Http\Controllers\Controller;
use App\Models\Checkout;
use App\Models\TenantUserEmail;
use App\Services\HitPay\CheckoutService;
use App\Services\HitPay\HitPayClient;
use App\Tenancy\TenantProvisioner;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Public website: Register → pay with HitPay (QR or card) → account opens.
 *   POST /api/signup                         registration → checkout with a HitPay QR
 *   GET  /api/checkout/{reference}           status (asks HitPay while pending; the page polls)
 *   POST /api/checkout/{reference}/card      HitPay card page URL
 *   POST /api/checkout/{reference}/retry     failed / expired → new checkout, same registration
 *   POST /api/hitpay/webhook                 HitPay event webhook (payment_request.completed / failed)
 */
class CheckoutController extends Controller
{
    public function __construct(private CheckoutService $checkouts)
    {
    }

    public function signup(Request $request, TenantProvisioner $provisioner, HitPayClient $hitpay): JsonResponse
    {
        $data = $request->validate([
            'plan_id' => ['required', 'integer', Rule::exists('plans', 'id')->where(fn ($q) => $q->where('is_active', true)->whereNull('deleted_at'))],
            'company_name' => ['required', 'string', 'min:2', 'max:255'],
            'address_street' => ['required', 'string', 'min:5', 'max:255'],
            'address_city' => ['required', 'string', 'min:2', 'max:120'],
            'address_province' => ['required', 'string', 'min:2', 'max:120'],
            'admin_name' => ['required', 'string', 'min:2', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255'],
            'mobile' => ['required', 'string', 'max:30', 'regex:/^(\+63|0)9\d{2}[\s-]?\d{3}[\s-]?\d{4}$/'],
            'company_size' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'regex:/[A-Za-z]/', 'regex:/\d/'],
        ], [
            'plan_id.exists' => 'This plan is no longer available. Choose another plan.',
            'mobile.regex' => 'Enter a valid mobile number, e.g. 0917 123 4567.',
            'password.regex' => 'Use letters and numbers.',
        ]);

        $provisioner->assertEmailFree(TenantUserEmail::normalize($data['admin_email'])); // 422 admin_email

        if (! $hitpay->configured()) {
            return response()->json(['success' => false, 'message' => 'Online payment is not available right now. Please contact us.'], 503);
        }

        try {
            $checkout = $this->checkouts->start($data);
        } catch (Throwable $e) {
            Log::error('Signup: HitPay payment could not be created', ['admin_email' => $data['admin_email'], 'exception' => $e]);

            return response()->json(['success' => false, 'message' => 'We could not open the payment page. Please try again in a minute.'], 502);
        }

        return $this->respond($checkout, 'Registration saved. Scan the QR code to pay.', 201);
    }

    public function show(string $reference): JsonResponse
    {
        $checkout = $this->checkouts->refresh($this->find($reference));

        return $this->respond($checkout, 'Checkout retrieved.');
    }

    public function card(string $reference): JsonResponse
    {
        $checkout = $this->find($reference);

        if (! $checkout->isPending()) {
            return response()->json(['success' => false, 'message' => 'This payment is no longer open.'], 409);
        }

        try {
            $url = $this->checkouts->cardUrl($checkout);
        } catch (Throwable $e) {
            Log::error('HitPay card payment could not be created', ['checkout' => $reference, 'exception' => $e]);

            return response()->json(['success' => false, 'message' => 'Card payment is not available right now. Please use the QR code.'], 502);
        }

        return response()->json(['success' => true, 'message' => 'Card payment page ready.', 'data' => ['url' => $url]]);
    }

    public function retry(string $reference): JsonResponse
    {
        $old = $this->checkouts->refresh($this->find($reference), true);

        if (! in_array($old->status, [Checkout::STATUS_FAILED, Checkout::STATUS_EXPIRED], true)) {
            return $this->respond($old, 'This payment is still open.');
        }

        try {
            $checkout = $this->checkouts->retry($old);
        } catch (Throwable $e) {
            Log::error('Checkout retry failed', ['checkout' => $reference, 'exception' => $e]);

            return response()->json(['success' => false, 'message' => 'We could not open a new payment. Please try again in a minute.'], 502);
        }

        return $this->respond($checkout, 'New payment ready.', 201);
    }

    public function webhook(Request $request, HitPayClient $hitpay): JsonResponse
    {
        if (! $hitpay->validSignature($request->getContent(), $request->header('Hitpay-Signature'))) {
            Log::warning('HitPay webhook with a bad signature');

            return response()->json(['success' => false], 401);
        }

        if ($request->header('Hitpay-Event-Object') === 'payment_request') {
            try {
                $this->checkouts->handleWebhook($request->json()->all(), (string) $request->header('Hitpay-Event-Type'));
            } catch (Throwable $e) {
                Log::error('HitPay webhook failed', ['exception' => $e]);

                return response()->json(['success' => false], 500); // HitPay retries
            }
        }

        return response()->json(['success' => true]);
    }

    private function find(string $reference): Checkout
    {
        return Checkout::where('reference', $reference)->firstOrFail();
    }

    private function respond(Checkout $c, string $message, int $status = 200): JsonResponse
    {
        $c->loadMissing('tenant', 'plan');

        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => [
                'reference' => $c->reference,
                'status' => $c->status,
                'company_name' => $c->company_name,
                'address' => ['street' => $c->address_street, 'city' => $c->address_city, 'province' => $c->address_province],
                'admin_name' => $c->admin_name,
                'admin_email' => $c->admin_email,
                'plan_id' => $c->plan?->slug,
                'plan_name' => $c->plan_name,
                'max_employees' => $c->plan?->max_employees,
                'amount' => (float) $c->amount,
                'currency' => $c->currency,
                'qr_code' => $c->isPending() ? $c->qr_code : null,
                'expires_at' => $c->expires_at?->toIso8601String(),
                'paid_at' => $c->paid_at?->toIso8601String(),
                'method' => $c->method,
                'paid_until' => $c->tenant?->paid_until?->toDateString(),
                'tenant_ready' => $c->tenant_id !== null,
                'error' => $c->error,
                'sandbox' => (bool) config('services.hitpay.sandbox'),
            ],
        ], $status);
    }
}
