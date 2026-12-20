<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\ExpertBooking;
use App\Models\ExpertSlot;
use App\Models\User;
use App\Services\ExpertBookingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** F-110 expert booking: teachers offer free times, adults request them, the teacher confirms or declines. */
class ExpertBookingTest extends TestCase
{
    use RefreshDatabase;

    private User $expert;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.expert_booking' => true]);
        $this->expert = User::factory()->tutor()->create(['name' => 'Expert Teacher']);
    }

    private function service(): ExpertBookingService
    {
        return app(ExpertBookingService::class);
    }

    private function adult(): User
    {
        $user = User::factory()->create();
        $user->studentProfile()->create(['age_band' => '18+']);

        return $user;
    }

    private function child(): User
    {
        $user = User::factory()->create();
        $user->studentProfile()->create(['age_band' => '9-12']);

        return $user;
    }

    private function slot(?string $app = null, string $when = '+2 days'): ExpertSlot
    {
        return $this->service()->offer($this->expert, now()->modify($when)->startOfHour(), 30, $app)[0];
    }

    public function test_the_feature_is_off_by_default_and_closed_to_child_accounts(): void
    {
        $this->slot();
        config(['lisan.features.expert_booking' => false]);
        $this->actingAs($this->adult())->getJson('/api/v1/experts')->assertNotFound();

        config(['lisan.features.expert_booking' => true]);
        $this->actingAs($this->child())->getJson('/api/v1/experts')->assertForbidden();

        $this->expectException(AuthorizationException::class);
        $this->service()->request($this->child(), $this->slot(when: '+3 days'), 'A question about verbs');
    }

    public function test_an_expert_offers_weekly_times_and_overlaps_are_refused(): void
    {
        $slots = $this->service()->offer($this->expert, now()->addDay()->setTime(18, 0), 30, 'pro', 4);
        $this->assertCount(4, $slots);
        $this->assertSame(now()->addDay()->addWeeks(3)->setTime(18, 0)->toDateTimeString(), $slots[3]->starts_at->toDateTimeString());

        $this->expectException(ValidationException::class);
        $this->service()->offer($this->expert, now()->addDay()->setTime(18, 15), 30, 'pro');
    }

    public function test_only_teachers_can_offer_times_and_only_in_the_future(): void
    {
        try {
            $this->service()->offer($this->adult(), now()->addDay(), 30, null);
            $this->fail('A learner offered a time.');
        } catch (AuthorizationException) {
            $this->addToAssertionCount(1);
        }

        $this->expectException(ValidationException::class);
        $this->service()->offer($this->expert, now()->subHour(), 30, null);
    }

    public function test_a_learner_requests_a_time_the_expert_confirms_and_both_can_join_in_the_window(): void
    {
        $learner = $this->adult();
        $slot = $this->slot('pro');

        $this->actingAs($learner)->getJson('/api/v1/experts', ['X-Lisan-App' => 'pro'])
            ->assertOk()->assertJsonPath('data.0.name', 'Expert Teacher')->assertJsonPath('data.0.open_slots', 1);
        $this->actingAs($learner)->getJson("/api/v1/experts/{$this->expert->id}/slots", ['X-Lisan-App' => 'pro'])
            ->assertOk()->assertJsonPath('data.0.id', $slot->id);

        $this->actingAs($learner)->postJson("/api/v1/expert-slots/{$slot->id}/book", ['topic' => 'Help with greetings'], ['X-Lisan-App' => 'pro'])
            ->assertCreated()->assertJsonPath('data.status', 'requested');
        $this->assertSame(ExpertSlot::HELD, $slot->fresh()->status);

        $booking = ExpertBooking::query()->firstOrFail();
        $this->service()->confirm($this->expert, $booking);
        $this->assertSame(ExpertSlot::BOOKED, $slot->fresh()->status);
        $this->assertStringStartsWith('https://'.config('lisan.live.jitsi_domain').'/Lisan-Expert-', $booking->fresh()->join_url);

        $this->actingAs($learner)->postJson("/api/v1/expert-bookings/{$booking->id}/join")->assertStatus(422);
        $this->travelTo($slot->starts_at->copy()->subMinutes(5));
        $this->actingAs($learner)->postJson("/api/v1/expert-bookings/{$booking->id}/join")->assertOk()->assertJsonPath('data.join_url', fn (string $url): bool => str_contains($url, 'Lisan-Expert-'));
        $this->actingAs($this->adult())->postJson("/api/v1/expert-bookings/{$booking->id}/join")->assertForbidden();
        $this->assertSame(1, AuditLog::query()->where('action', 'expert.booking.confirmed')->count());
    }

    public function test_a_held_time_cannot_be_requested_twice_and_a_decline_frees_it(): void
    {
        $slot = $this->slot();
        $first = $this->service()->request($this->adult(), $slot, 'First question');

        try {
            $this->service()->request($this->adult(), $slot->fresh(), 'Second question');
            $this->fail('A held time was requested twice.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $this->service()->decline($this->expert, $first, 'Not my subject');
        $this->assertSame(ExpertSlot::OPEN, $slot->fresh()->status);
        $this->assertSame('Not my subject', $first->fresh()->decline_reason);
        $this->assertSame('requested', $this->service()->request($this->adult(), $slot->fresh(), 'Second question')->status);
    }

    public function test_a_learner_may_have_three_requests_waiting_and_can_cancel_one(): void
    {
        $learner = $this->adult();
        $bookings = collect(['+1 day', '+2 days', '+3 days'])->map(fn (string $when) => $this->service()->request($learner, $this->slot(when: $when), 'A question'));

        try {
            $this->service()->request($learner, $this->slot(when: '+4 days'), 'One more');
            $this->fail('A fourth waiting request was accepted.');
        } catch (ValidationException) {
            $this->addToAssertionCount(1);
        }

        $this->actingAs($learner)->postJson("/api/v1/expert-bookings/{$bookings[0]->id}/cancel")->assertOk()->assertJsonPath('data.status', 'cancelled');
        $this->assertSame(ExpertSlot::OPEN, $bookings[0]->slot->fresh()->status);
        $this->actingAs($this->adult())->postJson("/api/v1/expert-bookings/{$bookings[1]->id}/cancel")->assertForbidden();
        $this->actingAs($learner)->getJson('/api/v1/me/expert-bookings')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_each_app_sees_its_own_and_shared_times_and_cannot_book_the_other_apps(): void
    {
        $quranOnly = $this->slot('quran');
        $this->slot(null, '+3 days');
        $learner = $this->adult();

        $this->actingAs($learner)->getJson("/api/v1/experts/{$this->expert->id}/slots", ['X-Lisan-App' => 'pro'])->assertOk()->assertJsonCount(1, 'data');
        $this->actingAs($learner)->getJson("/api/v1/experts/{$this->expert->id}/slots", ['X-Lisan-App' => 'quran'])->assertOk()->assertJsonCount(2, 'data');
        $this->actingAs($learner)->postJson("/api/v1/expert-slots/{$quranOnly->id}/book", ['topic' => 'Tajweed question'], ['X-Lisan-App' => 'pro'])->assertNotFound();
    }

    public function test_withdrawing_a_booked_time_cancels_the_booking_with_the_reason(): void
    {
        $slot = $this->slot();
        $booking = $this->service()->request($this->adult(), $slot, 'A question');
        $this->service()->confirm($this->expert, $booking);

        $this->service()->withdraw($this->expert, $slot->fresh(), 'I am unwell');
        $this->assertSame([ExpertBooking::CANCELLED, 'I am unwell'], [$booking->fresh()->status, $booking->fresh()->decline_reason]);
        $this->assertSame(ExpertSlot::CANCELLED, $slot->fresh()->status);

        $this->expectException(AuthorizationException::class);
        $this->service()->withdraw(User::factory()->tutor()->create(), $this->slot(when: '+5 days'), 'Not mine');
    }

    public function test_the_teacher_panel_lists_only_the_teachers_own_times(): void
    {
        $this->slot();
        $other = User::factory()->tutor()->create();
        $this->service()->offer($other, now()->addDays(2)->setTime(9, 0), 30, null);

        $this->actingAs($this->expert)->get('/tutor/expert-sessions')->assertOk();
        $this->assertSame(1, ExpertSlot::query()->where('expert_id', $this->expert->id)->count());
    }

    public function test_on_the_website_a_learner_books_a_time_sees_it_and_cancels_it(): void
    {
        $learner = $this->adult();
        $slot = $this->slot();

        $this->actingAs($learner)->get('/experts')->assertOk()->assertSee('Expert Teacher')->assertSee('No bookings yet.');
        $this->actingAs($learner)->get("/experts/{$this->expert->id}")->assertOk()->assertSee('Choose a time');

        $this->actingAs($learner)->post("/experts/{$this->expert->id}/book", ['slot_id' => $slot->id, 'topic' => 'Help with greetings'])
            ->assertRedirect('/experts')->assertSessionHas('status');
        $booking = ExpertBooking::query()->firstOrFail();
        $this->actingAs($learner)->get('/experts')->assertSee('Help with greetings')->assertSee('Waiting for the expert');

        // The same form sent twice (a double click) lands on the bookings page, not on an error, and makes no second request.
        $this->actingAs($learner)->post("/experts/{$this->expert->id}/book", ['slot_id' => $slot->id, 'topic' => 'Help with greetings'])
            ->assertRedirect('/experts')->assertSessionHasNoErrors();
        $this->assertSame(1, ExpertBooking::query()->count());
        $this->actingAs($this->adult())->post("/experts/{$this->expert->id}/book", ['slot_id' => $slot->id, 'topic' => 'Someone else'])->assertSessionHasErrors('slot');

        $this->actingAs($learner)->post("/expert-bookings/{$booking->id}/cancel")->assertRedirect('/experts');
        $this->assertSame(ExpertBooking::CANCELLED, $booking->fresh()->status);
    }

    public function test_the_website_pages_are_hidden_when_off_and_refused_to_children(): void
    {
        config(['lisan.features.expert_booking' => false]);
        $this->actingAs($this->adult())->get('/experts')->assertNotFound();

        config(['lisan.features.expert_booking' => true]);
        $this->actingAs($this->child())->get('/experts')->assertForbidden();
    }
}
