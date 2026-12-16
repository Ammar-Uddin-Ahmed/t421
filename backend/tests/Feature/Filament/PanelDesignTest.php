<?php

namespace Tests\Feature\Filament;

use App\Enums\LiveSessionStatus;
use App\Filament\Resources\Courses\Pages\ListCourses;
use App\Filament\Support\InitialsAvatarProvider;
use App\Filament\Support\LisanPanel;
use App\Filament\Tutor\Widgets\NextClass;
use App\Filament\Tutor\Widgets\TeachingWeek;
use App\Filament\Tutor\Widgets\WaitingForTutor;
use App\Filament\Widgets\AppCards;
use App\Models\Assignment;
use App\Models\AssignmentSubmission;
use App\Models\Cohort;
use App\Models\LiveSession;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** The Riwaq design of the staff panels: one look, a colour per panel, and the figures of each app. */
class PanelDesignTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    public function test_each_sign_in_page_speaks_to_its_own_staff(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('One academy to run.')->assertSee('Admin console');
        $this->get('/tutor/login')->assertOk()->assertSee('Teach them live.')->assertDontSee('One academy to run.');
        $this->get('/scholar/login')->assertOk()->assertSee('Then decide.')->assertDontSee('One academy to run.');
        $this->get('/scholar/login?lang=ar')->assertOk()->assertSee('ثم قرّر.')->assertDontSee('Then decide.');
    }

    public function test_each_panel_has_its_own_primary_colour(): void
    {
        foreach (LisanPanel::PALETTES as $id => $palette) {
            $this->assertSame($palette, Filament::getPanel($id)->getColors()['primary']);
        }
    }

    public function test_avatars_are_drawn_here_and_not_by_an_outside_service(): void
    {
        Filament::setCurrentPanel('admin');
        $url = (new InitialsAvatarProvider)->get(User::factory()->admin()->create(['name' => '<b>Amal & Noor']));

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $url);
        $svg = base64_decode(substr($url, strlen('data:image/svg+xml;base64,')));
        $this->assertNotFalse(simplexml_load_string($svg));
        $this->assertStringContainsString(LisanPanel::PALETTES['admin'][800], $svg);
    }

    public function test_app_cards_count_each_app_on_its_own(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->admin()->create());
        $pro = $this->createCohort('pro');
        $this->createCohort('quran');
        $this->createCohort('quran');
        $this->classAt($pro, now()->addDays(2));
        $this->classAt($pro, now()->addDays(9));

        $apps = collect(Livewire::test(AppCards::class)->assertOk()->instance()->getApps())->keyBy('code');

        $this->assertSame(1, $apps['pro']['figures']['Active cohorts']);
        $this->assertSame(1, $apps['pro']['figures']['Live classes, 7 days']);
        $this->assertSame(2, $apps['quran']['figures']['Active cohorts']);
        $this->assertSame(0, $apps['quran']['figures']['Live classes, 7 days']);
    }

    public function test_course_tabs_filter_by_app(): void
    {
        Filament::setCurrentPanel('admin');
        $this->actingAs(User::factory()->admin()->create());
        $pro = $this->createCohort('pro')->course;
        $quran = $this->createCohort('quran')->course;

        Livewire::test(ListCourses::class)
            ->assertCanSeeTableRecords([$pro, $quran])
            ->set('activeTab', 'quran')
            ->assertCanSeeTableRecords([$quran])
            ->assertCanNotSeeTableRecords([$pro]);
    }

    public function test_next_class_is_the_tutors_own_and_in_their_timezone(): void
    {
        Carbon::setTestNow('2026-12-16 08:00:00');
        Filament::setCurrentPanel('tutor');
        $mine = $this->createCohort();
        $mine->tutor->update(['timezone' => 'Asia/Riyadh']);
        $this->classAt($this->createCohort('quran'), now()->addHour(), 'Not mine');

        $this->actingAs($mine->tutor->fresh());
        Livewire::test(NextClass::class)->assertOk()->assertSee('No class is scheduled')->assertDontSee('Not mine');

        $this->classAt($mine, now()->addHours(2), 'Meetings');
        Livewire::test(NextClass::class)->assertSee('Meetings')->assertSee('Today 13:00')->assertSee($mine->course->title_en)->assertDontSee('Not mine');
    }

    public function test_teaching_week_puts_a_late_class_on_the_tutors_own_day(): void
    {
        Carbon::setTestNow('2026-12-16 08:00:00');
        Filament::setCurrentPanel('tutor');
        $mine = $this->createCohort();
        $mine->tutor->update(['timezone' => 'Asia/Riyadh']);
        // 22:30 UTC on Wednesday is 01:30 on Thursday in Riyadh.
        $this->classAt($mine, Carbon::parse('2026-12-16 22:30:00'));
        $this->classAt($mine, now()->addDay(), status: LiveSessionStatus::Cancelled);
        $this->classAt($this->createCohort('quran'), now()->addDay());

        $this->actingAs($mine->tutor->fresh());
        $days = collect(Livewire::test(TeachingWeek::class)->assertOk()->instance()->getDays())
            ->mapWithKeys(fn (array $day): array => [$day['date']->toDateString() => $day['classes']]);

        $this->assertCount(7, $days);
        $this->assertSame([], $days['2026-12-16']);
        $this->assertSame(['01:30'], array_column($days['2026-12-17'], 'time'));
        $this->assertSame('pro', $days['2026-12-17'][0]['app']);
    }

    public function test_waiting_list_counts_only_the_tutors_unmarked_answers(): void
    {
        Filament::setCurrentPanel('tutor');
        $mine = $this->createCohort();
        $this->answerIn($mine);
        $this->answerIn($mine, marked: true);
        $this->answerIn($this->createCohort('quran'));

        $this->actingAs($mine->tutor);
        $items = Livewire::test(WaitingForTutor::class)->assertOk()->assertSee('Assignment answers to mark')->instance()->getItems();

        $this->assertSame([1], array_column($items, 'count'));

        $this->actingAs(User::factory()->tutor()->create());
        Livewire::test(WaitingForTutor::class)->assertSee('Nothing is waiting for you');
    }

    private function classAt(Cohort $cohort, Carbon $at, string $title = 'Class', LiveSessionStatus $status = LiveSessionStatus::Scheduled): LiveSession
    {
        return LiveSession::create([
            'cohort_id' => $cohort->id, 'title' => $title, 'starts_at' => $at, 'duration_minutes' => 60, 'status' => $status,
        ]);
    }

    private function answerIn(Cohort $cohort, bool $marked = false): void
    {
        $assignment = Assignment::create([
            'cohort_id' => $cohort->id, 'created_by' => $cohort->tutor_id, 'title' => 'Write an email', 'instructions' => 'Ten lines.',
        ]);
        AssignmentSubmission::forceCreate([
            'assignment_id' => $assignment->id, 'user_id' => User::factory()->student()->create()->id, 'body' => 'An answer',
            'submitted_at' => now(), 'graded_at' => $marked ? now() : null,
        ]);
    }
}
