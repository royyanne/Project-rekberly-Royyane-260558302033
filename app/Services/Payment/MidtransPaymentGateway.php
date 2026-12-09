<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\Transaction;
use DomainException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class MidtransPaymentGateway implements PaymentGatewayInterface
{
    public function gatewayName(): string
    {
        return 'midtrans';
    }

    public function snapEndpointUrl(): string
    {
        return config('services.midtrans.is_production', false)
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    public function snapJsUrl(): string
    {
        return config('services.midtrans.is_production', false)
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    /**
     * @param  array<string, mixed>  $options
     * @return array<string, mixed>
     */
    public function createPaymentIntent(Transaction $transaction, Payment $payment, array $options = []): array
    {
        $serverKey = (string) config('services.midtrans.server_key', '');

        if ($serverKey === '') {
            throw new DomainException('MIDTRANS_SERVER_KEY belum dikonfigurasi.');
        }

        $grossAmount = (int) round((float) $transaction->total_amount);
        $itemAmount = (int) round((float) $transaction->amount);
        $feeAmount = $grossAmount - $itemAmount;

        $items = [
            [
                'id' => $transaction->code,
                'price' => $itemAmount,
                'quantity' => 1,
                'name' => Str::limit($transaction->title, 50, ''),
            ],
        ];

        if ($feeAmount > 0) {
            $items[] = [
                'id' => 'FEE-'.$transaction->code,
                'price' => $feeAmount,
                'quantity' => 1,
                'name' => 'Biaya Platform REKBERLY',
            ];
        }

        $payload = [
            'transaction_details' => [
                'order_id' => $payment->payment_reference,
                'gross_amount' => $grossAmount,
            ],
            'item_details' => $items,
            'customer_details' => [
                'first_name' => $transaction->buyer?->name ?? $transaction->buyer_name,
                'email' => $transaction->buyer?->email ?? $transaction->buyer_email,
                'phone' => $transaction->buyer?->phone ?? $transaction->buyer_phone ?? '',
            ],
        ];

        $response = Http::timeout(10)
            ->withBasicAuth($serverKey, '')
            ->acceptJson()
            ->post($this->snapEndpointUrl(), $payload);

        if ($response->failed()) {
            throw new DomainException('Gagal membuat transaksi Midtrans Snap: '.$response->body());
        }

        $data = $response->json();

        if (! is_array($data) || empty($data['token'])) {
            throw new DomainException('Respons Midtrans Snap tidak menyertakan snap_token.');
        }

        return [
            'gateway' => $this->gatewayName(),
            'order_id' => $payment->payment_reference,
            'gross_amount' => $grossAmount,
            'snap_token' => (string) $data['token'],
            'redirect_url' => $data['redirect_url'] ?? null,
            'created_at' => now()->toIso8601String(),
        ];
    }

    /**
     * Verify Midtrans notification signature: SHA512(order_id + status_code + gross_amount + server_key).
     *
     * @param  array<string, mixed>  $headers
     */
    public function verifyWebhookSignature(string $rawPayload, array $headers): bool
    {
        $serverKey = trim((string) config('services.midtrans.server_key', ''));

        if ($serverKey === '') {
            return false;
        }

        $payload = json_decode($rawPayload, true);

        if (! is_array($payload)) {
            return false;
        }

        $rawOrderId = $payload['order_id'] ?? null;
        $rawStatusCode = $payload['status_code'] ?? null;
        $rawGrossAmount = $payload['gross_amount'] ?? null;
        $rawSignature = $payload['signature_key'] ?? null;

        if (! is_scalar($rawOrderId) || ! is_scalar($rawStatusCode) || ! is_scalar($rawGrossAmount) || ! is_string($rawSignature)) {
            return false;
        }

        $orderId = trim((string) $rawOrderId);
        $statusCode = trim((string) $rawStatusCode);
        $grossAmount = trim((string) $rawGrossAmount);
        $providedSignature = strtolower(trim($rawSignature));

        if (
            $orderId === ''
            || $statusCode === ''
            || $grossAmount === ''
            || ! is_numeric($grossAmount)
            || strlen($providedSignature) !== 128
            || ! ctype_xdigit($providedSignature)
        ) {
            return false;
        }

        $expectedSignature = hash('sha512', $orderId.$statusCode.$grossAmount.$serverKey);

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
        $rawTxStatus = $payload['transaction_status'] ?? '';
        $rawFraudStatus = $payload['fraud_status'] ?? 'accept';
        $rawOrderId = $payload['order_id'] ?? '';
        $rawTxId = $payload['transaction_id'] ?? $rawOrderId;
        $rawGrossAmount = $payload['gross_amount'] ?? 0;
        $rawCurrency = array_key_exists('currency', $payload)
            ? $payload['currency']
            : (string) config('rekberly.currency', 'IDR');
        $currency = is_scalar($rawCurrency) ? strtoupper(trim((string) $rawCurrency)) : '';

        $transactionStatus = is_scalar($rawTxStatus) ? strtolower((string) $rawTxStatus) : '';
        $fraudStatus = is_scalar($rawFraudStatus) ? strtolower((string) $rawFraudStatus) : 'accept';

        $mappedStatus = match ($transactionStatus) {
            'settlement' => PaymentStatus::Paid->value,
            'capture' => match ($fraudStatus) {
                'accept' => PaymentStatus::Paid->value,
                'deny' => PaymentStatus::Failed->value,
                default => PaymentStatus::Pending->value,
            },
            'expire' => PaymentStatus::Expired->value,
            'cancel', 'deny' => PaymentStatus::Failed->value,
            default => PaymentStatus::Pending->value,
        };

        $orderId = is_scalar($rawOrderId) ? (string) $rawOrderId : '';
        $transactionId = is_scalar($rawTxId) ? (string) $rawTxId : $orderId;
        $eventId = $transactionStatus === 'capture'
            ? "{$transactionId}-{$transactionStatus}-{$fraudStatus}"
            : "{$transactionId}-{$transactionStatus}";

        return [
            'event_id' => $eventId,
            'event_type' => 'midtrans.'.$transactionStatus,
            'payment_reference' => $orderId,
            'transaction_code' => '',
            'amount' => is_numeric($rawGrossAmount) ? (float) $rawGrossAmount : 0.0,
            'currency' => $currency,
            'status' => $mappedStatus,
        ];
    }
}
