<?php

namespace App\Support;

/**
 * The 28 letters of the Arabic alphabet (F-033): names, a Latin transliteration, a short sound hint and the four
 * written forms. Forms are built with tatweel (ـ) so every font shapes them; six letters never join to the next letter.
 * Plain language data, not religious content.
 */
class ArabicAlphabet
{
    /** Letters that join only to the letter before them. */
    private const NON_JOINING = ['ا', 'د', 'ذ', 'ر', 'ز', 'و'];

    /** @var list<array{0: string, 1: string, 2: string, 3: string, 4: string}> letter, name_ar, name_en, transliteration, hint */
    private const LETTERS = [
        ['ا', 'ألف', 'alif', 'ā / a', 'a long "a", or a seat for hamza'],
        ['ب', 'باء', 'bā’', 'b', 'b as in "book"'],
        ['ت', 'تاء', 'tā’', 't', 't as in "tea"'],
        ['ث', 'ثاء', 'thā’', 'th', 'th as in "think"'],
        ['ج', 'جيم', 'jīm', 'j', 'j as in "jam"'],
        ['ح', 'حاء', 'ḥā’', 'ḥ', 'a breathy h from the throat'],
        ['خ', 'خاء', 'khā’', 'kh', 'ch as in Scottish "loch"'],
        ['د', 'دال', 'dāl', 'd', 'd as in "door"'],
        ['ذ', 'ذال', 'dhāl', 'dh', 'th as in "this"'],
        ['ر', 'راء', 'rā’', 'r', 'a tapped r'],
        ['ز', 'زاي', 'zāy', 'z', 'z as in "zoo"'],
        ['س', 'سين', 'sīn', 's', 's as in "sun"'],
        ['ش', 'شين', 'shīn', 'sh', 'sh as in "ship"'],
        ['ص', 'صاد', 'ṣād', 'ṣ', 'a heavy s'],
        ['ض', 'ضاد', 'ḍād', 'ḍ', 'a heavy d'],
        ['ط', 'طاء', 'ṭā’', 'ṭ', 'a heavy t'],
        ['ظ', 'ظاء', 'ẓā’', 'ẓ', 'a heavy th as in "this"'],
        ['ع', 'عين', '‘ayn', '‘', 'a squeezed sound from the throat'],
        ['غ', 'غين', 'ghayn', 'gh', 'like a French r'],
        ['ف', 'فاء', 'fā’', 'f', 'f as in "fish"'],
        ['ق', 'قاف', 'qāf', 'q', 'a k from deep in the throat'],
        ['ك', 'كاف', 'kāf', 'k', 'k as in "kite"'],
        ['ل', 'لام', 'lām', 'l', 'l as in "lamp"'],
        ['م', 'ميم', 'mīm', 'm', 'm as in "moon"'],
        ['ن', 'نون', 'nūn', 'n', 'n as in "noon"'],
        ['ه', 'هاء', 'hā’', 'h', 'h as in "hat"'],
        ['و', 'واو', 'wāw', 'w / ū', 'w as in "wet", or a long "oo"'],
        ['ي', 'ياء', 'yā’', 'y / ī', 'y as in "yes", or a long "ee"'],
    ];

    /**
     * @return list<array{position: int, letter: string, name_ar: string, name_en: string, transliteration: string, hint: string, joins_next: bool, forms: array{isolated: string, initial: string, medial: string, final: string}}>
     */
    public static function letters(): array
    {
        $tatweel = 'ـ';

        return array_map(function (array $row, int $i) use ($tatweel): array {
            [$letter, $nameAr, $nameEn, $translit, $hint] = $row;
            $joins = ! in_array($letter, self::NON_JOINING, true);

            return [
                'position' => $i + 1,
                'letter' => $letter,
                'name_ar' => $nameAr,
                'name_en' => $nameEn,
                'transliteration' => $translit,
                'hint' => __($hint),
                'joins_next' => $joins,
                'forms' => [
                    'isolated' => $letter,
                    'initial' => $joins ? $letter.$tatweel : $letter,
                    'medial' => $tatweel.$letter.($joins ? $tatweel : ''),
                    'final' => $tatweel.$letter,
                ],
            ];
        }, self::LETTERS, array_keys(self::LETTERS));
    }
}
