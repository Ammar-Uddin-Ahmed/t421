<?php

namespace App\Services;

use App\Events\MessageSent;
use App\Models\Cohort;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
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

    public function send(Conversation $conversation, User $sender, string $body): Message
    {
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
}
