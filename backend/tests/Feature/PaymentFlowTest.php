<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\InvoiceType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\InvoiceService;
use App\Services\Payments\Gateways\SandboxGateway;
use App\Services\RefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.payments.gateway' => 'sandbox']);
    }

    public function test_learner_can_order_and_receive_hosted_checkout_url(): void
    {
        $cohort = $this->createCohort(price: '1200.00');
        $user = User::factory()->student()->create();

        $order = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/orders', ['cohort_id' => $cohort->id])
            ->assertCreated()
            ->assertJsonPath('data.subtotal', '1200.00')
            ->assertJsonPath('data.vat_amount', '180.00')
            ->assertJsonPath('data.total', '1380.00')
            ->json('data.number');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/orders/{$order}/checkout", ['method' => 'mada'])
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.gateway', 'sandbox')
            ->assertJsonPath('data.amount', '1380.00');

        $this->assertNotNull(Payment::first()->checkout_url);
    }

    public function test_captured_webhook_enrolls_learner_issues_invoice_and_joins_chat(): void
    {
        [$user, $order, $payment] = $this->pendingPayment();

        $this->sendSandboxWebhook($payment, approved: true)->assertOk();

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame(PaymentStatus::Captured, $payment->refresh()->status);
        $this->assertSame(EnrollmentStatus::Active, $order->enrollment->status);
        $this->assertTrue($user->isEnrolledIn($order->cohort));
        $this->assertTrue($order->cohort->conversation->hasParticipant($user));

        $invoice = $order->invoice;
        $this->assertNotNull($invoice);
        $this->assertMatchesRegularExpression('/^INV-\d{4}-000001$/', $invoice->number);
        $this->assertSame('1150.00', (string) $invoice->total);

        $qr = app(InvoiceService::class)->decodeZatcaQr($invoice->zatca_qr);
        $this->assertSame(config('lisan.seller.vat_number'), $qr[2]);
        $this->assertSame('1150.00', $qr[4]);
        $this->assertSame('150.00', $qr[5]);
    }

    public function test_webhook_with_invalid_signature_is_rejected(): void
    {
        [, $order, $payment] = $this->pendingPayment();
        $payload = app(SandboxGateway::class)->buildNotification($payment, true, PaymentMethod::Visa)['payload'];

        $this->call('POST', '/webhooks/payments/sandbox', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SANDBOX_SIGNATURE' => 'forged',
        ], json_encode($payload))->assertUnauthorized();

        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_duplicate_webhooks_are_idempotent(): void
    {
        [, $order, $payment] = $this->pendingPayment();
        $notification = app(SandboxGateway::class)->buildNotification($payment, true, PaymentMethod::Mada);

        foreach (range(1, 3) as $attempt) {
            $this->postSigned($notification)->assertOk();
        }

        $this->assertSame(1, Invoice::count());
        $this->assertDatabaseCount('payment_webhook_events', 1);
        $this->assertSame(OrderStatus::Paid, $order->refresh()->status);
    }

    public function test_amount_mismatch_does_not_mark_order_paid(): void
    {
        [, $order, $payment] = $this->pendingPayment();
        $gateway = app(SandboxGateway::class);
        $notification = $gateway->buildNotification($payment, true, PaymentMethod::Visa);
        $notification['payload']['amount'] = '1.00';
        $notification['signature'] = $gateway->sign(json_encode($notification['payload']));

        $this->postSigned($notification)->assertOk();

        $this->assertSame(PaymentStatus::Failed, $payment->refresh()->status);
        $this->assertSame('Amount mismatch', $payment->failure_reason);
        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
    }

    public function test_declined_payment_keeps_order_pending_for_retry(): void
    {
        [, $order, $payment] = $this->pendingPayment();

        $this->sendSandboxWebhook($payment, approved: false)->assertOk();

        $this->assertSame(PaymentStatus::Failed, $payment->refresh()->status);
        $this->assertSame(OrderStatus::Pending, $order->refresh()->status);
        $this->assertDatabaseCount('enrollments', 0);
    }

    public function test_full_refund_issues_credit_note_and_revokes_enrollment(): void
    {
        [, $order, $payment] = $this->pendingPayment();
        $this->sendSandboxWebhook($payment, approved: true);
        $admin = User::factory()->admin()->create();

        $refund = app(RefundService::class)->refund($order->refresh(), '1150.00', 'Changed mind', $admin);

        $order->refresh();
        $this->assertSame(OrderStatus::Refunded, $order->status);
        $this->assertSame(EnrollmentStatus::Refunded, $order->enrollment->status);
        $this->assertSame(InvoiceType::CreditNote, $refund->creditNote->type);
        $this->assertSame('1150.00', (string) $refund->creditNote->total);
        $this->assertSame('150.00', (string) $refund->creditNote->vat_amount);
        $this->assertMatchesRegularExpression('/^CN-\d{4}-000001$/', $refund->creditNote->number);
    }

    public function test_partial_refund_marks_order_partially_refunded(): void
    {
        [, $order, $payment] = $this->pendingPayment();
        $this->sendSandboxWebhook($payment, approved: true);

        app(RefundService::class)->refund($order->refresh(), '575.00', null, User::factory()->admin()->create());

        $order->refresh();
        $this->assertSame(OrderStatus::PartiallyRefunded, $order->status);
        $this->assertSame('575.00', $order->refundableAmount());
        $this->assertSame(EnrollmentStatus::Active, $order->enrollment->status);
    }

    public function test_learner_cannot_see_another_learners_order(): void
    {
        [, $order] = $this->pendingPayment();

        $this->actingAs(User::factory()->student()->create(), 'sanctum')
            ->getJson("/api/v1/orders/{$order->number}")
            ->assertNotFound();
    }

    public function test_web_checkout_end_to_end_with_sandbox_page(): void
    {
        $cohort = $this->createCohort(price: '750.00');
        $user = User::factory()->student()->create();

        $this->actingAs($user)->post(route('checkout.start', $cohort))->assertRedirect();
        $order = Order::firstOrFail();

        $this->get(route('checkout.show', $order))->assertOk()->assertSee('862.50');

        $redirect = $this->post(route('checkout.pay', $order), ['method' => 'applepay', 'accept_terms' => '1'])
            ->assertRedirect()
            ->headers->get('Location');

        $this->get($redirect)->assertOk()->assertSee('TEST MODE');

        $payment = Payment::firstOrFail();
        $processUrl = URL::temporarySignedRoute('payments.sandbox.process', now()->addHour(), [
            'payment' => $payment->id,
            'return' => route('checkout.return', $order),
            'cancel' => route('checkout.show', $order),
        ]);

        $this->post($processUrl, ['method' => 'applepay', 'outcome' => 'approve'])
            ->assertRedirect(route('checkout.return', $order));

        $this->get(route('checkout.return', $order))->assertOk()->assertSee('enrolled', false);
        $this->assertTrue($user->isEnrolledIn($cohort));
        $this->assertSame(PaymentMethod::ApplePay, $payment->refresh()->method);
    }

    public function test_mobile_return_redirects_to_app_deep_link(): void
    {
        [, $order, $payment] = $this->pendingPayment();
        $this->sendSandboxWebhook($payment, approved: true);

        $this->get(route('checkout.return', ['order' => $order->number, 'app_return' => 'lisan://payment-result']))
            ->assertRedirect("lisan://payment-result?order={$order->number}&payment={$payment->id}&status=success");
    }

    public function test_return_url_rejects_untrusted_app_redirects(): void
    {
        [$user, $order] = $this->pendingPayment();

        $this->actingAs($user)
            ->get(route('checkout.return', ['order' => $order->number, 'app_return' => 'https://evil.example']))
            ->assertOk();
    }

    /**
     * @return array{0: User, 1: Order, 2: Payment}
     */
    private function pendingPayment(): array
    {
        $cohort = $this->createCohort(price: '1000.00');
        $user = User::factory()->student()->create();

        $number = $this->actingAs($user, 'sanctum')->postJson('/api/v1/orders', ['cohort_id' => $cohort->id])->json('data.number');
        $paymentId = $this->actingAs($user, 'sanctum')->postJson("/api/v1/orders/{$number}/checkout", ['method' => 'visa'])->json('data.id');

        return [$user, Order::where('number', $number)->firstOrFail(), Payment::findOrFail($paymentId)];
    }

    private function sendSandboxWebhook(Payment $payment, bool $approved): TestResponse
    {
        return $this->postSigned(app(SandboxGateway::class)->buildNotification($payment, $approved, PaymentMethod::Visa));
    }

    /**
     * @param  array{payload: array<string, mixed>, signature: string}  $notification
     */
    private function postSigned(array $notification): TestResponse
    {
        return $this->call('POST', '/webhooks/payments/sandbox', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SANDBOX_SIGNATURE' => $notification['signature'],
        ], json_encode($notification['payload']));
    }
}
