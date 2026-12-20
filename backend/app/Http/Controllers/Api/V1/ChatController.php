<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\ReportReason;
use App\Http\Controllers\Controller;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Cohort;
use App\Models\Conversation;
use App\Models\Message;
use App\Models\User;
use App\Models\UserBlock;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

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
            ->whereNotIn('user_id', $this->chat->blockedIds($request->user()))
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

    /** Report a message in a conversation the reporter belongs to. Moderators review it in the admin queue. */
    public function report(Request $request, Message $message): JsonResponse
    {
        abort_unless($message->conversation?->hasParticipant($request->user()), 403);

        $data = $request->validate([
            'reason' => ['required', Rule::enum(ReportReason::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->chat->report($message, $request->user(), ReportReason::from($data['reason']), $data['note'] ?? null);

        return response()->json(['message' => __('Thank you. A moderator will review this message.')], 201);
    }

    /** People this user has blocked. */
    public function blocks(Request $request): JsonResponse
    {
        $blocked = UserBlock::query()->where('blocker_id', $request->user()->id)->with('blocked')->latest('id')->get();

        return response()->json(['data' => $blocked->map(fn (UserBlock $b): array => [
            'user_id' => $b->blocked_id,
            'name' => User::shortDisplayName((string) $b->blocked?->name),
            'blocked_at' => $b->created_at?->toIso8601String(),
        ])->values()]);
    }

    /** Block someone you share a conversation with (other ids answer 404, so ids cannot be probed). */
    public function block(Request $request, User $user): JsonResponse
    {
        abort_unless($this->sharesConversation($request->user(), $user), 404);
        $this->chat->block($request->user(), $user);

        return response()->json(['message' => __('Blocked. You will not see their messages, and neither of you can message the other directly.')], 201);
    }

    public function unblock(Request $request, User $user): JsonResponse
    {
        $this->chat->unblock($request->user(), $user);

        return response()->json(['message' => __('Unblocked.')]);
    }

    private function sharesConversation(User $a, User $b): bool
    {
        return $a->conversations()->whereHas('participants', fn ($q) => $q->whereKey($b->id))->exists();
    }

    private function authorizeParticipant(Request $request, Conversation $conversation): void
    {
        abort_unless($conversation->hasParticipant($request->user()), 403);
    }
}
