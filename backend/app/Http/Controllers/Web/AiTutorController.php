<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\AiConversation;
use App\Models\AiMessage;
use App\Services\Ai\AiTutorService;
use App\Services\Ai\RoleplayScenarios;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** AI tutor pages on both websites (F-060 on both, F-037 roleplay on Lisan Pro). Same pipeline as the API. */
class AiTutorController extends Controller
{
    public function __construct(private AiTutorService $tutor) {}

    public function index(Request $request, RoleplayScenarios $scenarios): View
    {
        $modes = $this->tutor->availableModes();

        return view('ai-tutor.index', [
            'modes' => $modes,
            'scenarios' => in_array(AiConversation::MODE_ARABIC, $modes, true) ? $scenarios->all() : [],
            'conversations' => AiConversation::query()->where('user_id', $request->user()->id)->latest('last_message_at')->latest('id')->limit(50)->get()
                ->map(fn (AiConversation $c): array => $this->tutor->presentConversation($c)),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'mode' => ['required', 'string', Rule::in([AiConversation::MODE_ISLAMIC, AiConversation::MODE_ARABIC])],
            'scenario' => ['nullable', 'string', 'max:40'],
        ]);
        $conversation = $this->tutor->start($request->user(), $data['mode'], $data['scenario'] ?? null);

        return redirect()->route('ai-tutor.show', $conversation);
    }

    public function show(Request $request, AiConversation $conversation): View
    {
        $this->authorizeOwner($request, $conversation);
        $this->tutor->expireStale($conversation);

        return view('ai-tutor.show', ['conversation' => $this->tutor->presentConversation($conversation->load('messages'), true)]);
    }

    public function send(Request $request, AiConversation $conversation): RedirectResponse
    {
        $this->authorizeOwner($request, $conversation);
        $data = $request->validate(['text' => ['required', 'string', 'min:2', 'max:2000']]);
        $this->tutor->send($conversation, $data['text']);

        return redirect()->to(route('ai-tutor.show', $conversation).'#latest');
    }

    public function destroy(Request $request, AiConversation $conversation): RedirectResponse
    {
        $this->authorizeOwner($request, $conversation);
        $this->tutor->delete($conversation);

        return redirect()->route('ai-tutor.index')->with('status', __('ai.deleted'));
    }

    public function report(Request $request, AiMessage $message): RedirectResponse
    {
        $this->authorizeOwner($request, $message->conversation);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000']]);
        $this->tutor->report($message, $request->user(), $data['note'] ?? null);

        return back()->with('status', __('ai.reported'));
    }

    private function authorizeOwner(Request $request, ?AiConversation $conversation): void
    {
        abort_unless($conversation !== null && $conversation->user_id === $request->user()->id, 404);
    }
}
