<?php

namespace App\Services\Tajweed;

/**
 * Deterministic tajweed marks over the Tanzil Uthmani text (F-004). Only rules that follow from the written letters and
 * marks alone are found; anything that depends on stopping, on a reciter's choice or on context is left unmarked.
 * The output is NOT shown to learners until the board approves this engine version (see TajweedLayer), and an approved
 * annotation source always takes precedence.
 *
 * Rules: ghunnah (noon or meem with shadda), qalqalah (qaf, ta, ba, jim, dal with sukun), madd (a madd letter after its
 * matching short vowel, or a dagger alif), madd_long (the maddah sign), and after noon sakinah or tanween: iqlab (before
 * ba, or the small meem sign), idgham_ghunnah (ya, nun, mim, waw in the next word), idgham (lam, ra), ikhfa (the
 * fifteen ikhfa letters); after meem sakinah: ikhfa_shafawi (before ba) and idgham_shafawi (before mim).
 * Offsets are in Unicode code points of the ayah text.
 */
class TajweedEngine
{
    public const RULES = ['ghunnah', 'qalqalah', 'madd', 'madd_long', 'idgham_ghunnah', 'idgham', 'ikhfa', 'iqlab', 'ikhfa_shafawi', 'idgham_shafawi'];

    private const FATHA = "\u{064E}";

    private const DAMMA = "\u{064F}";

    private const KASRA = "\u{0650}";

    private const SHADDA = "\u{0651}";

    private const SUKUN = "\u{0652}";

    private const MADDAH = "\u{0653}";

    private const DAGGER_ALIF = "\u{0670}";

    private const TANWEEN = ["\u{064B}", "\u{064C}", "\u{064D}"];

    /** Small high meem and small low meem: the iqlab sign. */
    private const IQLAB_SIGNS = ["\u{06E2}", "\u{06ED}"];

    /** Small high rounded zero and upright rectangular zero: the letter is not pronounced. */
    private const SILENT_SIGNS = ["\u{06DF}", "\u{06E0}"];

    private const QALQALAH = ['ق', 'ط', 'ب', 'ج', 'د'];

    private const IDGHAM_GHUNNAH = ['ي', 'ن', 'م', 'و'];

    private const IDGHAM = ['ل', 'ر'];

    private const IKHFA = ['ت', 'ث', 'ج', 'د', 'ذ', 'ز', 'س', 'ش', 'ص', 'ض', 'ط', 'ظ', 'ف', 'ق', 'ك'];

    /**
     * @return list<array{start: int, length: int, rule: string}>
     */
    public function marks(string $text): array
    {
        $clusters = $this->clusters($text);
        $marks = [];

        foreach ($clusters as $i => $c) {
            if (! $c['letter']) {
                continue;
            }
            $rule = $this->ruleFor($clusters, $i);
            if ($rule !== null) {
                $marks[] = ['start' => $c['start'], 'length' => $c['length'], 'rule' => $rule];
            }
        }

        return $marks;
    }

    /**
     * Splits the text into consecutive pieces, each with its rule or null. Joining the pieces gives the text back exactly.
     *
     * @param  list<array{start: int, length: int, rule: string}>|null  $marks  marks to apply (default: this engine's)
     * @return list<array{text: string, rule: ?string}>
     */
    public function segments(string $text, ?array $marks = null): array
    {
        $marks ??= $this->marks($text);
        usort($marks, fn (array $a, array $b): int => $a['start'] <=> $b['start']);

        $pieces = [];
        $cursor = 0;
        $total = mb_strlen($text);
        foreach ($marks as $mark) {
            if ($mark['start'] < $cursor || $total < $mark['start'] + $mark['length']) {
                continue; // overlapping or out of range: skip rather than corrupt the text
            }
            if ($mark['start'] > $cursor) {
                $this->push($pieces, mb_substr($text, $cursor, $mark['start'] - $cursor), null);
            }
            $this->push($pieces, mb_substr($text, $mark['start'], $mark['length']), $mark['rule']);
            $cursor = $mark['start'] + $mark['length'];
        }
        if ($cursor < $total) {
            $this->push($pieces, mb_substr($text, $cursor), null);
        }

        return $pieces;
    }

    /** @param  list<array{text: string, rule: ?string}>  $pieces */
    private function push(array &$pieces, string $text, ?string $rule): void
    {
        $last = array_key_last($pieces);
        if ($last !== null && $pieces[$last]['rule'] === $rule) {
            $pieces[$last]['text'] .= $text;

            return;
        }
        $pieces[] = ['text' => $text, 'rule' => $rule];
    }

    /**
     * @return list<array{base: string, marks: list<string>, start: int, length: int, word: int, letter: bool}>
     */
    private function clusters(string $text): array
    {
        preg_match_all('/\X/u', $text, $m);
        $clusters = [];
        $offset = 0;
        $word = 0;
        foreach ($m[0] as $grapheme) {
            $chars = mb_str_split($grapheme);
            $base = $chars[0];
            $isSpace = trim($base) === '';
            if ($isSpace) {
                $word++;
            }
            $clusters[] = [
                'base' => $base,
                'marks' => array_slice($chars, 1),
                'start' => $offset,
                'length' => count($chars),
                'word' => $word,
                'letter' => ! $isSpace && preg_match('/\p{Arabic}/u', $base) === 1 && preg_match('/\p{L}/u', $base) === 1,
            ];
            $offset += count($chars);
        }

        return $clusters;
    }

    /** @param  list<array{base: string, marks: list<string>, start: int, length: int, word: int, letter: bool}>  $clusters */
    private function ruleFor(array $clusters, int $i): ?string
    {
        $c = $clusters[$i];
        $b = $c['base'];
        $has = fn (string|array $marks): bool => array_intersect((array) $marks, $c['marks']) !== [];

        if ($has(self::SILENT_SIGNS)) {
            return null;
        }
        if ($has(self::MADDAH) || $b === 'آ') {
            return 'madd_long';
        }
        if (in_array($b, ['ن', 'م'], true) && $has(self::SHADDA)) {
            return 'ghunnah';
        }
        if (in_array($b, self::QALQALAH, true) && $has(self::SUKUN)) {
            return 'qalqalah';
        }

        $vowelless = ! $has([self::FATHA, self::DAMMA, self::KASRA, self::SHADDA, self::SUKUN, ...self::TANWEEN]);
        $next = $this->nextLetter($clusters, $i, $has(self::TANWEEN));

        if (($b === 'ن' && ($vowelless || $has(self::SUKUN))) || $has(self::TANWEEN)) {
            if ($next === null) {
                return null; // end of the ayah: depends on stopping
            }
            if ($has(self::IQLAB_SIGNS) || $next['base'] === 'ب') {
                return 'iqlab';
            }
            $sameWord = $next['word'] === $c['word'];
            if (in_array($next['base'], self::IDGHAM_GHUNNAH, true)) {
                // In one word (e.g. noon then waw or ya inside a word) the noon is shown clearly, not merged.
                return $sameWord ? null : 'idgham_ghunnah';
            }
            if (in_array($next['base'], self::IDGHAM, true)) {
                return $sameWord ? null : 'idgham';
            }
            if (in_array($next['base'], self::IKHFA, true)) {
                return 'ikhfa';
            }

            return null;
        }

        if ($b === 'م' && ($vowelless || $has(self::SUKUN)) && $next !== null) {
            return match ($next['base']) {
                'ب' => 'ikhfa_shafawi',
                'م' => 'idgham_shafawi',
                default => null,
            };
        }

        if ($has(self::DAGGER_ALIF)) {
            return 'madd';
        }
        if ($vowelless && $i > 0) {
            $prev = $clusters[$i - 1];
            $prevHas = fn (string $mark): bool => in_array($mark, $prev['marks'], true);
            if ($prev['letter'] && $prev['word'] === $c['word'] && ! in_array("\u{064B}", $prev['marks'], true)) {
                if (($b === 'ا' && $prevHas(self::FATHA)) || ($b === 'و' && $prevHas(self::DAMMA)) || ($b === 'ي' && $prevHas(self::KASRA))) {
                    return 'madd';
                }
            }
        }

        return null;
    }

    /**
     * The next pronounced letter. After tanween the silent alif (or alif maqsura) that carries it is skipped.
     *
     * @param  list<array{base: string, marks: list<string>, start: int, length: int, word: int, letter: bool}>  $clusters
     * @return array{base: string, marks: list<string>, start: int, length: int, word: int, letter: bool}|null
     */
    private function nextLetter(array $clusters, int $i, bool $afterTanween): ?array
    {
        $word = $clusters[$i]['word'];
        for ($j = $i + 1; $j < count($clusters); $j++) {
            $n = $clusters[$j];
            if (! $n['letter'] || array_intersect(self::SILENT_SIGNS, $n['marks']) !== []) {
                continue;
            }
            $bare = array_intersect([self::FATHA, self::DAMMA, self::KASRA, self::SHADDA, self::SUKUN], $n['marks']) === [];
            if ($afterTanween && $n['word'] === $word && in_array($n['base'], ['ا', 'ى'], true) && $bare) {
                continue;
            }

            return $n;
        }

        return null;
    }
}
