<?php

namespace Tests\Unit;

use App\Services\Tajweed\TajweedEngine;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The tajweed rule engine (F-004) on short made-up letter sequences (not Quran text). Each case names the letter that
 * should be marked and the rule, or asserts that nothing is marked where the rule depends on more than the letters.
 */
class TajweedEngineTest extends TestCase
{
    private const FATHA = "\u{064E}";

    private const DAMMA = "\u{064F}";

    private const KASRA = "\u{0650}";

    private const SHADDA = "\u{0651}";

    private const SUKUN = "\u{0652}";

    /** @return list<array{rule: string, text: string}> */
    private function marked(string $text): array
    {
        return array_map(fn (array $m): array => ['rule' => $m['rule'], 'text' => mb_substr($text, $m['start'], $m['length'])], (new TajweedEngine)->marks($text));
    }

    /** @return array<string, array{0: string, 1: string, 2: string}> text, marked letter cluster, rule */
    public static function rules(): array
    {
        $f = self::FATHA;
        $d = self::DAMMA;
        $k = self::KASRA;
        $sh = self::SHADDA;
        $s = self::SUKUN;

        return [
            'noon with shadda is ghunnah' => ["س{$f}ن{$sh}{$f}", "ن{$sh}{$f}", 'ghunnah'],
            'meem with shadda is ghunnah' => ["ث{$f}م{$sh}{$f}", "م{$sh}{$f}", 'ghunnah'],
            'dal with sukun is qalqalah' => ["ق{$f}د{$s}", "د{$s}", 'qalqalah'],
            'qaf with sukun is qalqalah' => ["ي{$f}ق{$s}ت{$f}", "ق{$s}", 'qalqalah'],
            'alif after fatha is madd' => ["ب{$f}ا", 'ا', 'madd'],
            'waw after damma is madd' => ["ب{$d}و", 'و', 'madd'],
            'ya after kasra is madd' => ["ب{$k}ي", 'ي', 'madd'],
            'dagger alif is madd' => ["ذ{$f}\u{0670}ل{$k}ك{$f}", "ذ{$f}\u{0670}", 'madd'],
            'maddah sign is a long madd' => ["ج{$f}ا\u{0653}ء{$f}", "ا\u{0653}", 'madd_long'],
            'noon sakinah before kaf is ikhfa' => ["م{$k}ن{$s} ك{$f}", "ن{$s}", 'ikhfa'],
            'bare noon before kaf is ikhfa' => ["م{$k}ن ك{$f}", 'ن', 'ikhfa'],
            'noon before ya in the next word is idgham with ghunnah' => ["م{$f}ن ي{$f}", 'ن', 'idgham_ghunnah'],
            'noon before ra is idgham without ghunnah' => ["م{$k}ن ر{$f}", 'ن', 'idgham'],
            'noon with the small meem is iqlab' => ["م{$k}ن\u{06E2} ب{$f}", "ن\u{06E2}", 'iqlab'],
            'tanween before ba is iqlab' => ["س{$f}م{$s}ع\u{064C} ب{$f}", "ع\u{064C}", 'iqlab'],
            'tanween skips its silent alif' => ["س{$f}م{$s}ع\u{064B}ا ث{$f}", "ع\u{064B}", 'ikhfa'],
            'meem sakinah before ba is ikhfa shafawi' => ["ه{$d}م{$s} ب{$k}", "م{$s}", 'ikhfa_shafawi'],
            'meem sakinah before meem is idgham shafawi' => ["ه{$d}م م{$sh}{$k}", 'م', 'idgham_shafawi'],
        ];
    }

    #[DataProvider('rules')]
    public function test_each_deterministic_rule_is_found(string $text, string $cluster, string $rule): void
    {
        $this->assertContains(['rule' => $rule, 'text' => $cluster], $this->marked($text));
    }

    public function test_cases_that_depend_on_more_than_the_letters_are_left_unmarked(): void
    {
        $f = self::FATHA;
        $k = self::KASRA;
        $s = self::SUKUN;

        // Izhar: noon sakinah before a throat letter.
        $this->assertSame([], array_filter($this->marked("م{$k}ن{$s} ه{$f}"), fn (array $m): bool => $m['text'] === "ن{$s}"));
        // End of the ayah: what happens depends on stopping.
        $this->assertSame([], $this->marked("م{$k}ن{$s}"));
        // Noon then ya inside one word is pronounced clearly, not merged.
        $this->assertSame([], array_filter($this->marked("د{$f}ن{$s}ي{$f}ا"), fn (array $m): bool => str_starts_with($m['text'], 'ن')));
        // Alif after tanween fath is silent, not a madd.
        $this->assertSame([], array_filter($this->marked("ب\u{064B}ا"), fn (array $m): bool => $m['text'] === 'ا'));
        // A letter marked as not pronounced gets no rule.
        $this->assertSame([], $this->marked("ق{$f}ا\u{06DF}"));
    }

    public function test_segments_join_back_to_the_exact_text(): void
    {
        $engine = new TajweedEngine;
        $text = 'س'.self::FATHA.'ن'.self::SHADDA.self::FATHA.' ق'.self::FATHA.'د'.self::SUKUN;
        $segments = $engine->segments($text);

        $this->assertSame($text, implode('', array_column($segments, 'text')));
        $this->assertSame(['ghunnah', 'qalqalah'], array_values(array_filter(array_column($segments, 'rule'))));
    }

    public function test_outside_marks_that_overlap_or_overflow_are_skipped_without_changing_the_text(): void
    {
        $engine = new TajweedEngine;
        $text = 'ABCDEF';
        $segments = $engine->segments($text, [
            ['start' => 0, 'length' => 2, 'rule' => 'ghunnah'],
            ['start' => 1, 'length' => 2, 'rule' => 'ikhfa'],
            ['start' => 4, 'length' => 9, 'rule' => 'madd'],
        ]);

        $this->assertSame($text, implode('', array_column($segments, 'text')));
        $this->assertSame([['text' => 'AB', 'rule' => 'ghunnah'], ['text' => 'CDEF', 'rule' => null]], $segments);
    }

    public function test_every_rule_the_engine_emits_is_registered(): void
    {
        foreach (self::rules() as [, , $rule]) {
            $this->assertContains($rule, TajweedEngine::RULES);
        }
    }
}
