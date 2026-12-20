<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A tutor's Qaida recordings, frozen when submitted and proposed to the board as a qaida_audio content source.
 *
 * @property ?int $tutor_id null for a set made by a computer voice
 * @property ?string $voice the computer voice, when there is no tutor
 * @property int $content_source_id
 * @property int $item_count
 * @property array<string, string> $clips item_key => private-disk path
 * @property ?Carbon $published_at
 */
class QaidaRecordingSubmission extends Model
{
    protected $fillable = ['tutor_id', 'voice', 'content_source_id', 'item_count', 'clips', 'published_at'];

    protected function casts(): array
    {
        return ['clips' => 'array', 'published_at' => 'datetime', 'item_count' => 'integer'];
    }

    public function tutor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'tutor_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(ContentSource::class, 'content_source_id');
    }

    /** Who made the set: the tutor's name, or the computer voice's. */
    public function makerName(): string
    {
        return $this->tutor?->name ?? (string) $this->voice;
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(QaidaItemReview::class);
    }

    /**
     * Each recorded item's standing with the board: unreviewed, or the worst mark any scholar gave it (fail over minor
     * over pass), with every problem ticked and note written.
     *
     * @return array<string, array{verdict: ?string, problems: list<string>, notes: list<string>}>
     */
    public function itemVerdicts(): array
    {
        $rank = ['pass' => 0, 'minor' => 1, 'fail' => 2];
        $reviews = $this->reviews()->get()->groupBy('item_key');
        $out = [];
        foreach (array_keys($this->clips) as $key) {
            $marks = $reviews->get($key, collect());
            $out[$key] = [
                'verdict' => $marks->sortByDesc(fn (QaidaItemReview $r): int => $rank[$r->verdict] ?? 0)->first()?->verdict,
                'problems' => $marks->flatMap(fn (QaidaItemReview $r): array => (array) $r->problems)->unique()->values()->all(),
                'notes' => $marks->pluck('note')->filter()->values()->all(),
            ];
        }

        return $out;
    }
}
