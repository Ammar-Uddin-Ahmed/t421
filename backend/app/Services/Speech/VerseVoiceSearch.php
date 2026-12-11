<?php

namespace App\Services\Speech;

use App\Services\QuranMatcher;
use Illuminate\Support\Facades\DB;

/**
 * Voice search of a verse (F-022): the spoken words are looked up in the imported Quran text (never typed text).
 * First every ayah that contains the words in order; when none does, the nearest whole ayat from QuranMatcher.
 */
class VerseVoiceSearch
{
    public function __construct(private QuranMatcher $matcher) {}

    /** @return list<array{surah: int, ayah: int, text: string, match: string}> */
    public function search(string $spoken, int $limit = 5): array
    {
        $needle = $this->normalise($spoken);
        if (mb_strlen($needle) < 3) {
            return [];
        }

        $found = [];
        foreach (DB::table('quran_ayat')->orderBy('surah')->orderBy('ayah')->select('surah', 'ayah', 'text')->cursor() as $row) {
            if (str_contains(' '.$this->normalise($row->text).' ', ' '.$needle.' ')) {
                $found[] = ['surah' => (int) $row->surah, 'ayah' => (int) $row->ayah, 'text' => (string) $row->text, 'match' => 'contains'];
                if (count($found) >= $limit) {
                    break;
                }
            }
        }
        if ($found !== []) {
            return $found;
        }

        $near = $this->matcher->match($spoken, $limit);
        $refs = [...array_map(fn (array $hit): array => [$hit['surah'], $hit['ayah'], 'exact'], $near['exact']), ...array_map(fn (array $hit): array => [$hit['surah'], $hit['ayah'], 'near'], $near['near'])];

        return array_values(array_filter(array_map(function (array $ref): ?array {
            $text = DB::table('quran_ayat')->where('surah', $ref[0])->where('ayah', $ref[1])->value('text');

            return $text === null ? null : ['surah' => $ref[0], 'ayah' => $ref[1], 'text' => (string) $text, 'match' => $ref[2]];
        }, array_slice($refs, 0, $limit))));
    }

    private function normalise(string $text): string
    {
        $words = array_filter(array_map(
            fn (string $word): string => SpokenTextAligner::key($word),
            preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [],
        ), fn (string $word): bool => $word !== '');

        return implode(' ', $words);
    }
}
