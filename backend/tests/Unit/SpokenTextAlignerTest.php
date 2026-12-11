<?php

namespace Tests\Unit;

use App\Services\Speech\SpokenTextAligner;
use App\Services\Speech\VoiceCommandParser;
use PHPUnit\Framework\TestCase;

/** F-017, F-036, F-065. Synthetic Arabic sentences only (never Quran text). */
class SpokenTextAlignerTest extends TestCase
{
    public function test_identical_words_are_all_correct_whatever_the_harakat(): void
    {
        $result = (new SpokenTextAligner)->align('كَتَبَ الوَلَدُ دَرْسًا جَدِيدًا', 'كتب الولد درسا جديدا.');

        $this->assertSame(['correct', 'correct', 'correct', 'correct'], array_column($result['words'], 'status'));
        $this->assertSame(100, $result['accuracy']);
        $this->assertSame('ok', $result['confidence']);
        $this->assertSame('recitation_accuracy', $result['measure']);
    }

    public function test_wrong_skipped_and_extra_words_are_marked(): void
    {
        $result = (new SpokenTextAligner)->align('كتب الولد درسا جديدا في البيت', 'كتب البنت درسا في البيت اليوم');
        $statuses = array_map(fn (array $w): string => $w['status'].':'.($w['expected'] ?? $w['heard']), $result['words']);

        $this->assertSame(['correct:كتب', 'wrong:الولد', 'correct:درسا', 'skipped:جديدا', 'correct:في', 'correct:البيت', 'extra:اليوم'], $statuses);
        $this->assertSame(['correct' => 4, 'close' => 0, 'wrong' => 1, 'skipped' => 1, 'extra' => 1], $result['counts']);
        $this->assertSame(67, $result['accuracy']);
    }

    public function test_one_letter_off_in_a_long_word_is_close_not_wrong_and_taa_marbuta_is_folded(): void
    {
        $result = (new SpokenTextAligner)->align('المدرسة الجديدة', 'المدرسه الجديدت');

        $this->assertSame(['correct', 'close'], array_column($result['words'], 'status'));
        $this->assertSame(75, $result['accuracy']);
    }

    public function test_a_tie_keeps_the_later_exact_match_instead_of_shifting_every_word(): void
    {
        $result = (new SpokenTextAligner)->align('e2e recite one two three', 'E2E RECITE WON THREE EXTRA');

        $this->assertSame(['correct' => 3, 'close' => 0, 'wrong' => 1, 'skipped' => 1, 'extra' => 1], $result['counts']);
        $this->assertSame(['correct', 'extra'], array_column(array_slice($result['words'], 4), 'status'));
    }

    public function test_nothing_heard_is_low_confidence_and_long_pauses_lower_the_pace(): void
    {
        $aligner = new SpokenTextAligner;
        $this->assertSame('low', $aligner->align('كتب الولد', '')['confidence']);

        $timed = [['word' => 'كتب', 'start' => 0.0, 'end' => 0.4], ['word' => 'الولد', 'start' => 3.0, 'end' => 3.5], ['word' => 'درسا', 'start' => 3.6, 'end' => 4.0]];
        $result = $aligner->align('كتب الولد درسا', 'كتب الولد درسا', $timed, 4.0);
        $this->assertSame(1, $result['long_pauses']);
        $this->assertSame(85, $result['fluency']);
        $this->assertNull($aligner->align('كتب', 'كتب')['fluency']);
    }

    public function test_voice_commands_in_english_and_arabic(): void
    {
        $parser = new VoiceCommandParser;

        $this->assertSame('open_lessons', $parser->parse('Open lessons.'));
        $this->assertSame('next', $parser->parse('التالي'));
        $this->assertSame('repeat', $parser->parse('مرة أخرى'));
        $this->assertSame('repeat', $parser->parse('Please repeat'));
        $this->assertSame('home', $parser->parse('الصفحة الرئيسية'));
        $this->assertNull($parser->parse('what is the weather'));
        $this->assertNull($parser->parse(''));
    }
}
