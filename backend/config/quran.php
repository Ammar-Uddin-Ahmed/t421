<?php

/**
 * Quran text source (Tanzil Project). The text itself lives only in the database, written by `php artisan quran:import`.
 */
return [
    'data_file' => database_path('data/quran/quran-uthmani.xml'),
    'meta_file' => database_path('data/quran/quran-data.xml'),

    'source' => [
        'name' => 'Tanzil Project',
        'url' => 'https://tanzil.net',
        'license' => 'CC BY 3.0',
    ],

    'credit_line' => 'Quran text: Tanzil Project, tanzil.net (CC BY 3.0)',

    'expected_surahs' => 114,
    'expected_ayat' => 6236,

    'max_ayat_per_request' => 50,
];
