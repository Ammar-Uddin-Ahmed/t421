<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Models\ChildProgressEvent;
use App\Models\ChildReadingPosition;
use App\Models\QuranAyah;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

/**
 * Quran reader for a child profile (text only). Behind the `quran_reader` flag. Reading needs the guardian's
 * session and an active consent; nothing is stored except the last-read place and a progress event.
 */
class ReaderController extends Controller
{
    public function position(ChildProfile $child): JsonResponse
    {
        Gate::authorize('view', $child);
        $position = $child->readingPosition;

        return response()->json(['data' => $position ? ['surah' => $position->surah, 'ayah' => $position->ayah, 'updated_at' => $position->updated_at->toIso8601String()] : null]);
    }

    /** Saves the last-read place and records that the child read the range from the previous place (or just this ayah). */
    public function savePosition(Request $request, ChildProfile $child): JsonResponse
    {
        Gate::authorize('update', $child);

        $data = $request->validate([
            'surah' => ['required', 'integer', 'between:1,114'],
            'ayah' => ['required', 'integer', 'min:1'],
            'ayah_from' => ['nullable', 'integer', 'min:1', 'lte:ayah'],
        ]);

        if (! $child->hasActiveConsent()) {
            return response()->json(['message' => __('A parent must give consent first.'), 'code' => 'consent_required'], 403);
        }

        abort_unless(QuranAyah::query()->where('surah', $data['surah'])->where('ayah', $data['ayah'])->exists(), 422, __('That ayah does not exist.'));

        DB::transaction(function () use ($child, $data): void {
            ChildReadingPosition::updateOrCreate(['child_profile_id' => $child->id], ['surah' => $data['surah'], 'ayah' => $data['ayah']]);
            ChildProgressEvent::create([
                'child_profile_id' => $child->id,
                'type' => ChildProgressEvent::TYPE_QURAN_READ,
                'surah' => $data['surah'],
                'ayah_from' => $data['ayah_from'] ?? $data['ayah'],
                'ayah_to' => $data['ayah'],
                'occurred_at' => now(),
            ]);
        });

        return $this->position($child->refresh());
    }

    /** Progress summary for the parent: recent events and totals. */
    public function progress(ChildProfile $child): JsonResponse
    {
        Gate::authorize('view', $child);

        $events = $child->progressEvents()->latest('occurred_at')->limit(30)->get();

        return response()->json(['data' => [
            'ayat_read' => (int) $child->progressEvents()->where('type', ChildProgressEvent::TYPE_QURAN_READ)->sum(DB::raw('ayah_to - ayah_from + 1')),
            'last_read_at' => $events->first()?->occurred_at?->toIso8601String(),
            'recent' => $events->map(fn (ChildProgressEvent $e): array => [
                'type' => $e->type, 'surah' => $e->surah, 'ayah_from' => $e->ayah_from, 'ayah_to' => $e->ayah_to,
                'occurred_at' => $e->occurred_at->toIso8601String(),
            ])->all(),
        ]]);
    }
}
