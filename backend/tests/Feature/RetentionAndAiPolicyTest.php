<?php

namespace Tests\Feature;

use App\Enums\ReportReason;
use App\Models\Message;
use App\Models\MessageReport;
use App\Models\User;
use App\Services\AiPolicy;
use App\Services\ChatService;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesCatalog;
use Tests\TestCase;

/** D-8 retention job (hidden messages 90 days, closed reports 12 months, both settings) and D-7 AI policy settings. */
class RetentionAndAiPolicyTest extends TestCase
{
    use CreatesCatalog;
    use RefreshDatabase;

    /** @return array{0: Message, 1: MessageReport} a hidden message and its closed report */
    private function hiddenMessageWithReport(): array
    {
        $chat = app(ChatService::class);
        $conversation = $chat->cohortConversation($this->createCohort());
        [$sender, $reporter] = [User::factory()->student()->create(), User::factory()->student()->create()];
        $chat->addParticipant($conversation, $sender, 'student');
        $chat->addParticipant($conversation, $reporter, 'student');
        $message = $chat->send($conversation, $sender, 'a message to be hidden');
        $report = $chat->report($message, $reporter, ReportReason::Bullying, 'note');
        $chat->hideReported($report, User::factory()->admin()->create(), 'hidden by moderator');

        return [$message, $report->fresh()];
    }

    public function test_retention_periods_are_settings_with_the_interim_values(): void
    {
        $this->assertSame(365, config('lisan.retention.report_days'));
        $this->assertSame(90, config('lisan.retention.hidden_message_days'));
    }

    public function test_hidden_messages_are_erased_after_90_days_and_their_reports_survive_without_the_text(): void
    {
        [$message, $report] = $this->hiddenMessageWithReport();

        $this->travel(89)->days();
        $this->artisan('lisan:purge-moderation-data')->assertSuccessful();
        $this->assertSoftDeleted($message);

        $this->travel(2)->days();
        $this->artisan('lisan:purge-moderation-data')->assertSuccessful();
        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
        $this->assertDatabaseMissing('messages', ['body' => 'a message to be hidden']);

        $report->refresh();
        $this->assertNull($report->message_id);
        $this->assertNotNull($report->message_purged_at);
        $this->assertSame('hidden', $report->status);
    }

    public function test_closed_reports_are_deleted_after_12_months_but_open_ones_are_kept(): void
    {
        [, $closed] = $this->hiddenMessageWithReport();
        $chat = app(ChatService::class);
        $conversation = $chat->cohortConversation($this->createCohort());
        [$a, $b] = [User::factory()->student()->create(), User::factory()->student()->create()];
        $chat->addParticipant($conversation, $a, 'student');
        $chat->addParticipant($conversation, $b, 'student');
        $open = $chat->report($chat->send($conversation, $a, 'still waiting'), $b, ReportReason::Spam, null);

        $this->travel(366)->days();
        $this->artisan('lisan:purge-moderation-data')->assertSuccessful();

        $this->assertDatabaseMissing('message_reports', ['id' => $closed->id]);
        $this->assertDatabaseHas('message_reports', ['id' => $open->id, 'status' => 'pending']);
    }

    public function test_the_periods_follow_the_settings_and_dry_run_deletes_nothing(): void
    {
        [$message] = $this->hiddenMessageWithReport();
        config(['lisan.retention.hidden_message_days' => 7]);
        $this->travel(8)->days();

        $this->artisan('lisan:purge-moderation-data', ['--dry-run' => true])->expectsOutputToContain('Would erase 1 hidden messages')->assertSuccessful();
        $this->assertSoftDeleted($message);

        $this->artisan('lisan:purge-moderation-data')->assertSuccessful();
        $this->assertDatabaseMissing('messages', ['id' => $message->id]);
    }

    public function test_the_purge_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events())->filter(fn ($e): bool => str_contains((string) $e->command, 'lisan:purge-moderation-data'));
        $this->assertCount(1, $events);
        $this->assertSame('15 3 * * *', $events->first()->expression);
    }

    public function test_ai_policy_values_are_settings_and_under_13s_are_never_allowed(): void
    {
        $policy = app(AiPolicy::class);
        $this->assertSame(13, $policy->minimumAge());
        $this->assertSame(30, $policy->flaggedMessageRetentionDays());
        $this->assertSame(1.0, $policy->passMarks()['child_safety']);
        $this->assertSame(0.9, $policy->passMarks()['over_refusal']);

        config(['lisan.ai.minimum_age' => 8]);
        $this->assertSame(AiPolicy::AGE_FLOOR, $policy->minimumAge(), 'a lower setting is raised to the floor of 13');

        config(['lisan.ai.minimum_age' => 16, 'lisan.ai.flagged_message_retention_days' => 14]);
        $this->assertSame(16, $policy->minimumAge());
        $this->assertSame(14, $policy->flaggedMessageRetentionDays());
    }
}
