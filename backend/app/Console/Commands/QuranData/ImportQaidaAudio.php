<?php

namespace App\Console\Commands\QuranData;

use App\Enums\QuranDataKind;

/**
 * Imports a Qaida audio manifest (see ImportQuranData): {"edition": {"code", "name"}, "rows": [{"item_key", "url",
 * "duration_ms"?, "checksum"?}]}. `php artisan qaida:audio-list` gives the item keys to record.
 */
class ImportQaidaAudio extends ImportQuranData
{
    public function __construct()
    {
        $this->configureSignature('quran:import-qaida-audio', 'a Qaida letter audio manifest');
        parent::__construct();
    }

    protected function kind(): QuranDataKind
    {
        return QuranDataKind::QaidaAudio;
    }
}
