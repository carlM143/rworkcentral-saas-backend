<?php

namespace App\Services\HitPay;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * HitPay Payment Request API (https://docs.hitpayapp.com/apis/guide/online-payments).
 * Keys and method codes: config/services.php › hitpay.
 */
class HitPayClient
{
    public function configured(): bool
    {
        return filled(config('services.hitpay.api_key'));
    }

    /**
     * Create a payment request.
     *
     * @param  array{amount: float|string, email: string, name: string, phone?: ?string, purpose: string, reference: string, redirect_url: string, method: string, qr?: bool, minutes?: int}  $p
     * @return array<string, mixed> HitPay's payment request (id, url, status, qr_code_data ...)
     */
    public function createPaymentRequest(array $p): array
    {
        $body = [
            'amount' => number_format((float) $p['amount'], 2, '.', ''),
            'currency' => config('services.hitpay.currency'),
            'email' => $p['email'],
            'name' => $p['name'],
            'purpose' => mb_substr($p['purpose'], 0, 255),
            'reference_number' => $p['reference'],
            'redirect_url' => $p['redirect_url'],
            'payment_methods' => [$p['method']],
            'expires_after' => ($p['minutes'] ?? 15).' mins',
            'allow_repeated_payments' => 'false',
            'send_email' => 'false',
        ];

        if (! empty($p['qr'])) {
            $body['generate_qr'] = 'true';
        }

        $res = $this->http()->asForm()->post('/payment-requests', $body);

        if ($res->failed()) {
            throw new RuntimeException('HitPay create payment request failed ('.$res->status().'): '.$res->body());
        }

        return $res->json();
    }

    /** @return array<string, mixed> payment request with status (pending|completed|failed|expired|canceled) and payments[] */
    public function getPaymentRequest(string $id): array
    {
        $res = $this->http()->get('/payment-requests/'.rawurlencode($id));

        if ($res->failed()) {
            throw new RuntimeException('HitPay get payment request failed ('.$res->status().'): '.$res->body());
        }

        return $res->json();
    }

    /** Webhook (event webhooks): Hitpay-Signature = hex HMAC-SHA256 of the raw body with the webhook's salt. */
    public function validSignature(string $rawBody, ?string $signature): bool
    {
        $salt = (string) config('services.hitpay.webhook_salt');

        if ($salt === '' || ! $signature) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $rawBody, $salt), $signature);
    }

    private function http(): PendingRequest
    {
        if (! $this->configured()) {
            throw new RuntimeException('HitPay is not set up: add HITPAY_API_KEY to the backend .env.');
        }

        return Http::baseUrl(config('services.hitpay.base_url'))
            ->withHeaders([
                'X-BUSINESS-API-KEY' => config('services.hitpay.api_key'),
                'X-Requested-With' => 'XMLHttpRequest',
            ])
            ->acceptJson()
            ->timeout(20);
    }
}
