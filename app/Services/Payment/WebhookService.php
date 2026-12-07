<?php

namespace App\Services\Payment;

use App\Contracts\PaymentGatewayInterface;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\PaymentWebhook;
use App\Models\Transaction;
use DomainException;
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

        $eventId = $parsed['event_id'] !== '' ? $parsed['event_id'] : hash('sha256', $rawPayload);

        if ($signatureValid) {
            $existing = PaymentWebhook::query()
                ->where('provider', $provider)
                ->where('event_id', $eventId)
                ->where('signature_valid', true)
                ->first();

            if ($existing) {
                return $existing;
            }
        }

        $storedEventId = $signatureValid ? $eventId : $eventId.'-invalid-'.uniqid();

        $webhook = PaymentWebhook::create([
            'provider' => $provider,
            'event_id' => $storedEventId,
            'event_type' => $parsed['event_type'],
            'payment_reference' => $parsed['payment_reference'] ?: null,
            'transaction_code' => $parsed['transaction_code'] ?: null,
            'signature_valid' => $signatureValid,
            'status' => 'RECEIVED',
            'payload' => $payload,
            'headers' => $headers,
            'received_at' => now(),
        ]);

        if (! $signatureValid) {
            $webhook->update([
                'status' => 'FAILED',
                'error_message' => 'Tanda tangan webhook tidak valid.',
                'processed_at' => now(),
            ]);

            return $webhook;
        }

        if ($provider !== $this->gateway->gatewayName()) {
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

        DB::transaction(function () use ($webhook, $parsed): void {
            $payment = Payment::query()
                ->with('transaction')
                ->where('payment_reference', $parsed['payment_reference'])
                ->lockForUpdate()
                ->first();

            $transaction = $parsed['transaction_code'] !== ''
                ? Transaction::query()->where('code', $parsed['transaction_code'])->first()
                : $payment?->transaction;

            if (! $payment || ! $transaction || $payment->transaction_id !== $transaction->id) {
                $webhook->update([
                    'status' => 'FAILED',
                    'error_message' => 'Pembayaran atau transaksi tidak ditemukan.',
                    'processed_at' => now(),
                ]);

                return;
            }

            if ($webhook->transaction_code === null) {
                $webhook->update(['transaction_code' => $transaction->code]);
            }

            if (bccomp((string) $parsed['amount'], (string) $transaction->total_amount, 2) !== 0) {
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
}
