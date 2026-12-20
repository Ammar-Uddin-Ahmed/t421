<?php

namespace Tests\Unit;

use App\Services\QuranTextNormaliser;
use PHPUnit\Framework\TestCase;

/** Placeholder letter strings only; these are not Quran text. */
class QuranNormaliserTest extends TestCase
{
    public function test_removes_diacritics_and_tatweel(): void
    {
        $input = "\u{0628}\u{064E}\u{0640}\u{0627}\u{0652}\u{0670}";

        $this->assertSame("\u{0628}\u{0627}", QuranTextNormaliser::normalise($input));
    }

    public function test_removes_quranic_annotation_signs(): void
    {
        $this->assertSame("\u{0628}\u{0627}", QuranTextNormaliser::normalise("\u{0628}\u{06D6}\u{0627}\u{06E9}\u{06DE}"));
    }

    public function test_folds_alef_and_hamza_variants(): void
    {
        foreach (["\u{0622}", "\u{0623}", "\u{0625}", "\u{0671}"] as $variant) {
            $this->assertSame("\u{0627}", QuranTextNormaliser::normalise($variant));
        }
        $this->assertSame("\u{0648}\u{064A}\u{064A}", QuranTextNormaliser::normalise("\u{0624}\u{0626}\u{0649}"));
    }

    public function test_collapses_whitespace_and_leaves_ascii_alone(): void
    {
        $this->assertSame('test ayah 1:1', QuranTextNormaliser::normalise("  test   ayah 1:1 \n"));
    }
}
