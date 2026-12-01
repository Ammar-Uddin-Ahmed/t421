<?php

namespace Tests\Feature\Filament;

use App\Enums\LiveSessionStatus;
use App\Filament\Tutor\Pages\Chat;
use App\Filament\Tutor\Resources\Cohorts\Pages\ListCohorts;
use App\Filament\Tutor\Resources\LiveSessions\Pages\CreateLiveSession;
use App\Filament\Tutor\Resources\LiveSessions\Pages\ListLiveSessions;
use App\Models\Message;
use App\Models\User;
use App\Services\ChatService;
use App\Services\LiveSessionService;
use Database\Seeders\DemoSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

class TutorPanelTest extends TestCase
{
    use CreatesCatalog, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel('tutor');
    }

    public function test_tutor_pages_load_with_demo_data(): void
    {
        $this->seed(DemoSeeder::class);
        $tutor = User::where('email', 'tutor.omar@lisan.test')->firstOrFail();
        $cohort = $tutor->taughtCohorts()->firstOrFail();

        $this->actingAs($tutor);

        $this->get('/tutor')->assertOk();
        $this->get('/tutor/my-cohorts')->assertOk();
        $this->get("/tutor/my-cohorts/{$cohort->id}")->assertOk();
        $this->get('/tutor/live-sessions')->assertOk();
        $this->get('/tutor/live-sessions/create')->assertOk();
        $this->get('/tutor/live-sessions/'.$cohort->liveSessions()->value('id').'/edit')->assertOk();
        $this->get('/tutor/chat')->assertOk();
        $this->get('/tutor/chat?conversation='.$cohort->conversation->id)->assertOk()->assertSee('حضرتك');
        $this->get('/tutor/chat?lang=ar')->assertOk()->assertSee('dir="rtl"', false);
    }

    public function test_students_cannot_access_tutor_panel(): void
    {
        $this->actingAs(User::factory()->student()->create())->get('/tutor')->assertForbidden();
    }

    public function test_admin_cannot_access_tutor_panel(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/tutor')->assertForbidden();
    }

    public function test_tutor_sees_only_their_own_cohorts(): void
    {
        $mine = $this->createCohort();
        $theirs = $this->createCohort();
        $this->actingAs($mine->tutor);

        Livewire::test(ListCohorts::class)
            ->assertCanSeeTableRecords([$mine])
            ->assertCanNotSeeTableRecords([$theirs])
            ->assertCountTableRecords(1);

        $this->get("/tutor/my-cohorts/{$mine->id}")->assertOk();
        $this->get("/tutor/my-cohorts/{$theirs->id}")->assertNotFound();
    }

    public function test_tutor_sees_only_sessions_of_their_cohorts(): void
    {
        $mine = $this->createCohort();
        $theirs = $this->createCohort();
        $service = app(LiveSessionService::class);
        $mySession = $service->schedule($mine, now()->addDay());
        $otherSession = $service->schedule($theirs, now()->addDay());

        $this->actingAs($mine->tutor);

        Livewire::test(ListLiveSessions::class)
            ->assertCanSeeTableRecords([$mySession])
            ->assertCanNotSeeTableRecords([$otherSession]);

        $this->get("/tutor/live-sessions/{$otherSession->id}/edit")->assertNotFound();
    }

    public function test_tutor_can_schedule_start_and_end_a_session(): void
    {
        $cohort = $this->createCohort();
        $this->actingAs($cohort->tutor);

        Livewire::test(CreateLiveSession::class)
            ->fillForm([
                'cohort_id' => $cohort->id,
                'title' => 'Extra revision class',
                'starts_at' => now()->addDays(2)->format('Y-m-d H:i'),
                'duration_minutes' => 45,
                'agenda' => 'Review module 1',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $session = $cohort->liveSessions()->sole();
        $this->assertSame('Extra revision class', $session->title);
        $this->assertSame('Review module 1', $session->agenda);
        $this->assertSame($cohort->tutor_id, $session->tutor_id);
        $this->assertNotNull($session->join_url);

        Livewire::test(ListLiveSessions::class)
            ->callAction(TestAction::make('start')->table($session));
        $this->assertSame(LiveSessionStatus::Live, $session->refresh()->status);

        Livewire::test(ListLiveSessions::class)
            ->callAction(TestAction::make('join')->table($session));
        $this->assertTrue($session->attendances()->where('user_id', $cohort->tutor_id)->exists());

        Livewire::test(ListLiveSessions::class)
            ->callAction(TestAction::make('end')->table($session));
        $this->assertSame(LiveSessionStatus::Ended, $session->refresh()->status);

        // An ended class can be reopened (e.g. ended by mistake) and keeps its original start time.
        $startedAt = $session->started_at;
        Livewire::test(ListLiveSessions::class)
            ->callAction(TestAction::make('reopen')->table($session));
        $session->refresh();
        $this->assertSame(LiveSessionStatus::Live, $session->status);
        $this->assertNull($session->ended_at);
        $this->assertEquals($startedAt, $session->started_at);
    }

    public function test_tutor_cannot_schedule_for_another_tutors_cohort(): void
    {
        $mine = $this->createCohort();
        $theirs = $this->createCohort();
        $this->actingAs($mine->tutor);

        Livewire::test(CreateLiveSession::class)
            ->fillForm([
                'cohort_id' => $theirs->id,
                'title' => 'Sneaky class',
                'starts_at' => now()->addDays(2)->format('Y-m-d H:i'),
                'duration_minutes' => 60,
            ])
            ->call('create')
            ->assertHasFormErrors(['cohort_id']);

        $this->assertSame(0, $theirs->liveSessions()->count());
    }

    public function test_chat_lists_conversations_sends_messages_and_marks_read(): void
    {
        $cohort = $this->createCohort();
        $tutor = $cohort->tutor;
        $student = User::factory()->student()->create();
        $chat = app(ChatService::class);

        $group = $chat->cohortConversation($cohort);
        $chat->addParticipant($group, $student, 'student');
        $chat->send($group, $student, 'Salam ustadh, a question about lesson 2');

        $this->actingAs($tutor);
        $this->assertSame(1, Chat::unreadTotal());

        Livewire::test(Chat::class)
            ->assertSet('conversationId', $group->id)
            ->assertSee('Salam ustadh, a question about lesson 2')
            ->set('body', 'وعليكم السلام! Sure, ask away.')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('body', '')
            ->assertSee('وعليكم السلام! Sure, ask away.');

        $this->assertTrue(Message::where('user_id', $tutor->id)->where('conversation_id', $group->id)->exists());
        $this->assertSame(0, Chat::unreadTotal());
    }

    public function test_chat_ignores_conversations_the_tutor_is_not_part_of(): void
    {
        $mine = $this->createCohort();
        $theirs = $this->createCohort();
        $otherConversation = app(ChatService::class)->cohortConversation($theirs);

        $this->actingAs($mine->tutor);

        Livewire::test(Chat::class)
            ->call('selectConversation', $otherConversation->id)
            ->assertNotSet('conversationId', $otherConversation->id)
            ->set('body', 'hello')
            ->call('send');

        $this->assertSame(0, $otherConversation->messages()->count());
    }
}
