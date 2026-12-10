<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PricingPlan;
use App\Models\Scholarship;
use App\Models\User;
use App\Services\Payments\Gateways\SandboxGateway;
use App\Enums\PaymentMethod;
use App\Services\ScholarshipService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/**
 * F-098: free core, scholarships and plan tiers without prices. Scholarships are behind the scholarships flag (off by
 * default) and adults only; an award comes off the price before VAT; nothing to pay completes without the gateway.
 */
class ScholarshipTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.payments.gateway' => 'sandbox', 'lisan.features.scholarships' => true]);
    }

    private function adult(): User
    {
        return User::factory()->student()->create();
    }

    private function child(): User
    {
        $u = User::factory()->create(['role' => 'student']);
        $u->studentProfile()->updateOrCreate([], ['age_band' => '9-12']);

        return $u->fresh();
    }

    public function test_the_flag_is_off_by_default_and_closes_every_route(): void
    {
        config(['lisan.features.scholarships' => false]);
        $cohort = $this->createCohort(price: '1000.00');
        $user = $this->adult();

        $this->actingAs($user)->get(route('scholarships.show', $cohort->course))->assertNotFound();
        $this->actingAs($user, 'sanctum')->postJson("/api/v1/courses/{$cohort->course->slug}/scholarships")->assertNotFound();
        $this->actingAs($user)->get(route('courses.show', $cohort->course))->assertOk()->assertDontSee('data-scholarship-link', false);
    }

    public function test_an_adult_applies_once_per_course_with_a_short_optional_reason(): void
    {
        $cohort = $this->createCohort(price: '1000.00');
        $user = $this->adult();

        $this->actingAs($user)->get(route('courses.show', $cohort->course))->assertSee('data-scholarship-link', false);
        $this->actingAs($user)->post(route('scholarships.store', $cohort->course), ['reason' => str_repeat('a', 601)])->assertSessionHasErrors('reason');
        $this->actingAs($user)->post(route('scholarships.store', $cohort->course), ['reason' => 'Between jobs this year.'])->assertRedirect(route('scholarships.show', $cohort->course));
        $this->actingAs($user)->post(route('scholarships.store', $cohort->course))->assertSessionHasErrors('course');

        $this->assertSame(1, Scholarship::count());
        $this->assertTrue(AuditLog::where('action', 'scholarship.applied')->exists());
        $this->actingAs($user)->get(route('scholarships.show', $cohort->course))->assertOk()->assertSee('data-scholarship-status="pending"', false);
    }

    public function test_children_cannot_apply_and_free_courses_need_no_scholarship(): void
    {
        $paid = $this->createCohort(price: '1000.00');
        $free = $this->createCohort(price: '0.00');

        $this->actingAs($this->child(), 'sanctum')->postJson("/api/v1/courses/{$paid->course->slug}/scholarships")->assertForbidden();
        $this->actingAs($this->adult(), 'sanctum')->postJson("/api/v1/courses/{$free->course->slug}/scholarships")->assertUnprocessable();
    }

    public function test_only_an_administrator_decides_and_every_decision_is_logged(): void
    {
        $cohort = $this->createCohort(price: '1000.00');
        $s = app(ScholarshipService::class)->apply($this->adult(), $cohort->course, null);

        try {
            app(ScholarshipService::class)->award($s, User::factory()->tutor()->create(), 50);
            $this->fail('a teacher could award');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(403, $e->getStatusCode());
        }

        $admin = User::factory()->admin()->create();
        $this->expectException(ValidationException::class);
        try {
            app(ScholarshipService::class)->award($s, $admin, 0);
        } finally {
            app(ScholarshipService::class)->award($s->fresh(), $admin, 40, 'criteria A');
            $this->assertSame(Scholarship::AWARDED, $s->fresh()->status);
            $this->assertTrue(AuditLog::where('action', 'scholarship.awarded')->exists());
        }
    }

    public function test_an_award_comes_off_before_vat_and_is_used_when_the_order_is_paid(): void
    {
        $cohort = $this->createCohort(price: '1000.00');
        $user = $this->adult();
        $service = app(ScholarshipService::class);
        $s = $service->apply($user, $cohort->course, null);

        // An order started before the award is replaced by one with the discount.
        $first = $this->actingAs($user, 'sanctum')->postJson('/api/v1/orders', ['cohort_id' => $cohort->id])->json('data.number');
        $service->award($s, User::factory()->admin()->create(), 25);

        $number = $this->actingAs($user, 'sanctum')->postJson('/api/v1/orders', ['cohort_id' => $cohort->id])
            ->assertCreated()
            ->assertJsonPath('data.list_price', '1000.00')
            ->assertJsonPath('data.discount_amount', '250.00')
            ->assertJsonPath('data.scholarship_percent', 25)
            ->assertJsonPath('data.subtotal', '750.00')
            ->assertJsonPath('data.vat_amount', '112.50')
            ->assertJsonPath('data.total', '862.50')
            ->json('data.number');
        $this->assertNotSame($first, $number);
        $this->assertSame(OrderStatus::Cancelled, Order::where('number', $first)->first()->status);

        $order = Order::where('number', $number)->firstOrFail();
        $this->actingAs($user)->get(route('checkout.show', $order))->assertOk()->assertSee('data-scholarship-discount', false);

        $paymentId = $this->actingAs($user, 'sanctum')->postJson("/api/v1/orders/{$number}/checkout", ['method' => 'visa'])->json('data.id');
        $n = app(SandboxGateway::class)->buildNotification(Payment::findOrFail($paymentId), true, PaymentMethod::Visa);
        $this->call('POST', '/webhooks/payments/sandbox', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_SANDBOX_SIGNATURE' => $n['signature']], json_encode($n['payload']))->assertOk();

        $this->assertSame(Scholarship::USED, $s->fresh()->status);
        $this->assertSame($order->id, $s->fresh()->order_id);
        $this->assertSame('750.00', (string) Invoice::where('order_id', $order->id)->firstOrFail()->subtotal);
    }

    public function test_nothing_to_pay_enrols_at_once_without_the_gateway_or_an_invoice(): void
    {
        $free = $this->createCohort(price: '0.00');
        $user = $this->adult();

        $this->actingAs($user)->get(route('courses.show', $free->course))->assertSee(__('Free'));
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/orders', ['cohort_id' => $free->id])
            ->assertCreated()->assertJsonPath('data.status', 'paid')->assertJsonPath('data.total', '0.00');
        $this->assertSame(EnrollmentStatus::Active, $user->enrollments()->firstOrFail()->status);

        // A full scholarship works the same way.
        $paid = $this->createCohort(price: '900.00');
        $other = $this->adult();
        $s = app(ScholarshipService::class)->apply($other, $paid->course, null);
        app(ScholarshipService::class)->award($s, User::factory()->admin()->create(), 100);
        $order = app(\App\Services\Payments\PaymentService::class)->createOrder($other, $paid);

        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame(Scholarship::USED, $s->fresh()->status);
        $this->assertSame(0, Payment::count());
        $this->assertSame(0, Invoice::count());
    }

    public function test_a_learner_withdraws_only_their_own_request(): void
    {
        $cohort = $this->createCohort(price: '1000.00');
        $owner = $this->adult();
        $s = app(ScholarshipService::class)->apply($owner, $cohort->course, null);

        $this->actingAs($this->adult(), 'sanctum')->postJson("/api/v1/scholarships/{$s->id}/withdraw")->assertNotFound();
        $this->actingAs($owner, 'sanctum')->postJson("/api/v1/scholarships/{$s->id}/withdraw")->assertOk()->assertJsonPath('data.status', 'withdrawn');
        $this->actingAs($owner, 'sanctum')->getJson('/api/v1/scholarships')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_plans_exist_without_prices_and_cannot_go_on_sale_without_one(): void
    {
        $this->assertSame(['family', 'individual', 'school'], PricingPlan::orderBy('code')->pluck('code')->all());
        $this->assertSame(0, PricingPlan::whereNotNull('price')->count());
        $this->assertSame(0, PricingPlan::where('is_active', true)->count());

        $this->expectException(ValidationException::class);
        PricingPlan::where('code', 'family')->firstOrFail()->update(['is_active' => true]);
    }

    public function test_admin_screens_open(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get('/admin/scholarships')->assertOk();
        $this->actingAs($admin)->get('/admin/plans')->assertOk();
    }
}
