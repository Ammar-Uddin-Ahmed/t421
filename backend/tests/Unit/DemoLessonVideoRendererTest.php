<?php

namespace Tests\Unit;

use App\Support\DemoLessonVideoRenderer;
use PHPUnit\Framework\TestCase;

class DemoLessonVideoRendererTest extends TestCase
{
    public function test_voweled_arabic_is_wrapped_by_visible_letters_not_bytes(): void
    {
        $this->assertSame('سَمِعَ اللَّهُ لِمَنْ حَمِدَهُ', DemoLessonVideoRenderer::wrap('سَمِعَ اللَّهُ لِمَنْ حَمِدَهُ', 22));
    }

    public function test_long_text_wraps_at_word_boundaries(): void
    {
        $this->assertSame("Practise these words\nin your weekly live\nclass with your\ntutor.", DemoLessonVideoRenderer::wrap('Practise these words in your weekly live class with your tutor.', 20));
    }
}
