<?php

namespace App\Filament\Scholar\Widgets;

use App\Enums\ContentStatus;
use App\Filament\Support\ChartPalette;
use App\Models\ContentItem;
use Filament\Widgets\ChartWidget;
use Illuminate\Contracts\Support\Htmlable;

/** All board content by where it is in review: draft, in review, changes requested, approved, published, withdrawn. */
class BoardContentChart extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $maxHeight = '300px';

    public function getHeading(): string|Htmlable|null
    {
        return __('Board content by status');
    }

    public function getDescription(): string|Htmlable|null
    {
        return __('Every religious content item, across all areas.');
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $counts = ContentItem::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $colours = [ChartPalette::TEAL_PALE, ChartPalette::GOLD, ChartPalette::GOLD_DEEP, ChartPalette::TEAL_LIGHT, ChartPalette::TEAL, ChartPalette::INK_MUTED];
        $statuses = ContentStatus::cases();

        return [
            'datasets' => [[
                'label' => __('Items'),
                'data' => array_map(fn (ContentStatus $s): int => (int) ($counts[$s->value] ?? 0), $statuses),
                'backgroundColor' => array_slice($colours, 0, count($statuses)),
                'borderWidth' => 0,
            ]],
            'labels' => array_map(fn (ContentStatus $s): string => (string) $s->getLabel(), $statuses),
        ];
    }

    protected function getOptions(): array
    {
        return ['plugins' => ['legend' => ['position' => 'bottom']], 'cutout' => '62%'];
    }
}
