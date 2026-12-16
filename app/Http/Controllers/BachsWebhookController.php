<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessBachsWebhookJob;
use App\Models\PaymentWebhookEvent;
use App\Services\BachsService;
use Illuminate\Http\Request;

class BachsWebhookController extends Controller
{
    public function handle(Request $request, BachsService $bachs)
    {
        $rawBody = $request->getContent();
        $valid = $bachs->verifyWebhook(
            $rawBody,
            $request->header('X-Bachs-Timestamp'),
            $request->header('X-Bachs-Signature-V2'),
            $request->header('X-Bachs-Signature')
        );

        if (! $valid) {
            return response()->json(['message' => 'Invalid webhook signature'], 400);
        }

        $payload = json_decode($rawBody, true);
        if (! is_array($payload)) {
            return response()->json(['message' => 'Malformed webhook event'], 400);
        }

        $eventId = (string) ($payload['id'] ?? '');
        $eventType = (string) ($payload['type'] ?? '');
        if ($eventId === '' || $eventType === '') {
            return response()->json(['message' => 'Malformed webhook event'], 400);
        }

        $event = PaymentWebhookEvent::firstOrCreate(
            ['event_id' => $eventId],
            [
                'event_type' => $eventType,
                'payload' => $payload,
                'signature_valid' => true,
                'received_at' => now(),
            ]
        );

        if (! $event->processed_at) {
            ProcessBachsWebhookJob::dispatch($event->id);
        }

        return response()->json(['received' => true], 200);
    }
}
