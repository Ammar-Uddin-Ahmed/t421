<?php

/**
 * Quran app study tools (F-001 to F-023). No data ships with the code: translations, tafsir, audio, layouts and
 * annotations come only from `quran:import-*` with a board-approved, licensed source (owner decision 6).
 */
return [
    // Pages in the Madani mushaf; a layout edition may not reference a page beyond this.
    'mushaf_pages' => 604,

    // F-009: how many times a verse or range may repeat.
    'repeat_max' => 20,

    // F-021: strength is the expected recall now, 90% when a surah reaches its due day, falling after it.
    'hifz' => [
        'recall_at_due' => 0.9,
        'weak_below' => 60,
        'test_window' => 7, // ayat shown as a hidden-verse test
    ],

    // F-004: the version of App\Services\Tajweed\TajweedEngine. Its colours are shown only after the board approves
    // a content source of kind "tajweed_engine" whose edition matches this version.
    'tajweed_engine_version' => 'lisan-tajweed-1',
];
