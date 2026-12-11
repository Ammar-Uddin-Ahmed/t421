<?php

namespace App\Console\Commands\QuranData;

use App\Enums\QuranDataKind;

/** Imports a riwaya text (see ImportQuranData). */
class ImportRiwayaText extends ImportQuranData
{
    public function __construct()
    {
        $this->configureSignature('quran:import-riwaya', 'a riwaya text');
        parent::__construct();
    }

    protected function kind(): QuranDataKind
    {
        return QuranDataKind::RiwayaText;
    }
}
