<?php

namespace App\Filament\Support;

use App\Models\ContentItem;
use App\Models\User;
use App\Services\Ai\ContentDraftChecker;
use App\Services\Ai\RetrievedSource;
use App\Support\SafeSvg;
use Filament\Infolists\Components\TextEntry;
use Illuminate\Support\Carbon;
use Illuminate\Support\HtmlString;

/**
 * What the admin and the scholars see about an AI draft (F-063): who asked for it, its automatic checks, the approved
 * texts it is based on (to compare side by side) and its questions. Shared by Admin > Religious content and the
 * scholars' review queue.
 */
class AiDraftEntries
{
    public static function drafted(ContentItem $item): TextEntry
    {
        $draft = (array) $item->ai_draft;
        $requester = User::query()->find($draft['requested_by'] ?? null);

        return TextEntry::make('ai_drafted')->label(__('ai_drafts.ai_draft'))->badge()->color('warning')
            ->state(__('ai_drafts.drafted_by', [
                'model' => $draft['model'] ?? '—',
                'name' => $requester?->name ?? '—',
                'date' => isset($draft['drafted_at']) ? Carbon::parse($draft['drafted_at'])->toDateString() : '—',
            ]));
    }

    /** @return list<TextEntry> */
    public static function checks(ContentItem $item): array
    {
        return collect((array) ($item->ai_checks['results'] ?? []))->map(function (array $result): TextEntry {
            $detail = $result['detail'] ? __("ai_drafts.details.{$result['detail']}").($result['context'] ? ' '.$result['context'] : '') : null;

            return TextEntry::make("check_{$result['key']}")
                ->label(__("ai_drafts.checks.{$result['key']}"))
                ->badge()
                ->color($result['passed'] ? 'success' : 'danger')
                ->state(($result['passed'] ? __('ai_drafts.passed') : __('ai_drafts.failed')).($detail ? ' · '.$detail : ''));
        })->values()->all();
    }

    /** @return list<TextEntry> the approved texts, each with its reference, to compare with the draft */
    public static function basedOn(ContentItem $item): array
    {
        return ContentDraftChecker::sources(array_map('intval', (array) ($item->ai_draft['based_on'] ?? [])))
            ->map(fn (RetrievedSource $source): TextEntry => TextEntry::make("source_{$source->number}")
                ->label("[{$source->number}] {$source->titleEn}".($source->sourceName ? " · {$source->sourceName} {$source->locator}" : ''))
                ->state(collect($source->texts)->implode("\n\n"))
                ->extraAttributes(['dir' => 'auto', 'class' => 'whitespace-pre-line']))
            ->values()
            ->all();
    }

    /** @return list<TextEntry> the pictures of a story, numbered by scene */
    public static function pictures(ContentItem $item): array
    {
        $pictures = array_values(array_filter((array) ($item->body['illustrations'] ?? []), 'is_string'));
        if ($pictures === []) {
            return [];
        }
        $html = collect($pictures)->map(fn (string $svg, int $i): string => '<figure style="margin:0"><img src="'.SafeSvg::dataUri($svg).'" alt="" style="width:100%;border-radius:12px"><figcaption>'
            .e(__('Scene :n of :total', ['n' => $i + 1, 'total' => count($pictures)])).'</figcaption></figure>')->implode('');

        return [TextEntry::make('pictures')->label(__('ai_drafts.pictures.label'))->helperText(__('ai_drafts.pictures.review'))
            ->state(new HtmlString('<div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(240px,1fr));gap:12px">'.$html.'</div>'))];
    }

    /** @return list<TextEntry> */
    public static function quiz(ContentItem $item): array
    {
        return collect((array) ($item->body['quiz'] ?? []))->map(function (array $q, int $i): TextEntry {
            $options = collect((array) ($q['options'] ?? []))->map(fn (string $option, int $n): string => ($n === ($q['answer'] ?? -1) ? '✓ ' : '• ').$option.($n === ($q['answer'] ?? -1) ? ' ('.__('ai_drafts.correct').')' : ''));

            return TextEntry::make("quiz_{$i}")
                ->label(($i + 1).'. ['.($q['language'] ?? '').'] '.($q['question'] ?? ''))
                ->state($options->implode("\n").(filled($q['explanation'] ?? null) ? "\n".$q['explanation'] : ''))
                ->extraAttributes(['dir' => 'auto', 'class' => 'whitespace-pre-line']);
        })->values()->all();
    }
}
