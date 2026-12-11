<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\Track;
use App\Models\User;
use App\Services\ChatService;
use App\Services\LiveSessionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

class LearningApiTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    public function test_learner_can_register_and_receive_token(): void
    {
        $track = Track::create(['code' => 'quran', 'slug' => 'quran', 'name_en' => 'Lisan Quran', 'name_ar' => 'لسان القرآن']);

        $this->postJson('/api/v1/auth/register', [
            'name' => 'Amina Yusuf',
            'email' => 'amina@example.com',
            'password' => 'secret-pass',
            'password_confirmation' => 'secret-pass',
            'locale' => 'ar',
            'age' => 34,
            'learner_type' => 'general',
            'preferred_track_id' => $track->id,
        ])->assertCreated()
            ->assertJsonStructure(['token', 'user' => ['id', 'role', 'locale']])
            ->assertJsonPath('user.role', 'student')
            ->assertJsonPath('user.profile.preferred_track_id', $track->id);
    }

    public function test_catalog_is_filtered_by_track(): void
    {
        $this->createCohort('pro');
        $this->createCohort('quran');

        $this->getJson('/api/v1/courses?track=quran')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.track.code', 'quran');
        $this->getJson('/api/v1/tracks')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_course_detail_is_localised_by_accept_language(): void
    {
        $cohort = $this->createCohort();

        $this->getJson('/api/v1/courses/'.$cohort->course->slug, ['Accept-Language' => 'ar'])
            ->assertOk()
            ->assertJsonPath('data.title', 'أساسيات العربية للأعمال')
            ->assertJsonCount(1, 'data.modules')
            ->assertJsonCount(1, 'data.cohorts');
    }

    public function test_enrolled_learner_can_complete_lessons_and_progress_updates(): void
    {
        [$user, $enrollment] = $this->enrolledLearner();
        $lesson = $enrollment->course->lessons()->first();

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/enrollments/{$enrollment->id}/lessons/{$lesson->id}/complete")
            ->assertOk()
            ->assertJsonPath('progress_percent', 50);

        $this->actingAs($user, 'sanctum')->getJson("/api/v1/enrollments/{$enrollment->id}")
            ->assertOk()
            ->assertJsonPath('data.modules.0.lessons.0.completed', true);
    }

    public function test_each_mobile_app_lists_only_its_own_tracks_enrollments(): void
    {
        $user = User::factory()->student()->create();
        foreach (['pro', 'quran'] as $trackCode) {
            $cohort = $this->createCohort($trackCode);
            Enrollment::create([
                'user_id' => $user->id,
                'course_id' => $cohort->course_id,
                'cohort_id' => $cohort->id,
                'status' => EnrollmentStatus::Active,
                'enrolled_at' => now(),
            ]);
        }

        $this->actingAs($user, 'sanctum')->getJson('/api/v1/enrollments', ['X-Lisan-App' => 'pro'])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.course.track.code', 'pro');
        $this->actingAs($user, 'sanctum')->getJson('/api/v1/enrollments', ['X-Lisan-App' => 'quran'])
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.course.track.code', 'quran');
    }

    public function test_non_enrolled_user_cannot_open_enrollment(): void
    {
        [, $enrollment] = $this->enrolledLearner();

        $this->actingAs(User::factory()->student()->create(), 'sanctum')
            ->getJson("/api/v1/enrollments/{$enrollment->id}")
            ->assertNotFound();
    }

    public function test_live_session_join_window(): void
    {
        config(['lisan.features.live_sessions' => true]); // the gate itself is covered by LiveSessionGateTest
        [$user, $enrollment] = $this->enrolledLearner();
        $live = app(LiveSessionService::class);

        $later = $live->schedule($enrollment->cohort, now()->addDay());
        $this->actingAs($user, 'sanctum')->postJson("/api/v1/live-sessions/{$later->id}/join")->assertStatus(409);

        $soon = $live->schedule($enrollment->cohort, now()->addMinutes(5));
        $this->actingAs($user, 'sanctum')->postJson("/api/v1/live-sessions/{$soon->id}/join")
            ->assertOk()
            ->assertJson(fn ($json) => $json->where('join_url', fn ($url) => str_starts_with($url, 'https://meet.jit.si/')));

        $this->assertDatabaseHas('session_attendances', ['live_session_id' => $soon->id, 'user_id' => $user->id]);

        $this->actingAs(User::factory()->student()->create(), 'sanctum')
            ->postJson("/api/v1/live-sessions/{$soon->id}/join")
            ->assertForbidden();
    }

    public function test_weekly_sessions_are_generated_for_course_duration(): void
    {
        $cohort = $this->createCohort();

        $created = app(LiveSessionService::class)->generateWeeklySessions($cohort);

        $this->assertSame(4, $created);
        $this->assertSame(0, app(LiveSessionService::class)->generateWeeklySessions($cohort));
        $this->assertTrue($cohort->liveSessions->every(fn ($s) => $s->starts_at->copy()->timezone('Asia/Riyadh')->dayOfWeek === 1));
    }

    public function test_chat_participants_can_message_and_outsiders_cannot(): void
    {
        [$user, $enrollment] = $this->enrolledLearner();
        $conversation = app(ChatService::class)->cohortConversation($enrollment->cohort);
        app(ChatService::class)->addParticipant($conversation, $user, 'student');

        $this->actingAs($user, 'sanctum')
            ->postJson("/api/v1/conversations/{$conversation->id}/messages", ['body' => 'السلام عليكم'])
            ->assertCreated()
            ->assertJsonPath('data.is_mine', true);

        $tutor = $enrollment->cohort->tutor;
        $this->actingAs($tutor, 'sanctum')->getJson('/api/v1/conversations')
            ->assertOk()
            ->assertJsonPath('data.0.unread_count', 1);

        $this->actingAs(User::factory()->student()->create(), 'sanctum')
            ->getJson("/api/v1/conversations/{$conversation->id}/messages")
            ->assertForbidden();
    }

    public function test_learner_can_open_direct_thread_with_tutor(): void
    {
        [$user, $enrollment] = $this->enrolledLearner();

        $first = $this->actingAs($user, 'sanctum')->postJson('/api/v1/conversations/direct', ['cohort_id' => $enrollment->cohort_id])
            ->assertSuccessful()->json('data.id');
        $second = $this->actingAs($user, 'sanctum')->postJson('/api/v1/conversations/direct', ['cohort_id' => $enrollment->cohort_id])
            ->json('data.id');

        $this->assertSame($first, $second);
    }

    /**
     * @return array{0: User, 1: Enrollment}
     */
    private function enrolledLearner(): array
    {
        $cohort = $this->createCohort();
        $user = User::factory()->student()->create();
        $enrollment = Enrollment::create([
            'user_id' => $user->id,
            'course_id' => $cohort->course_id,
            'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active,
            'enrolled_at' => now(),
        ]);

        return [$user, $enrollment];
    }
}
