<?php

namespace App\Console\Commands\QuranData;

use App\Enums\QuranDataKind;

/** Imports word-by-word meanings, roots and grammar (see ImportQuranData). */
class ImportWordByWord extends ImportQuranData
{
    public function __construct()
    {
        $this->configureSignature('quran:import-words', 'word-by-word meanings, roots and grammar');
        parent::__construct();
    }

    protected function kind(): QuranDataKind
    {
        return QuranDataKind::WordByWord;
    }
}
