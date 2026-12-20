<?php

namespace App\Console\Commands\QuranData;

use App\Enums\QuranDataKind;

/** Imports a mushaf page layout (see ImportQuranData). */
class ImportMushafLayout extends ImportQuranData
{
    public function __construct()
    {
        $this->configureSignature('quran:import-mushaf', 'a mushaf page layout');
        parent::__construct();
    }

    protected function kind(): QuranDataKind
    {
        return QuranDataKind::MushafLayout;
    }
}
