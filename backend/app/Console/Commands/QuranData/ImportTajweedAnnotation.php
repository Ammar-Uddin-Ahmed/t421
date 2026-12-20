<?php

namespace App\Console\Commands\QuranData;

use App\Enums\QuranDataKind;

/** Imports a tajweed annotation (see ImportQuranData). */
class ImportTajweedAnnotation extends ImportQuranData
{
    public function __construct()
    {
        $this->configureSignature('quran:import-tajweed', 'a tajweed annotation');
        parent::__construct();
    }

    protected function kind(): QuranDataKind
    {
        return QuranDataKind::TajweedAnnotation;
    }
}
