<?php

namespace App\Services\Speech;

use App\Enums\QuranDataKind;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Reciter audio for "compare with the reciter" (F-016). Only a recitation imported from a board-approved, licensed
 * source counts (quran_recitation_files, written by the quran:import-* commands). With none, null: the apps hide the
 * compare button. No reciter audio is ever fetched from an unlicensed source.
 */
class LicensedRecitation
{
    /** @return array{url: string, reciter: string}|null */
    public function forAyah(int $surah, int $ayah): ?array
    {
        if (! Schema::hasTable('quran_recitation_files') || ! Schema::hasTable('quran_editions')) {
            return null;
        }

        $row = DB::table('quran_recitation_files')
            ->join('quran_editions', 'quran_editions.id', '=', 'quran_recitation_files.quran_edition_id')
            ->where('quran_editions.kind', QuranDataKind::Recitation->value)
            ->where('quran_recitation_files.surah', $surah)
            ->where('quran_recitation_files.ayah', $ayah)
            ->orderBy('quran_editions.id')
            ->first(['quran_recitation_files.url', 'quran_editions.name']);

        return $row ? ['url' => (string) $row->url, 'reciter' => (string) $row->name] : null;
    }
}
