<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Models\Transaction;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

class WebhookService
{
    public function __construct(
        public PaymentGatewayInterface $gateway,
        public PaymentService $paymentService,
    ) {}

    /**
     * Handle an incoming payment webhook idempotently with signature and amount verification.
     *
     * @param  array<string, mixed>  $payload
     * @param  array<string, mixed>  $headers
     */
    public function handle(string $provider, string $rawPayload, array $payload, array $headers): PaymentWebhook
    {
        $signatureValid = $this->gateway->verifyWebhookSignature($rawPayload, $headers);
        $parsed = $this->gateway->parseWebhookPayload($payload);

        $safeProvider = mb_substr($provider, 0, 50, 'UTF-8');
        $rawEventId = $parsed['event_id'] !== '' ? $parsed['event_id'] : hash('sha256', $rawPayload);
        $eventId = mb_substr($rawEventId, 0, 100, 'UTF-8');
        $safeEventType = mb_substr($parsed['event_type'], 0, 100, 'UTF-8');
        $safePaymentReference = $parsed['payment_reference'] !== ''
            ? mb_substr($parsed['payment_reference'], 0, 64, 'UTF-8')
            : null;
        $safeTransactionCode = $parsed['transaction_code'] !== ''
            ? mb_substr($parsed['transaction_code'], 0, 32, 'UTF-8')
            : null;

        $storedEventId = $signatureValid
            ? $eventId
            : mb_substr($rawEventId, 0, 78, 'UTF-8').'-invalid-'.uniqid();
        $sanitizedHeaders = $this->sanitizeHeaders($headers);

        try {
            $webhook = PaymentWebhook::query()->firstOrCreate(
                [
                    'provider' => $safeProvider,
                    'event_id' => $storedEventId,
                ],
                [
                    'event_type' => $safeEventType,
                    'payment_reference' => $safePaymentReference,
                    'transaction_code' => $safeTransactionCode,
                    'signature_valid' => $signatureValid,
                    'status' => 'RECEIVED',
                    'payload' => $payload,
                    'headers' => $sanitizedHeaders,
                    'received_at' => now(),
                ],
            );
        } catch (UniqueConstraintViolationException $exception) {
            $existing = PaymentWebhook::query()
                ->where('provider', $safeProvider)
                ->where('event_id', $storedEventId)
                ->first();

            if ($existing) {
                return $existing;
            }

            throw $exception;
        }

        if ($signatureValid && ! $webhook->wasRecentlyCreated) {
            return $webhook;
        }

        if (! $signatureValid) {
            $webhook->update([
                'status' => 'FAILED',
                'error_message' => 'Tanda tangan webhook tidak valid.',
                'processed_at' => now(),
            ]);

            return $webhook;
        }

        if ($safeProvider !== $this->gateway->gatewayName()) {
            $webhook->update([
                'status' => 'IGNORED',
                'error_message' => 'Provider webhook tidak cocok dengan konfigurasi aktif.',
                'processed_at' => now(),
            ]);

            return $webhook;
        }

        if ($parsed['currency'] !== strtoupper((string) config('rekberly.currency', 'IDR'))) {
            $webhook->update([
                'status' => 'FAILED',
                'error_message' => 'Mata uang tidak sesuai.',
                'processed_at' => now(),
            ]);

            return $webhook;
        }

        DB::transaction(function () use ($webhook, $parsed, $safeProvider): void {
            $paymentLookup = Payment::query()
                ->select(['id', 'transaction_id'])
                ->where('payment_reference', $parsed['payment_reference'])
                ->first();

            $transaction = $parsed['transaction_code'] !== ''
                ? Transaction::query()->where('code', $parsed['transaction_code'])->lockForUpdate()->first()
                : ($paymentLookup ? Transaction::query()->whereKey($paymentLookup->transaction_id)->lockForUpdate()->first() : null);

            $payment = $paymentLookup
                ? Payment::query()->whereKey($paymentLookup->id)->lockForUpdate()->first()
                : null;

            if (! $payment || ! $transaction || $payment->transaction_id !== $transaction->id) {
                $webhook->update([
                    'status' => 'FAILED',
                    'error_message' => 'Pembayaran atau transaksi tidak ditemukan.',
                    'processed_at' => now(),
                ]);

                return;
            }

            if ($webhook->transaction_code === null) {
                $webhook->update(['transaction_code' => mb_substr($transaction->code, 0, 32, 'UTF-8')]);
            }

            $rawExpected = $safeProvider === 'midtrans'
                ? ($payment->gateway_payload['gross_amount'] ?? round((float) $transaction->total_amount))
                : $transaction->total_amount;

            $actualAmount = $this->normalizeDecimalAmount($parsed['amount']);
            $expectedAmount = $this->normalizeDecimalAmount($rawExpected);
            $expectedTransactionAmount = $this->normalizeDecimalAmount(
                $safeProvider === 'midtrans'
                    ? round((float) $transaction->total_amount)
                    : $transaction->total_amount,
            );

            if (
                $actualAmount === null
                || $expectedAmount === null
                || $expectedTransactionAmount === null
                || bccomp($actualAmount, $expectedAmount, 2) !== 0
                || bccomp($actualAmount, $expectedTransactionAmount, 2) !== 0
            ) {
                $webhook->update([
                    'status' => 'FAILED',
                    'error_message' => 'Nominal webhook tidak sesuai dengan total transaksi.',
                    'processed_at' => now(),
                ]);

                return;
            }

            try {
                if ($parsed['status'] === PaymentStatus::Paid->value) {
                    $this->paymentService->markPaymentVerified($payment, null, 'Terverifikasi melalui webhook.');
                } elseif ($parsed['status'] === PaymentStatus::Failed->value) {
                    $this->paymentService->markPaymentFailed($payment, null, 'Gagal melalui webhook.');
                } elseif ($parsed['status'] === PaymentStatus::Expired->value) {
                    $this->paymentService->markPaymentExpired($payment, null, 'Kedaluwarsa melalui webhook.');
                }

                $webhook->update([
                    'status' => 'PROCESSED',
                    'processed_at' => now(),
                ]);
            } catch (DomainException $exception) {
                $webhook->update([
                    'status' => 'FAILED',
                    'error_message' => $exception->getMessage(),
                    'processed_at' => now(),
                ]);
            }
        });

        return $webhook->fresh();
    }

    /**
     * Normalize numeric monetary amounts into fixed 2-decimal strings for safe bccomp comparison.
     */
    private function normalizeDecimalAmount(mixed $value): ?string
    {
        if (! is_numeric($value)) {
            return null;
        }

        $floatValue = (float) $value;

        if (! is_finite($floatValue) || $floatValue <= 0.0) {
            return null;
        }

        return number_format($floatValue, 2, '.', '');
    }

    /**
     * Redact sensitive authorization, cookie, and signature headers before persistence.
     *
     * @param  array<string, mixed>  $headers
     * @return array<string, mixed>
     */
    private function sanitizeHeaders(array $headers): array
    {
        $sensitiveKeys = [
            'authorization',
            'proxy-authorization',
            'cookie',
            'set-cookie',
            'x-api-key',
            'x-auth-token',
            'x-rekberly-signature',
            'x-signature',
            'x-webhook-secret',
            'x-csrf-token',
            'x-xsrf-token',
        ];

        $sanitized = [];

        foreach ($headers as $key => $value) {
            $normalizedKey = strtolower((string) $key);

            if (in_array($normalizedKey, $sensitiveKeys, true)
                || str_contains($normalizedKey, 'secret')
                || str_contains($normalizedKey, 'token')
                || str_contains($normalizedKey, 'signature')) {
                $sanitized[$key] = ['[REDACTED]'];
            } else {
                $sanitized[$key] = $value;
            }
        }

        return $sanitized;
    }
}
