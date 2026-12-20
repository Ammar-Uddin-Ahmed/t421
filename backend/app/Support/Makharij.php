<?php

namespace App\Support;

/**
 * Articulation points (F-015) on Lisan's own simplified side view of the head (viewBox 0 0 200 200, mouth on the left).
 * The outline and points are drawn here, not copied from any book; web and app draw the same paths. Audio and video
 * of the sounds come only from an approved source, so none is offered.
 */
final class Makharij
{
    /** @var array<string, string> part => SVG path */
    public const OUTLINE = [
        'head' => 'M150 20 C100 10 60 30 55 70 L40 92 L52 97 L45 108 L54 113 L50 123 C55 136 70 141 86 140 L96 178 L140 178 L148 124 C176 102 182 50 150 20 Z',
        'nose' => 'M58 82 C80 77 106 80 126 92',
        'tongue' => 'M58 114 C74 98 100 95 118 110',
        'throat' => 'M118 110 C123 130 123 152 121 178',
    ];

    /** @var list<array{0: string, 1: string, 2: int, 3: int, 4: string}> key, area, x, y, letters */
    private const POINTS = [
        ['jawf', 'jawf', 92, 112, 'ا و ي'],
        ['throat_deep', 'halq', 122, 162, 'ء ه'],
        ['throat_middle', 'halq', 122, 142, 'ع ح'],
        ['throat_near', 'halq', 120, 124, 'غ خ'],
        ['tongue_back', 'lisan', 112, 103, 'ق ك'],
        ['tongue_middle', 'lisan', 92, 99, 'ج ش ي'],
        ['tongue_side', 'lisan', 80, 106, 'ض'],
        ['tongue_edge', 'lisan', 69, 103, 'ل ن ر'],
        ['tongue_tip', 'lisan', 58, 107, 'ت د ط'],
        ['tongue_tip_teeth', 'lisan', 52, 111, 'ص س ز'],
        ['tongue_tip_edge', 'lisan', 49, 103, 'ظ ذ ث'],
        ['lips', 'shafatan', 44, 112, 'ف ب م و'],
        ['nose', 'khayshum', 86, 80, 'غنّة'],
    ];

    /**
     * @return array{outline: array<string, string>, points: list<array{key: string, area: string, area_name: string, name: string, x: int, y: int, letters: string}>}
     */
    public static function diagram(): array
    {
        return [
            'outline' => self::OUTLINE,
            'points' => array_map(fn (array $p): array => [
                'key' => $p[0],
                'area' => $p[1],
                'area_name' => __("quran_study.makharij_points.area_{$p[1]}"),
                'name' => __("quran_study.makharij_points.{$p[0]}"),
                'x' => $p[2],
                'y' => $p[3],
                'letters' => $p[4],
            ], self::POINTS),
        ];
    }
}
