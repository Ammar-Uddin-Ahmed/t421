<?php

namespace Tests\Feature;

use App\Enums\AgeBand;
use App\Enums\EnrollmentStatus;
use App\Enums\ReportReason;
use App\Filament\Resources\MessageReports\Pages\ListMessageReports;
use App\Livewire\ChatRoom;
use App\Models\Conversation;
use App\Models\Enrollment;
use App\Models\Message;
use App\Models\MessageReport;
use App\Models\User;
use App\Services\ChatService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** Chat moderation (F-101): report, block, the admin queue, and chat closed to child accounts. */
class ChatModerationTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    /** @return array{0: User, 1: User, 2: Conversation, 3: Message} learner, classmate, cohort chat, classmate's message */
    private function classChat(): array
    {
        $cohort = $this->createCohort();
        $chat = app(ChatService::class);
        $conversation = $chat->cohortConversation($cohort);
        [$learner, $classmate] = [User::factory()->student()->create(), User::factory()->student()->create()];
        foreach ([$learner, $classmate] as $user) {
            Enrollment::create(['user_id' => $user->id, 'course_id' => $cohort->course_id, 'cohort_id' => $cohort->id, 'status' => EnrollmentStatus::Active, 'enrolled_at' => now()]);
            $chat->addParticipant($conversation, $user, 'student');
        }
        $message = $chat->send($conversation, $classmate, 'an unkind message');

        return [$learner, $classmate, $conversation, $message];
    }

    public function test_a_member_reports_a_message_once_and_cannot_report_their_own(): void
    {
        [$learner, $classmate, , $message] = $this->classChat();

        $this->actingAs($learner, 'sanctum')->postJson("/api/v1/messages/{$message->id}/report", ['reason' => 'bullying', 'note' => 'Please look'])->assertCreated();
        $this->actingAs($learner, 'sanctum')->postJson("/api/v1/messages/{$message->id}/report", ['reason' => 'spam'])->assertCreated();
        $this->assertSame(1, MessageReport::query()->count());
        $this->assertSame('spam', MessageReport::query()->sole()->reason->value);

        $this->actingAs($classmate, 'sanctum')->postJson("/api/v1/messages/{$message->id}/report", ['reason' => 'spam'])->assertStatus(422);
        $this->actingAs($learner, 'sanctum')->postJson("/api/v1/messages/{$message->id}/report", ['reason' => 'made-up'])->assertUnprocessable();
    }

    public function test_an_outsider_cannot_report_or_block(): void
    {
        [, $classmate, , $message] = $this->classChat();
        $outsider = User::factory()->student()->create();

        $this->actingAs($outsider, 'sanctum')->postJson("/api/v1/messages/{$message->id}/report", ['reason' => 'spam'])->assertForbidden();
        $this->actingAs($outsider, 'sanctum')->postJson("/api/v1/users/{$classmate->id}/block")->assertNotFound();
    }

    public function test_blocking_hides_their_messages_and_stops_direct_messages_both_ways(): void
    {
        [$learner, , $conversation] = $this->classChat();
        $cohort = $conversation->cohort;
        $tutor = $cohort->tutor;
        $chat = app(ChatService::class);
        $direct = $chat->directConversation($learner, $tutor, $cohort);

        $this->actingAs($learner, 'sanctum')->postJson("/api/v1/users/{$tutor->id}/block")->assertCreated();

        $chat->send($conversation, $tutor, 'group message from tutor');
        $bodies = collect($this->actingAs($learner, 'sanctum')->getJson("/api/v1/conversations/{$conversation->id}/messages")->json('data'))->pluck('body');
        $this->assertNotContains('group message from tutor', $bodies);

        $this->actingAs($learner, 'sanctum')->postJson("/api/v1/conversations/{$direct->id}/messages", ['body' => 'hi'])->assertForbidden();
        $this->actingAs($tutor, 'sanctum')->postJson("/api/v1/conversations/{$direct->id}/messages", ['body' => 'hi'])->assertForbidden();

        $this->actingAs($learner, 'sanctum')->getJson('/api/v1/me/blocks')->assertJsonPath('data.0.user_id', $tutor->id);
        $this->actingAs($learner, 'sanctum')->deleteJson("/api/v1/users/{$tutor->id}/block")->assertOk();
        $this->actingAs($learner, 'sanctum')->postJson("/api/v1/conversations/{$direct->id}/messages", ['body' => 'hi again'])->assertCreated();
    }

    public function test_a_moderator_hides_a_reported_message_for_everyone_and_the_decision_is_recorded(): void
    {
        [$learner, , $conversation, $message] = $this->classChat();
        $admin = User::factory()->admin()->create();
        $report = app(ChatService::class)->report($message, $learner, ReportReason::Bullying, null);

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs($admin);
        Livewire::test(ListMessageReports::class)
            ->assertCanSeeTableRecords([$report])
            ->callTableAction('hide', $report, ['note' => 'Unkind to a classmate']);

        $this->assertSoftDeleted($message);
        $this->assertDatabaseHas('message_reports', ['id' => $report->id, 'status' => 'hidden', 'reviewed_by' => $admin->id, 'review_note' => 'Unkind to a classmate']);
        $bodies = collect($this->actingAs($learner, 'sanctum')->getJson("/api/v1/conversations/{$conversation->id}/messages")->json('data'))->pluck('body');
        $this->assertNotContains('an unkind message', $bodies);
    }

    public function test_a_moderator_can_dismiss_or_suspend_the_sender(): void
    {
        [$learner, $classmate, , $message] = $this->classChat();
        $report = app(ChatService::class)->report($message, $learner, ReportReason::Spam, null);
        $classmate->createToken('phone');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->admin()->create());
        Livewire::test(ListMessageReports::class)->callTableAction('suspendSender', $report);
        $this->assertFalse($classmate->fresh()->is_active);
        $this->assertSame(0, $classmate->tokens()->count());

        Livewire::test(ListMessageReports::class)->callTableAction('dismiss', $report, ['note' => 'Handled by suspension']);
        $this->assertSame('dismissed', $report->fresh()->status);
        $this->assertNotSoftDeleted($message);
    }

    public function test_only_admins_see_the_moderation_queue_and_it_renders_in_arabic(): void
    {
        $this->actingAs(User::factory()->tutor()->create())->get('/admin/message-reports')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/message-reports?lang=ar')->assertOk()->assertSee('dir="rtl"', false)->assertSee('الرسائل المُبلَّغ عنها');
    }

    public function test_chat_is_closed_to_child_accounts_on_api_and_web(): void
    {
        [, , $conversation] = $this->classChat();
        $child = User::factory()->student()->create();
        $child->studentProfile()->create(['age_band' => AgeBand::Age9To12]);
        app(ChatService::class)->addParticipant($conversation, $child, 'student');

        $this->actingAs($child, 'sanctum')->getJson('/api/v1/conversations')->assertForbidden();
        $this->actingAs($child, 'sanctum')->postJson("/api/v1/conversations/{$conversation->id}/messages", ['body' => 'hi'])->assertForbidden();
        $this->actingAs($child)->get('/chat')->assertForbidden();
        $this->actingAs($child)->get('/dashboard')->assertOk()->assertDontSee(route('chat'), false);

        config(['lisan.features.chat_for_minors' => true]);
        $this->actingAs($child, 'sanctum')->getJson('/api/v1/conversations')->assertOk();
    }

    public function test_a_learner_can_type_and_send_a_message_on_web_chat(): void
    {
        [$learner, , $conversation] = $this->classChat();

        Livewire::actingAs($learner)->test(ChatRoom::class, ['conversation' => $conversation])
            ->set('body', 'salam, teacher')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('body', '')
            ->assertSee('salam, teacher');

        $this->assertDatabaseHas('messages', ['conversation_id' => $conversation->id, 'user_id' => $learner->id, 'body' => 'salam, teacher']);
    }

    public function test_web_chat_can_report_and_block(): void
    {
        [$learner, $classmate, $conversation, $message] = $this->classChat();

        Livewire::actingAs($learner)->test(ChatRoom::class, ['conversation' => $conversation])
            ->assertSee(__('Report'))
            ->call('report', $message->id, 'contact_request')
            ->call('block', $classmate->id)
            ->assertDontSee('an unkind message');

        $this->assertDatabaseHas('message_reports', ['message_id' => $message->id, 'reporter_id' => $learner->id, 'reason' => 'contact_request']);
        $this->assertDatabaseHas('user_blocks', ['blocker_id' => $learner->id, 'blocked_id' => $classmate->id]);
    }
}
