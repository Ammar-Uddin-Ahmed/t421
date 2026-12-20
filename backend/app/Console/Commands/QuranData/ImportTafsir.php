<?php

namespace App\Console\Commands\QuranData;

use App\Enums\QuranDataKind;

/** Imports tafsir (see ImportQuranData). */
class ImportTafsir extends ImportQuranData
{
    public function __construct()
    {
        $this->configureSignature('quran:import-tafsir', 'tafsir');
        parent::__construct();
    }

    protected function kind(): QuranDataKind
    {
        return QuranDataKind::Tafsir;
    }
}
