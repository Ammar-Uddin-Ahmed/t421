<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Server-to-server payment notifications (Alinma Pay / sandbox).
 * Always answers 200 for processed or duplicate events so the provider stops retrying;
 * 401 for an invalid signature.
 */
class PaymentWebhookController extends Controller
{
    public function __invoke(Request $request, string $gateway, PaymentService $payments): JsonResponse
    {
        $event = $payments->handleWebhook($gateway, $request);

        if (! $event->signature_valid) {
            return response()->json(['received' => false, 'error' => 'invalid signature'], 401);
        }

        return response()->json(['received' => true, 'event_id' => $event->event_id]);
    }
}
