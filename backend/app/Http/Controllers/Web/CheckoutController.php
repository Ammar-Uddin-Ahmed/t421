<?php

namespace App\Http\Controllers\Web;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\Order;
use App\Services\Payments\PaymentService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function start(Request $request, Cohort $cohort): RedirectResponse
    {
        $order = $this->payments->createOrder($request->user(), $cohort);

        return redirect()->route('checkout.show', $order);
    }

    public function show(Request $request, Order $order): View|RedirectResponse
    {
        $this->authorizeOwner($request, $order);

        if ($order->isPaid() && $order->enrollment) {
            return $order->childProfile
                ? redirect()->route('parent.children.show', $order->childProfile)
                : redirect()->route('learn.show', $order->enrollment);
        }

        $order->load(['childProfile', 'course.track', 'cohort.tutor', 'payments' => fn ($q) => $q->latest()]);

        return view('checkout.show', [
            'order' => $order,
            'lastFailed' => $order->payments->first(fn ($p) => in_array($p->status, [PaymentStatus::Failed, PaymentStatus::Cancelled], true)),
        ]);
    }

    public function pay(Request $request, Order $order): RedirectResponse
    {
        $this->authorizeOwner($request, $order);

        $data = $request->validate([
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'accept_terms' => ['accepted'],
        ]);

        $payment = $this->payments->startCheckout(
            $order,
            PaymentMethod::from($data['method']),
            route('checkout.return', $order),
            route('checkout.show', $order),
        );

        return redirect()->away($payment->checkout_url);
    }

    /**
     * Customer lands here after the hosted payment page. We confirm the status with the gateway
     * (never trusting query parameters) and, for mobile, bounce back to the app deep link.
     */
    public function return(Request $request, Order $order): View|RedirectResponse
    {
        $payment = $order->payments()->latest()->first();

        if ($payment) {
            $payment = $this->payments->syncFromGateway($payment);
        }

        $order->refresh()->load(['course.track', 'cohort', 'enrollment', 'invoice']);
        $status = $order->isPaid() ? 'success' : 'failed';

        $appReturn = (string) $request->query('app_return', '');
        if ($appReturn !== '' && $this->isAllowedAppReturn($appReturn)) {
            $separator = Str::contains($appReturn, '?') ? '&' : '?';

            return redirect()->away($appReturn.$separator.http_build_query([
                'order' => $order->number,
                'payment' => $payment?->id,
                'status' => $status,
            ]));
        }

        if ($request->user()?->id !== $order->user_id) {
            return redirect()->route('login');
        }

        return view('checkout.result', ['order' => $order, 'payment' => $payment, 'status' => $status]);
    }

    private function isAllowedAppReturn(string $url): bool
    {
        return Str::startsWith($url, ['lisan://', 'exp://', 'exps://', 'http://localhost', 'http://127.0.0.1']);
    }

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
