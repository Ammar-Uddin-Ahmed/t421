<?php

namespace App\Services;

use App\Models\ChildProfile;
use App\Models\ChildProgressEvent;
use App\Models\ChildReadingPosition;
use App\Models\QuranAyah;
use Illuminate\Support\Facades\DB;

/**
 * Records a child's reading in the Quran reader, for the app (API) and the parent portal (web) alike: the last-read place
 * and a progress event for the range read. Callers check the guardian and active consent first.
 */
class ChildReadingService
{
    public function ayahExists(int $surah, int $ayah): bool
    {
        return QuranAyah::query()->where('surah', $surah)->where('ayah', $ayah)->exists();
    }

    /**
     * Moves the last-read place to the given ayah and records the newly read range. Callers send the first ayah of the
     * page as $ayahFrom; when the last saved place is already inside that range (the same page saved twice), the range
     * starts after it instead, so no ayah is counted twice. Saving a place at or before the last one only moves the place.
     */
    public function record(ChildProfile $child, int $surah, int $ayah, ?int $ayahFrom = null): void
    {
        DB::transaction(function () use ($child, $surah, $ayah, $ayahFrom): void {
            $from = $ayahFrom ?? $ayah;
            $previous = ChildReadingPosition::query()->where('child_profile_id', $child->id)->lockForUpdate()->first();

            if ($previous !== null && (int) $previous->surah === $surah && (int) $previous->ayah >= $from) {
                $from = (int) $previous->ayah + 1;
            }

            ChildReadingPosition::updateOrCreate(['child_profile_id' => $child->id], ['surah' => $surah, 'ayah' => $ayah]);

            if ($from > $ayah) {
                return;
            }

            ChildProgressEvent::create([
                'child_profile_id' => $child->id,
                'type' => ChildProgressEvent::TYPE_QURAN_READ,
                'surah' => $surah,
                'ayah_from' => $from,
                'ayah_to' => $ayah,
                'occurred_at' => now(),
            ]);
        });
    }
}
