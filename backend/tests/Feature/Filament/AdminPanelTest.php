<?php

namespace Tests\Feature\Filament;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\RefundStatus;
use App\Filament\Resources\Cohorts\Pages\ViewCohort;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Models\Cohort;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\Data\GatewayNotification;
use App\Services\Payments\PaymentService;
use Database\Seeders\DemoSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['lisan.payments.gateway' => 'sandbox']);
        Filament::setCurrentPanel('admin');
    }

    private function admin(): User
    {
        return User::factory()->admin()->create();
    }

    /** Create an order for a fresh learner and capture it through the sandbox pipeline. */
    private function paidOrder(): Order
    {
        $cohort = $this->createCohort(price: '1000.00');
        $learner = User::factory()->student()->create();
        $payments = app(PaymentService::class);

        $order = $payments->createOrder($learner, $cohort);
        $payment = $order->payments()->create([
            'gateway' => 'sandbox',
            'gateway_reference' => 'SBX-'.Str::upper(Str::random(12)),
            'amount' => $order->total,
            'currency' => 'SAR',
            'status' => PaymentStatus::Pending,
        ]);

        $payments->apply($payment, new GatewayNotification(
            eventId: 'test_'.$payment->id,
            reference: $payment->gateway_reference,
            status: PaymentStatus::Captured,
            signatureValid: true,
            paymentId: $payment->id,
            method: PaymentMethod::Mada,
            cardBrand: 'mada',
            cardLast4: '4242',
            amount: (string) $order->total,
        ));

        return $order->refresh();
    }

    /** @return array<string, array{string}> */
    public static function adminPages(): array
    {
        return collect([
            'dashboard' => '/admin',
            'users' => '/admin/users',
            'users create' => '/admin/users/create',
            'tracks' => '/admin/tracks',
            'courses' => '/admin/courses',
            'courses create' => '/admin/courses/create',
            'lessons' => '/admin/lessons',
            'cohorts' => '/admin/cohorts',
            'cohorts create' => '/admin/cohorts/create',
            'enrollments' => '/admin/enrollments',
            'live sessions' => '/admin/live-sessions',
            'live sessions create' => '/admin/live-sessions/create',
            'orders' => '/admin/orders',
            'payments' => '/admin/payments',
            'invoices' => '/admin/invoices',
            'refunds' => '/admin/refunds',
            'webhook events' => '/admin/payment-webhook-events',
            'feature flags' => '/admin/feature-flag-audits',
        ])->map(fn (string $url): array => [$url])->all();
    }

    #[DataProvider('adminPages')]
    public function test_admin_can_load_each_page_with_demo_data(string $url): void
    {
        $this->seed(DemoSeeder::class);

        $this->actingAs(User::where('email', 'admin@lisan.test')->firstOrFail())
            ->get($url)
            ->assertOk();
    }

    public function test_admin_can_load_record_pages_with_demo_data(): void
    {
        $this->seed(DemoSeeder::class);
        $this->actingAs(User::where('email', 'admin@lisan.test')->firstOrFail());

        $order = Order::query()->firstOrFail();
        $cohort = Cohort::query()->firstOrFail();

        $this->get("/admin/orders/{$order->number}")->assertOk()->assertSee($order->number);
        $this->get("/admin/cohorts/{$cohort->id}")->assertOk();
        $this->get("/admin/cohorts/{$cohort->id}/edit")->assertOk();
        $this->get("/admin/courses/{$cohort->course->slug}/edit")->assertOk();
        $this->get('/admin/payments/'.Payment::query()->value('id'))->assertOk();
        $this->get('/admin/invoices/'.Invoice::query()->value('number'))->assertOk();
        $this->get('/admin/users/'.User::where('email', 'tutor.omar@lisan.test')->value('id').'/edit')->assertOk();
    }

    public function test_admin_pages_render_in_arabic_rtl(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin?lang=ar')
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('lang="ar"', false);
    }

    public function test_feature_flag_screen_renders_in_arabic_rtl(): void
    {
        $this->actingAs($this->admin())
            ->get('/admin/feature-flag-audits?lang=ar')
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('مفاتيح الميزات')
            ->assertSee('تغيير مفتاح');
    }

    public function test_login_page_loads_with_language_switcher(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('عربي');
        $this->get('/tutor/login')->assertOk();
    }

    public function test_tutor_cannot_access_admin_panel(): void
    {
        $tutor = User::factory()->tutor()->create();

        $this->actingAs($tutor)->get('/admin')->assertForbidden();
        $this->actingAs($tutor)->get('/admin/orders')->assertForbidden();
    }

    public function test_student_and_guest_cannot_access_admin_panel(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');

        $this->actingAs(User::factory()->student()->create())->get('/admin')->assertForbidden();
    }

    public function test_refund_action_refunds_a_paid_order_and_issues_credit_note(): void
    {
        $order = $this->paidOrder();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->actingAs($admin = $this->admin());

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->assertActionVisible('refund')
            ->callAction('refund', data: ['amount' => '100.00', 'reason' => 'Goodwill'])
            ->assertHasNoActionErrors()
            ->assertNotified();

        $order->refresh();
        $this->assertSame(OrderStatus::PartiallyRefunded, $order->status);
        $this->assertSame('100.00', (string) $order->refunded_amount);

        $refund = $order->refunds()->sole();
        $this->assertSame(RefundStatus::Completed, $refund->status);
        $this->assertSame('Goodwill', $refund->reason);
        $this->assertTrue($refund->processor->is($admin));
        $this->assertNotNull($refund->credit_note_id);
    }

    public function test_refund_action_defaults_to_full_refundable_amount(): void
    {
        $order = $this->paidOrder();
        $this->actingAs($this->admin());

        Livewire::test(ListOrders::class)
            ->mountAction(TestAction::make('refund')->table($order))
            ->assertSchemaStateSet(['amount' => $order->refundableAmount()])
            ->callMountedAction()
            ->assertHasNoActionErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::Refunded, $order->status);
        $this->assertSame(PaymentStatus::Refunded, $order->payments()->sole()->status);
    }

    public function test_refund_above_refundable_amount_is_rejected(): void
    {
        $order = $this->paidOrder();
        $this->actingAs($this->admin());

        Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])
            ->callAction('refund', data: ['amount' => '99999.00'])
            ->assertHasActionErrors(['amount']);

        $this->assertSame(0, $order->refunds()->count());
        $this->assertSame(OrderStatus::Paid, $order->refresh()->status);
    }

    public function test_payments_can_be_marked_reconciled(): void
    {
        $order = $this->paidOrder();
        $payment = $order->payments()->sole();
        $this->actingAs($this->admin());

        Livewire::test(ListPayments::class)
            ->assertCanSeeTableRecords([$payment])
            ->callAction(TestAction::make('markReconciled')->table($payment));

        $this->assertNotNull($payment->refresh()->reconciled_at);
    }

    public function test_generate_weekly_sessions_action_creates_sessions(): void
    {
        $cohort = $this->createCohort();
        $this->actingAs($this->admin());

        Livewire::test(ViewCohort::class, ['record' => $cohort->getRouteKey()])
            ->callAction('generateSessions')
            ->assertNotified();

        $this->assertSame((int) $cohort->course->duration_weeks, $cohort->liveSessions()->count());
    }
}
