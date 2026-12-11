<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\ReviewItem;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** F-040 spaced repetition: phrases join the queue when finished and come back on an SM-2 schedule. */
class ReviewTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    private function learnerWithPhrase(): array
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        Enrollment::create([
            'user_id' => $learner->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now(),
        ]);
        $lesson = $cohort->course->lessons()->orderBy('sort')->first();
        $phrase = LessonPhrase::factory()->create(['lesson_id' => $lesson->id, 'meaning_en' => 'Good morning']);
        PhraseVariant::factory()->published()->create(['lesson_phrase_id' => $phrase->id, 'text_ar' => 'صباح الخير']);

        return [$learner, $phrase, $cohort, $lesson];
    }

    public function test_a_finished_phrase_is_due_the_next_day_on_web_and_api(): void
    {
        [$learner, $phrase] = $this->learnerWithPhrase();

        $this->actingAs($learner)->postJson(route('api.v1.phrases.complete', $phrase))->assertOk();
        $this->actingAs($learner)->postJson(route('api.v1.phrases.complete', $phrase))->assertOk();
        $this->assertSame(1, ReviewItem::count());

        $this->actingAs($learner)->getJson(route('api.v1.reviews.index'))->assertOk()->assertJsonPath('data.due_count', 0);

        $this->travel(1)->days();
        $this->actingAs($learner)->getJson(route('api.v1.reviews.index'))->assertOk()
            ->assertJsonPath('data.due_count', 1)
            ->assertJsonPath('data.items.0.text_ar', 'صباح الخير')
            ->assertJsonPath('data.items.0.meaning', 'Good morning');

        $this->actingAs($learner)->get(route('review'))->assertOk()->assertSee('صباح الخير')->assertSee('Show the meaning')->assertSee('1 phrase to review');
    }

    public function test_grades_follow_sm2_and_again_brings_the_phrase_back_tomorrow(): void
    {
        [$learner, $phrase] = $this->learnerWithPhrase();
        $this->actingAs($learner)->postJson(route('api.v1.phrases.complete', $phrase));
        $item = ReviewItem::first();

        $this->travel(1)->days();
        $this->actingAs($learner)->postJson(route('api.v1.reviews.grade', $item), ['grade' => 'good'])->assertOk()->assertJsonPath('data.interval_days', 1);
        $this->travel(1)->days();
        $this->actingAs($learner)->postJson(route('api.v1.reviews.grade', $item), ['grade' => 'good'])->assertOk()->assertJsonPath('data.interval_days', 3);
        $this->travel(3)->days();
        $this->actingAs($learner)->postJson(route('api.v1.reviews.grade', $item), ['grade' => 'easy'])->assertOk();
        $this->assertGreaterThan(3, $item->fresh()->interval_days);

        $this->actingAs($learner)->post(route('review.grade', $item), ['grade' => 'again'])->assertRedirect(route('review'));
        $item->refresh();
        $this->assertSame(1, $item->interval_days);
        $this->assertSame(0, $item->repetitions);
        $this->assertSame(1, $item->lapses);
        $this->assertGreaterThanOrEqual(1.3, $item->ease);

        $this->actingAs($learner)->postJson(route('api.v1.reviews.grade', $item), ['grade' => 'perfect'])->assertUnprocessable();
    }

    public function test_others_cannot_grade_and_unpublished_or_unenrolled_phrases_are_not_shown(): void
    {
        [$learner, $phrase, $cohort] = $this->learnerWithPhrase();
        $this->actingAs($learner)->postJson(route('api.v1.phrases.complete', $phrase));
        $item = ReviewItem::first();

        $stranger = User::factory()->student()->create();
        $this->actingAs($stranger)->postJson(route('api.v1.reviews.grade', $item), ['grade' => 'good'])->assertNotFound();

        $this->travel(1)->days();
        PhraseVariant::query()->update(['status' => PhraseVariant::DRAFT]);
        $this->actingAs($learner)->getJson(route('api.v1.reviews.index'))->assertJsonPath('data.due_count', 0);

        PhraseVariant::query()->update(['status' => PhraseVariant::PUBLISHED]);
        Enrollment::query()->update(['status' => EnrollmentStatus::Cancelled]);
        $this->actingAs($learner)->getJson(route('api.v1.reviews.index'))->assertJsonPath('data.due_count', 0);
        $this->actingAs($learner)->get(route('review'))->assertOk()->assertSee('Nothing to review right now');
    }

    public function test_the_review_page_is_translated(): void
    {
        [$learner] = $this->learnerWithPhrase();
        $this->actingAs($learner)->get(route('review', ['lang' => 'ar']))->assertOk()
            ->assertSee('dir="rtl"', false)->assertSee('المراجعة')->assertSee('لا شيء للمراجعة الآن');
    }
}
