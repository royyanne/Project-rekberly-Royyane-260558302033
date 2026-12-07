<?php

namespace App\Services\Notification;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class WhatsAppNotificationService
{
    public function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        if (str_starts_with($digits, '8')) {
            return '62'.$digits;
        }

        return $digits;
    }

    public function send(string $phone, string $message): bool
    {
        $normalizedPhone = $this->normalizePhone($phone);

        if ($normalizedPhone === '') {
            return false;
        }

        $driver = (string) config('services.whatsapp.driver', 'log');
        $token = (string) config('services.whatsapp.fonnte_token', '');

        if ($driver === 'fonnte' && $token !== '') {
            try {
                $response = Http::timeout(5)
                    ->withHeaders([
                        'Authorization' => $token,
                    ])->asForm()->post('https://api.fonnte.com/send', [
                        'target' => $normalizedPhone,
                        'message' => $message,
                    ]);

                if ($response->failed()) {
                    Log::warning('[REKBERLY WhatsApp Fonnte Failed]', [
                        'target' => $normalizedPhone,
                        'status' => $response->status(),
                        'body' => $response->body(),
                    ]);

                    return false;
                }

                return true;
            } catch (Throwable $exception) {
                Log::error('[REKBERLY WhatsApp Fonnte Exception]', [
                    'target' => $normalizedPhone,
                    'error' => $exception->getMessage(),
                ]);

                return false;
            }
        }

        Log::info('[REKBERLY WhatsApp Simulation]', [
            'driver' => $driver,
            'target' => $normalizedPhone,
            'message' => $message,
        ]);

        return true;
    }
}
