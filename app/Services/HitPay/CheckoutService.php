<?php

namespace App\Services\HitPay;

use App\Models\Checkout;
use App\Models\Plan;
use App\Models\Tenant;
use App\Models\TenantPayment;
use App\Tenancy\TenantProvisioner;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Website subscription checkout with HitPay:
 *   start()   registration → checkout row + HitPay QR payment request
 *   cardUrl() HitPay card checkout page (made on first use)
 *   refresh() asks HitPay for the status (the page polls; the webhook does the same when public)
 *   paid      → tenant created with the chosen password, tenant_payments row, active for 1 month
 */
class CheckoutService
{
    /** Ask HitPay at most this often per checkout (the page polls every few seconds). */
    private const CHECK_EVERY_SECONDS = 4;

    public function __construct(private HitPayClient $hitpay, private TenantProvisioner $provisioner)
    {
    }

    /**
     * @param  array{company_name: string, address_street: string, address_city: string, address_province: string, admin_name: string, admin_email: string, mobile: string, company_size?: ?string, password: string, plan_id: int}  $data
     */
    public function start(array $data): Checkout
    {
        $plan = Plan::findOrFail($data['plan_id']);

        $checkout = Checkout::create([
            ...collect($data)->except('password')->all(),
            'admin_email' => mb_strtolower(trim($data['admin_email'])),
            'password' => Hash::make($data['password']),
            'plan_name' => $plan->name,
            'amount' => $plan->effective_price,
            'currency' => config('services.hitpay.currency'),
            'reference' => Checkout::newReference(),
            'status' => Checkout::STATUS_PENDING,
            'expires_at' => now()->addMinutes(Checkout::LINK_MINUTES),
        ]);

        $this->createQrOrDelete($checkout);

        return $checkout;
    }

    /** "Try again": same registration, new reference and new QR. */
    public function retry(Checkout $old): Checkout
    {
        $copy = $old->replicate([
            'reference', 'status', 'method', 'qr_request_id', 'qr_code', 'card_request_id', 'card_url',
            'hitpay_payment_id', 'paid_at', 'checked_at', 'tenant_id', 'error',
        ]);
        $copy->fill([
            'reference' => Checkout::newReference(),
            'status' => Checkout::STATUS_PENDING,
            'expires_at' => now()->addMinutes(Checkout::LINK_MINUTES),
        ])->save();

        $this->createQrOrDelete($copy);

        return $copy;
    }

    /** HitPay's card page for this checkout (one payment request, reused). */
    public function cardUrl(Checkout $checkout): string
    {
        if (! $checkout->card_url) {
            $req = $this->hitpay->createPaymentRequest($this->requestData($checkout, config('services.hitpay.card_method')));
            $checkout->update(['card_request_id' => $req['id'], 'card_url' => $req['url']]);
        }

        return $checkout->card_url;
    }

    /** Ask HitPay for the status of a pending checkout (throttled); expire it when the time is up. */
    public function refresh(Checkout $checkout, bool $force = false): Checkout
    {
        if (! $checkout->isPending()) {
            return $checkout;
        }

        $recent = $checkout->checked_at && $checkout->checked_at->gt(now()->subSeconds(self::CHECK_EVERY_SECONDS));

        if ($force || ! $recent) {
            $checkout->update(['checked_at' => now()]);

            foreach (['qr' => $checkout->qr_request_id, 'card' => $checkout->card_request_id] as $method => $id) {
                if (! $id) {
                    continue;
                }
                try {
                    $req = $this->hitpay->getPaymentRequest($id);
                } catch (Throwable $e) {
                    Log::warning('HitPay status check failed', ['checkout' => $checkout->reference, 'error' => $e->getMessage()]);
                    continue;
                }
                if (($req['status'] ?? null) === 'completed') {
                    return $this->markPaid($checkout, $method, $this->paymentId($req));
                }
            }
        }

        if ($checkout->expires_at->isPast()) {
            $checkout->update(['status' => Checkout::STATUS_EXPIRED]);
        }

        return $checkout->fresh();
    }

    /** Webhook: payment_request.completed / failed (signature already checked). */
    public function handleWebhook(array $payload, string $event): void
    {
        $id = $payload['id'] ?? null;
        if (! $id) {
            return;
        }

        $checkout = Checkout::where('qr_request_id', $id)->orWhere('card_request_id', $id)->first();
        if (! $checkout || ! $checkout->isPending()) {
            return;
        }

        $method = $checkout->qr_request_id === $id ? 'qr' : 'card';

        // Do not trust the body alone: confirm with HitPay.
        $req = $this->hitpay->getPaymentRequest($id);

        if (($req['status'] ?? null) === 'completed') {
            $this->markPaid($checkout, $method, $this->paymentId($req));
        } elseif ($event === 'failed' && $method === 'card') {
            // A declined card can be tried again on the same page; only record it.
            Log::info('HitPay card payment failed', ['checkout' => $checkout->reference]);
        }
    }

    /**
     * Paid: claim the checkout once (row lock), then create the tenant and record the payment.
     * The tenant database takes a few seconds; a failure is saved in `error` for the Super Admin.
     */
    public function markPaid(Checkout $checkout, string $method, ?string $paymentId): Checkout
    {
        $claimed = DB::connection(config('tenancy.database.central_connection'))->transaction(function () use ($checkout, $method, $paymentId) {
            $row = Checkout::whereKey($checkout->id)->lockForUpdate()->first();
            if (! $row || $row->status === Checkout::STATUS_PAID) {
                return false;
            }
            $row->update([
                'status' => Checkout::STATUS_PAID,
                'method' => $method,
                'hitpay_payment_id' => $paymentId,
                'paid_at' => now(),
            ]);

            return true;
        });

        $checkout->refresh();

        if ($claimed) {
            $this->createTenant($checkout);
        }

        return $checkout->fresh();
    }

    private function createTenant(Checkout $checkout): void
    {
        try {
            $tenant = $this->provisioner->provision([
                'company_name' => $checkout->company_name,
                'admin_name' => $checkout->admin_name,
                'admin_email' => $checkout->admin_email,
                'mobile' => $checkout->mobile,
                'plan_id' => $checkout->plan_id,
            ], null, $checkout->password);

            $start = now()->startOfDay();
            $end = $start->copy()->addMonthNoOverflow();

            DB::connection(config('tenancy.database.central_connection'))->transaction(function () use ($tenant, $checkout, $start, $end) {
                TenantPayment::create([
                    'tenant_id' => $tenant->id,
                    'amount' => $checkout->amount,
                    'months' => 1,
                    'paid_at' => $start->toDateString(),
                    'period_start' => $start->toDateString(),
                    'period_end' => $end->toDateString(),
                    'method' => 'HitPay',
                    'reference' => $checkout->hitpay_payment_id ?: $checkout->reference,
                ]);

                $tenant->update(['paid_until' => $end->toDateString(), 'status' => Tenant::STATUS_ACTIVE]);
                $checkout->update(['tenant_id' => $tenant->id, 'error' => null]);
            });
        } catch (Throwable $e) {
            Log::error('Checkout paid but the tenant could not be created', [
                'checkout' => $checkout->reference,
                'admin_email' => $checkout->admin_email,
                'exception' => $e,
            ]);
            $checkout->update(['error' => 'Paid, but the account could not be created. Create the tenant by hand in Tenants.']);
        }
    }

    /** A checkout without a HitPay payment is useless: remove it and rethrow. */
    private function createQrOrDelete(Checkout $checkout): void
    {
        try {
            $this->createQr($checkout);
        } catch (Throwable $e) {
            $checkout->delete();
            throw $e;
        }
    }

    private function createQr(Checkout $checkout): void
    {
        $req = $this->hitpay->createPaymentRequest(
            $this->requestData($checkout, config('services.hitpay.qr_method')) + ['qr' => true],
        );

        $checkout->update([
            'qr_request_id' => $req['id'],
            // No embedded QR in the reply: the QR holds HitPay's checkout link instead (scan → pay there).
            'qr_code' => $req['qr_code_data']['qr_code'] ?? ($req['url'] ?? null),
        ]);
    }

    private function requestData(Checkout $checkout, string $method): array
    {
        return [
            'amount' => $checkout->amount,
            'email' => $checkout->admin_email,
            'name' => $checkout->admin_name,
            'purpose' => "RWorkCentral {$checkout->plan_name} plan (1 month) · {$checkout->company_name}",
            'reference' => $checkout->reference,
            'redirect_url' => rtrim(config('services.hitpay.website_url'), '/').'/checkout?ref='.urlencode($checkout->reference),
            'method' => $method,
            'minutes' => max(1, (int) ceil(now()->diffInMinutes($checkout->expires_at, false))),
        ];
    }

    private function paymentId(array $req): ?string
    {
        foreach ($req['payments'] ?? [] as $p) {
            if (in_array($p['status'] ?? '', ['succeeded', 'succeeded_manually'], true)) {
                return $p['id'] ?? null;
            }
        }

        return $req['payments'][0]['id'] ?? null;
    }
}
