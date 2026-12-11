<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Filament\Tutor\Resources\ClassCompetitions\Pages\CreateClassCompetition;
use App\Filament\Tutor\Resources\ClassCompetitions\Pages\ListClassCompetitions;
use App\Models\ChildProfile;
use App\Models\ChildProgressEvent;
use App\Models\ClassCompetition;
use App\Models\Cohort;
use App\Models\Enrollment;
use App\Models\GuardianConsent;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\User;
use App\Services\ClassCompetitionService;
use App\Services\GamificationService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** Wave 2 engagement: badges (F-080), family challenges (F-082), class competitions (F-083), word match (F-086). */
class EngagementTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    private function enroll(User $user, Cohort $cohort): Enrollment
    {
        return Enrollment::create([
            'user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now(),
        ]);
    }

    /** Gives the lesson reviewed phrases (and one draft that must never be used). */
    private function phrases(Lesson $lesson, int $count = 3): void
    {
        $reviewer = User::factory()->admin()->create();
        foreach (['Good morning', 'Thank you', 'Where is the office?', 'See you tomorrow'] as $i => $meaning) {
            if ($i >= $count) {
                break;
            }
            $phrase = LessonPhrase::factory()->create(['lesson_id' => $lesson->id, 'sort' => $i, 'meaning_en' => $meaning, 'meaning_ar' => 'معنى '.$i]);
            PhraseVariant::factory()->published($reviewer)->create(['lesson_phrase_id' => $phrase->id, 'text_ar' => 'عبارة '.$i]);
        }
        $draft = LessonPhrase::factory()->create(['lesson_id' => $lesson->id, 'sort' => 9, 'meaning_en' => 'Draft meaning']);
        PhraseVariant::factory()->create(['lesson_phrase_id' => $draft->id]);
    }

    // ---- F-080 badges ----

    public function test_badges_are_earned_for_learning_milestones_and_shown_on_web_and_api(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = $this->enroll($learner, $cohort);

        $this->actingAs($learner)->getJson(route('api.v1.badges.index'))->assertOk()
            ->assertJsonPath('data.0.code', 'first_lesson')->assertJsonPath('data.0.earned', false);

        $this->actingAs($learner)->post(route('learn.complete', [$enrollment, $cohort->course->lessons()->first()]));

        $this->actingAs($learner)->getJson(route('api.v1.badges.index'))->assertOk()
            ->assertJsonPath('data.0.earned', true)
            ->assertJsonPath('data.1.code', 'five_lessons')->assertJsonPath('data.1.earned', false);

        $this->actingAs($learner)->get(route('badges'))->assertOk()
            ->assertSee('First step')->assertSee('data-earned="true"', false)->assertSee('1 of 8 earned');
    }

    public function test_badges_are_never_taken_away_and_the_page_is_translated(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = $this->enroll($learner, $cohort);
        $this->actingAs($learner)->post(route('learn.complete', [$enrollment, $cohort->course->lessons()->first()]));
        $this->actingAs($learner)->get(route('badges'));

        DB::table('lesson_progress')->delete();

        $this->actingAs($learner)->withSession(['locale' => 'ar'])->get(route('badges', ['lang' => 'ar']))->assertOk()
            ->assertSee('dir="rtl"', false)->assertSee('الخطوة الأولى')->assertSee('data-earned="true"', false);
    }

    // ---- F-086 word match ----

    public function test_word_match_uses_reviewed_phrases_only_grades_on_the_server_and_earns_no_points(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $this->enroll($learner, $cohort);
        $lesson = $cohort->course->lessons()->orderBy('sort')->first();
        $this->phrases($lesson);

        $round = $this->actingAs($learner)->getJson(route('api.v1.games.show', $lesson))->assertOk()->json('data');
        $this->assertCount(3, $round['phrases']);
        $this->assertEqualsCanonicalizing(['Good morning', 'Thank you', 'Where is the office?'], $round['meanings']);
        $this->assertNotContains('Draft meaning', $round['meanings']);

        $ids = array_column($round['phrases'], 'id');
        $result = $this->actingAs($learner)->postJson(route('api.v1.games.play', $lesson), ['answers' => [
            $ids[0] => 'Good morning', $ids[1] => 'Where is the office?', $ids[2] => 'Thank you',
        ]])->assertOk();

        $result->assertJsonPath('data.correct', 1)->assertJsonPath('data.total', 3)->assertJsonPath('data.new_badges', ['first_game']);
        $this->assertSame(0, DB::table('point_events')->where('user_id', $learner->id)->count());
        $this->assertSame(1, $learner->fresh()->studentProfile->current_streak);
    }

    public function test_word_match_is_closed_without_enough_phrases_on_the_quran_track_and_to_others(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $this->enroll($learner, $cohort);
        $lesson = $cohort->course->lessons()->orderBy('sort')->first();
        $this->phrases($lesson, 2);
        $this->actingAs($learner)->getJson(route('api.v1.games.show', $lesson))->assertNotFound();

        $quran = $this->createCohort('quran');
        $this->enroll($learner, $quran);
        $quranLesson = $quran->course->lessons()->orderBy('sort')->first();
        $this->phrases($quranLesson, 4);
        $this->actingAs($learner)->getJson(route('api.v1.games.show', $quranLesson))->assertNotFound();

        $this->phrases($cohort->course->lessons()->orderBy('sort')->skip(1)->first(), 3);
        $stranger = User::factory()->student()->create();
        $this->actingAs($stranger)->getJson(route('api.v1.games.show', $cohort->course->lessons()->orderBy('sort')->skip(1)->first()))->assertNotFound();
    }

    public function test_word_match_on_the_website_shows_the_link_and_the_result(): void
    {
        $cohort = $this->createCohort();
        $learner = User::factory()->student()->create();
        $enrollment = $this->enroll($learner, $cohort);
        $lesson = $cohort->course->lessons()->orderBy('sort')->first();
        $this->phrases($lesson);

        $this->actingAs($learner)->get(route('learn.lesson', [$enrollment, $lesson]))->assertOk()->assertSee('Play word match');
        $this->actingAs($learner)->get(route('learn.game', [$enrollment, $lesson]))->assertOk()
            ->assertSee('Word match')->assertSee('عبارة 0')->assertSee('they earn no points');

        $ids = LessonPhrase::where('lesson_id', $lesson->id)->orderBy('sort')->pluck('id', 'meaning_en');
        $this->actingAs($learner)->post(route('learn.game.play', [$enrollment, $lesson]), ['answers' => [
            $ids['Good morning'] => 'Good morning', $ids['Thank you'] => 'Thank you', $ids['Where is the office?'] => 'Where is the office?',
        ]])->assertRedirect(route('learn.game', [$enrollment, $lesson]));

        $this->actingAs($learner)->get(route('learn.game', [$enrollment, $lesson]))->assertSee('You matched 3 of 3')->assertSee('Your best: 3 of 3');
    }

    // ---- F-082 family challenge ----

    public function test_a_parent_sets_a_family_goal_and_only_consented_children_count(): void
    {
        $this->travelTo(now()->startOfWeek()->addDays(2)->setTime(12, 0));
        $parent = User::factory()->parent()->create();
        $withConsent = ChildProfile::factory()->create(['guardian_id' => $parent->id]);
        GuardianConsent::factory()->create(['child_profile_id' => $withConsent->id]);
        $withoutConsent = ChildProfile::factory()->create(['guardian_id' => $parent->id]);

        $this->actingAs($parent)->getJson(route('api.v1.family-challenge.show'))->assertOk()->assertJsonPath('data', null);
        $this->actingAs($parent)->putJson(route('api.v1.family-challenge.update'), ['goal_days' => 3])->assertOk()
            ->assertJsonPath('data.goal_days', 3)->assertJsonPath('data.done_days', 0);

        ChildProgressEvent::factory()->create(['child_profile_id' => $withConsent->id, 'occurred_at' => now()->subDay()]);
        ChildProgressEvent::factory()->create(['child_profile_id' => $withoutConsent->id, 'occurred_at' => now()]);
        ChildProgressEvent::factory()->create(['child_profile_id' => $withConsent->id, 'occurred_at' => now()->subDays(8)]);

        $this->actingAs($parent)->getJson(route('api.v1.family-challenge.show'))->assertOk()
            ->assertJsonPath('data.done_days', 1)->assertJsonPath('data.reached', false)->assertJsonCount(7, 'data.days');

        $this->actingAs($parent)->get(route('parent.home'))->assertOk()->assertSee('1 of 3 family learning days');
    }

    public function test_the_family_goal_is_validated_and_only_for_parents(): void
    {
        $parent = User::factory()->parent()->create();
        $this->actingAs($parent)->putJson(route('api.v1.family-challenge.update'), ['goal_days' => 0])->assertUnprocessable();
        $this->actingAs($parent)->putJson(route('api.v1.family-challenge.update'), ['goal_days' => 8])->assertUnprocessable();

        $this->actingAs($parent)->put(route('parent.challenge.update'), ['goal_days' => 5])->assertRedirect(route('parent.home'));
        $this->actingAs($parent)->put(route('parent.challenge.update'), ['goal_days' => 4]);
        $this->assertSame(1, DB::table('family_challenges')->where('guardian_id', $parent->id)->count());
        $this->assertSame(4, (int) DB::table('family_challenges')->value('goal_days'));

        $learner = User::factory()->student()->create();
        $this->actingAs($learner)->getJson(route('api.v1.family-challenge.show'))->assertForbidden();
        $this->actingAs($learner)->put(route('parent.challenge.update'), ['goal_days' => 3])->assertForbidden();
    }

    // ---- F-083 class competitions ----

    public function test_a_tutor_runs_a_competition_between_own_classes_from_the_panel(): void
    {
        $tutor = User::factory()->tutor()->create();
        $a = $this->createCohort('pro', '1000.00', ['tutor_id' => $tutor->id, 'name' => 'Morning class']);
        $b = $this->createCohort('pro', '1000.00', ['tutor_id' => $tutor->id, 'name' => 'Evening class']);
        $other = $this->createCohort('pro', '1000.00', ['name' => 'Someone else']);

        Filament::setCurrentPanel('tutor');
        $this->actingAs($tutor);

        Livewire::test(CreateClassCompetition::class)
            ->fillForm(['title' => 'Ramadan reading week', 'starts_at' => now()->subDay(), 'ends_at' => now()->addWeek(), 'cohorts' => [$a->id, $b->id]])
            ->call('create')->assertHasNoFormErrors();
        $this->assertSame([$a->id, $b->id], ClassCompetition::first()->cohorts()->orderBy('cohorts.id')->pluck('cohorts.id')->all());

        Livewire::test(ListClassCompetitions::class)->assertCanSeeTableRecords(ClassCompetition::all());

        $this->expectException(ValidationException::class);
        app(ClassCompetitionService::class)->create($tutor, 'Not mine', now(), now()->addDay(), [$a->id, $other->id]);
    }

    public function test_standings_are_points_per_learner_and_never_name_a_learner(): void
    {
        $tutor = User::factory()->tutor()->create();
        $big = $this->createCohort('pro', '1000.00', ['tutor_id' => $tutor->id, 'name' => 'Big class']);
        $small = $this->createCohort('pro', '1000.00', ['tutor_id' => $tutor->id, 'name' => 'Small class']);

        $learners = User::factory()->student()->count(3)->create(['name' => 'Hidden Person']);
        foreach ($learners as $learner) {
            $this->enroll($learner, $big);
        }
        $solo = User::factory()->student()->create(['name' => 'Solo Learner']);
        $soloEnrollment = $this->enroll($solo, $small);

        $competition = app(ClassCompetitionService::class)->create($tutor, 'Spring cup', now()->subHour(), now()->addWeek(), [$big->id, $small->id]);

        $gamification = app(GamificationService::class);
        $gamification->awardForLesson($learners[0], $big->course->lessons()->first());   // 10 points over 3 learners
        $gamification->awardForLesson($solo, $small->course->lessons()->first());         // 10 points over 1 learner

        $standings = app(ClassCompetitionService::class)->standings($competition);
        $this->assertSame(['Small class', 'Big class'], array_column($standings, 'name'));
        $this->assertSame([10.0, 3.3], array_column($standings, 'score'));

        $this->actingAs($solo)->get(route('learn.show', $soloEnrollment))->assertOk()
            ->assertSee('Spring cup')->assertSee('your class')->assertDontSee('Hidden Person');
        $this->actingAs($solo)->getJson(route('api.v1.competitions.index'))->assertOk()
            ->assertJsonPath('data.0.my_cohort_id', $small->id)->assertJsonPath('data.0.standings.0.rank', 1)
            ->assertJsonMissingPath('data.0.standings.0.learner_names');
    }
}
