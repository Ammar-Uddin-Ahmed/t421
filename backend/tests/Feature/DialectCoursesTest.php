<?php

namespace Tests\Feature;

use App\Console\Commands\SeedDialectDemo;
use App\Console\Commands\SeedLessonDemo;
use App\Enums\CefrLevel;
use App\Models\Course;
use App\Models\LessonPhrase;
use App\Models\PhraseVariant;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * F-032 Modern Standard Arabic beside the spoken dialects, and F-030/F-031 DEMO course skeletons per variety and CEFR
 * level: marked DEMO, phrases drafts only, never in production, Lisan Pro only.
 */
class DialectCoursesTest extends TestCase
{
    use RefreshDatabase;

    private const VARIETIES = ['msa', 'gulf', 'levantine', 'egyptian', 'maghrebi'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        config([
            'lisan.app_hosts' => ['pro' => ['pro.lisan.test'], 'quran' => ['quran.lisan.test']],
            'lisan.app_urls' => ['pro' => null, 'quran' => null],
        ]);
    }

    public function test_msa_is_listed_as_the_standard_beside_the_spoken_dialects(): void
    {
        $dialects = collect($this->getJson('/api/v1/dialects')->assertOk()->json('data'))->keyBy('code');

        $this->assertTrue($dialects['msa']['is_standard']);
        $this->assertFalse($dialects['gulf']['is_standard']);
        $this->assertFalse($dialects['maghrebi']['is_standard']);
    }

    public function test_the_command_creates_demo_courses_per_variety_and_level_with_draft_phrases(): void
    {
        $this->artisan('lisan:seed-dialect-demo')->assertSuccessful();

        foreach (self::VARIETIES as $code) {
            foreach ([CefrLevel::A1, CefrLevel::A2] as $level) {
                $course = Course::where('slug', SeedDialectDemo::slug($code, $level))->with(['dialect', 'track'])->firstOrFail();
                $this->assertTrue($course->is_demo);
                $this->assertStringStartsWith('DEMO · ', $course->title_en);
                $this->assertStringStartsWith('تجريبي · ', $course->title_ar);
                $this->assertSame($code, $course->dialect->code);
                $this->assertSame($level, $course->cefr_level);
                $this->assertSame('pro', $course->track->code);
                $this->assertGreaterThan(0, $course->lessons()->count());
                $course->lessons->each(fn ($lesson) => $this->assertStringStartsWith(SeedLessonDemo::MARKER_EN, $lesson->content_en));
            }
        }

        // A1 courses carry phrases in their own accent plus MSA; nothing is published or reviewed.
        $gulf = Course::where('slug', 'demo-gulf-a1')->firstOrFail();
        $phrases = LessonPhrase::whereIn('lesson_id', $gulf->lessons()->pluck('lessons.id'))->with('variants.dialect')->get();
        $this->assertCount(6, $phrases);
        $this->assertEqualsCanonicalizing(['gulf', 'msa'], $phrases->first()->variants->pluck('dialect.code')->all());
        $this->assertSame(0, PhraseVariant::where('status', '!=', PhraseVariant::DRAFT)->count());
        $this->assertSame(0, PhraseVariant::whereNotNull('reviewed_by')->count());

        // Idempotent: a second run keeps what exists.
        $count = Course::count();
        $this->artisan('lisan:seed-dialect-demo')->assertSuccessful();
        $this->assertSame($count, Course::count());
    }

    public function test_publish_phrases_marks_the_review_as_demo(): void
    {
        User::factory()->admin()->create();

        $this->artisan('lisan:seed-dialect-demo --publish-phrases')->assertSuccessful();

        $published = PhraseVariant::where('status', PhraseVariant::PUBLISHED)->get();
        $this->assertNotEmpty($published);
        $published->each(fn (PhraseVariant $v) => $this->assertSame('DEMO · not a real review', $v->reviewer_credential_en));
    }

    public function test_it_refuses_to_run_in_production(): void
    {
        $this->app['env'] = 'production';

        $this->artisan('lisan:seed-dialect-demo')->assertFailed();
        $this->assertSame(0, Course::where('is_demo', true)->count());
    }

    public function test_api_filters_courses_by_variety_and_cefr_level(): void
    {
        $this->artisan('lisan:seed-dialect-demo')->assertSuccessful();

        $this->getJson('/api/v1/courses?dialect=levantine&cefr=A1')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', 'demo-levantine-a1')
            ->assertJsonPath('data.0.is_demo', true)
            ->assertJsonPath('data.0.cefr_level', 'A1');

        $this->getJson('/api/v1/courses?dialect=msa&cefr=A2')->assertOk()->assertJsonPath('data.0.slug', 'demo-msa-a2');
        $this->getJson('/api/v1/courses?cefr=Z9')->assertUnprocessable();
    }

    public function test_demo_courses_are_never_listed_or_opened_in_production(): void
    {
        $this->artisan('lisan:seed-dialect-demo')->assertSuccessful();
        $this->app['env'] = 'production';

        $slugs = collect($this->getJson('/api/v1/courses?track=pro')->assertOk()->json('data'))->pluck('slug');
        $this->assertFalse($slugs->contains('demo-gulf-a1'));
        $this->assertTrue($slugs->contains('business-arabic-foundations'));
        $this->getJson('/api/v1/courses/demo-gulf-a1')->assertNotFound();
        $this->get('/courses/demo-gulf-a1')->assertNotFound();
    }

    public function test_pro_website_track_page_filters_by_variety_and_cefr_level(): void
    {
        $this->artisan('lisan:seed-dialect-demo')->assertSuccessful();

        $this->get('http://pro.lisan.test/tracks/professionals')->assertOk()
            ->assertSee('data-testid="variety-filter"', false)
            ->assertSee('data-testid="cefr-filter"', false)
            ->assertSee('DEMO · Egyptian Arabic A1');

        $this->get('http://pro.lisan.test/tracks/professionals?dialect=egyptian&cefr=A1')->assertOk()
            ->assertSee('DEMO · Egyptian Arabic A1')
            ->assertDontSee('DEMO · Egyptian Arabic A2')
            ->assertDontSee('DEMO · Gulf Arabic A1');
    }

    public function test_nothing_of_the_variety_courses_shows_on_the_quran_site(): void
    {
        $this->artisan('lisan:seed-dialect-demo')->assertSuccessful();

        $this->get('http://quran.lisan.test/tracks/quran')->assertOk()
            ->assertDontSee('data-testid="variety-filter"', false)
            ->assertDontSee('Gulf Arabic A1');
        $this->get('http://quran.lisan.test/courses/demo-gulf-a1')->assertNotFound();
        $this->getJson('/api/v1/courses?track=quran')->assertOk()
            ->assertJsonMissing(['slug' => 'demo-gulf-a1']);
    }
}
