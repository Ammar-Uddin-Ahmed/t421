<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\LessonPhrase;
use App\Models\OfflineEvent;
use App\Models\PhraseVariant;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** Offline packs (F-096): course packs for the phone and progress sent back later, applied once, by the same rules. */
class OfflinePacksTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    private User $learner;

    private Enrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();
        config(['lisan.features.offline_packs' => true]);
        $this->learner = User::factory()->create();
        $this->learner->studentProfile()->create(['age_band' => '18+']);
        $this->enrollment = $this->enroll($this->learner, $this->createCohort('pro'));
    }

    private function enroll(User $user, Cohort $cohort): Enrollment
    {
        return Enrollment::create([
            'user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now(),
        ]);
    }

    private function lessons()
    {
        return $this->enrollment->course->lessons()->orderBy('sort')->get();
    }

    public function test_packs_are_off_by_default(): void
    {
        config(['lisan.features.offline_packs' => false]);
        $this->actingAs($this->learner)->getJson('/api/v1/offline/packs')->assertNotFound();
    }

    public function test_a_learner_lists_and_downloads_a_pack_with_text_and_reviewed_phrases_only(): void
    {
        $lesson = $this->lessons()->first();
        $lesson->update(['content_en' => 'Lesson one text']);
        $reviewed = LessonPhrase::factory()->create(['lesson_id' => $lesson->id, 'meaning_en' => 'Good morning']);
        PhraseVariant::factory()->published(User::factory()->admin()->create())->create(['lesson_phrase_id' => $reviewed->id, 'text_ar' => 'عبارة']);
        $draft = LessonPhrase::factory()->create(['lesson_id' => $lesson->id, 'meaning_en' => 'Draft only']);
        PhraseVariant::factory()->create(['lesson_phrase_id' => $draft->id]);

        $list = $this->actingAs($this->learner)->getJson('/api/v1/offline/packs')->assertOk()
            ->assertJsonPath('data.0.enrollment_id', $this->enrollment->id)->assertJsonPath('data.0.lessons', 2)->json('data.0');

        $pack = $this->actingAs($this->learner)->getJson("/api/v1/offline/packs/{$this->enrollment->id}")->assertOk()
            ->assertJsonPath('data.version', $list['version'])
            ->assertJsonPath('data.lessons.0.content', 'Lesson one text')
            ->assertJsonCount(1, 'data.lessons.0.phrases')
            ->assertJsonPath('data.lessons.0.phrases.0.meaning', 'Good morning')
            ->json('data');
        $this->assertArrayNotHasKey('video_url', $pack['lessons'][0]);

        $lesson->update(['content_en' => 'Lesson one text, corrected']);
        $this->assertNotSame($list['version'], $this->actingAs($this->learner)->getJson('/api/v1/offline/packs')->json('data.0.version'), 'A content change makes a new version.');
    }

    public function test_another_learners_pack_is_not_served(): void
    {
        $other = User::factory()->create();
        $this->actingAs($other)->getJson("/api/v1/offline/packs/{$this->enrollment->id}")->assertNotFound();
    }

    public function test_a_lesson_finished_offline_is_applied_once_and_earns_points_like_online(): void
    {
        $lesson = $this->lessons()->first();
        $event = ['id' => (string) Str::uuid(), 'type' => 'lesson_complete', 'enrollment_id' => $this->enrollment->id, 'lesson_id' => $lesson->id, 'occurred_at' => now()->subHour()->toIso8601String()];

        $this->actingAs($this->learner)->postJson('/api/v1/offline/sync', ['events' => [$event]])->assertOk()->assertJsonPath('data.0.result', 'applied');
        $points = $this->learner->studentProfile->fresh()->total_points;
        $this->assertGreaterThan(0, $points);
        $this->assertTrue($this->enrollment->completedLessons()->where('lessons.id', $lesson->id)->exists());

        $this->actingAs($this->learner)->postJson('/api/v1/offline/sync', ['events' => [$event]])->assertOk()->assertJsonPath('data.0.result', 'applied');
        $this->assertSame($points, $this->learner->studentProfile->fresh()->total_points, 'Sending the same event again changes nothing.');
        $this->assertSame(1, OfflineEvent::query()->count());
    }

    public function test_events_for_someone_elses_lesson_or_unknown_types_are_rejected(): void
    {
        $other = $this->enroll(User::factory()->create(), $this->createCohort('pro'));
        $result = $this->actingAs($this->learner)->postJson('/api/v1/offline/sync', ['events' => [
            ['id' => (string) Str::uuid(), 'type' => 'lesson_complete', 'enrollment_id' => $other->id, 'lesson_id' => $other->course->lessons()->first()->id],
            ['id' => (string) Str::uuid(), 'type' => 'award_me_points'],
        ]])->assertOk()->json('data');

        $this->assertSame(['rejected', 'rejected'], array_column($result, 'result'));
        $this->actingAs($this->learner)->postJson('/api/v1/offline/sync', ['events' => [['id' => 'not-a-uuid', 'type' => 'lesson_complete']]])->assertUnprocessable();
    }
}
