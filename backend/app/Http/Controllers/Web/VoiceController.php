<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\VoiceRecording;
use App\Services\Features;
use App\Services\Speech\PronunciationPhrases;
use App\Services\Speech\SpeechToText;
use App\Services\Speech\VoicePolicy;
use App\Services\Speech\VoiceRecordingService;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Website pages for speech practice (both sites): recitation with word check and teacher inbox (F-016, F-017, F-018
 * as recitation accuracy only), pronunciation practice with read-aloud and repeat-after (F-036, F-116, F-020).
 * The pages call the same JSON actions as the apps (Api\V1\VoiceController) through session-authenticated routes.
 */
class VoiceController extends Controller
{
    public function __construct(private VoicePolicy $policy, private SpeechToText $speech) {}

    public function recite(Request $request): View
    {
        return view('voice.recite', [
            'status' => $this->status($request),
            'recordings' => $this->recordings($request, VoiceRecording::KIND_RECITATION),
        ]);
    }

    public function pronounce(Request $request, PronunciationPhrases $phrases): View
    {
        return view('voice.pronounce', [
            'status' => $this->status($request),
            'phrases' => $phrases->forUser($request->user()),
            'recordings' => $this->recordings($request, VoiceRecording::KIND_PHRASE),
        ]);
    }

    public function consent(Request $request): RedirectResponse
    {
        $data = $request->validate(['opt_in' => ['required', 'boolean']]);
        $this->policy->setOptIn($request->user(), (bool) $data['opt_in']);

        return back()->with('status', $data['opt_in'] ? __('Speech checking is on.') : __('Speech checking is off.'));
    }

    public function destroy(Request $request, VoiceRecording $recording, VoiceRecordingService $service): RedirectResponse
    {
        abort_unless($recording->user_id === $request->user()->id, 404);
        $service->delete($recording);

        return back()->with('status', __('Recording deleted.'));
    }

    /** Streams the decrypted audio of a recording through a short-lived signed link (F-091: never a public file). */
    public function audio(VoiceRecording $recording, VoiceRecordingService $service): Response
    {
        return response($service->audio($recording), 200, [
            'Content-Type' => $recording->mime ?: 'audio/webm',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** @return array<string, mixed> */
    private function status(Request $request): array
    {
        return $this->policy->status($request->user(), $this->speech->isConfigured())
            + ['voice_commands' => app(Features::class)->enabled('voice_commands')];
    }

    /** @return Collection<int, VoiceRecording> */
    private function recordings(Request $request, string $kind): Collection
    {
        return VoiceRecording::query()->where('user_id', $request->user()->id)->where('kind', $kind)
            ->with('submissions.tutor', 'phraseVariant.phrase')->latest('id')->limit(20)->get();
    }
}
