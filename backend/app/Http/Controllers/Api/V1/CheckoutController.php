<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Resources\OrderResource;
use App\Http\Resources\PaymentResource;
use App\Models\ChildProfile;
use App\Models\Cohort;
use App\Models\Order;
use App\Models\Payment;
use App\Services\ChildCourseService;
use App\Services\Payments\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class CheckoutController extends Controller
{
    public function __construct(private PaymentService $payments) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        return OrderResource::collection(
            $request->user()->orders()->with(['course', 'cohort', 'invoice', 'childProfile'])->latest()->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cohort_id' => ['required', 'exists:cohorts,id'],
            'child_id' => ['nullable', 'integer'],
        ]);

        // A parent paying for their child: the seat goes to the child (consent and kids mode needed).
        $child = null;
        if (isset($data['child_id'])) {
            $child = ChildProfile::query()->findOrFail($data['child_id']);
            Gate::authorize('view', $child);
            abort_unless(app(ChildCourseService::class)->canAdd($child), 404);
        }

        $order = $this->payments->createOrder($request->user(), Cohort::findOrFail($data['cohort_id']), $child);

        return (new OrderResource($order->load(['course', 'cohort', 'childProfile'])))->response()->setStatusCode(201);
    }

    public function show(Request $request, Order $order): OrderResource
    {
        $this->authorizeOwner($request, $order);

        return new OrderResource($order->load(['course', 'cohort.tutor', 'invoice', 'childProfile']));
    }

    /**
     * Starts an Alinma Pay hosted checkout. The app opens `checkout_url` in the system browser
     * (required for Apple Pay) and polls GET /payments/{id} after the deep-link return.
     */
    public function checkout(Request $request, Order $order): PaymentResource
    {
        $this->authorizeOwner($request, $order);

        $data = $request->validate([
            'method' => ['nullable', Rule::enum(PaymentMethod::class)],
            'return_url' => ['nullable', 'string', 'max:500'],
        ]);

        $payment = $this->payments->startCheckout(
            $order,
            isset($data['method']) ? PaymentMethod::from($data['method']) : null,
            route('checkout.return', ['order' => $order->number, 'app_return' => $data['return_url'] ?? null]),
            route('checkout.show', ['order' => $order->number]),
        );

        return new PaymentResource($payment->load('order'));
    }

    public function payment(Request $request, Payment $payment): PaymentResource
    {
        $this->authorizeOwner($request, $payment->order);

        return new PaymentResource($this->payments->syncFromGateway($payment)->load('order'));
    }

    private function authorizeOwner(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
