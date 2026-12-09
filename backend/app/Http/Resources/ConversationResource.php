<?php

namespace App\Http\Resources;

use App\Models\Conversation;
use App\Services\ChatService;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Conversation */
class ConversationResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $viewer = $request->user();

        return [
            'id' => $this->id,
            'type' => $this->type,
            'title' => $this->displayTitle($viewer),
            'cohort_id' => $this->cohort_id,
            'last_message_at' => $this->last_message_at?->toIso8601String(),
            'unread_count' => $this->unreadCountFor($viewer),
            'latest_message' => $this->whenLoaded('latestMessage', fn () => $this->latestMessage ? [
                // A blocked person's message is not previewed (F-101).
                'body' => $request->user() && in_array($this->latestMessage->user_id, app(ChatService::class)->blockedIds($request->user()), true) ? null : $this->latestMessage->body,
                'user_name' => $this->latestMessage->user?->name,
                'created_at' => $this->latestMessage->created_at?->toIso8601String(),
            ] : null),
            'participants' => $this->whenLoaded('participants', fn () => $this->participants->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'role' => $p->pivot->role,
            ])),
        ];
    }
}
