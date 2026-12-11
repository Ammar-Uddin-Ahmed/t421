<?php

namespace Tests\Feature;

use App\Enums\AppScope;
use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Enums\EnrollmentStatus;
use App\Filament\Resources\Courses\Pages\EditCourse;
use App\Models\ContentItem;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LiveSession;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** F-104 per-app content scope (Lisan Pro, Lisan Quran or both) and the F-097 web parity pages. */
class AppScopeTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    private Course $proCourse;

    private Course $quranCourse;

    private Course $sharedCourse;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'lisan.app_hosts' => ['pro' => ['pro.lisan.test'], 'quran' => ['quran.lisan.test']],
            'lisan.app_urls' => ['pro' => 'http://pro.lisan.test', 'quran' => 'http://quran.lisan.test'],
        ]);

        $this->proCourse = $this->course('pro', 'Office Arabic Only');
        $this->quranCourse = $this->course('quran', 'Quran Words Only');
        // A Lisan Pro course that the Quran app lists too.
        $this->sharedCourse = $this->course('pro', 'Shared Arabic Basics', AppScope::Both);
    }

    private function course(string $track, string $title, ?AppScope $scope = null): Course
    {
        $course = $this->createCohort($track)->course;
        $course->update(['title_en' => $title, ...($scope ? ['app_scope' => $scope] : [])]);

        return $course->fresh();
    }

    public function test_new_courses_take_the_app_of_their_track(): void
    {
        $this->assertSame(AppScope::Pro, $this->proCourse->app_scope);
        $this->assertSame(AppScope::Quran, $this->quranCourse->app_scope);
        $this->assertSame(AppScope::Both, $this->sharedCourse->app_scope);
    }

    public function test_the_api_lists_only_the_courses_of_the_requesting_app(): void
    {
        $titles = fn (string $app, array $query = []) => collect($this->withHeader('X-Lisan-App', $app)
            ->getJson('http://api.lisan.test/api/v1/courses?'.http_build_query($query))->assertOk()->json('data'))->pluck('title_en')->sort()->values()->all();

        $this->assertSame(['Office Arabic Only', 'Shared Arabic Basics'], $titles('pro', ['track' => 'pro']));
        // The Quran app asks for its own track and also gets the course for both apps, which sits on the Pro track.
        $this->assertSame(['Quran Words Only', 'Shared Arabic Basics'], $titles('quran', ['track' => 'quran']));

        $this->flushHeaders();
        $all = collect($this->getJson('http://api.lisan.test/api/v1/courses')->json('data'))->pluck('title_en')->sort()->values()->all();
        $this->assertSame(['Office Arabic Only', 'Quran Words Only', 'Shared Arabic Basics'], $all);

        $this->withHeader('X-Lisan-App', 'quran')->getJson('http://api.lisan.test/api/v1/courses/'.$this->proCourse->slug)->assertNotFound();
        $this->withHeader('X-Lisan-App', 'quran')->getJson('http://api.lisan.test/api/v1/courses/'.$this->sharedCourse->slug)
            ->assertOk()->assertJsonPath('data.app_scope', 'both');

        // The app header wins over the host on the API, so the Quran app keeps its scope on a shared API host.
        $onProHost = collect($this->withHeader('X-Lisan-App', 'quran')->getJson('http://pro.lisan.test/api/v1/courses')->json('data'))->pluck('title_en')->sort()->values()->all();
        $this->assertSame(['Quran Words Only', 'Shared Arabic Basics'], $onProHost);

        $tracks = $this->withHeader('X-Lisan-App', 'quran')->getJson('http://api.lisan.test/api/v1/tracks')->assertOk()->json('data');
        $this->assertSame(['quran'], array_column($tracks, 'code'));
        $this->assertSame(2, $tracks[0]['courses_count']);
    }

    public function test_each_website_lists_its_own_courses_and_courses_for_both(): void
    {
        $this->get('http://pro.lisan.test/?lang=en')->assertOk()
            ->assertSee('Office Arabic Only')->assertSee('Shared Arabic Basics')->assertDontSee('Quran Words Only');
        $this->get('http://quran.lisan.test/?lang=en')->assertOk()
            ->assertSee('Quran Words Only')->assertSee('Shared Arabic Basics')->assertDontSee('Office Arabic Only');
        $this->get('http://quran.lisan.test/tracks/quran?lang=en')->assertOk()
            ->assertSee('Shared Arabic Basics')->assertDontSee('Office Arabic Only');

        $this->get('http://quran.lisan.test/courses/'.$this->sharedCourse->slug)->assertOk();
        $this->get('http://quran.lisan.test/courses/'.$this->proCourse->slug)
            ->assertRedirect('http://pro.lisan.test/courses/'.$this->proCourse->slug);
        $this->get('http://pro.lisan.test/courses/'.$this->quranCourse->slug)
            ->assertRedirect('http://quran.lisan.test/courses/'.$this->quranCourse->slug);
    }

    public function test_enrolments_live_classes_and_leaderboards_follow_the_course_scope(): void
    {
        $learner = User::factory()->student()->create();
        foreach ([$this->proCourse, $this->quranCourse, $this->sharedCourse] as $course) {
            $cohort = $course->cohorts()->first();
            Enrollment::create(['user_id' => $learner->id, 'course_id' => $course->id, 'cohort_id' => $cohort->id, 'status' => EnrollmentStatus::Active, 'enrolled_at' => now()]);
            LiveSession::create(['cohort_id' => $cohort->id, 'tutor_id' => $cohort->tutor_id, 'title' => 'Class of '.$course->title_en, 'starts_at' => now()->addDay()]);
        }
        $this->actingAs($learner, 'sanctum');

        $enrolled = fn (string $app) => collect($this->withHeader('X-Lisan-App', $app)->getJson('http://api.lisan.test/api/v1/enrollments')->json('data'))
            ->pluck('course.title_en')->sort()->values()->all();
        $this->assertSame(['Quran Words Only', 'Shared Arabic Basics'], $enrolled('quran'));
        $this->assertSame(['Office Arabic Only', 'Shared Arabic Basics'], $enrolled('pro'));

        config(['lisan.features.live_sessions' => true]);
        $sessions = collect($this->withHeader('X-Lisan-App', 'pro')->getJson('http://api.lisan.test/api/v1/live-sessions')->json('data'))->pluck('title')->sort()->values()->all();
        $this->assertSame(['Class of Office Arabic Only', 'Class of Shared Arabic Basics'], $sessions);

        $this->actingAs($learner);
        $this->get('http://quran.lisan.test/live?lang=en')->assertOk()
            ->assertSee('Class of Quran Words Only')->assertSee('Class of Shared Arabic Basics')->assertDontSee('Class of Office Arabic Only');
    }

    public function test_the_live_page_is_gated_and_closed_to_children(): void
    {
        $this->actingAs(User::factory()->student()->create());
        $this->get('http://pro.lisan.test/live')->assertNotFound();

        config(['lisan.features.live_sessions' => true]);
        $this->get('http://pro.lisan.test/live?lang=en')->assertOk()->assertSee('No live classes are scheduled.');

        $child = User::factory()->student()->create();
        $child->studentProfile()->updateOrCreate([], ['age_band' => '9-12']);
        $this->actingAs($child->fresh());
        $this->get('http://pro.lisan.test/live')->assertForbidden();
    }

    public function test_course_search_page_finds_this_sites_courses(): void
    {
        $this->get('http://quran.lisan.test/courses?q=arabic&lang=en')->assertOk()
            ->assertSee('Shared Arabic Basics')->assertDontSee('Office Arabic Only')->assertSee('1 course');
        $this->get('http://pro.lisan.test/courses?q=arabic&lang=en')->assertOk()
            ->assertSee('Shared Arabic Basics')->assertSee('Office Arabic Only');
        $this->get('http://pro.lisan.test/courses?q=nothing-like-this&lang=en')->assertOk()->assertSee('No courses match your search.');
        $this->get('http://pro.lisan.test/courses?q=arabic&lang=ar')->assertOk()->assertSee('ابحث في الدورات');
    }

    public function test_religious_content_is_filtered_by_app(): void
    {
        config(['lisan.features.religious_content' => true]);
        $item = fn (string $title, ?string $app) => ContentItem::query()->forceCreate([
            'area' => ContentArea::Akhlaq, 'title_en' => $title, 'body' => ['en' => 'TEST'], 'app' => $app,
            'status' => ContentStatus::Published, 'published_at' => now(),
        ]);
        $quranOnly = $item('TEST QURAN ONLY ITEM', 'quran');
        $item('TEST BOTH APPS ITEM', null);
        $this->actingAs(User::factory()->student()->create());

        $this->get('http://pro.lisan.test/content?lang=en')->assertOk()->assertSee('TEST BOTH APPS ITEM')->assertDontSee('TEST QURAN ONLY ITEM');
        $this->get('http://other.lisan.test/content?lang=en')->assertOk()->assertSee('TEST BOTH APPS ITEM')->assertSee('TEST QURAN ONLY ITEM');
        $this->get('http://pro.lisan.test/content/'.$quranOnly->id)->assertNotFound();
        $this->get('http://quran.lisan.test/content/'.$quranOnly->id)->assertOk();
        $this->withHeader('X-Lisan-App', 'pro')->getJson('http://api.lisan.test/api/v1/content/'.$quranOnly->id)->assertNotFound();
    }

    public function test_admins_set_the_app_scope_of_a_course(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(EditCourse::class, ['record' => $this->quranCourse->slug])
            ->fillForm(['app_scope' => 'both'])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(AppScope::Both, $this->quranCourse->fresh()->app_scope);

        // Cleared, it follows the track again.
        Livewire::test(EditCourse::class, ['record' => $this->quranCourse->slug])
            ->fillForm(['app_scope' => null])
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertSame(AppScope::Quran, $this->quranCourse->fresh()->app_scope);
    }
}
