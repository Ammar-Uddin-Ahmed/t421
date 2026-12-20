<?php

namespace Tests\Feature;

use Symfony\Component\Finder\Finder;
use Tests\TestCase;

/** Religious text may only come from the imported Tanzil data. No view may type a Bismillah or a verse. */
class NoTypedReligiousTextTest extends TestCase
{
    public function test_no_blade_view_contains_typed_quran_text(): void
    {
        $markers = ['بِسْمِ', 'ٱللَّهِ', 'ٱلرَّحْمَٰنِ', 'ٱلرَّحِيمِ', 'بسم الله'];

        foreach ((new Finder)->files()->in(resource_path('views'))->name('*.blade.php') as $file) {
            foreach ($markers as $marker) {
                $this->assertStringNotContainsString($marker, $file->getContents(), $file->getRelativePathname());
            }
        }
    }
}
