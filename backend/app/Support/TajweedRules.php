<?php

namespace App\Support;

/**
 * Names and colours of the tajweed rules the reader can colour (F-004), and the tajweed course lesson each links to
 * (F-014). Colours keep at least 4.5:1 contrast on the light Quran ground; the legend always names the rule in words.
 */
final class TajweedRules
{
    /** @var array<string, array{0: string, 1: string, 2: string, 3: string}> rule => [name_en, name_ar, colour, course lesson key] */
    private const RULES = [
        'ghunnah' => ['Ghunnah (nasal sound, 2 counts)', 'غنّة', '#B85C00', 'ghunnah'],
        'qalqalah' => ['Qalqalah (echoing letter)', 'قلقلة', '#C0000A', 'qalqalah'],
        'madd' => ['Natural madd (2 counts)', 'مدّ طبيعي', '#2F5BD8', 'madd_natural'],
        'madd_long' => ['Long madd (maddah sign)', 'مدّ زائد', '#1A3399', 'madd_long'],
        'idgham_ghunnah' => ['Idgham with ghunnah', 'إدغام بغنّة', '#0F7A5F', 'idgham'],
        'idgham' => ['Idgham without ghunnah', 'إدغام بغير غنّة', '#5E5E5E', 'idgham'],
        'ikhfa' => ['Ikhfa (hidden noon)', 'إخفاء', '#8A0099', 'ikhfa'],
        'iqlab' => ['Iqlab (noon becomes meem)', 'إقلاب', '#00749E', 'iqlab'],
        'ikhfa_shafawi' => ['Ikhfa shafawi (meem before ba)', 'إخفاء شفوي', '#B0008F', 'meem_sakinah'],
        'idgham_shafawi' => ['Idgham shafawi (meem into meem)', 'إدغام شفوي', '#3F7F00', 'meem_sakinah'],
    ];

    /** @return list<array{rule: string, name: string, name_en: string, name_ar: string, colour: string, lesson_key: string}> */
    public static function legend(): array
    {
        $ar = app()->getLocale() === 'ar';
        $out = [];
        foreach (self::RULES as $rule => [$en, $arName, $colour, $lesson]) {
            $out[] = ['rule' => $rule, 'name' => $ar ? $arName : $en, 'name_en' => $en, 'name_ar' => $arName, 'colour' => $colour, 'lesson_key' => $lesson];
        }

        return $out;
    }

    public static function colour(?string $rule): ?string
    {
        return $rule !== null ? (self::RULES[$rule][2] ?? null) : null;
    }

    public static function name(?string $rule): ?string
    {
        if ($rule === null || ! isset(self::RULES[$rule])) {
            return null;
        }

        return app()->getLocale() === 'ar' ? self::RULES[$rule][1] : self::RULES[$rule][0];
    }
}
