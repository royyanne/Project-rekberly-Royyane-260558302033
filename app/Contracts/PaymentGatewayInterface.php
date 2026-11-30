<?php

namespace App\Contracts;

use App\Models\Payment;
use App\Models\Transaction;

interface PaymentGatewayInterface
{
    public function gatewayName(): string;

    /**
     * Initiate a payment attempt for the given transaction.
     *
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function createPaymentIntent(Transaction $transaction, Payment $payment, array $options = []): array;

    /**
     * Verify an incoming webhook signature from the payment provider.
     *
     * @param  array<string, mixed>  $headers
     */
    public function verifyWebhookSignature(string $rawPayload, array $headers): bool;

    /**
     * Normalize a verified webhook payload into standard REKBERLY payment fields.
     *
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
    public function parseWebhookPayload(array $payload): array;
}
