<?php

namespace App\Services\Ai;

use App\Models\ContentItem;

/** A published content item handed to the model as numbered source [n]. Its texts are what quotations are checked against. */
final class RetrievedSource
{
    /**
     * @param  array<string, string>  $texts  locale => approved text
     * @param  list<string>|null  $schools
     */
    public function __construct(
        public readonly int $number,
        public readonly int $contentItemId,
        public readonly int $version,
        public readonly string $area,
        public readonly bool $showsSchools,
        public readonly string $titleEn,
        public readonly ?string $titleAr,
        public readonly array $texts,
        public readonly ?array $schools,
        public readonly ?string $sourceName,
        public readonly ?string $locator,
        public readonly ?string $grade,
        public readonly int $score,
    ) {}

    public static function fromItem(ContentItem $item, int $number, int $score): self
    {
        return new self(
            number: $number,
            contentItemId: $item->id,
            version: (int) $item->version,
            area: $item->area->value,
            showsSchools: $item->area->showsSchools(),
            titleEn: $item->title_en,
            titleAr: $item->title_ar,
            // The approved text, and the source's own explanation when it has one (HadeethEnc hadith), so the tutor can explain
            // as well as quote; quotations are checked against both.
            texts: array_filter([
                'en' => (string) ($item->body['en'] ?? ''),
                'ar' => (string) ($item->body['ar'] ?? ''),
                'explanation en' => (string) ($item->body['explanation']['en'] ?? ''),
                'explanation ar' => (string) ($item->body['explanation']['ar'] ?? ''),
            ]),
            schools: $item->schools ? array_values((array) $item->schools) : null,
            sourceName: $item->source?->name,
            locator: $item->source_locator,
            grade: $item->hadith_grade,
            score: $score,
        );
    }

    /** The block given to the model. */
    public function forPrompt(): string
    {
        $meta = array_filter([
            'area: '.$this->area,
            $this->schools ? 'schools: '.implode(', ', $this->schools) : null,
            $this->sourceName ? 'source: '.$this->sourceName.($this->locator ? ' '.$this->locator : '') : null,
            $this->grade ? 'grade: '.$this->grade : null,
        ]);
        $texts = collect($this->texts)->map(fn (string $text, string $locale): string => "text ({$locale}):\n{$text}")->implode("\n");

        return "[{$this->number}] {$this->titleEn}".($this->titleAr ? " / {$this->titleAr}" : '')."\n".implode('; ', $meta)."\n{$texts}";
    }

    /** @return array<string, mixed> what the learner sees for citation [n] */
    public function citation(): array
    {
        return [
            'n' => $this->number,
            'content_item_id' => $this->contentItemId,
            'version' => $this->version,
            'title' => app()->getLocale() === 'ar' && $this->titleAr ? $this->titleAr : $this->titleEn,
            'area' => $this->area,
            'source' => $this->sourceName,
            'reference' => $this->locator,
            'schools' => $this->schools,
        ];
    }
}
