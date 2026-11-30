<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Payment;
use App\Models\Transaction;
use Illuminate\Support\Str;

class SandboxPaymentGateway implements PaymentGatewayInterface
{
    public function gatewayName(): string
    {
        return 'sandbox';
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function createPaymentIntent(Transaction $transaction, Payment $payment, array $options = []): array
    {
        return [
            'gateway' => $this->gatewayName(),
            'mode' => 'simulation',
            'payment_reference' => $payment->payment_reference,
            'transaction_code' => $transaction->code,
            'amount' => (float) $transaction->total_amount,
            'currency' => config('rekberly.currency', 'IDR'),
            'scenario' => $options['scenario'] ?? 'success',
            'simulated_at' => now()->toIso8601String(),
            'trace_id' => (string) Str::uuid(),
        ];
    }

    /**
     * @param  array<string, mixed>  $headers
     */
    public function verifyWebhookSignature(string $rawPayload, array $headers): bool
    {
        $secret = (string) config('rekberly.webhook_secret', '');

        if ($secret === '') {
            return false;
        }

        $providedSignature = (string) ($headers['x-rekberly-signature'][0] ?? $headers['X-Rekberly-Signature'][0] ?? '');

        if ($providedSignature === '') {
            return false;
        }

        $expectedSignature = hash_hmac('sha256', $rawPayload, $secret);

        return hash_equals($expectedSignature, $providedSignature);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{
     *     event_id: string,
     *     event_type: string,
     *     payment_reference: string,
     *     transaction_code: string,
     *     amount: float,
     *     currency: string,
     *     status: string
     * }
     */
    public function parseWebhookPayload(array $payload): array
    {
        return [
            'event_id' => (string) ($payload['event_id'] ?? ''),
            'event_type' => (string) ($payload['event_type'] ?? 'payment.status'),
            'payment_reference' => (string) ($payload['payment_reference'] ?? ''),
            'transaction_code' => (string) ($payload['transaction_code'] ?? ''),
            'amount' => (float) ($payload['amount'] ?? 0),
            'currency' => strtoupper((string) ($payload['currency'] ?? 'IDR')),
            'status' => strtoupper((string) ($payload['status'] ?? '')),
        ];
    }
}
