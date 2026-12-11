<?php

namespace App\Filament\Scholar;

use App\Enums\ContentArea;
use App\Enums\ContentStatus;
use App\Models\ContentItem;
use App\Models\ScholarProfile;
use Illuminate\Database\Eloquent\Builder;

/** Shared queries for the scholar dashboard, always for the signed-in scholar. */
final class ScholarScope
{
    public static function profile(): ?ScholarProfile
    {
        return auth()->user()?->scholarProfile;
    }

    /** Content in review, in an area this scholar covers, that they have not yet reviewed in its current version. */
    public static function waitingForMe(): Builder
    {
        $profile = self::profile();
        $areas = collect(ContentArea::cases())
            ->filter(fn ($area): bool => $profile?->covers($area->specialisation()) ?? false)
            ->map(fn ($area): string => $area->value)->values()->all();

        return ContentItem::query()
            ->where('status', ContentStatus::InReview)
            ->whereIn('area', $areas === [] ? ['__none__'] : $areas)
            ->whereDoesntHave('approvals', fn (Builder $q) => $q->where('scholar_profile_id', $profile?->id ?? 0)->whereColumn('content_approvals.version', 'content_items.version'));
    }
}
