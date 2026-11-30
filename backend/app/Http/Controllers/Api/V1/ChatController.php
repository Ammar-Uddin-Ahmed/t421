<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Cohort;
use App\Models\Conversation;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ChatController extends Controller
{
    public function __construct(private ChatService $chat) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $conversations = $request->user()->conversations()
            ->with(['latestMessage.user', 'participants'])
            ->orderByDesc('last_message_at')
            ->get();

        return ConversationResource::collection($conversations);
    }

    /** Open (or reuse) a private thread with the tutor of a cohort the learner is enrolled in. */
    public function direct(Request $request): ConversationResource
    {
        $data = $request->validate(['cohort_id' => ['required', 'exists:cohorts,id']]);
        $cohort = Cohort::with('tutor')->findOrFail($data['cohort_id']);

        abort_unless($request->user()->isEnrolledIn($cohort) && $cohort->tutor, 403);

        $conversation = $this->chat->directConversation($request->user(), $cohort->tutor, $cohort);

        return new ConversationResource($conversation->load(['participants', 'latestMessage.user']));
    }

    public function messages(Request $request, Conversation $conversation): AnonymousResourceCollection
    {
        $this->authorizeParticipant($request, $conversation);

        $messages = $conversation->messages()
            ->with('user')
            ->when($request->integer('before_id'), fn ($q, $before) => $q->where('id', '<', $before))
            ->when($request->integer('after_id'), fn ($q, $after) => $q->where('id', '>', $after))
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->reverse()
            ->values();

        return MessageResource::collection($messages);
    }

    public function send(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);

        $data = $request->validate(['body' => ['required', 'string', 'max:4000']]);
        $message = $this->chat->send($conversation, $request->user(), $data['body']);

        return (new MessageResource($message->load('user')))->response()->setStatusCode(201);
    }

    public function read(Request $request, Conversation $conversation): JsonResponse
    {
        $this->authorizeParticipant($request, $conversation);
        $this->chat->markRead($conversation, $request->user());

        return response()->json(['ok' => true]);
    }

    private function authorizeParticipant(Request $request, Conversation $conversation): void
    {
        abort_unless($conversation->hasParticipant($request->user()), 403);
    }
}
