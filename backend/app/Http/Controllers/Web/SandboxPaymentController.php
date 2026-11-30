<?php

namespace App\Http\Controllers\Web;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Services\Payments\Gateways\SandboxGateway;
use App\Services\Payments\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;

/**
 * Simulated Alinma Pay hosted payment page. Only reachable through a signed URL issued by SandboxGateway,
 * and disabled when the live gateway is configured.
 */
class SandboxPaymentController extends Controller
{
    public function show(Request $request, Payment $payment): View
    {
        abort_unless($payment->gateway === 'sandbox', 404);

        return view('payments.sandbox', [
            'payment' => $payment->load('order.course'),
            'processUrl' => URL::temporarySignedRoute('payments.sandbox.process', now()->addHour(), [
                'payment' => $payment->id,
                'return' => $request->query('return'),
                'cancel' => $request->query('cancel'),
            ]),
            'cancelUrl' => (string) $request->query('cancel'),
        ]);
    }

    public function process(Request $request, Payment $payment, SandboxGateway $gateway, PaymentService $payments): RedirectResponse
    {
        abort_unless($payment->gateway === 'sandbox', 404);

        $data = $request->validate([
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'outcome' => ['required', Rule::in(['approve', 'decline'])],
        ]);

        if ($payment->status === PaymentStatus::Pending || $payment->status === PaymentStatus::Initiated) {
            // Deliver the signed notification exactly as the provider would (server-to-server).
            $notification = $gateway->buildNotification($payment, $data['outcome'] === 'approve', PaymentMethod::from($data['method']));
            $webhook = Request::create(
                route('webhooks.payments', ['gateway' => 'sandbox'], false),
                'POST',
                server: ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SANDBOX_SIGNATURE' => $notification['signature']],
                content: json_encode($notification['payload']),
            );
            $payments->handleWebhook('sandbox', $webhook);
        }

        return redirect()->away((string) $request->query('return'));
    }
}
