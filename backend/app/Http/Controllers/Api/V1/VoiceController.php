<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\VoiceRecordingResource;
use App\Models\VoiceRecording;
use App\Services\Features;
use App\Services\Speech\LicensedRecitation;
use App\Services\Speech\PronunciationPhrases;
use App\Services\Speech\SpeechToText;
use App\Services\Speech\SpeechToTextException;
use App\Services\Speech\VerseVoiceSearch;
use App\Services\Speech\VoiceCommandParser;
use App\Services\Speech\VoicePolicy;
use App\Services\Speech\VoiceRecordingService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Speech and voice API (both apps). Recordings, checks and the teacher inbox need voice_scoring; voice search, voice
 * commands and dictation need voice_commands. VoicePolicy (F-091) decides who may record and whose audio may be sent
 * to the speech service; a refusal is a 403 with a message the app shows as is.
 */
class VoiceController extends Controller
{
    public const AUDIO_TYPES = 'audio/webm,video/webm,audio/ogg,video/ogg,application/ogg,audio/mp4,video/mp4,audio/x-m4a,audio/m4a,audio/aac,audio/mpeg,audio/wav,audio/x-wav,audio/wave,audio/x-caf';

    public function __construct(private VoiceRecordingService $recordings, private VoicePolicy $policy) {}

    /** @return array<string, list<string>> */
    public static function audioRules(): array
    {
        return ['audio' => ['required', 'file', 'max:'.(int) config('lisan.speech.max_upload_kb'), 'mimetypes:'.self::AUDIO_TYPES]];
    }

    public function status(Request $request, SpeechToText $speech, Features $features): JsonResponse
    {
        return response()->json(['data' => $this->policy->status($request->user(), $speech->isConfigured()) + [
            'voice_scoring' => $features->enabled('voice_scoring'),
            'voice_commands' => $features->enabled('voice_commands'),
            'commands' => array_keys(VoiceCommandParser::COMMANDS),
        ]]);
    }

    public function consent(Request $request): JsonResponse
    {
        $data = $request->validate(['opt_in' => ['required', 'boolean']]);
        $this->policy->setOptIn($request->user(), (bool) $data['opt_in']);

        return response()->json(['opted_in' => $this->policy->hasOptedIn($request->user())]);
    }

    /** The verbatim ayat (Tanzil import) a learner is about to recite. */
    public function ayat(Request $request, LicensedRecitation $reciters): JsonResponse
    {
        $data = $request->validate([
            'surah' => ['required', 'integer', 'between:1,114'],
            'from' => ['required', 'integer', 'min:1'],
            'to' => ['nullable', 'integer', 'gte:from'],
        ]);
        $text = $this->recordings->ayahText((int) $data['surah'], (int) $data['from'], (int) ($data['to'] ?? $data['from']));
        abort_if($text === '', 404, __('This verse is not in the imported Quran text.'));

        return response()->json(['data' => [
            'surah' => (int) $data['surah'], 'from' => (int) $data['from'], 'to' => (int) ($data['to'] ?? $data['from']),
            'text' => $text,
            'credit' => __('Quran text: Tanzil Project (tanzil.net)'),
            'reciter' => $reciters->forAyah((int) $data['surah'], (int) $data['from']),
        ]]);
    }

    /** F-036, F-020: the reviewed phrases this learner can practise saying. */
    public function phrases(Request $request, PronunciationPhrases $phrases): JsonResponse
    {
        return response()->json(['data' => $phrases->forUser($request->user())]);
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        return VoiceRecordingResource::collection(
            VoiceRecording::query()->where('user_id', $request->user()->id)
                ->with('submissions.tutor', 'phraseVariant.phrase')->latest('id')->limit(50)->get()
        );
    }

    public function store(Request $request): VoiceRecordingResource|JsonResponse
    {
        $data = $request->validate(self::audioRules() + [
            'kind' => ['required', Rule::in([VoiceRecording::KIND_RECITATION, VoiceRecording::KIND_PHRASE])],
            'surah' => ['required_if:kind,recitation', 'nullable', 'integer', 'between:1,114'],
            'ayah_from' => ['required_if:kind,recitation', 'nullable', 'integer', 'min:1'],
            'ayah_to' => ['nullable', 'integer', 'gte:ayah_from'],
            'phrase_variant_id' => ['required_if:kind,phrase', 'nullable', 'integer'],
            'duration_ms' => ['nullable', 'integer', 'min:0', 'max:600000'],
            'check' => ['nullable', 'boolean'],
        ]);

        try {
            $recording = $this->recordings->store($request->user(), $request->file('audio'), $data);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        $checkError = null;
        if ($request->boolean('check') && $this->policy->canTranscribe($request->user())) {
            try {
                $this->recordings->check($recording);
            } catch (SpeechToTextException $e) {
                $checkError = $e->getMessage();
            }
        }

        return (new VoiceRecordingResource($recording->load('submissions.tutor', 'phraseVariant.phrase')))
            ->additional(['check_error' => $checkError])
            ->response()->setStatusCode(201);
    }

    public function show(Request $request, VoiceRecording $recording): VoiceRecordingResource
    {
        $this->own($request, $recording);

        return new VoiceRecordingResource($recording->load('submissions.tutor', 'phraseVariant.phrase'));
    }

    public function check(Request $request, VoiceRecording $recording): VoiceRecordingResource|JsonResponse
    {
        $this->own($request, $recording);

        try {
            $this->recordings->check($recording);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (SpeechToTextException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return new VoiceRecordingResource($recording->load('submissions.tutor', 'phraseVariant.phrase'));
    }

    public function submit(Request $request, VoiceRecording $recording): JsonResponse
    {
        $this->own($request, $recording);
        $data = $request->validate(['note' => ['nullable', 'string', 'max:1000'], 'cohort_id' => ['nullable', 'integer']]);
        $this->recordings->submit($request->user(), $recording, $data['note'] ?? null, isset($data['cohort_id']) ? (int) $data['cohort_id'] : null);

        return response()->json([
            'message' => __('Sent to your teacher.'),
            'data' => (new VoiceRecordingResource($recording->load('submissions.tutor', 'phraseVariant.phrase')))->resolve(),
        ], 201);
    }

    public function destroy(Request $request, VoiceRecording $recording): JsonResponse
    {
        $this->own($request, $recording);
        $this->recordings->delete($recording);

        return response()->json(['message' => __('Recording deleted.')]);
    }

    /** F-022: say part of a verse; the matching ayat from the imported text. The audio is not kept. */
    public function search(Request $request, VerseVoiceSearch $search): JsonResponse
    {
        $request->validate(self::audioRules());

        return $this->transcribing($request, 'ar', fn (string $text): array => ['transcript' => $text, 'results' => $search->search($text)]);
    }

    /** F-065: one spoken command from the fixed set, or null. The audio is not kept. */
    public function command(Request $request, VoiceCommandParser $parser): JsonResponse
    {
        $data = $request->validate(self::audioRules() + ['language' => ['nullable', Rule::in(['ar', 'en'])]]);

        return $this->transcribing($request, $data['language'] ?? app()->getLocale(), fn (string $text): array => ['transcript' => $text, 'command' => $parser->parse($text)]);
    }

    /** F-116 speech-to-text: the words of a short recording. The audio is not kept. */
    public function transcribe(Request $request): JsonResponse
    {
        $data = $request->validate(self::audioRules() + ['language' => ['nullable', Rule::in(['ar', 'en'])]]);

        return $this->transcribing($request, $data['language'] ?? 'ar', fn (string $text): array => ['transcript' => $text]);
    }

    /** @param  callable(string): array<string, mixed>  $present */
    private function transcribing(Request $request, string $language, callable $present): JsonResponse
    {
        try {
            $transcription = $this->recordings->transcribeOnly($request->user(), $request->file('audio'), $language);
        } catch (AuthorizationException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        } catch (SpeechToTextException $e) {
            return response()->json(['message' => $e->getMessage()], 503);
        }

        return response()->json(['data' => $present($transcription->text)]);
    }

    private function own(Request $request, VoiceRecording $recording): void
    {
        abort_unless($recording->user_id === $request->user()->id, 404);
    }
}
