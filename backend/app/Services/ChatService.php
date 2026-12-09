<?php

namespace App\Services;

use App\Enums\ReportReason;
use App\Events\MessageSent;
use App\Models\Cohort;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\MessageReport;
use App\Models\User;
use App\Models\UserBlock;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class ChatService
{
    /** The group conversation for a cohort (created on demand, tutor auto-added). */
    public function cohortConversation(Cohort $cohort): Conversation
    {
        $cohort->loadMissing('course');

        $conversation = Conversation::firstOrCreate(
            ['type' => 'cohort', 'cohort_id' => $cohort->id],
            ['title' => $cohort->course->title_en.' · '.$cohort->name],
        );

        if ($cohort->tutor) {
            $this->addParticipant($conversation, $cohort->tutor, 'tutor');
        }

        return $conversation;
    }

    /** A private 1:1 thread between a learner and their cohort tutor. */
    public function directConversation(User $student, User $tutor, ?Cohort $cohort = null): Conversation
    {
        $existing = Conversation::query()
            ->where('type', 'direct')
            ->whereHas('participants', fn ($q) => $q->whereKey($student->id))
            ->whereHas('participants', fn ($q) => $q->whereKey($tutor->id))
            ->first();

        if ($existing) {
            return $existing;
        }

        return DB::transaction(function () use ($student, $tutor, $cohort): Conversation {
            $conversation = Conversation::create(['type' => 'direct', 'cohort_id' => $cohort?->id]);
            $this->addParticipant($conversation, $student, 'student');
            $this->addParticipant($conversation, $tutor, 'tutor');

            return $conversation;
        });
    }

    public function addParticipant(Conversation $conversation, User $user, string $role): void
    {
        $conversation->participants()->syncWithoutDetaching([$user->id => ['role' => $role]]);
    }

    /**
     * @throws AuthorizationException when either side of a direct thread has blocked the other
     */
    public function send(Conversation $conversation, User $sender, string $body): Message
    {
        if ($conversation->type === 'direct') {
            $other = $conversation->participants()->whereKeyNot($sender->id)->first();
            if ($other && $this->isBlockedBetween($sender, $other)) {
                throw new AuthorizationException(__('You cannot send messages in this conversation.'));
            }
        }

        $message = $conversation->messages()->create([
            'user_id' => $sender->id,
            'body' => trim($body),
        ]);

        $conversation->update(['last_message_at' => $message->created_at]);
        $this->markRead($conversation, $sender);

        try {
            broadcast(new MessageSent($message->load('user')))->toOthers();
        } catch (Throwable $exception) {
            // Real-time delivery is best-effort; clients also poll, so a websocket outage must not lose the message.
            Log::warning('Chat broadcast failed', ['message' => $message->id, 'error' => $exception->getMessage()]);
        }

        return $message;
    }

    public function markRead(Conversation $conversation, User $user): void
    {
        $conversation->participants()->updateExistingPivot($user->id, ['last_read_at' => now()]);
    }

    /** @return list<int> ids of the users this person has blocked */
    public function blockedIds(User $user): array
    {
        return UserBlock::query()->where('blocker_id', $user->id)->pluck('blocked_id')->map(fn ($id): int => (int) $id)->all();
    }

    public function isBlockedBetween(User $a, User $b): bool
    {
        return UserBlock::query()
            ->where(fn ($q) => $q->where('blocker_id', $a->id)->where('blocked_id', $b->id))
            ->orWhere(fn ($q) => $q->where('blocker_id', $b->id)->where('blocked_id', $a->id))
            ->exists();
    }

    /** Block another chat member. Blocking yourself is refused. */
    public function block(User $blocker, User $blocked): void
    {
        abort_if($blocker->is($blocked), 422, __('You cannot block yourself.'));

        UserBlock::query()->firstOrCreate(['blocker_id' => $blocker->id, 'blocked_id' => $blocked->id]);
    }

    public function unblock(User $blocker, User $blocked): void
    {
        UserBlock::query()->where('blocker_id', $blocker->id)->where('blocked_id', $blocked->id)->delete();
    }

    /** One report per person per message; a repeat report updates the reason and note and reopens it. */
    public function report(Message $message, User $reporter, ReportReason $reason, ?string $note): MessageReport
    {
        abort_if($message->user_id === $reporter->id, 422, __('You cannot report your own message.'));

        return MessageReport::query()->updateOrCreate(
            ['message_id' => $message->id, 'reporter_id' => $reporter->id],
            ['reason' => $reason, 'note' => $note === null ? null : trim($note), 'status' => MessageReport::STATUS_PENDING],
        );
    }

    /** Moderator decision: hide the message for everyone (soft delete) and close every open report on it. */
    public function hideReported(MessageReport $report, User $moderator, ?string $note = null): void
    {
        DB::transaction(function () use ($report, $moderator, $note): void {
            $report->message?->delete();
            $this->close($report->message_id, $moderator, MessageReport::STATUS_HIDDEN, $note);
        });
    }

    /** Moderator decision: the message stays; every open report on it is closed. */
    public function dismissReport(MessageReport $report, User $moderator, ?string $note = null): void
    {
        $this->close($report->message_id, $moderator, MessageReport::STATUS_DISMISSED, $note);
    }

    private function close(int $messageId, User $moderator, string $status, ?string $note): void
    {
        MessageReport::query()
            ->where('message_id', $messageId)
            ->where('status', MessageReport::STATUS_PENDING)
            ->update(['status' => $status, 'reviewed_by' => $moderator->id, 'reviewed_at' => now(), 'review_note' => $note]);
    }
}
