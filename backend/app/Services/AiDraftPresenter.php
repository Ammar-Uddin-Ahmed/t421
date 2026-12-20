<?php

namespace App\Services;

use App\Models\ContentItem;

/**
 * What learners see of a published AI draft (F-063): its practice questions, and its references listed once instead of
 * repeated after every sentence. Also splits any story into scenes (F-050). Display only: the stored text stays exactly as the scholars approved it.
 */
class AiDraftPresenter
{
    /** @var list<array{title: string, source: ?string, reference: ?string, grade: ?string, content_item_id: ?int}> */
    private array $references = [];

    /** @var array<string, int> the reference as written in the text => its number */
    private array $written = [];

    public function __construct(private ContentItem $item)
    {
        $stored = $item->isAiDraft() ? array_values(array_filter((array) ($item->body['references'] ?? []), 'is_array')) : [];
        if ($stored === []) {
            return;
        }

        $basedOn = ContentItem::query()->whereKey(array_column($stored, 'content_item_id'))->get()->keyBy('id');
        $app = app(AppProfile::class)->key();
        $arabic = app()->getLocale() === 'ar';

        foreach ($stored as $i => $reference) {
            $text = $basedOn->get($reference['content_item_id'] ?? 0);
            $titles = array_filter([(string) ($reference['title'] ?? ''), (string) $text?->title_ar]);
            foreach (filled($reference['source'] ?? null) ? [$reference['source']] : $titles as $name) {
                $this->written[implode(', ', array_filter([$name, $reference['reference'] ?? null]))] ??= $i + 1;
            }

            $open = $text !== null && $text->status->value === 'published' && $text->isVisibleIn($app) && ! ($text->is_demo && app()->isProduction());
            $this->references[] = [
                'title' => $arabic && filled($text?->title_ar) ? $text->title_ar : (string) ($reference['title'] ?? ''),
                'source' => $reference['source'] ?? null,
                'reference' => $reference['reference'] ?? null,
                'grade' => $text?->hadith_grade,
                // Only when this app can open the approved text.
                'content_item_id' => $open ? $text->id : null,
            ];
        }
    }

    /** @return list<array{title: string, source: ?string, reference: ?string, grade: ?string, content_item_id: ?int}> */
    public function references(): array
    {
        return $this->references;
    }

    /** One approved text: its repeated reference is left out. Several: each becomes its number in references(). */
    public function text(string $text): string
    {
        foreach ($this->written as $reference => $number) {
            $mark = count($this->references) > 1 ? " [{$number}]" : '';
            $text = (string) preg_replace('/\s*\('.preg_quote((string) $reference, '/').'\)/u', $mark, $text);
        }

        return trim($text);
    }

    /** Read one scene at a time: the story areas, and "Draft with AI" stories in any area. */
    public function isStory(): bool
    {
        return $this->item->area->isStory() || ($this->item->ai_draft['kind'] ?? null) === 'story';
    }

    /**
     * The scenes of a story: its paragraphs, in order. Empty for anything else, or when there is only one paragraph.
     *
     * @return list<string>
     */
    public function scenes(string $text): array
    {
        if (! $this->isStory()) {
            return [];
        }
        $scenes = preg_split('/\R\s*\R/u', $this->text($text)) ?: [];
        $scenes = array_values(array_filter(array_map('trim', $scenes), fn (string $s): bool => $s !== ''));

        return count($scenes) > 1 ? $scenes : [];
    }

    /**
     * The approved picture of each scene (SVG, cleaned by SafeSvg when it was drawn). Empty when there are none, or when
     * they no longer match the scenes one to one, for example after an edit.
     *
     * @param  list<string>  $scenes
     * @return list<string>
     */
    public function illustrations(array $scenes): array
    {
        $pictures = array_values(array_filter((array) ($this->item->body['illustrations'] ?? []), 'is_string'));

        return $scenes !== [] && count($pictures) === count($scenes) ? $pictures : [];
    }

    /**
     * Practice questions in the reader's language, or in English when there are none. Incomplete questions are left out.
     *
     * @return list<array{question: string, options: list<string>, answer: int, explanation: ?string}>
     */
    public function quiz(): array
    {
        $valid = collect((array) ($this->item->body['quiz'] ?? []))->filter(fn ($q): bool => is_array($q)
            && filled($q['question'] ?? null)
            && count((array) ($q['options'] ?? [])) >= 2
            && isset($q['answer'], $q['options'][(int) $q['answer']]));
        $mine = $valid->where('language', app()->getLocale());

        return ($mine->isNotEmpty() ? $mine : $valid->where('language', 'en'))
            ->map(fn (array $q): array => [
                'question' => $this->text((string) $q['question']),
                'options' => array_values(array_map('strval', $q['options'])),
                'answer' => (int) $q['answer'],
                'explanation' => $this->text((string) ($q['explanation'] ?? '')) ?: null,
            ])
            ->values()
            ->all();
    }
}
