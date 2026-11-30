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
        $payload = $request->json()->all();

        $webhook = $webhookService->handle(
            provider: $provider,
            rawPayload: $rawPayload,
            payload: $payload,
            headers: $request->headers->all(),
        );

        $statusCode = $webhook->signature_valid ? 200 : 401;

        return response()->json([
            'status' => $webhook->status,
            'event_id' => $webhook->event_id,
            'signature_valid' => $webhook->signature_valid,
        ], $statusCode);
    }
}
