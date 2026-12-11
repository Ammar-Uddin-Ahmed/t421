<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\KidsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Kids mode for the apps (F-117, F-010): child accounts only, behind the kids_mode flag; the reader also needs quran_reader. */
class KidsController extends Controller
{
    public function __construct(private KidsService $kids) {}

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
}
