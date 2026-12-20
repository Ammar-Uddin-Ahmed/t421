<?php

namespace App\Services\Ai;

use App\Enums\ContentArea;
use App\Models\ContentItem;
use Illuminate\Support\Collection;

/**
 * Retrieval from the approved corpus only (F-060, docs/research/43 s3 step 3): content items the scholar board has
 * published for this site. An item tied to a source is used only while that source is usable (board resolution and
 * confirmed licence); areas that must come from a source are skipped without one. Never DEMO items in production.
 *
 * Keyword scoring, no vector store: a question word in the title scores 3, in the text 1. Items below
 * lisan.ai.retrieval.min_score are dropped, so a weak match means a refusal, not a guess.
 */
class SourceRetriever
{
    private const STOP_WORDS = [
        'the', 'and', 'for', 'are', 'was', 'what', 'who', 'why', 'how', 'when', 'where', 'which', 'does', 'did', 'can',
        'could', 'should', 'would', 'about', 'with', 'from', 'that', 'this', 'there', 'their', 'have', 'has', 'into',
        'tell', 'explain', 'please', 'mean', 'means', 'meaning', 'islam', 'islamic', 'you', 'your', 'our', 'any', 'some',
        'في', 'من', 'على', 'الى', 'عن', 'ما', 'ماذا', 'لماذا', 'كيف', 'متى', 'اين', 'هل', 'هو', 'هي', 'ان', 'او', 'مع',
        'هذا', 'هذه', 'ذلك', 'التي', 'الذي', 'لي', 'عن', 'اشرح', 'معنى', 'الاسلام',
    ];

    /** @return Collection<int, RetrievedSource> best first, numbered from 1 */
    public function retrieve(string $question, string $app): Collection
    {
        $terms = $this->terms($question);
        if ($terms === []) {
            return collect();
        }

        $minScore = (int) config('lisan.ai.retrieval.min_score', 3);
        $max = (int) config('lisan.ai.retrieval.max_sources', 5);

        $scored = [];
        $this->candidates($app)->each(function (ContentItem $item) use ($terms, $minScore, &$scored): void {
            if (! $this->usable($item)) {
                return;
            }
            $score = $this->score($item, $terms);
            if ($score >= $minScore) {
                $scored[] = ['item' => $item, 'score' => $score];
            }
        });

        usort($scored, fn (array $a, array $b): int => [$b['score'], $b['item']->id] <=> [$a['score'], $a['item']->id]);

        return collect(array_slice($scored, 0, $max))
            ->values()
            ->map(fn (array $hit, int $i): RetrievedSource => RetrievedSource::fromItem($hit['item'], $i + 1, $hit['score']));
    }

    /**
     * What the tutor can explain now, for the help reply and the "nothing approved" refusal: the titles of usable,
     * published items in this app's scope, newest first. Titles only, exactly as the board published them.
     *
     * @return list<array{content_item_id: int, title: string}>
     */
    public function topics(string $app, int $limit = 6): array
    {
        $arabic = app()->getLocale() === 'ar';

        return $this->candidates($app)
            ->filter(fn (ContentItem $item): bool => $this->usable($item))
            ->sortByDesc(fn (ContentItem $item): array => [$item->published_at?->getTimestamp() ?? 0, $item->id])
            ->take($limit)
            ->map(fn (ContentItem $item): array => [
                'content_item_id' => $item->id,
                'title' => (string) ($arabic && filled($item->title_ar) ? $item->title_ar : ($item->title_en ?: $item->title_ar)),
            ])
            ->filter(fn (array $topic): bool => $topic['title'] !== '')
            ->values()
            ->all();
    }

    /** @return list<string> normalised words of the question, without stop words */
    public function terms(string $text): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', $this->normalise($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = array_map(fn (string $w): string => $this->stem($w), $words);

        return array_values(array_unique(array_filter($words, fn (string $w): bool => mb_strlen($w) >= 3 && ! in_array($w, self::STOP_WORDS, true))));
    }

    /** Lower case; Arabic without diacritics or tatweel and with one form of alef, ya and ta marbuta. */
    public function normalise(string $text): string
    {
        $text = mb_strtolower($text);
        $text = (string) preg_replace('/[\x{064B}-\x{065F}\x{0670}\x{0640}]/u', '', $text);

        return strtr($text, ['أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ى' => 'ي', 'ة' => 'ه']);
    }

    private function stem(string $word): string
    {
        if (mb_strlen($word) > 4 && str_starts_with($word, 'ال')) {
            return mb_substr($word, 2);
        }
        if (preg_match('/^[a-z]{5,}s$/', $word)) {
            return substr($word, 0, -1);
        }

        return $word;
    }

    /** @return Collection<int, ContentItem> */
    private function candidates(string $app): Collection
    {
        return ContentItem::query()
            ->published()
            ->with('source.resolution')
            ->where('area', '!=', ContentArea::VerseOfTheDay->value)
            ->whereIn('audience', ['all', 'teens', 'adults'])
            ->where(fn ($query) => $query->whereNull('app')->orWhere('app', $app))
            ->when(app()->isProduction(), fn ($query) => $query->where('is_demo', false))
            ->limit(2000)
            ->get();
    }

    private function usable(ContentItem $item): bool
    {
        if ($item->content_source_id !== null) {
            return (bool) $item->source?->isUsable();
        }

        return ! $item->area->fromSourceOnly();
    }

    /** @param  list<string>  $terms */
    private function score(ContentItem $item, array $terms): int
    {
        $title = $this->normalise($item->title_en.' '.$item->title_ar);
        $body = $this->normalise(implode(' ', array_filter([
            (string) ($item->body['en'] ?? ''), (string) ($item->body['ar'] ?? ''),
            (string) ($item->body['explanation']['en'] ?? ''), (string) ($item->body['explanation']['ar'] ?? ''),
        ])));
        $score = 0;
        foreach ($terms as $term) {
            if (str_contains($title, $term)) {
                $score += 3;
            } elseif (str_contains($body, $term)) {
                $score += 1;
            }
        }

        return $score;
    }
}
