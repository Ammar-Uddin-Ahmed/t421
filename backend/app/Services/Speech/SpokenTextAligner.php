<?php

namespace App\Services\Speech;

use App\Services\QuranTextNormaliser;

/**
 * Compares what was heard (a transcript) with what should have been said (an ayah or a phrase), word by word (F-017,
 * F-036). Builds on the QuranMatcher normalisation: diacritics, Quranic annotation signs and tatweel are removed and
 * alef/hamza variants folded, so a learner is never marked wrong for harakat the transcript cannot show.
 *
 * Markers: correct, close (one or two letters differ: often the transcript, not the learner), wrong (a different word),
 * skipped (expected, not heard) and extra (heard, not expected).
 *
 * Scores, labelled "recitation accuracy" and "pace": accuracy is the share of expected words heard (close counts half);
 * pace comes from the word timings (long pauses lower it). Neither is a tajweed score: makharij, sifat, madd lengths and
 * ghunnah cannot be read from a transcript. Tajweed is scored by the teacher (F-018).
 */
class SpokenTextAligner
{
    /** A pause longer than this (seconds) between two words counts against pace. */
    public const LONG_PAUSE_SECONDS = 2.0;

    /** Below this accuracy the result is shown as "not sure" rather than as a list of mistakes. */
    public const LOW_CONFIDENCE_BELOW = 35;

    /**
     * @param  list<array{word: string, start: float, end: float}>  $timedWords
     * @return array{words: list<array{expected: ?string, heard: ?string, status: string}>, counts: array<string, int>, accuracy: int, fluency: ?int, long_pauses: int, words_per_minute: ?float, confidence: string, measure: string}
     */
    public function align(string $expectedText, string $heardText, array $timedWords = [], ?float $durationSeconds = null): array
    {
        $expected = $this->tokens($expectedText);
        $heard = $this->tokens($heardText);

        $n = count($expected);
        $m = count($heard);
        $cost = array_fill(0, $n + 1, array_fill(0, $m + 1, 0.0));
        for ($i = 1; $i <= $n; $i++) {
            $cost[$i][0] = (float) $i;
        }
        for ($j = 1; $j <= $m; $j++) {
            $cost[0][$j] = (float) $j;
        }
        for ($i = 1; $i <= $n; $i++) {
            for ($j = 1; $j <= $m; $j++) {
                $cost[$i][$j] = min(
                    $cost[$i - 1][$j - 1] + $this->substitutionCost($expected[$i - 1]['key'], $heard[$j - 1]['key']),
                    $cost[$i - 1][$j] + 1,
                    $cost[$i][$j - 1] + 1,
                );
            }
        }

        $words = [];
        $i = $n;
        $j = $m;
        while ($i > 0 || $j > 0) {
            if ($i > 0 && $j > 0) {
                $sub = $this->substitutionCost($expected[$i - 1]['key'], $heard[$j - 1]['key']);
                if (abs($cost[$i][$j] - ($cost[$i - 1][$j - 1] + $sub)) < 0.0001) {
                    $status = $sub === 0.0 ? 'correct' : ($sub < 1.0 ? 'close' : 'wrong');
                    $words[] = ['expected' => $expected[$i - 1]['text'], 'heard' => $heard[$j - 1]['text'], 'status' => $status];
                    $i--;
                    $j--;

                    continue;
                }
            }
            if ($i > 0 && ($j === 0 || abs($cost[$i][$j] - ($cost[$i - 1][$j] + 1)) < 0.0001)) {
                $words[] = ['expected' => $expected[$i - 1]['text'], 'heard' => null, 'status' => 'skipped'];
                $i--;

                continue;
            }
            $words[] = ['expected' => null, 'heard' => $heard[$j - 1]['text'], 'status' => 'extra'];
            $j--;
        }
        $words = array_reverse($words);

        $counts = ['correct' => 0, 'close' => 0, 'wrong' => 0, 'skipped' => 0, 'extra' => 0];
        foreach ($words as $word) {
            $counts[$word['status']]++;
        }

        $accuracy = $n === 0 ? 0 : (int) round(100 * ($counts['correct'] + 0.5 * $counts['close']) / $n);
        [$fluency, $longPauses, $wordsPerMinute] = $this->pace($timedWords, $durationSeconds);

        return [
            'words' => $words,
            'counts' => $counts,
            'accuracy' => max(0, min(100, $accuracy)),
            'fluency' => $fluency,
            'long_pauses' => $longPauses,
            'words_per_minute' => $wordsPerMinute,
            'confidence' => ($m === 0 || $accuracy < self::LOW_CONFIDENCE_BELOW) ? 'low' : 'ok',
            'measure' => 'recitation_accuracy',
        ];
    }

    /** The form used to compare words: normalised for matching, lower case, without punctuation; taa marbuta as haa. */
    public static function key(string $word): string
    {
        $word = QuranTextNormaliser::normalise($word);
        $word = (string) preg_replace('/[\p{P}\p{S}]/u', '', $word);

        return mb_strtolower(strtr($word, ["\u{0629}" => "\u{0647}"]));
    }

    /**
     * Words as shown (original spelling, with harakat) and their comparison key. A sign that is not a word on its own
     * (a pause mark separated by spaces) stays with the word before it.
     *
     * @return list<array{text: string, key: string}>
     */
    private function tokens(string $text): array
    {
        $tokens = [];
        foreach (preg_split('/\s+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $raw) {
            $key = self::key($raw);
            if ($key === '') {
                if ($tokens !== []) {
                    $tokens[count($tokens) - 1]['text'] .= ' '.$raw;
                }

                continue;
            }
            $tokens[] = ['text' => $raw, 'key' => $key];
        }

        return $tokens;
    }

    /**
     * 0 for the same word, 0.5 when one or two letters differ in a word of four or more letters, else 1.5: a different
     * word costs more than one skip or one extra word, so an alignment that keeps a later exact match wins a tie, but
     * less than a skip plus an extra, so a word said in place of another is "wrong" rather than "skipped" and "extra".
     */
    private function substitutionCost(string $a, string $b): float
    {
        if ($a === $b) {
            return 0.0;
        }
        $charsA = mb_str_split($a);
        $charsB = mb_str_split($b);
        $longest = max(count($charsA), count($charsB));
        if ($longest < 4) {
            return 1.5;
        }

        return $this->distance($charsA, $charsB) <= ($longest >= 7 ? 2 : 1) ? 0.5 : 1.5;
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

    /**
     * @param  list<array{word: string, start: float, end: float}>  $timedWords
     * @return array{0: ?int, 1: int, 2: ?float}
     */
    private function pace(array $timedWords, ?float $durationSeconds): array
    {
        if (count($timedWords) < 2) {
            return [null, 0, null];
        }

        $longPauses = 0;
        for ($k = 1; $k < count($timedWords); $k++) {
            if ($timedWords[$k]['start'] - $timedWords[$k - 1]['end'] > self::LONG_PAUSE_SECONDS) {
                $longPauses++;
            }
        }
        $spoken = max(0.1, ($durationSeconds ?: end($timedWords)['end']) / 60);

        return [max(0, 100 - 15 * $longPauses), $longPauses, round(count($timedWords) / $spoken, 1)];
    }
}
