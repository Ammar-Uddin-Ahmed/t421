<?php

namespace Tests\Feature;

use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The learner dashboard on each site lists only that site's track; the other track's enrolments are reachable through a
 * card linking to the sister site. The combined site lists everything.
 */
class DashboardSiteFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $learner;

    private Enrollment $proEnrollment;

    private Enrollment $quranEnrollment;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
        config([
            'lisan.app_hosts' => ['pro' => ['pro.lisan.test'], 'quran' => ['quran.lisan.test']],
            'lisan.app_urls' => ['pro' => 'http://pro.lisan.test', 'quran' => 'http://quran.lisan.test'],
        ]);

        // The demo learner is enrolled in one Pro course and one Quran course.
        $this->learner = User::where('email', 'student@lisan.test')->firstOrFail();
        $enrollments = $this->learner->activeEnrollments()->with('course.track')->get();
        $this->proEnrollment = $enrollments->first(fn (Enrollment $enrollment) => ! $enrollment->course->track->isQuran());
        $this->quranEnrollment = $enrollments->first(fn (Enrollment $enrollment) => $enrollment->course->track->isQuran());
    }

    private function learnUrl(Enrollment $enrollment): string
    {
        return '/learn/'.$enrollment->getRouteKey().'"';
    }

    public function test_pro_site_lists_only_pro_enrolments_and_links_to_the_quran_site(): void
    {
        $this->actingAs($this->learner)->get('http://pro.lisan.test/dashboard')->assertOk()
            ->assertSee('Business Arabic Foundations')
            ->assertSee($this->learnUrl($this->proEnrollment), false)
            ->assertDontSee($this->learnUrl($this->quranEnrollment), false)
            ->assertSee('data-sister-site="quran"', false)
            ->assertSee('href="http://quran.lisan.test/dashboard"', false);
    }

    public function test_quran_site_lists_only_quran_enrolments_and_links_to_the_pro_site(): void
    {
        $this->actingAs($this->learner)->get('http://quran.lisan.test/dashboard')->assertOk()
            ->assertSee('Quranic Vocabulary')
            ->assertSee($this->learnUrl($this->quranEnrollment), false)
            ->assertDontSee($this->learnUrl($this->proEnrollment), false)
            ->assertSee('data-sister-site="pro"', false)
            ->assertSee('href="http://pro.lisan.test/dashboard"', false);
    }

    public function test_combined_site_lists_every_enrolment_without_a_sister_card(): void
    {
        $this->actingAs($this->learner)->get('http://other.test/dashboard')->assertOk()
            ->assertSee($this->learnUrl($this->proEnrollment), false)
            ->assertSee($this->learnUrl($this->quranEnrollment), false)
            ->assertDontSee('data-sister-site', false);
    }

    public function test_no_sister_card_when_the_learner_has_no_enrolments_on_the_other_track(): void
    {
        $this->quranEnrollment->update(['status' => EnrollmentStatus::Cancelled]);

        $this->actingAs($this->learner)->get('http://pro.lisan.test/dashboard')->assertOk()
            ->assertSee($this->learnUrl($this->proEnrollment), false)
            ->assertDontSee('data-sister-site', false);
    }
}
