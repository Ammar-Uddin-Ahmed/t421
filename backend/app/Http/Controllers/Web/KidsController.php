<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\KidsQaidaService;
use App\Services\KidsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/** Kids mode on both websites (F-117, F-010): the child home and the one-ayah-per-screen reader. Child accounts only. */
class KidsController extends Controller
{
    public function __construct(private KidsService $kids, private KidsQaidaService $qaida) {}

    public function home(Request $request): View
    {
        return view('kids.home', ['home' => $this->kids->home($request->user())]);
    }

    public function read(Request $request): View
    {
        abort_unless($this->kids->readerAvailable(), 404);
        $data = $request->validate(['surah' => ['nullable', 'integer', 'between:1,114'], 'ayah' => ['nullable', 'integer', 'min:1']]);

        return view('kids.read', ['ayah' => $this->kids->ayah($request->user(), $data['surah'] ?? null, $data['ayah'] ?? null)]);
    }

    /** Next or back: saves the new place, then shows it. */
    public function move(Request $request): RedirectResponse
    {
        abort_unless($this->kids->readerAvailable(), 404);
        $data = $request->validate(['surah' => ['required', 'integer', 'between:1,114'], 'ayah' => ['required', 'integer', 'min:1']]);
        $this->kids->savePosition($request->user(), $data['surah'], $data['ayah']);

        return redirect()->route('kids.read', ['surah' => $data['surah'], 'ayah' => $data['ayah']]);
    }

    /** Guided Qaida (F-013): one item at a time, in the existing order, moving on by itself. */
    public function qaida(Request $request): View
    {
        abort_unless($this->qaida->available(), 404);

        return view('kids.qaida', ['session' => $this->qaida->session($request->user())]);
    }

    /** The player saves the place after each item (called from the page, so it answers JSON). */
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
}
