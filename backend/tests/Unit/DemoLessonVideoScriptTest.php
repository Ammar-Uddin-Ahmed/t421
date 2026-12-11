<?php

namespace Tests\Unit;

use App\Support\DemoLessonVideoScript;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class DemoLessonVideoScriptTest extends TestCase
{
    /** Fake demo data (test fixture, not real teaching content). */
    private const LESSON = [
        'focus' => ['Focus EN', 'تركيز'],
        'goal' => ['Goal EN.', 'هدف'],
        'phrases' => [
            ['meaning' => ['Meaning one', 'معنى'], 'tip' => 'Reply with كلمة (kalima).', 'msa' => ['كلمة أولى', 'kalima ula', [['كلمة', 'word'], ['أولى', 'first']]], 'gulf' => ['كلمة خليجية', 'kalima khalijiya']],
            ['meaning' => ['Meaning two', 'معنى'], 'tip' => null, 'msa' => ['ثانية', 'thaniya', [['ثانية', 'second']]]],
        ],
    ];

    public function test_slides_are_introduction_each_phrase_review_and_closing(): void
    {
        $slides = DemoLessonVideoScript::slides(self::LESSON, 'Course', 'Module', 1, 3);

        $this->assertCount(5, $slides);
        $this->assertSame('Focus EN', $slides[0]['lines'][1]['text']);
        $this->assertSame('كلمة أولى', $slides[1]['lines'][1]['text']);
        $this->assertSame('REVIEW', $slides[3]['lines'][0]['text']);
        $this->assertSame('Well done', $slides[4]['lines'][0]['text']);
    }

    public function test_the_arabic_voice_reads_each_phrase_normally_then_slowly_and_the_gulf_form(): void
    {
        $arabic = collect(DemoLessonVideoScript::slides(self::LESSON, 'Course', 'Module', 1, 3)[1]['speech'])->where('voice', 'ar');

        $this->assertSame(1.0, $arabic->firstWhere('text', 'كلمة أولى')['rate']);
        $this->assertTrue($arabic->contains(fn ($line) => $line['text'] === 'كلمة أولى' && $line['rate'] === DemoLessonVideoScript::SLOW));
        $this->assertTrue($arabic->contains('text', 'كلمة خليجية'));
        $this->assertTrue($arabic->contains('text', 'أولى'));
    }

    public function test_the_english_voice_is_never_given_arabic_script(): void
    {
        $english = collect(DemoLessonVideoScript::slides(self::LESSON, 'Course', 'Module', 1, 3))->flatMap(fn ($slide) => $slide['speech'])->where('voice', 'en');

        $english->each(fn ($line) => $this->assertDoesNotMatchRegularExpression('/\p{Arabic}/u', $line['text']));
        $this->assertTrue($english->contains('text', 'Tip. Reply with kalima.'));
    }

    public function test_the_video_says_it_is_a_demo_made_with_computer_voices(): void
    {
        $speech = collect(DemoLessonVideoScript::slides(self::LESSON, 'Course', 'Module', 1, 3)[0]['speech'])->pluck('text')->implode(' ');

        $this->assertStringContainsString('computer voices', $speech);
        $this->assertStringContainsString('DEMO', DemoLessonVideoScript::DISCLAIMER);
    }

    public function test_a_lesson_can_name_its_items_words_instead_of_phrases(): void
    {
        $slides = DemoLessonVideoScript::slides([...self::LESSON, 'item' => ['word', 'words']], 'Course', 'Module', 1, 3);
        $text = collect($slides)->flatMap(fn ($slide) => [...array_column($slide['lines'], 'text'), ...array_column($slide['speech'], 'text')])->implode(' ');

        $this->assertSame('WORD 1 OF 2', $slides[1]['lines'][0]['text']);
        $this->assertStringContainsString('Word 1.', $text);
        $this->assertStringContainsString('Practise these words', $text);
        $this->assertStringNotContainsStringIgnoringCase('phrase', $text);
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function englishCases(): array
    {
        return [
            'arabic with transliteration' => ['The reply is صباح النور (sabah an-nur).', 'The reply is sabah an-nur.'],
            'arabic alone' => ['Say مرحبا to greet.', 'Say to greet.'],
            'english only' => ['Literally "we are honoured".', 'Literally "we are honoured".'],
        ];
    }

    #[DataProvider('englishCases')]
    public function test_speakable_english(string $text, string $expected): void
    {
        $this->assertSame($expected, DemoLessonVideoScript::speakableEnglish($text));
    }
}
