<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Dialect;
use App\Models\Enrollment;
use App\Models\Lesson;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\User;
use Database\Seeders\DialectSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/**
 * The "Practise phrases" section on the lesson page (web-3, listen-and-read) and its local-only dev preview.
 */
class LessonPhrasePracticeTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    private User $learner;

    private Enrollment $enrollment;

    private Lesson $lesson;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DialectSeeder::class);
        $cohort = $this->createCohort();
        $this->lesson = $cohort->course->lessons()->first();
        $this->learner = User::factory()->student()->create();
        $this->enrollment = Enrollment::create([
            'user_id' => $this->learner->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id,
            'status' => EnrollmentStatus::Active, 'enrolled_at' => now(),
        ]);
    }

    private function variant(string $code, string $state, string $text): PhraseVariant
    {
        $phrase = LessonPhrase::factory()->create(['lesson_id' => $this->lesson->id, 'meaning_en' => 'How much is this?']);

        return PhraseVariant::factory()->{$state}()->create([
            'lesson_phrase_id' => $phrase->id, 'dialect_id' => Dialect::where('code', $code)->value('id'), 'text_ar' => $text,
        ]);
    }

    private function lessonPage()
    {
        return $this->actingAs($this->learner)->get(route('learn.lesson', [$this->enrollment, $this->lesson]));
    }

    public function test_section_shows_a_published_variant_with_reviewer_and_no_microphone(): void
    {
        $this->variant('gulf', 'published', 'نص-منشور');

        $this->lessonPage()->assertOk()
            ->assertSee('Practise phrases')
            ->assertSee('نص-منشور')
            ->assertSee('How much is this?')
            ->assertSee('Layla K.')
            ->assertSee('No audio yet')
            ->assertDontSee('Key phrases')
            ->assertDontSee('Hold to speak');
    }

    public function test_nothing_is_rendered_without_a_published_variant(): void
    {
        $this->variant('gulf', 'draft', 'نص-مسودة');
        $this->variant('gulf', 'inReview', 'نص-قيد-المراجعة');

        $this->lessonPage()->assertOk()
            ->assertDontSee('Practise phrases')
            ->assertDontSee('نص-مسودة')
            ->assertDontSee('نص-قيد-المراجعة')
            ->assertDontSee('Key phrases');
    }

    public function test_a_draft_beside_a_published_variant_is_never_shown(): void
    {
        $this->variant('gulf', 'published', 'نص-منشور');
        $this->variant('egyptian', 'draft', 'نص-مسودة');

        $this->lessonPage()->assertOk()->assertSee('نص-منشور')->assertDontSee('نص-مسودة');
    }

    public function test_dev_preview_route_is_not_registered_outside_local(): void
    {
        $this->assertNotSame('local', app()->environment());
        $this->assertFalse(Route::has('dev.phrases'));
        $this->get('/dev/phrases')->assertNotFound();
        $this->assertMatchesRegularExpression("/if \(app\(\)->environment\('local'\)\) \{[^}]*Route::get\('\/dev\/phrases'/s", file_get_contents(base_path('routes/web.php')));
    }

    public function test_dev_preview_renders_fixture_content_in_local(): void
    {
        $this->app['env'] = 'local';
        Route::middleware('web')->group(base_path('routes/web.php'));
        Route::getRoutes()->refreshNameLookups();

        $this->get('/dev/phrases')->assertOk()
            ->assertSee('Practise phrases')
            ->assertSee('Layla K.')
            ->assertSee('بقديش هاد؟');
    }
}
