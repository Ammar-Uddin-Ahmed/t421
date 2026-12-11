<?php

namespace App\Console\Commands\QuranData;

use App\Enums\QuranDataKind;

/** Imports a recitation audio manifest (see ImportQuranData). */
class ImportRecitation extends ImportQuranData
{
    public function __construct()
    {
        $this->configureSignature('quran:import-recitation', 'a recitation audio manifest');
        parent::__construct();
    }

    protected function kind(): QuranDataKind
    {
        return QuranDataKind::Recitation;
    }
}
