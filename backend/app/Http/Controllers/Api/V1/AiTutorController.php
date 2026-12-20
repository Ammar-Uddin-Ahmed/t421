<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Services\Ai\AiTutorService;
use App\Services\Ai\RoleplayScenarios;
use App\Services\Speech\SpeechToText;
use App\Services\Speech\SpeechToTextException;
use App\Services\Speech\VoicePolicy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * AI tutor API for both apps (F-060 islamic teacher, F-037 Arabic roleplay). Routes sit behind `feature:ai_tutor`
 * and `adult` (child accounts are always refused); sending a message is also rate limited per user (`throttle:ai`).
 */
class AiTutorController extends Controller
{
    public function __construct(private AiTutorService $tutor) {}

    public function options(RoleplayScenarios $scenarios): JsonResponse
    {
        return response()->json(['data' => [
            'modes' => $this->tutor->availableModes(),
            'scenarios' => in_array(AiConversation::MODE_ARABIC, $this->tutor->availableModes(), true) ? $scenarios->all() : [],
        ]]);
    }

    public function index(Request $request): JsonResponse
    {
        return response()->json(['data' => AiConversation::query()->where('user_id', $request->user()->id)->latest('last_message_at')->latest('id')->limit(50)->get()
            ->map(fn (AiConversation $c): array => $this->tutor->presentConversation($c))->values()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'string', Rule::in([AiConversation::MODE_ISLAMIC, AiConversation::MODE_ARABIC])],
            'scenario' => ['nullable', 'string', 'max:40'],
        ]);
        $conversation = $this->tutor->start($request->user(), $data['mode'], $data['scenario'] ?? null);

        return response()->json(['data' => $this->tutor->presentConversation($conversation->load('messages'), true)], 201);
    }

    public function show(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->authorizeOwner($request, $conversation);
        $this->tutor->expireStale($conversation);

        return response()->json(['data' => $this->tutor->presentConversation($conversation->load('messages'), true)]);
    }

    public function send(Request $request, AiConversation $conversation): JsonResponse
    {
        $this->authorizeOwner($request, $conversation);
        $data = $request->validate(['text' => ['required', 'string', 'min:2', 'max:2000']]);
        [$mine, $reply] = $this->tutor->send($conversation, $data['text']);

        return response()->json(['data' => [
            'message' => $this->tutor->presentMessage($mine),
            'reply' => $this->tutor->presentMessage($reply),
        ]], 201);
    }

    /**
     * A spoken reply (F-037 voice input): the audio is transcribed by the shared speech service (F-116) under the
     * F-091 rules (adults who opted in only), then goes through the same pipeline as a typed message. The audio is not
     * stored; only the transcript, with personal data stripped, is kept in the conversation.
     */
    public function voice(Request $request, AiConversation $conversation, SpeechToText $speech, VoicePolicy $voice): JsonResponse
    {
        $this->authorizeOwner($request, $conversation);
        $request->validate(VoiceController::audioRules());
        abort_unless($voice->canTranscribe($request->user()) && $speech->isConfigured(), 403, __('ai.voice.not_allowed'));

        $audio = $request->file('audio');
        $language = $conversation->mode === AiConversation::MODE_ARABIC ? 'ar' : app()->getLocale();
        try {
            $transcript = trim($speech->transcribe((string) file_get_contents($audio->getRealPath()), 'reply.'.($audio->getClientOriginalExtension() ?: 'webm'), $language)->text);
        } catch (SpeechToTextException) {
            return response()->json(['message' => __('ai.voice.failed')], 503);
        }
        if (mb_strlen($transcript) < 2) {
            return response()->json(['message' => __('ai.voice.empty'), 'errors' => ['audio' => [__('ai.voice.empty')]]], 422);
        }

        [$mine, $reply] = $this->tutor->send($conversation, mb_substr($transcript, 0, 2000));

        return response()->json(['data' => [
            'message' => $this->tutor->presentMessage($mine),
            'reply' => $this->tutor->presentMessage($reply),
        ]], 201);
    }

    public function destroy(Request $request, AiConversation $conversation): Response
    {
        $this->authorizeOwner($request, $conversation);
        $this->tutor->delete($conversation);

        return response()->noContent();
    }

    public function report(Request $request, AiMessage $message): JsonResponse
    {
        $this->authorizeOwner($request, $message->conversation);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $this->tutor->report($message, $request->user(), $data['note'] ?? null);

        return response()->json(['message' => __('ai.reported')], 201);
    }

    /** Another learner's conversation does not exist for this user. */
    private function authorizeOwner(Request $request, ?AiConversation $conversation): void
    {
        abort_unless($conversation !== null && $conversation->user_id === $request->user()->id, 404);
    }
}
