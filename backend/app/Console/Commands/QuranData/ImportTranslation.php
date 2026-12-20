<?php

namespace App\Console\Commands\QuranData;

use App\Enums\QuranDataKind;

/** Imports quran translations (see ImportQuranData). */
class ImportTranslation extends ImportQuranData
{
    public function __construct()
    {
        $this->configureSignature('quran:import-translation', 'quran translations');
        parent::__construct();
    }

    protected function kind(): QuranDataKind
    {
        return QuranDataKind::Translation;
    }
}
