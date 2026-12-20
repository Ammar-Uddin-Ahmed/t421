<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\KidsQaidaService;
use App\Services\KidsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Kids mode for the apps (F-117, F-010): child accounts only, behind the kids_mode flag; the reader also needs quran_reader. */
class KidsController extends Controller
{
    public function __construct(private KidsService $kids, private KidsQaidaService $qaida) {}

    public function home(Request $request): JsonResponse
    {
        return response()->json(['data' => $this->kids->home($request->user())]);
    }

    public function ayah(Request $request): JsonResponse
    {
        abort_unless($this->kids->readerAvailable(), 404);
        $data = $request->validate(['surah' => ['nullable', 'integer', 'between:1,114'], 'ayah' => ['nullable', 'integer', 'min:1']]);

        return response()->json(['data' => $this->kids->ayah($request->user(), $data['surah'] ?? null, $data['ayah'] ?? null)]);
    }

    public function savePosition(Request $request): JsonResponse
    {
        abort_unless($this->kids->readerAvailable(), 404);
        $data = $request->validate(['surah' => ['required', 'integer', 'between:1,114'], 'ayah' => ['required', 'integer', 'min:1']]);
        $position = $this->kids->savePosition($request->user(), $data['surah'], $data['ayah']);

        return response()->json(['data' => ['surah' => $position->surah, 'ayah' => $position->ayah, 'ayat_read' => $position->ayat_read]]);
    }

    /** Guided Qaida (F-013): the child's current step and place. */
    public function qaida(Request $request): JsonResponse
    {
        abort_unless($this->qaida->available(), 404);

        return response()->json(['data' => $this->qaida->session($request->user())]);
    }

    public function qaidaMove(Request $request): JsonResponse
    {
        abort_unless($this->qaida->available(), 404);
        $data = $request->validate(['step' => ['required', 'integer', 'min:0'], 'item' => ['required', 'integer', 'min:0']]);
        $position = $this->qaida->move($request->user(), $data['step'], $data['item']);

        return response()->json(['data' => ['step' => $position->step, 'item' => $position->item, 'items_seen' => $position->items_seen]]);
    }

    /** A recognition answer from the Qaida player ("which one is this?"). */
    public function qaidaAnswer(Request $request): JsonResponse
    {
        abort_unless($this->qaida->available(), 404);
        $data = $request->validate(['item_key' => ['required', 'string', 'max:40'], 'correct' => ['required', 'boolean']]);
        $this->qaida->answer($request->user(), $data['item_key'], (bool) $data['correct']);

        return response()->json(['data' => ['saved' => true]]);
    }

    /** The lesson player's catch-up after offline use: its furthest lesson, queued answers and stars. */
    public function qaidaSync(Request $request): JsonResponse
    {
        abort_unless($this->qaida->available() && $this->qaida->playerV2(), 404);
        $data = $request->validate(KidsQaidaService::SYNC_RULES);
        $answers = array_map(fn (array $a): array => ['item_key' => $a['item_key'], 'correct' => (bool) $a['correct']], $data['answers'] ?? []);

        return response()->json(['data' => $this->qaida->sync($request->user(), $data['position']['lesson_id'] ?? null, $answers, (int) ($data['stars'] ?? 0), $data['sync_id'] ?? null)]);
    }
}
