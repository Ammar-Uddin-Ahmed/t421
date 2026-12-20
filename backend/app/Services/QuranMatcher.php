<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Finds which stored ayat match an arbitrary string after normalisation (matching only; nothing is written).
 */
class QuranMatcher
{
    /**
     * @return array{query_normalised: string, exact: list<array{surah: int, ayah: int, verbatim: bool}>, near: list<array{surah: int, ayah: int, distance: int, diff: list<array{op: string, text: string}>}>}
     */
    public function match(string $query, int $maxNear = 3, float $maxRatio = 0.35): array
    {
        $normalisedQuery = QuranTextNormaliser::normalise($query);
        $exact = [];
        $scored = [];
        $queryChars = mb_str_split($normalisedQuery);

        foreach (DB::table('quran_ayat')->orderBy('surah')->orderBy('ayah')->select('surah', 'ayah', 'text')->cursor() as $row) {
            $normalisedRow = QuranTextNormaliser::normalise($row->text);
            if ($normalisedRow === $normalisedQuery) {
                $exact[] = ['surah' => (int) $row->surah, 'ayah' => (int) $row->ayah, 'verbatim' => $row->text === $query];

                continue;
            }
            $rowChars = mb_str_split($normalisedRow);
            if (abs(count($rowChars) - count($queryChars)) > max(3, (int) (count($queryChars) * $maxRatio))) {
                continue;
            }
            $scored[] = [(int) $row->surah, (int) $row->ayah, $rowChars];
        }

        $near = [];
        if ($exact === [] && $queryChars !== []) {
            $candidates = [];
            foreach ($scored as [$surah, $ayah, $rowChars]) {
                $distance = $this->distance($queryChars, $rowChars);
                if ($distance <= max(1, (int) (count($queryChars) * $maxRatio))) {
                    $candidates[] = ['surah' => $surah, 'ayah' => $ayah, 'distance' => $distance, 'chars' => $rowChars];
                }
            }
            usort($candidates, fn (array $a, array $b): int => [$a['distance'], $a['surah'], $a['ayah']] <=> [$b['distance'], $b['surah'], $b['ayah']]);
            foreach (array_slice($candidates, 0, $maxNear) as $candidate) {
                $near[] = [
                    'surah' => $candidate['surah'],
                    'ayah' => $candidate['ayah'],
                    'distance' => $candidate['distance'],
                    'diff' => $this->diff($queryChars, $candidate['chars']),
                ];
            }
        }

        return ['query_normalised' => $normalisedQuery, 'exact' => $exact, 'near' => $near];
    }

    /**
     * Character-level difference from the query (what was typed) to the stored ayah. Ops: equal, delete (only in
     * the query), insert (only in the stored ayah). Adjacent characters with the same op are merged.
     *
     * @param  list<string>  $from
     * @param  list<string>  $to
     * @return list<array{op: string, text: string}>
     */
    public function diff(array $from, array $to): array
    {
        $n = count($from);
        $m = count($to);
        $lcs = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $lcs[$i][$j] = $from[$i] === $to[$j] ? $lcs[$i + 1][$j + 1] + 1 : max($lcs[$i + 1][$j], $lcs[$i][$j + 1]);
            }
        }

        $segments = [];
        $push = function (string $op, string $char) use (&$segments): void {
            $last = count($segments) - 1;
            if ($last >= 0 && $segments[$last]['op'] === $op) {
                $segments[$last]['text'] .= $char;
            } else {
                $segments[] = ['op' => $op, 'text' => $char];
            }
        };
        $i = $j = 0;
        while ($i < $n && $j < $m) {
            if ($from[$i] === $to[$j]) {
                $push('equal', $from[$i]);
                $i++;
                $j++;
            } elseif ($lcs[$i + 1][$j] >= $lcs[$i][$j + 1]) {
                $push('delete', $from[$i++]);
            } else {
                $push('insert', $to[$j++]);
            }
        }
        while ($i < $n) {
            $push('delete', $from[$i++]);
        }
        while ($j < $m) {
            $push('insert', $to[$j++]);
        }

        return $segments;
    }

    /**
     * @param  list<string>  $a
     * @param  list<string>  $b
     */
    private function distance(array $a, array $b): int
    {
        $previous = range(0, count($b));
        foreach ($a as $i => $charA) {
            $current = [$i + 1];
            foreach ($b as $j => $charB) {
                $current[] = min($previous[$j + 1] + 1, $current[$j] + 1, $previous[$j] + ($charA === $charB ? 0 : 1));
            }
            $previous = $current;
        }

        return $previous[count($b)];
    }
}
