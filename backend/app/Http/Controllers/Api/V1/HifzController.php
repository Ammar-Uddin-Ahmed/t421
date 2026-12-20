<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Models\User;
use App\Services\HifzService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Memorisation tracker and test modes (F-019, F-021), behind quran_reader and hifz_tools. For the signed-in learner
 * (me/hifz) or, run by the guardian, for a child profile (children/{child}/hifz). The guardian always sees the child's
 * tracker; saving anything for a child needs the guardian's active consent, as in the reader.
 */
class HifzController extends Controller
{
    public function __construct(private HifzService $hifz) {}

    public function showChild(Request $request, ChildProfile $child): JsonResponse
    {
        return $this->show($request, $child);
    }

    public function setChildSurah(Request $request, ChildProfile $child, int $surah): JsonResponse
    {
        return $this->setSurah($request, $surah, $child);
    }

    public function testChild(Request $request, ChildProfile $child): JsonResponse
    {
        return $this->test($request, $child);
    }

    public function recordChild(Request $request, ChildProfile $child): JsonResponse
    {
        return $this->record($request, $child);
    }

    public function show(Request $request, ?ChildProfile $child = null): JsonResponse
    {
        return response()->json(['data' => $this->hifz->summary($this->learner($request, $child, false))]);
    }

    public function setSurah(Request $request, int $surah, ?ChildProfile $child = null): JsonResponse
    {
        $learner = $this->learner($request, $child, true);
        $data = $request->validate(['memorised_to' => ['required', 'integer', 'min:0']]);
        $this->hifz->setMemorised($learner, $surah, $data['memorised_to']);

        return response()->json(['data' => $this->hifz->summary($learner)]);
    }

    public function test(Request $request, ?ChildProfile $child = null): JsonResponse
    {
        $learner = $this->learner($request, $child, false);
        $data = $request->validate(['mode' => ['required', Rule::in(['hidden', 'random_start'])], 'surah' => ['nullable', 'integer', 'between:1,114']]);

        return response()->json(['data' => $this->hifz->test($learner, $data['mode'], $data['surah'] ?? null)]);
    }

    public function record(Request $request, ?ChildProfile $child = null): JsonResponse
    {
        $learner = $this->learner($request, $child, true);
        $data = $request->validate([
            'mode' => ['required', Rule::in(HifzService::MODES)],
            'surah' => ['required', 'integer', 'between:1,114'],
            'ayah' => ['nullable', 'integer', 'min:1'],
            'grade' => ['required', Rule::in(['again', 'hard', 'good', 'easy'])],
        ]);

        return response()->json(['data' => $this->hifz->record($learner, $data['mode'], $data['surah'], $data['ayah'] ?? null, $data['grade'])], 201);
    }

    private function learner(Request $request, ?ChildProfile $child, bool $writing): User|ChildProfile
    {
        if ($child === null) {
            return $request->user();
        }
        Gate::authorize($writing ? 'update' : 'view', $child);
        if ($writing && ! $child->hasActiveConsent()) {
            abort(response()->json(['message' => __('A parent must give consent first.'), 'code' => 'consent_required'], 403));
        }

        return $child;
    }
}
