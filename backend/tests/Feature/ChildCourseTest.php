<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\ChildProfile;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\ConsentService;
use App\Services\Payments\Gateways\SandboxGateway;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/**
 * A parent adds a course for their child (owner decision 2026-12-13): the parent picks a course and group, pays at the
 * usual checkout, and the seat goes to the child's learner account. The order and invoice are the parent's.
 */
class ChildCourseTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'lisan.payments.gateway' => 'sandbox',
            'lisan.features.kids_mode' => true,
            'lisan.features.kids_handover' => true,
        ]);
    }

    /** @return array{0: User, 1: ChildProfile} */
    private function family(bool $consent = true): array
    {
        $parent = User::factory()->parent()->create();
        $child = ChildProfile::factory()->create(['guardian_id' => $parent->id, 'nickname' => 'Mustufa', 'age_band' => '9-12']);
        if ($consent) {
            app(ConsentService::class)->give($child, $parent, config('lisan.consent.version'));
        }

        return [$parent, $child];
    }

    private function pay(Order $order, User $buyer): void
    {
        $paymentId = $this->actingAs($buyer, 'sanctum')->postJson("/api/v1/orders/{$order->number}/checkout", ['method' => 'visa'])->json('data.id');
        $notification = app(SandboxGateway::class)->buildNotification(Payment::findOrFail($paymentId), true, PaymentMethod::Visa);
        $this->call('POST', '/webhooks/payments/sandbox', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SANDBOX_SIGNATURE' => $notification['signature'],
        ], json_encode($notification['payload']))->assertOk();
    }

    public function test_a_parent_picks_a_course_on_the_website_and_the_paid_seat_goes_to_the_child(): void
    {
        $cohort = $this->createCohort(price: '600.00');
        [$parent, $child] = $this->family();

        $this->actingAs($parent)->get(route('parent.children.show', $child))->assertOk()->assertSee('Add a course');
        $this->get(route('parent.children.courses', $child))->assertOk()->assertSee('Business Arabic Foundations')->assertSee('Test cohort');

        $response = $this->post(route('parent.children.courses.store', $child), ['cohort_id' => $cohort->id]);
        $order = Order::query()->sole();
        $response->assertRedirect(route('checkout.show', $order));
        $this->assertSame($parent->id, $order->user_id);
        $this->assertSame($child->id, $order->child_profile_id);
        $this->get(route('checkout.show', $order))->assertOk()->assertSee('For Mustufa');

        $this->pay($order, $parent);

        $order->refresh();
        $learner = User::query()->findOrFail($child->fresh()->learner_id);
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame($learner->id, $order->enrollment->user_id);
        $this->assertSame(EnrollmentStatus::Active, $order->enrollment->status);
        $this->assertFalse($parent->isEnrolledIn($cohort));
        $this->assertSame($parent->id, $order->invoice->user_id, 'the invoice is the parent\'s');
        $this->assertFalse((bool) $cohort->conversation?->hasParticipant($learner), 'children never join the group chat');

        $this->actingAs($parent)->get(route('checkout.show', $order))->assertRedirect(route('parent.children.show', $child));
        $this->get(route('parent.children.show', $child))->assertSee('Business Arabic Foundations');
        $this->get(route('parent.children.courses', $child))->assertDontSee('choose-group-'.$cohort->id);

        // In kids mode the course is today's adventure.
        $this->actingAs($parent, 'web')->post(route('parent.children.kids', $child));
        $this->get(route('kids.home'))->assertOk()->assertSee('Lesson 1')->assertDontSee('No lesson waiting');
    }

    public function test_the_app_lists_courses_and_orders_one_for_the_child(): void
    {
        $cohort = $this->createCohort(price: '600.00');
        [$parent, $child] = $this->family();

        $this->actingAs($parent, 'sanctum')->getJson("/api/v1/children/{$child->id}/courses")
            ->assertOk()
            ->assertJsonPath('data.can_add', true)
            ->assertJsonPath('data.enrolled', [])
            ->assertJsonPath('data.available.0.groups.0.id', $cohort->id);

        $this->postJson('/api/v1/orders', ['cohort_id' => $cohort->id, 'child_id' => $child->id])
            ->assertCreated()
            ->assertJsonPath('data.child.nickname', 'Mustufa')
            ->assertJsonPath('data.total', '690.00');

        $this->pay(Order::query()->sole(), $parent);
        $this->actingAs($parent, 'sanctum')->getJson("/api/v1/children/{$child->id}/courses")
            ->assertJsonPath('data.enrolled.0.course', 'Business Arabic Foundations')
            ->assertJsonPath('data.available.0.groups', []);
    }

    public function test_add_a_course_in_kids_mode_goes_through_the_parents_password_to_the_course_picker(): void
    {
        $this->createCohort();
        [$parent, $child] = $this->family();
        $parent->forceFill(['password' => 'parent-pass-123'])->save();
        $this->actingAs($parent)->post(route('parent.children.kids', $child));

        $this->get(route('kids.home'))->assertOk()->assertSee('data-testid="kids-add-course"', false);
        $this->actingAs(User::query()->findOrFail($child->fresh()->learner_id), 'sanctum')
            ->getJson('/api/v1/kids/home')->assertJsonPath('data.add_course', true)->assertJsonPath('data.child_id', $child->id);

        $this->get(route('kids.grown-ups', ['then' => 'add-course']))->assertOk()->assertSee('choose a course for Mustufa');
        $this->post(route('kids.grown-ups.exit'), ['password' => 'parent-pass-123', 'then' => 'add-course'])
            ->assertRedirect(route('parent.children.courses', $child));
        $this->assertAuthenticatedAs($parent, 'web');
    }

    public function test_no_course_without_consent_or_for_another_parents_child_or_with_the_flags_off(): void
    {
        $cohort = $this->createCohort();
        [$parent, $child] = $this->family(consent: false);

        $this->actingAs($parent)->get(route('parent.children.show', $child))->assertOk()->assertDontSee('Add a course');
        $this->get(route('parent.children.courses', $child))->assertNotFound();
        $this->actingAs($parent, 'sanctum')->postJson('/api/v1/orders', ['cohort_id' => $cohort->id, 'child_id' => $child->id])->assertNotFound();

        [, $otherChild] = $this->family();
        $this->actingAs($parent)->get(route('parent.children.courses', $otherChild))->assertForbidden();
        $this->actingAs($parent, 'sanctum')->postJson('/api/v1/orders', ['cohort_id' => $cohort->id, 'child_id' => $otherChild->id])->assertForbidden();

        config(['lisan.features.kids_handover' => false]);
        [$parent2, $child2] = $this->family();
        $this->actingAs($parent2)->get(route('parent.children.courses', $child2))->assertNotFound();
        $this->assertSame(0, Order::query()->count());
    }
}
