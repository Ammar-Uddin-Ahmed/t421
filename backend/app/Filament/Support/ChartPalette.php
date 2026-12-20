<?php

namespace App\Filament\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Brand colours and shared Chart.js options for the dashboard charts in all panels.
 *
 * Every hex value is an existing brand value: the Lisan green scale from LisanPanel::PALETTES, the gold pair from the v5
 * block of resources/css/app.css (--gold, --gold-d), the Quran emerald (--live / --quran-accent) and the Pro accent
 * (--pro-accent). No new colours.
 */
class ChartPalette
{
    public const TEAL = '#0b5d4b';         // primary 600

    public const TEAL_LIGHT = '#5fa588';   // primary 400

    public const TEAL_PALE = '#cde3da';    // primary 200

    public const TEAL_DEEP = '#063f33';    // primary 900

    public const GOLD = '#c9a24b';         // --gold

    public const GOLD_DEEP = '#8a6a1f';    // --gold-d

    public const EMERALD = '#187a56';      // --live / --quran-accent

    public const PRO = '#3a5a50';          // --pro-accent

    public const INK_MUTED = '#4f6660';    // --ink2

    public const GRID = '#e6e1d3';         // --line

    /** Chart colour per track code: Pro uses the Pro accent and Quran the Quran emerald. */
    public static function forTrack(?string $code, int $index = 0): string
    {
        return match ($code) {
            'pro' => self::PRO,
            'quran' => self::EMERALD,
            default => [self::TEAL, self::GOLD, self::TEAL_LIGHT, self::GOLD_DEEP][$index % 4],
        };
    }

    /** `#rrggbb` to an `rgba()` string, for translucent area fills. */
    public static function alpha(string $hex, float $alpha): string
    {
        [$r, $g, $b] = sscanf(ltrim($hex, '#'), '%02x%02x%02x');

        return "rgba({$r}, {$g}, {$b}, {$alpha})";
    }

    public static function isRtl(): bool
    {
        return app()->getLocale() === 'ar';
    }

    /**
     * Options for a time-series chart with titled axes. In Arabic the time axis runs right to left and the value
     * axis sits on the right, and the legend and tooltips are laid out right to left.
     *
     * @return array<string, mixed>
     */
    public static function axisOptions(string $xTitle, string $yTitle, bool $integerTicks = false, bool $legend = true): array
    {
        $rtl = static::isRtl();
        $font = ['family' => $rtl ? "'IBM Plex Sans Arabic', 'Inter', sans-serif" : "'Inter', 'IBM Plex Sans Arabic', sans-serif"];

        return [
            'maintainAspectRatio' => false,
            'interaction' => ['mode' => 'index', 'intersect' => false],
            'plugins' => [
                'legend' => [
                    'display' => $legend,
                    'position' => 'bottom',
                    'align' => 'start',
                    'rtl' => $rtl,
                    'labels' => ['usePointStyle' => true, 'pointStyle' => 'circle', 'boxWidth' => 8, 'boxHeight' => 8, 'padding' => 16, 'font' => $font],
                ],
                'tooltip' => ['rtl' => $rtl, 'textDirection' => $rtl ? 'rtl' : 'ltr', 'padding' => 10, 'cornerRadius' => 8, 'titleFont' => $font, 'bodyFont' => $font],
            ],
            'scales' => [
                'x' => [
                    'reverse' => $rtl,
                    'grid' => ['display' => false],
                    'border' => ['display' => false],
                    'ticks' => ['font' => $font, 'maxRotation' => 0, 'autoSkipPadding' => 12],
                    'title' => ['display' => true, 'text' => $xTitle, 'color' => self::INK_MUTED, 'font' => $font + ['weight' => '600']],
                ],
                'y' => [
                    'position' => $rtl ? 'right' : 'left',
                    'beginAtZero' => true,
                    'grid' => ['color' => self::GRID],
                    'border' => ['display' => false],
                    'ticks' => ['font' => $font] + ($integerTicks ? ['precision' => 0] : []),
                    'title' => ['display' => true, 'text' => $yTitle, 'color' => self::INK_MUTED, 'font' => $font + ['weight' => '600']],
                ],
            ],
        ];
    }

    /**
     * Ordered, zero-filled buckets ending with the current one.
     *
     * @param  'day'|'week'|'month'  $unit
     * @return Collection<string, Carbon> bucket key => bucket start
     */
    public static function buckets(string $unit, int $count): Collection
    {
        $start = match ($unit) {
            'day' => now()->startOfDay()->subDays($count - 1),
            'week' => now()->startOfWeek()->subWeeks($count - 1),
            'month' => now()->startOfMonth()->subMonths($count - 1),
        };

        return collect(range(0, $count - 1))
            ->map(fn (int $i): Carbon => match ($unit) {
                'day' => $start->copy()->addDays($i),
                'week' => $start->copy()->addWeeks($i),
                'month' => $start->copy()->addMonths($i),
            })
            ->keyBy(fn (Carbon $date): string => static::bucketKey($date, $unit));
    }

    /** @param  'day'|'week'|'month'  $unit */
    public static function bucketKey(Carbon $date, string $unit): string
    {
        return match ($unit) {
            'day' => $date->toDateString(),
            'week' => $date->copy()->startOfWeek()->toDateString(),
            'month' => $date->format('Y-m'),
        };
    }

    /** @param  'day'|'week'|'month'  $unit */
    public static function bucketLabel(Carbon $date, string $unit): string
    {
        return match ($unit) {
            'day', 'week' => $date->translatedFormat('j M'),
            'month' => $date->translatedFormat('M Y'),
        };
    }

    /**
     * Sums (or counts, when $value is null) rows into the buckets.
     *
     * @param  iterable<mixed>  $rows
     * @param  callable(mixed): ?Carbon  $date
     * @param  (callable(mixed): float)|null  $value
     * @param  Collection<string, Carbon>  $buckets
     * @return array<int, float>
     */
    public static function fill(iterable $rows, callable $date, ?callable $value, Collection $buckets, string $unit): array
    {
        $totals = $buckets->map(fn (): float => 0.0)->all();

        foreach ($rows as $row) {
            $at = $date($row);

            if ($at === null) {
                continue;
            }

            $key = static::bucketKey($at, $unit);

            if (array_key_exists($key, $totals)) {
                $totals[$key] += $value === null ? 1 : $value($row);
            }
        }

        return array_values(array_map(fn (float $total): float => round($total, 2), $totals));
    }
}
