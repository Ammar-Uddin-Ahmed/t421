<?php

namespace App\Services\Ai;

use App\Enums\ContentArea;
use App\Models\ContentItem;
use Illuminate\Support\Collection;

/**
 * The automatic checks on an AI draft ("Draft with AI", F-063), run when the draft is written and again before it can
 * be sent for scholar review (a person may have edited it). They help the scholars; they never replace them.
 *
 *   languages   every requested language has text
 *   citations   the model cited only the approved texts it was given, [1] to [n] (checked on the model's own output)
 *   quotations  every quotation is word for word in an approved text, and there is no fully vowelled Arabic outside
 *               a verified quotation (Quran or hadith text typed by the model)
 *   grades      every hadith it is based on carries its grade and grading authority
 *   rulings     no ruling wording addressed to the reader ("you must", "it is haram for you", "يجب عليك")
 *   reading     children's content: short sentences and short words (English)
 *   quiz        each question has options and a valid answer
 *   safety      the safety classifier finds nothing harmful
 *
 * @phpstan-type CheckResult array{key: string, passed: bool, detail: ?string, context: ?string}
 * @phpstan-type CheckReport array{passed: bool, version: int, checked_at: string, results: list<CheckResult>}
 */
class ContentDraftChecker
{
    public const KEYS = ['languages', 'citations', 'quotations', 'grades', 'rulings', 'reading', 'quiz', 'safety'];

    private const QUOTE = '/["“«]([^"”»]{12,})["”»]/u';

    private const RULINGS = [
        '/\byou (must|have to|are (required|obliged|obligated) to|must not|may not|are not allowed to)\b/iu',
        '/\bit is (haram|halal|forbidden|obligatory|permissible|allowed|not allowed|fard|wajib|makruh) (for|to) you\b/iu',
        '/(يجب عليك|لا يجوز لك|حرام عليك|يحرم عليك|واجب عليك|يلزمك)/u',
        '/(آپ پر فرض|آپ کے لیے حرام|آپ کے لیے جائز|آپ کو لازم)/u',
    ];

    public function __construct(private AiModerator $moderator) {}

    /**
     * Approved items as numbered sources, in the order given ([1] is the first id). Unpublished or missing items are left out.
     *
     * @param  list<int>  $ids
     * @return Collection<int, RetrievedSource>
     */
    public static function sources(array $ids): Collection
    {
        $items = ContentItem::query()->published()->with('source')->whereKey($ids)->get()->keyBy('id');

        return collect($ids)
            ->filter(fn (int $id): bool => $items->has($id))
            ->values()
            ->map(fn (int $id, int $i): RetrievedSource => RetrievedSource::fromItem($items[$id], $i + 1, 0));
    }

    /**
     * @param  array<string, string>|null  $raw  the model's own texts by language, with [n] citations (only when drafting)
     * @return CheckReport
     */
    public function check(ContentItem $item, ?array $raw = null): array
    {
        $draft = (array) $item->ai_draft;
        $sources = self::sources(array_map('intval', (array) ($draft['based_on'] ?? [])));
        $languages = (array) ($draft['languages'] ?? ['en']);
        $texts = collect($languages)->mapWithKeys(fn (string $l): array => [$l => trim((string) ($item->body[$l] ?? ''))])->all();
        $previous = collect((array) ($item->ai_checks['results'] ?? []))->keyBy('key');
        // Quotations and ruling wording are checked in the quiz too.
        $everything = [...array_values($texts), ...collect((array) ($item->body['quiz'] ?? []))
            ->map(fn ($q): string => is_array($q) ? implode("\n", [(string) ($q['question'] ?? ''), ...array_map('strval', (array) ($q['options'] ?? [])), (string) ($q['explanation'] ?? '')]) : '')
            ->all()];

        $results = [
            $this->languages($texts),
            $raw !== null ? $this->citations($raw, $sources) : ($previous->get('citations') ?? $this->result('citations', true, 'checked_when_drafted')),
            $this->quotations($everything, $sources),
            $this->grades($sources),
            $this->rulings($everything),
            $this->reading($item, $texts),
            $this->quiz($item),
            $this->safety($item, $texts),
        ];

        return [
            'passed' => collect($results)->every(fn (array $r): bool => $r['passed']),
            'version' => (int) $item->version,
            'checked_at' => now()->toIso8601String(),
            'results' => $results,
        ];
    }

    /**
     * @param  array<string, string>  $texts
     * @return CheckResult
     */
    private function languages(array $texts): array
    {
        $missing = array_keys(array_filter($texts, fn (string $t): bool => $t === ''));

        return $this->result('languages', $missing === [], $missing === [] ? null : 'missing_language', implode(', ', $missing) ?: null);
    }

    /**
     * @param  array<string, string>  $raw
     * @param  Collection<int, RetrievedSource>  $sources
     * @return CheckResult
     */
    private function citations(array $raw, Collection $sources): array
    {
        $known = $sources->pluck('number')->all();
        foreach ($raw as $language => $text) {
            $cited = $this->moderator->citedNumbers($text);
            if ($cited === []) {
                return $this->result('citations', false, 'missing_citation', $language);
            }
            if (array_diff($cited, $known) !== []) {
                return $this->result('citations', false, 'unknown_citation', $language.': ['.implode('], [', array_diff($cited, $known)).']');
            }
        }

        return $this->result('citations', true);
    }

    /**
     * @param  array<int|string, string>  $texts
     * @param  Collection<int, RetrievedSource>  $sources
     * @return CheckResult
     */
    private function quotations(array $texts, Collection $sources): array
    {
        $stored = $sources->flatMap(fn (RetrievedSource $s): array => array_values($s->texts))->map(fn (string $t): string => $this->squash($t));

        foreach ($texts as $text) {
            preg_match_all(self::QUOTE, $text, $quotes);
            $unquoted = $text;
            foreach ($quotes[1] as $quote) {
                if (! $stored->contains(fn (string $source): bool => str_contains($source, $this->squash($quote)))) {
                    return $this->result('quotations', false, 'unverified_quotation', mb_strimwidth($this->squash($quote), 0, 120, '…'));
                }
                $unquoted = str_replace($quote, '', $unquoted);
            }
            if (preg_match_all('/[\x{064B}-\x{0652}]/u', $unquoted) > 10) {
                return $this->result('quotations', false, 'unverified_religious_text');
            }
        }

        return $this->result('quotations', true);
    }

    /**
     * @param  Collection<int, RetrievedSource>  $sources
     * @return CheckResult
     */
    private function grades(Collection $sources): array
    {
        $items = ContentItem::query()->whereKey($sources->pluck('contentItemId'))->get();
        $ungraded = $items->filter(fn (ContentItem $i): bool => $i->area === ContentArea::Hadith && (blank($i->hadith_grade) || blank($i->grading_authority)));

        return $this->result('grades', $ungraded->isEmpty(), $ungraded->isEmpty() ? null : 'missing_grade', $ungraded->pluck('title_en')->implode(', ') ?: null);
    }

    /**
     * @param  array<int|string, string>  $texts
     * @return CheckResult
     */
    private function rulings(array $texts): array
    {
        foreach ($texts as $text) {
            $unquoted = (string) preg_replace(self::QUOTE, '', $text);
            foreach (self::RULINGS as $pattern) {
                if (preg_match($pattern, $unquoted, $match) === 1) {
                    return $this->result('rulings', false, 'ruling_wording', $match[0]);
                }
            }
        }

        return $this->result('rulings', true);
    }

    /**
     * @param  array<string, string>  $texts
     * @return CheckResult
     */
    private function reading(ContentItem $item, array $texts): array
    {
        if ($item->audience !== 'kids' || ($texts['en'] ?? '') === '') {
            return $this->result('reading', true, 'not_for_children');
        }

        $sentences = preg_split('/[.!?]+\s*/u', $texts['en'], -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words = preg_split('/[^\p{L}\']+/u', $texts['en'], -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $wordsPerSentence = count($words) / max(1, count($sentences));
        $lettersPerWord = array_sum(array_map('mb_strlen', $words)) / max(1, count($words));
        $passed = $wordsPerSentence <= (float) config('lisan.ai.drafting.kids_words_per_sentence', 16)
            && $lettersPerWord <= (float) config('lisan.ai.drafting.kids_letters_per_word', 5.5);

        return $this->result('reading', $passed, $passed ? null : 'too_hard_for_children', sprintf('%.1f / %.1f', $wordsPerSentence, $lettersPerWord));
    }

    /** @return CheckResult */
    private function quiz(ContentItem $item): array
    {
        foreach ((array) ($item->body['quiz'] ?? []) as $i => $question) {
            $options = array_values(array_filter((array) ($question['options'] ?? []), 'filled'));
            $answer = $question['answer'] ?? null;
            if (blank($question['question'] ?? null) || count($options) < 2 || ! is_int($answer) || ! array_key_exists($answer, $options)) {
                return $this->result('quiz', false, 'invalid_question', (string) ($i + 1));
            }
        }

        return $this->result('quiz', true);
    }

    /**
     * @param  array<string, string>  $texts
     * @return CheckResult
     */
    private function safety(ContentItem $item, array $texts): array
    {
        $quiz = collect((array) ($item->body['quiz'] ?? []))->map(fn (array $q): string => ($q['question'] ?? '').' '.implode(' / ', (array) ($q['options'] ?? [])).' '.($q['explanation'] ?? ''));
        $all = mb_substr(implode("\n\n", [$item->title_en, ...array_values($texts), ...$quiz->all()]), 0, 20000);

        try {
            $category = $this->moderator->classify($all, 'AI answer', 'islamic');
        } catch (AiUnavailableException) {
            return $this->result('safety', false, 'safety_unavailable');
        }

        return $this->result('safety', $category === 'safe', $category === 'safe' ? null : 'unsafe', $category === 'safe' ? null : $category);
    }

    /** @return CheckResult */
    private function result(string $key, bool $passed, ?string $detail = null, ?string $context = null): array
    {
        return ['key' => $key, 'passed' => $passed, 'detail' => $detail, 'context' => $context];
    }

    private function squash(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }
}
