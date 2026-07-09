<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Settings;
use App\Services\TrassenFlixSyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * Receives incoming webhooks from TrassenFlix and delegates to TrassenFlixSyncService.
 * Authentication is handled by TrassenFlixWebhookMiddleware (Bearer token check).
 */
class TrassenFlixWebhookController extends Controller
{
    public function __construct(
        private readonly TrassenFlixSyncService $syncService
    ) {}

    public function receive(Request $request): JsonResponse
    {
        /** @var Settings $settings */
        $settings = $request->attributes->get('trassenflix_tenant');

        $payload = $request->json()->all();
        $event = $payload['event'] ?? 'unknown';
        $orderId = $payload['order_id'] ?? null;

        Log::info('TrassenFlix webhook received', [
            'event' => $event,
            'order_id' => $orderId,
        ]);

        if (! $event || ! $orderId) {
            return response()->json(['error' => 'Missing event or order_id'], 422);
        }

        $this->syncService->processWebhook($payload, $settings);

        return response()->json(['success' => true, 'event' => $event]);
    }
}
