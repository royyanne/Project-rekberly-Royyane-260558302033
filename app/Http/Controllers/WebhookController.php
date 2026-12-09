<?php

namespace App\Http\Controllers;

use App\Services\Payment\WebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WebhookController extends Controller
{
    public function handle(Request $request, string $provider, WebhookService $webhookService): JsonResponse
    {
        $rawPayload = $request->getContent();
        $decoded = json_decode($rawPayload, true);

        if ($rawPayload === '' || ! is_array($decoded)) {
            return response()->json([
                'status' => 'FAILED',
                'message' => 'Payload webhook tidak valid.',
                'signature_valid' => false,
            ], 400);
        }

        $webhook = $webhookService->handle(
            provider: $provider,
            rawPayload: $rawPayload,
            payload: $decoded,
            headers: $request->headers->all(),
        );

        if (! $webhook->signature_valid) {
            return response()->json([
                'status' => 'FAILED',
                'message' => 'Tanda tangan webhook tidak valid.',
                'signature_valid' => false,
            ], 401);
        }

        return response()->json([
            'status' => $webhook->status,
            'event_id' => $webhook->event_id,
            'signature_valid' => true,
        ], 200);
    }
}
